<?php
/**
 * admin/data.php - Daftar pendaftar: pencarian, filter jurusan, pagination,
 * detail, hapus (POST + CSRF), dan ekspor CSV.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/pengaturan.php';

wajib_login();

// ============================================================
// Aksi POST: hapus data (konfirmasi modal + CSRF)
// ============================================================
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = isset($_POST['aksi']) && is_string($_POST['aksi']) ? $_POST['aksi'] : '';

    if ($aksi !== 'hapus') {
        $_SESSION['flash_admin'] = ['tipe' => 'danger', 'ikon' => 'exclamation-octagon-fill',
            'pesan' => 'Permintaan tidak dikenali.'];
    } elseif (!csrf_valid()) {
        $_SESSION['flash_admin'] = ['tipe' => 'danger', 'ikon' => 'shield-x-fill',
            'pesan' => 'Token keamanan tidak valid. Data tidak dihapus.'];
    } else {
        $idHapus = isset($_POST['id']) && is_string($_POST['id']) ? $_POST['id'] : '';
        if ($idHapus === '' || !ctype_digit($idHapus) || (int) $idHapus < 1) {
            $_SESSION['flash_admin'] = ['tipe' => 'danger', 'ikon' => 'exclamation-triangle-fill',
                'pesan' => 'ID data tidak valid.'];
        } else {
            $idHapus = (int) $idHapus;
            $namaHapus = '';
            $stmt = $koneksi->prepare('SELECT nama_lengkap FROM pendaftaran WHERE id = ?');
            $stmt->bind_param('i', $idHapus);
            $stmt->execute();
            $baris = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($baris === null) {
                $_SESSION['flash_admin'] = ['tipe' => 'warning', 'ikon' => 'exclamation-triangle-fill',
                    'pesan' => 'Data tidak ditemukan (mungkin sudah dihapus).'];
            } else {
                $namaHapus = $baris['nama_lengkap'];
                $del = $koneksi->prepare('DELETE FROM pendaftaran WHERE id = ?');
                $del->bind_param('i', $idHapus);
                $del->execute();
                $del->close();
                $_SESSION['flash_admin'] = ['tipe' => 'success', 'ikon' => 'trash-fill',
                    'pesan' => 'Data "' . $namaHapus . '" berhasil dihapus.'];
            }
        }
    }

    header('Location: data.php');
    exit;
}

// ============================================================
// Parameter GET yang divalidasi (whitelist)
// ============================================================
$cari = isset($_GET['cari']) && is_string($_GET['cari']) ? trim($_GET['cari']) : '';
if (strlen($cari) > 100) {
    $cari = substr($cari, 0, 100);
}

$jurusan = isset($_GET['jurusan']) && is_string($_GET['jurusan']) ? $_GET['jurusan'] : '';
if (!in_array($jurusan, ['RPL', 'TKJ'], true)) {
    $jurusan = '';
}

$hal = isset($_GET['hal']) && is_string($_GET['hal']) && ctype_digit($_GET['hal'])
    ? (int) $_GET['hal'] : 1;
if ($hal < 1) {
    $hal = 1;
}

// Susun WHERE bersama untuk hitung + tampil (+ ekspor CSV).
$where = [];
$types = '';
$params = [];

if ($cari !== '') {
    $kata = '%' . $cari . '%';
    $where[] = '(nama_lengkap LIKE ? OR nisn LIKE ? OR asal_sekolah LIKE ?)';
    $types .= 'sss';
    $params[] = $kata;
    $params[] = $kata;
    $params[] = $kata;
}
if ($jurusan !== '') {
    $where[] = 'jurusan = ?';
    $types .= 's';
    $params[] = $jurusan;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

// Query dasar tanpa parameter (dipakai saat tidak ada filter).
function jalankan_hitung($koneksi, $sql, $types, $params)
{
    $stmt = $koneksi->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $jml = (int) $stmt->get_result()->fetch_assoc()['jml'];
    $stmt->close();
    return $jml;
}

$totalData = jalankan_hitung($koneksi, 'SELECT COUNT(*) AS jml FROM pendaftaran' . $whereSql, $types, $params);

// ============================================================
// EKSPOR CSV (sebelum output HTML) - BOM UTF-8 + NISN sebagai teks
// ============================================================
$aksi = isset($_GET['aksi']) && is_string($_GET['aksi']) ? $_GET['aksi'] : '';
if ($aksi === 'csv') {
    $namaBerkas = 'data_pendaftar_' . date('Ymd_His') . '.csv';

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $namaBerkas . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $out = fopen('php://output', 'w');
    // BOM UTF-8 agar Excel membuka teks dengan benar.
    fwrite($out, "\xEF\xBB\xBF");

    fputcsv($out, [
        'No', 'Nama Lengkap', 'NISN', 'Jenis Kelamin', 'Tempat Lahir',
        'Tanggal Lahir', 'Alamat', 'Asal Sekolah', 'No. HP', 'Jurusan', 'Tanggal Daftar',
    ]);

    $sqlCsv = 'SELECT id, nama_lengkap, nisn, jenis_kelamin, tempat_lahir, tanggal_lahir,
                      alamat, asal_sekolah, no_hp, jurusan, tanggal_daftar
               FROM pendaftaran' . $whereSql . ' ORDER BY tanggal_daftar DESC, id DESC';
    $stmt = $koneksi->prepare($sqlCsv);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $hasilCsv = $stmt->get_result();
    $no = 0;

    while ($row = $hasilCsv->fetch_assoc()) {
        $no++;
        // NISN ditulis sebagai formula teks ("=...") agar nol di depan tidak hilang di Excel.
        $nisnTeks = '="' . str_replace('"', '', $row['nisn']) . '"';
        fputcsv($out, [
            $no,
            $row['nama_lengkap'],
            $nisnTeks,
            $row['jenis_kelamin'],
            $row['tempat_lahir'],
            $row['tanggal_lahir'],
            $row['alamat'],
            $row['asal_sekolah'],
            $row['no_hp'],
            $row['jurusan'],
            $row['tanggal_daftar'],
        ]);
    }
    $stmt->close();
    fclose($out);
    exit;
}

// ============================================================
// Pagination (10 data per halaman)
// ============================================================
$perHalaman = 10;
$jumlahHal  = max(1, (int) ceil($totalData / $perHalaman));
if ($hal > $jumlahHal) {
    $hal = $jumlahHal;
}
$offset = ($hal - 1) * $perHalaman;

$sql = 'SELECT id, nama_lengkap, nisn, jenis_kelamin, tempat_lahir, tanggal_lahir,
               alamat, asal_sekolah, no_hp, jurusan, tanggal_daftar
        FROM pendaftaran' . $whereSql . '
        ORDER BY tanggal_daftar DESC, id DESC
        LIMIT ? OFFSET ?';
$stmt = $koneksi->prepare($sql);
$typesHal = $types . 'ii';
$paramHal = array_merge($params, [$perHalaman, $offset]);
$stmt->bind_param($typesHal, ...$paramHal);
$stmt->execute();
$hasil = $stmt->get_result();
$data = [];
while ($row = $hasil->fetch_assoc()) {
    $data[] = $row;
}
$stmt->close();

// Helper URL pagination (mempertahankan filter).
function url_hal($hal, $cari, $jurusan)
{
    $q = [];
    if ($cari !== '') {
        $q['cari'] = $cari;
    }
    if ($jurusan !== '') {
        $q['jurusan'] = $jurusan;
    }
    if ($hal > 1) {
        $q['hal'] = $hal;
    }
    return 'data.php' . ($q ? '?' . http_build_query($q) : '');
}

$judul_halaman = 'Data Pendaftar - Admin PPDB SMK PGRI 2 Ponorogo';
$halaman_aktif = 'data';
require_once __DIR__ . '/includes/admin_header.php';
?>

<!-- ================= PANEL FILTER ================= -->
<div class="card admin-card mb-4">
  <div class="card-body">
    <form action="data.php" method="get" class="row g-2 align-items-end" id="formFilter">
      <div class="col-lg-5">
        <label for="cari" class="form-label">Pencarian</label>
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-search"></i></span>
          <input type="search" class="form-control" id="cari" name="cari"
                 placeholder="Nama, NISN, atau asal sekolah"
                 value="<?= htmlspecialchars($cari, ENT_QUOTES, 'UTF-8') ?>" maxlength="100">
        </div>
      </div>
      <div class="col-lg-3">
        <label for="filterJurusan" class="form-label">Filter Jurusan</label>
        <select class="form-select" id="filterJurusan" name="jurusan">
          <option value="">Semua Jurusan</option>
          <option value="RPL" <?= $jurusan === 'RPL' ? 'selected' : '' ?>>RPL</option>
          <option value="TKJ" <?= $jurusan === 'TKJ' ? 'selected' : '' ?>>TKJ</option>
        </select>
      </div>
      <div class="col-lg-4 d-flex gap-2">
        <!-- EVENT: submit - cari & filter data -->
        <button type="submit" class="btn btn-admin">
          <i class="bi bi-funnel me-1"></i>Terapkan
        </button>
        <a href="data.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise me-1"></i>Reset</a>
        <!-- Ekspor CSV sesuai filter yang aktif -->
        <a class="btn btn-csv" id="btnCsv"
           href="data.php?aksi=csv<?= $cari !== '' ? '&cari=' . urlencode($cari) : '' ?><?= $jurusan !== '' ? '&jurusan=' . urlencode($jurusan) : '' ?>">
          <i class="bi bi-file-earmark-spreadsheet me-1"></i>Ekspor CSV
        </a>
      </div>
    </form>
  </div>
</div>

<!-- ================= TABEL DATA ================= -->
<div class="card admin-card">
  <div class="card-header admin-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
    <h5 class="mb-0"><i class="bi bi-people-fill me-2"></i>Daftar Siswa yang Mendaftar</h5>
    <span class="badge-putih">
      Menampilkan <?= count($data) ?> dari <?= $totalData ?> data
      <?= $cari !== '' || $jurusan !== '' ? '(terfilter)' : '' ?>
    </span>
  </div>

  <div class="card-body">
    <?php if ($totalData === 0): ?>
      <!-- Tampilan kosong: belum ada data sama sekali -->
      <div class="kosong-tampilan">
        <i class="bi bi-inbox"></i>
        <h5>Belum ada data pendaftar</h5>
        <p class="text-muted mb-3">Data akan otomatis muncul di sini setelah calon siswa mengisi formulir.</p>
        <a href="../daftar.php" class="btn btn-admin" target="_blank" rel="noopener">
          <i class="bi bi-pencil-square me-1"></i>Buka Formulir Pendaftaran
        </a>
      </div>
    <?php elseif (count($data) === 0): ?>
      <!-- Tampilan kosong: filter tidak menemukan data -->
      <div class="kosong-tampilan">
        <i class="bi bi-search"></i>
        <h5>Tidak ada hasil</h5>
        <p class="text-muted mb-3">
          Tidak ada data yang cocok dengan
          <strong><?= $cari !== '' ? '"' . htmlspecialchars($cari, ENT_QUOTES, 'UTF-8') . '"' : 'filter' ?></strong>
          <?= $jurusan !== '' ? ' untuk jurusan <strong>' . htmlspecialchars($jurusan, ENT_QUOTES, 'UTF-8') . '</strong>' : '' ?>.
        </p>
        <a href="data.php" class="btn btn-outline-secondary">
          <i class="bi bi-arrow-counterclockwise me-1"></i>Tampilkan Semua Data
        </a>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-hover align-middle admin-tabel">
          <thead>
            <tr>
              <th style="width:50px">No</th>
              <th>Nama Lengkap</th>
              <th>NISN</th>
              <th>Jenis Kelamin</th>
              <th>Asal Sekolah</th>
              <th>Jurusan</th>
              <th>No. HP</th>
              <th>Tanggal Daftar</th>
              <th style="width:170px">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($data as $i => $row): ?>
              <?php
                $nomor = $offset + $i + 1;
                $detail = [
                    'nama'       => $row['nama_lengkap'],
                    'nisn'       => $row['nisn'],
                    'jk'         => $row['jenis_kelamin'],
                    'tempat'     => $row['tempat_lahir'],
                    'lahir'      => date('d/m/Y', strtotime($row['tanggal_lahir'])),
                    'alamat'     => $row['alamat'],
                    'sekolah'    => $row['asal_sekolah'],
                    'hp'         => $row['no_hp'],
                    'jurusan'    => $row['jurusan'],
                    'daftar'     => date('d/m/Y H:i', strtotime($row['tanggal_daftar'])),
                ];
                $jsonDetail = json_encode($detail, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
                $badgeJurusan = $row['jurusan'] === 'RPL' ? 'badge-rpl' : 'badge-tkj';
              ?>
              <tr>
                <td><?= $nomor ?></td>
                <td>
                  <strong><?= htmlspecialchars($row['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?></strong>
                </td>
                <td><code class="nisn-cell"><?= htmlspecialchars($row['nisn'], ENT_QUOTES, 'UTF-8') ?></code></td>
                <td>
                  <i class="bi <?= $row['jenis_kelamin'] === 'Laki-laki' ? 'bi-gender-male text-indigo' : 'bi-gender-female text-pink' ?> me-1"></i>
                  <?= htmlspecialchars($row['jenis_kelamin'], ENT_QUOTES, 'UTF-8') ?>
                </td>
                <td><?= htmlspecialchars($row['asal_sekolah'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><span class="badge-jurusan <?= $badgeJurusan ?>"><?= htmlspecialchars($row['jurusan'], ENT_QUOTES, 'UTF-8') ?></span></td>
                <td><?= htmlspecialchars($row['no_hp'], ENT_QUOTES, 'UTF-8') ?></td>
                <td class="text-nowrap"><?= date('d/m/Y H:i', strtotime($row['tanggal_daftar'])) ?></td>
                <td class="text-nowrap">
                  <!-- EVENT: click - tampilkan seluruh data siswa pada modal -->
                  <button type="button" class="btn btn-sm btn-outline-indigo btn-detail"
                          data-detail="<?= htmlspecialchars($jsonDetail, ENT_QUOTES, 'UTF-8') ?>">
                    <i class="bi bi-eye-fill me-1"></i>Detail
                  </button>
                  <!-- EVENT: click - konfirmasi hapus lalu POST + CSRF -->
                  <button type="button" class="btn btn-sm btn-outline-danger btn-hapus"
                          data-nama="<?= htmlspecialchars($row['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?>"
                          data-id="<?= (int) $row['id'] ?>">
                    <i class="bi bi-trash-fill"></i>
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- ================= PAGINATION ================= -->
      <?php if ($jumlahHal > 1): ?>
        <nav aria-label="Navigasi halaman data" class="mt-3">
          <ul class="pagination pagination-admin justify-content-center mb-0">
            <li class="page-item <?= $hal <= 1 ? 'disabled' : '' ?>">
              <a class="page-link" href="<?= htmlspecialchars(url_hal(max(1, $hal - 1), $cari, $jurusan), ENT_QUOTES, 'UTF-8') ?>"
                 aria-label="Halaman sebelumnya"><i class="bi bi-chevron-left"></i></a>
            </li>
            <?php for ($h = 1; $h <= $jumlahHal; $h++): ?>
              <li class="page-item <?= $h === $hal ? 'active' : '' ?>">
                <a class="page-link" href="<?= htmlspecialchars(url_hal($h, $cari, $jurusan), ENT_QUOTES, 'UTF-8') ?>"><?= $h ?></a>
              </li>
            <?php endfor; ?>
            <li class="page-item <?= $hal >= $jumlahHal ? 'disabled' : '' ?>">
              <a class="page-link" href="<?= htmlspecialchars(url_hal(min($jumlahHal, $hal + 1), $cari, $jurusan), ENT_QUOTES, 'UTF-8') ?>"
                 aria-label="Halaman berikutnya"><i class="bi bi-chevron-right"></i></a>
            </li>
          </ul>
        </nav>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>

<!-- ================= MODAL DETAIL SISWA ================= -->
<div class="modal fade" id="modalDetail" tabindex="-1" aria-labelledby="modalDetailLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalDetailLabel">
          <i class="bi bi-person-vcard-fill me-2"></i>Detail Pendaftar
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3 detail-list">
          <div class="col-sm-6"><span class="detail-label">Nama Lengkap</span><span class="detail-nilai" id="dNama">-</span></div>
          <div class="col-sm-6"><span class="detail-label">NISN</span><span class="detail-nilai" id="dNisn">-</span></div>
          <div class="col-sm-6"><span class="detail-label">Jenis Kelamin</span><span class="detail-nilai" id="dJk">-</span></div>
          <div class="col-sm-6"><span class="detail-label">Tempat, Tanggal Lahir</span><span class="detail-nilai" id="dLahir">-</span></div>
          <div class="col-sm-6"><span class="detail-label">No. HP</span><span class="detail-nilai" id="dHp">-</span></div>
          <div class="col-sm-6"><span class="detail-label">Asal Sekolah</span><span class="detail-nilai" id="dSekolah">-</span></div>
          <div class="col-sm-6"><span class="detail-label">Pilihan Jurusan</span><span class="detail-nilai" id="dJurusan">-</span></div>
          <div class="col-sm-6"><span class="detail-label">Tanggal Daftar</span><span class="detail-nilai" id="dDaftar">-</span></div>
          <div class="col-12"><span class="detail-label">Alamat</span><span class="detail-nilai" id="dAlamat">-</span></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-admin" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<!-- ================= MODAL KONFIRMASI HAPUS ================= -->
<div class="modal fade" id="modalHapus" tabindex="-1" aria-labelledby="modalHapusLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content modal-hapus">
      <div class="modal-header">
        <h5 class="modal-title" id="modalHapusLabel">
          <i class="bi bi-exclamation-octagon-fill me-2"></i>Hapus Data Pendaftar
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <p class="mb-2">Anda yakin ingin menghapus data berikut?</p>
        <p class="hapus-nama mb-0" id="hapusNama">-</p>
        <p class="text-muted small mt-2 mb-0">
          <i class="bi bi-exclamation-triangle-fill me-1"></i>
          Data yang sudah dihapus tidak dapat dikembalikan.
        </p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <!-- EVENT: submit - hapus data (POST + CSRF) -->
        <form action="data.php" method="post" id="formHapus" class="d-inline">
          <?= csrf_field() ?>
          <input type="hidden" name="aksi" value="hapus">
          <input type="hidden" name="id" id="hapusId" value="">
          <button type="submit" class="btn btn-danger">
            <i class="bi bi-trash-fill me-1"></i>Ya, Hapus
          </button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
