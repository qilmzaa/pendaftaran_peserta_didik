<?php
/**
 * hasil.php - Halaman hasil pendaftaran (membaca data dari MySQL).
 * Diakses dengan ?id=<id pendaftaran> setelah proses.php (Post/Redirect/Get).
 */
require_once __DIR__ . '/config/koneksi.php';

$judul_halaman = 'Hasil Pendaftaran - PPDB SMK PGRI 2 Ponorogo';
$halaman_aktif = 'hasil';

$dataPendaftar = null;
$idTidakValid  = false;
$idDisimpan    = isset($_GET['id']) ? (string) $_GET['id'] : '';

if ($idDisimpan === '' || !ctype_digit($idDisimpan) || (int) $idDisimpan <= 0) {
    $idTidakValid = true;
} else {
    try {
        $id = (int) $idDisimpan;
        $stmt = $koneksi->prepare(
            'SELECT id, nama_lengkap, nisn, jurusan, tanggal_daftar
             FROM pendaftaran WHERE id = ? LIMIT 1'
        );
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $hasil = $stmt->get_result();
        $dataPendaftar = $hasil->fetch_assoc();
        $stmt->close();
    } catch (Throwable $e) {
        $idTidakValid = true;
    }
    if (!$dataPendaftar) {
        $idTidakValid = true;
    }
}

/** Format tanggal Indonesia: 05 Desember 2026 */
function tanggal_indo($tanggalSql)
{
    if (!$tanggalSql) {
        return '-';
    }
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    $ts = strtotime($tanggalSql);
    if (!$ts) {
        return htmlspecialchars($tanggalSql, ENT_QUOTES, 'UTF-8');
    }
    return date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}

?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<section class="section section-hasil">
  <div class="container container-hasil">

    <?php if ($idTidakValid): ?>
      <!-- ===== ID tidak valid / data tidak ditemukan ===== -->
      <div class="card app-card hasil-card">
        <div class="card-body text-center p-4 p-lg-5">
          <div class="hasil-icon hasil-icon-gagal">
            <i class="bi bi-exclamation-octagon-fill"></i>
          </div>
          <h1 class="hasil-title">Data Tidak Ditemukan</h1>
          <p class="hasil-lead">
            Maaf, identitas pendaftaran <strong><?= htmlspecialchars($idDisimpan, ENT_QUOTES, 'UTF-8') ?></strong>
            tidak valid atau tidak terdaftar di database kami.
          </p>
          <p class="text-muted">
            Pastikan Anda membuka halaman ini dari tautan hasil pendaftaran yang benar,
            atau silakan mendaftar kembali.
          </p>
          <div class="d-flex flex-column flex-sm-row gap-2 justify-content-center mt-4">
            <a href="index.php" class="btn btn-outline-secondary btn-lg">
              <i class="bi bi-house-door-fill me-1"></i> Kembali ke Beranda
            </a>
            <a href="daftar.php" class="btn btn-hero-primary btn-lg">
              <i class="bi bi-pencil-square me-1"></i> Daftar Lagi
            </a>
          </div>
        </div>
      </div>

    <?php else: ?>
      <!-- ===== Pendaftaran berhasil ===== -->
      <div class="card app-card hasil-card">
        <div class="card-body text-center p-4 p-lg-5">

          <!-- Animasi centang sukses -->
          <div class="hasil-icon hasil-icon-sukses">
            <svg viewBox="0 0 52 52" class="check-svg" aria-hidden="true">
              <circle class="check-circle" cx="26" cy="26" r="24" fill="none" />
              <path class="check-path" fill="none" d="M14 27 l8 8 l16 -17" />
            </svg>
          </div>

          <span class="badge hasil-badge mb-2">
            <i class="bi bi-patch-check-fill me-1"></i> Nomor Pendaftaran
            #<?= str_pad((string) $dataPendaftar['id'], 5, '0', STR_PAD_LEFT) ?>
          </span>
          <h1 class="hasil-title">Pendaftaran Berhasil!</h1>
          <p class="hasil-lead">
            Terima kasih, <strong><?= htmlspecialchars($dataPendaftar['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?></strong>.
            Pendaftaran Anda telah <strong>berhasil disimpan</strong> ke dalam database sekolah.
          </p>

          <div class="hasil-detail text-start mx-auto">
            <div class="detail-row">
              <span class="detail-label"><i class="bi bi-person-fill"></i> Nama Lengkap</span>
              <span class="detail-value"><?= htmlspecialchars($dataPendaftar['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="detail-row">
              <span class="detail-label"><i class="bi bi-hash"></i> NISN</span>
              <span class="detail-value nisn-value"><?= htmlspecialchars($dataPendaftar['nisn'], ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="detail-row">
              <span class="detail-label"><i class="bi bi-mortarboard-fill"></i> Pilihan Jurusan</span>
              <span class="detail-value">
                <span class="badge <?= $dataPendaftar['jurusan'] === 'RPL' ? 'bg-primary' : 'bg-info text-dark' ?>">
                  <?= htmlspecialchars($dataPendaftar['jurusan'], ENT_QUOTES, 'UTF-8') ?>
                </span>
              </span>
            </div>
            <div class="detail-row">
              <span class="detail-label"><i class="bi bi-calendar-check-fill"></i> Tanggal Daftar</span>
              <span class="detail-value">
                <?= tanggal_indo($dataPendaftar['tanggal_daftar']) ?>
                &middot;
                <?= date('H:i', strtotime($dataPendaftar['tanggal_daftar'])) ?> WIB
              </span>
            </div>
          </div>

          <div class="alert alert-success alert-berhasil text-start mt-4" role="alert">
            <i class="bi bi-database-check-fill me-2"></i>
            <strong>Data telah tersimpan</strong> pada database <code>db_ppdb</code>,
            tabel <code>pendaftaran</code>. Simpan nomor pendaftaran Anda sebagai bukti.
            Lanjutkan dengan daftar ulang sesuai jadwal yang telah diumumkan.
          </div>

          <div class="d-flex flex-column flex-sm-row gap-2 justify-content-center mt-4">
            <a href="index.php" class="btn btn-outline-secondary btn-lg">
              <i class="bi bi-house-door-fill me-1"></i> Kembali ke Beranda
            </a>
            <a href="daftar.php" class="btn btn-hero-primary btn-lg">
              <i class="bi bi-pencil-square me-1"></i> Daftar Lagi
            </a>
          </div>

        </div>
      </div>
    <?php endif; ?>

  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
