<?php
/**
 * admin/index.php - Dashboard administrator PPDB.
 * Berisi: kartu ringkasan, persentase (jurusan + kuota), grafik donut,
 *         dan kontrol buka/tutup pendaftaran.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/pengaturan.php';

// ============================================================
// Aksi POST: ubah kuota (PRG + CSRF + validasi server)
// ============================================================
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_login();

    $aksi = isset($_POST['aksi']) && is_string($_POST['aksi']) ? $_POST['aksi'] : '';

    if ($aksi !== 'ubah_kuota') {
        $_SESSION['flash_admin'] = ['tipe' => 'danger', 'ikon' => 'exclamation-octagon-fill',
            'pesan' => 'Permintaan tidak dikenali.'];
    } elseif (!csrf_valid()) {
        $_SESSION['flash_admin'] = ['tipe' => 'danger', 'ikon' => 'shield-x-fill',
            'pesan' => 'Token keamanan tidak valid. Silakan coba lagi.'];
    } else {
        $kuotaBaru = isset($_POST['kuota']) && is_string($_POST['kuota']) ? trim($_POST['kuota']) : '';
        if ($kuotaBaru === '' || !ctype_digit($kuotaBaru) || (int) $kuotaBaru < 1) {
            $_SESSION['flash_admin'] = ['tipe' => 'danger', 'ikon' => 'exclamation-triangle-fill',
                'pesan' => 'Kuota harus berupa angka bulat positif.'];
        } elseif ((int) $kuotaBaru > 100000) {
            $_SESSION['flash_admin'] = ['tipe' => 'danger', 'ikon' => 'exclamation-triangle-fill',
                'pesan' => 'Kuota maksimal 100.000.'];
        } else {
            pengaturan_simpan($koneksi, 'kuota', (string) (int) $kuotaBaru);
            $_SESSION['flash_admin'] = ['tipe' => 'success', 'ikon' => 'check-circle-fill',
                'pesan' => 'Kuota pendaftaran diperbarui menjadi ' . (int) $kuotaBaru . '.'];
        }
    }

    header('Location: index.php');
    exit;
}

// ============================================================
// Data dashboard (semua dihitung dari database)
// ============================================================
$hitung = function ($koneksi, $sql, $types = '', $params = []) {
    $stmt = $koneksi->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $jml = (int) $stmt->get_result()->fetch_assoc()['jml'];
    $stmt->close();
    return $jml;
};

$total    = $hitung($koneksi, 'SELECT COUNT(*) AS jml FROM pendaftaran');
$rpl      = $hitung($koneksi, 'SELECT COUNT(*) AS jml FROM pendaftaran WHERE jurusan = ?', 's', ['RPL']);
$tkj      = $hitung($koneksi, 'SELECT COUNT(*) AS jml FROM pendaftaran WHERE jurusan = ?', 's', ['TKJ']);
$hariIni  = $hitung($koneksi, 'SELECT COUNT(*) AS jml FROM pendaftaran WHERE DATE(tanggal_daftar) = CURDATE()');
$laki     = $hitung($koneksi, 'SELECT COUNT(*) AS jml FROM pendaftaran WHERE jenis_kelamin = ?', 's', ['Laki-laki']);
$perempuan = $hitung($koneksi, 'SELECT COUNT(*) AS jml FROM pendaftaran WHERE jenis_kelamin = ?', 's', ['Perempuan']);

$kuota    = kuota_pendaftaran($koneksi);
$status   = status_pendaftaran($koneksi);
$terpakai = total_pendaftar($koneksi);
$sisa     = max(0, $kuota - $terpakai);

// Persentase aman (tanpa pembagian nol).
$persenRpl = ($total > 0) ? round($rpl / $total * 100, 1) : 0.0;
$persenTkj = ($total > 0) ? round($tkj / $total * 100, 1) : 0.0;
$persenKuota = round($terpakai / $kuota * 100, 1);          // kuota selalu >= 1
$persenLaki = ($total > 0) ? round($laki / $total * 100, 1) : 0.0;
$persenPerempuan = ($total > 0) ? round($perempuan / $total * 100, 1) : 0.0;
$lebarKuota = min(100, $persenKuota);

// Warna progress kuota: <70% hijau, 70-90% kuning, >90% merah.
$kelasKuota = 'kuota-hijau';
if ($persenKuota > 90) {
    $kelasKuota = 'kuota-merah';
} elseif ($persenKuota >= 70) {
    $kelasKuota = 'kuota-kuning';
}

$judul_halaman = 'Dashboard - Admin PPDB SMK PGRI 2 Ponorogo';
$halaman_aktif = 'dashboard';
require_once __DIR__ . '/includes/admin_header.php';
?>

<!-- ================= KARTU RINGKASAN ================= -->
<section class="admin-kartu-grid">
  <div class="admin-kartu kartu-total">
    <span class="kartu-ikon"><i class="bi bi-people-fill"></i></span>
    <div>
      <small>Total Pendaftar</small>
      <strong><?= $total ?></strong>
      <span class="kartu-sub">terdaftar di database</span>
    </div>
  </div>

  <div class="admin-kartu kartu-rpl">
    <span class="kartu-ikon"><i class="bi bi-code-slash"></i></span>
    <div>
      <small>Pendaftar RPL</small>
      <strong><?= $rpl ?></strong>
      <span class="kartu-sub">Rekayasa Perangkat Lunak</span>
    </div>
  </div>

  <div class="admin-kartu kartu-tkj">
    <span class="kartu-ikon"><i class="bi bi-hdd-network-fill"></i></span>
    <div>
      <small>Pendaftar TKJ</small>
      <strong><?= $tkj ?></strong>
      <span class="kartu-sub">Teknik Komputer &amp; Jaringan</span>
    </div>
  </div>

  <div class="admin-kartu kartu-hari">
    <span class="kartu-ikon"><i class="bi bi-calendar-check-fill"></i></span>
    <div>
      <small>Pendaftar Hari Ini</small>
      <strong><?= $hariIni ?></strong>
      <span class="kartu-sub"><?= date('d M Y') ?></span>
    </div>
  </div>
</section>

<!-- ================= PERSENTASE ================= -->
<div class="row g-4 mt-1">

  <!-- Persentase per jurusan -->
  <div class="col-xl-7">
    <div class="card admin-card h-100">
      <div class="card-header admin-card-header">
        <h5 class="mb-0"><i class="bi bi-pie-chart-fill me-2"></i>Persentase Pendaftar per Jurusan</h5>
      </div>
      <div class="card-body">

        <!-- Progress bar bertumpuk (murni CSS) -->
        <div class="stacked-bar" role="img"
             aria-label="RPL <?= e($persenRpl) ?> persen, TKJ <?= e($persenTkj) ?> persen dari total <?= $total ?> pendaftar">
          <span class="stacked-seg seg-rpl" style="width: <?= e($persenRpl) ?>%"></span>
          <span class="stacked-seg seg-tkj" style="width: <?= e($persenTkj) ?>%"></span>
        </div>

        <div class="legend-row">
          <span class="legend-item"><i class="dot dot-rpl"></i> RPL <strong><?= $rpl ?></strong> (<?= e($persenRpl) ?>%)</span>
          <span class="legend-item"><i class="dot dot-tkj"></i> TKJ <strong><?= $tkj ?></strong> (<?= e($persenTkj) ?>%)</span>
        </div>

        <div class="row align-items-center mt-3">
          <div class="col-sm-6 text-center">
            <!-- Grafik donut (Chart.js lokal) -->
            <div class="donut-wrap" id="donutWrap">
              <canvas id="donutJurusan" aria-label="Grafik donut persentase jurusan" role="img"></canvas>
            </div>
          </div>
          <div class="col-sm-6">
            <table class="table table-sm table-borderless mb-0 persen-tabel">
              <tbody>
                <tr><td><i class="dot dot-rpl me-1"></i> RPL</td><td class="text-end"><strong><?= e($persenRpl) ?>%</strong></td></tr>
                <tr><td><i class="dot dot-tkj me-1"></i> TKJ</td><td class="text-end"><strong><?= e($persenTkj) ?>%</strong></td></tr>
                <tr class="border-top"><td>Total</td><td class="text-end"><strong><?= $total ?></strong> siswa</td></tr>
              </tbody>
            </table>
            <?php if ($total === 0): ?>
              <p class="text-muted small mb-0 mt-2">
                <i class="bi bi-info-circle me-1"></i>Belum ada data, semua persentase ditampilkan 0%.
              </p>
            <?php endif; ?>
          </div>
        </div>

      </div>
    </div>
  </div>

  <!-- Persentase terhadap kuota -->
  <div class="col-xl-5">
    <div class="card admin-card h-100">
      <div class="card-header admin-card-header">
        <h5 class="mb-0"><i class="bi bi-clipboard2-check-fill me-2"></i>Kuota Pendaftaran</h5>
      </div>
      <div class="card-body">

        <div class="kuota-angka">
          <strong><?= $terpakai ?></strong>
          <span>dari <?= $kuota ?> kuota</span>
          <span class="kuota-persen <?= e($kelasKuota) ?>"><?= e($persenKuota) ?>%</span>
        </div>

        <div class="progress kuota-progress">
          <div class="progress-bar <?= e($kelasKuota) ?>"
               role="progressbar" style="width: <?= e($lebarKuota) ?>%"
               aria-valuenow="<?= e($persenKuota) ?>" aria-valuemin="0" aria-valuemax="100"
               aria-label="Terpakai <?= e($persenKuota) ?> persen dari kuota">
            <?= e($persenKuota) ?>%
          </div>
        </div>
        <p class="small text-muted mt-2 mb-3">
          <i class="bi bi-hourglass-split me-1"></i>
          Sisa kuota: <strong><?= $sisa ?></strong> pendaftar.
        </p>

        <!-- Form ubah kuota -->
        <form action="index.php" method="post" class="row g-2 align-items-end" id="formKuota" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="aksi" value="ubah_kuota">
          <div class="col-7">
            <label for="kuotaBaru" class="form-label">Ubah kuota</label>
            <input type="number" class="form-control" id="kuotaBaru" name="kuota"
                   min="1" max="100000" step="1" inputmode="numeric"
                   value="<?= $kuota ?>" required>
            <div class="invalid-feedback" data-error-for="kuota">Kuota harus angka bulat minimal 1.</div>
          </div>
          <div class="col-5">
            <!-- EVENT: submit - ubah kuota (divalidasi sisi klien lalu server) -->
            <button type="submit" class="btn btn-admin w-100">
              <i class="bi bi-save me-1"></i>Simpan
            </button>
          </div>
        </form>

        <hr class="my-4">

        <!-- Persentase jenis kelamin (opsional) -->
        <h6 class="mini-judul"><i class="bi bi-gender-ambiguous me-2"></i>Jenis Kelamin</h6>
        <div class="gender-bar" role="img"
             aria-label="Laki-laki <?= e($persenLaki) ?> persen, Perempuan <?= e($persenPerempuan) ?> persen">
          <span class="gender-laki" style="width: <?= e($persenLaki) ?>%"></span>
          <span class="gender-perempuan" style="width: <?= e($persenPerempuan) ?>%"></span>
        </div>
        <div class="legend-row">
          <span class="legend-item"><i class="dot dot-laki"></i> Laki-laki <strong><?= $laki ?></strong> (<?= e($persenLaki) ?>%)</span>
          <span class="legend-item"><i class="dot dot-perempuan"></i> Perempuan <strong><?= $perempuan ?></strong> (<?= e($persenPerempuan) ?>%)</span>
        </div>

      </div>
    </div>
  </div>
</div>

<!-- ================= BUKA / TUTUP PENDAFTARAN ================= -->
<div class="card admin-card mt-4 status-kartu <?= $status === 'buka' ? 'status-terbuka' : 'status-tertutup' ?>">
  <div class="card-body d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
    <div class="d-flex align-items-center gap-3">
      <span class="status-ikon-besar">
        <i class="bi <?= $status === 'buka' ? 'bi-unlock-fill' : 'bi-lock-fill' ?>"></i>
      </span>
      <div>
        <h5 class="mb-1">Status Pendaftaran</h5>
        <p class="mb-0 text-muted small">
          Saat ditutup, formulir tidak dapat diisi dan setiap POST ke
          <code>proses.php</code> akan ditolak di server.
        </p>
      </div>
    </div>

    <div class="d-flex align-items-center gap-3">
      <span class="badge-status <?= $status === 'buka' ? 'badge-buka' : 'badge-tutup' ?>">
        <i class="bi bi-circle-fill"></i>
        <?= $status === 'buka' ? 'BUKA' : 'DITUTUP' ?>
      </span>
      <!-- EVENT: click - minta konfirmasi sebelum mengubah status -->
      <button type="button" class="btn btn-status-toggle"
              id="btnToggleStatus"
              data-status-baru="<?= $status === 'buka' ? 'tutup' : 'buka' ?>">
        <i class="bi <?= $status === 'buka' ? 'bi-lock-fill' : 'bi-unlock-fill' ?> me-1"></i>
        <?= $status === 'buka' ? 'Tutup Pendaftaran' : 'Buka Pendaftaran' ?>
      </button>
    </div>
  </div>
</div>

<!-- ================= MODAL KONFIRMASI TOGGLE ================= -->
<div class="modal fade" id="modalToggle" tabindex="-1" aria-labelledby="modalToggleLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalToggleLabel">
          <i class="bi bi-exclamation-triangle-fill me-2"></i>
          <span id="toggleJudul">Konfirmasi</span>
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <p id="togglePesan" class="mb-0">Lanjutkan?</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <!-- EVENT: submit - kirim perubahan status ke toggle.php (CSRF) -->
        <form action="toggle.php" method="post" id="formToggle" class="d-inline">
          <?= csrf_field() ?>
          <input type="hidden" name="status_baru" id="inputStatusBaru" value="">
          <button type="submit" class="btn btn-admin" id="btnToggleSubmit">Ya, Lanjutkan</button>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- Data untuk grafik donut (dibaca admin.js) -->
<script>
window.DASHBOARD_DATA = {
  rpl: <?= json_encode($rpl) ?>,
  tkj: <?= json_encode($tkj) ?>,
  total: <?= json_encode($total) ?>,
  persenRpl: <?= json_encode($persenRpl) ?>,
  persenTkj: <?= json_encode($persenTkj) ?>
};
</script>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
