<?php
/**
 * index.php - Halaman utama PPDB SMK PGRI 2 Ponorogo
 */
$judul_halaman = 'Beranda - PPDB SMK PGRI 2 Ponorogo';
$halaman_aktif = 'beranda';

// Status pendaftaran (logika bersama includes/pengaturan.php)
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/pengaturan.php';

$infoPendaftaran   = info_pendaftaran($koneksi);
$statusPendaftaran = $infoPendaftaran['status'];        // 'buka' | 'tutup'
$pendaftaranBuka   = $infoPendaftaran['bisa'];          // false bila ditutup/penuh

// ---------------------------------------------------------------------------
// Deteksi otomatis foto gedung sekolah di folder assets/img/
//   Nama yang dikenali : kampus.jpg | kampus.jpeg | kampus.png | kampus.webp
//                        kampus-2.jpg, kampus-3.jpg, ... (untuk galeri)
//   (nama file TIDAK diubah agar latar hero & galeri tetap tampil)
//   Jika belum ada file sama sekali, TIDAK error:
//   halaman menampilkan placeholder gradient + teks "foto belum tersedia".
// ---------------------------------------------------------------------------
$dirFoto    = __DIR__ . '/assets/img';
$fotoKampus = [];
if (is_dir($dirFoto)) {
    foreach (scandir($dirFoto) as $berkasFoto) {
        if (preg_match('/^kampus(-\d+)?\.(jpe?g|png|webp)$/i', $berkasFoto)) {
            $fotoKampus[] = 'assets/img/' . $berkasFoto;
        }
    }
    natcasesort($fotoKampus);              // kampus.jpg, kampus-2.jpg, kampus-3.jpg ...
    $fotoKampus = array_values($fotoKampus);
}
$fotoUtama      = count($fotoKampus) ? $fotoKampus[0] : null;   // null => placeholder
$adaFotoKampus  = ($fotoUtama !== null);

// Foto kegiatan belajar untuk kartu glass (opsional): assets/img/study.jpg
$fotoStudy = is_file($dirFoto . '/study.jpg') ? 'assets/img/study.jpg' : null;

// Lambang sekolah untuk kotak ikon (opsional): assets/img/lambang.png
// Fallback bila tidak ada: ikon topi wisuda bi-mortarboard-fill.
$lambangSekolah = is_file($dirFoto . '/lambang.png') ? 'assets/img/lambang.png' : null;

require_once __DIR__ . '/includes/header.php';
?>

<!-- ================= HERO (latar: foto gedung sekolah) ================= -->
<header class="hero <?= $adaFotoKampus ? 'hero-with-photo' : 'hero-no-photo' ?>"
        <?php if ($adaFotoKampus): ?>style="background-image: url('<?= htmlspecialchars($fotoUtama, ENT_QUOTES, 'UTF-8') ?>')"<?php endif; ?>>
  <div class="hero-blob hero-blob-1"></div>
  <div class="hero-blob hero-blob-2"></div>
  <div class="container hero-inner">
    <div class="row align-items-center g-5">
      <div class="col-lg-7">
        <span class="hero-badge"><i class="bi bi-megaphone-fill me-2"></i>Penerimaan Peserta Didik Baru</span>

        <!-- Badge status pendaftaran: BUKA (hijau) / DITUTUP (merah) -->
        <?php if ($statusPendaftaran === 'buka'): ?>
          <span class="hero-status status-buka" id="badgeStatusPendaftaran">
            <i class="bi bi-circle-fill"></i> Pendaftaran Dibuka
          </span>
        <?php else: ?>
          <span class="hero-status status-tutup" id="badgeStatusPendaftaran">
            <i class="bi bi-circle-fill"></i> Pendaftaran Ditutup
          </span>
        <?php endif; ?>

        <h1 class="hero-title">
          Selamat Datang di<br>
          <span class="hero-highlight">PPDB SMK PGRI 2 Ponorogo</span>
        </h1>
        <p class="hero-subtitle">
          Pendaftaran Peserta Didik Baru Tahun Ajaran <strong>2026/2027</strong>.
          Bergabunglah bersama kami untuk mengasah keterampilan,
          membangun karakter, dan menyiapkan masa depan yang gemilang.
        </p>
        <div class="hero-cta">
          <?php if ($pendaftaranBuka): ?>
            <a href="daftar.php" class="btn btn-hero-primary btn-lg">
              <i class="bi bi-pencil-square me-2"></i>DAFTAR SEKARANG
            </a>
          <?php else: ?>
            <!-- Pendaftaran ditutup/penuh: tombol nonaktif (abu-abu, aria-disabled) -->
            <a href="daftar.php" class="btn btn-hero-primary btn-lg btn-nonaktif"
               aria-disabled="true" onclick="return false;"
               title="Pendaftaran sedang ditutup">
              <i class="bi bi-pencil-square me-2"></i>DAFTAR SEKARANG
            </a>
          <?php endif; ?>
          <a href="#informasi" class="btn btn-hero-ghost btn-lg">
            <i class="bi bi-info-circle me-2"></i>Lihat Informasi
          </a>
        </div>
        <div class="hero-stats">
          <div class="hero-stat">
            <strong>2</strong>
            <span>Jurusan</span>
          </div>
          <div class="hero-stat">
            <strong>100%</strong>
            <span>Online</span>
          </div>
          <div class="hero-stat">
            <strong>3 Menit</strong>
            <span>Proses Daftar</span>
          </div>
        </div>
      </div>
      <div class="col-lg-5">
        <div class="hero-illustration card-glass">
          <!-- Thumbnail kegiatan belajar (study.jpg, rasio 16:9) di bagian atas kartu -->
          <div class="hero-illustration-thumb <?= $fotoStudy ? '' : 'is-missing' ?>">
            <!-- Placeholder gradient bila study.jpg tidak ada / gagal dimuat -->
            <span class="thumb-fallback">
              <i class="bi bi-image"></i>
              <span>Foto kegiatan belajar belum tersedia</span>
            </span>
            <?php if ($fotoStudy): ?>
              <img src="<?= htmlspecialchars($fotoStudy, ENT_QUOTES, 'UTF-8') ?>"
                   alt="Siswa SMK PGRI 2 Ponorogo sedang belajar"
                   onerror="this.parentElement.classList.add('is-missing');">
            <?php endif; ?>
          </div>

          <!-- Lambang sekolah (lambang.png) - fallback ikon topi wisuda -->
          <div class="hero-illustration-icon <?= $lambangSekolah ? '' : 'is-missing' ?>">
            <i class="icon-fallback bi bi-mortarboard-fill"></i>
            <?php if ($lambangSekolah): ?>
              <img src="<?= htmlspecialchars($lambangSekolah, ENT_QUOTES, 'UTF-8') ?>"
                   alt="Lambang SMK PGRI 2 Ponorogo"
                   onerror="this.parentElement.classList.add('is-missing');">
            <?php endif; ?>
          </div>

          <h5>SMK PGRI 2 Ponorogo</h5>
          <p class="mb-3">Sekolah vokasi dengan fasilitas laboratorium industri dan guru berpengalaman.</p>
          <ul class="hero-list">
            <li><i class="bi bi-check-circle-fill"></i> Praktik kerja di industri partner</li>
            <li><i class="bi bi-check-circle-fill"></i> Sertifikasi kompetensi siswa</li>
            <li><i class="bi bi-check-circle-fill"></i> Kegiatan ekstrakurikuler lengkap</li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</header>

<!-- ================= LINGKUNGAN SEKOLAH ================= -->
<section class="section section-kampus" id="kampus">
  <div class="container">
    <div class="section-head">
      <span class="section-kicker">Galeri</span>
      <h2 class="section-title">Lingkungan Sekolah</h2>
      <p class="section-desc">
        Suasana dan fasilitas belajar di SMK PGRI 2 Ponorogo &mdash;
        ruang kelas nyaman, laboratorium lengkap, serta lingkungan yang mendukung
        siswa berkembang. Klik foto untuk melihat ukuran penuh.
      </p>
    </div>

    <div class="kampus-stage">
      <!-- Kartu info melayang bergaya glass di atas foto -->
      <div class="kampus-floats">
        <div class="kampus-float">
          <i class="bi bi-pc-display-fill"></i>
          <span>
            <strong>Lab Komputer Modern</strong>
            <small>Perangkat terbaru untuk praktik</small>
          </span>
        </div>
        <div class="kampus-float">
          <i class="bi bi-diagram-3-fill"></i>
          <span>
            <strong>Jaringan Industri</strong>
            <small>Mitra industri &amp; PKL terhubung</small>
          </span>
        </div>
        <div class="kampus-float">
          <i class="bi bi-person-workspace-fill"></i>
          <span>
            <strong>Guru Berpengalaman</strong>
            <small>Bersertifikat &amp; kompeten</small>
          </span>
        </div>
      </div>

      <!-- Galeri: 1 foto tampil besar, bila lebih dari satu menjadi grid responsif -->
      <div class="galeri-grid <?= count($fotoKampus) > 1 ? 'galeri-grid-multi' : 'galeri-grid-single' ?>">
        <?php if ($adaFotoKampus): ?>
          <?php foreach ($fotoKampus as $i => $foto): ?>
            <?php
              $namaFile  = basename($foto);
              $nomorFoto = preg_match('/kampus-(\d+)\./i', $namaFile, $m) ? (int) $m[1] : 1;
              $judulFoto = ($nomorFoto > 1)
                  ? 'Gedung Sekolah SMK PGRI 2 Ponorogo - foto ' . $nomorFoto
                  : 'Gedung Sekolah SMK PGRI 2 Ponorogo';
              $altFoto   = 'Foto gedung sekolah SMK PGRI 2 Ponorogo' . ($nomorFoto > 1 ? ' bagian ' . $nomorFoto : '');
            ?>
            <!-- EVENT: click - membuka modal pratinjau foto ukuran penuh -->
            <button type="button" class="galeri-item"
                    data-src="<?= htmlspecialchars($foto, ENT_QUOTES, 'UTF-8') ?>"
                    data-alt="<?= htmlspecialchars($altFoto, ENT_QUOTES, 'UTF-8') ?>"
                    data-caption="<?= htmlspecialchars($judulFoto, ENT_QUOTES, 'UTF-8') ?>"
                    aria-label="Perbesar foto <?= htmlspecialchars($judulFoto, ENT_QUOTES, 'UTF-8') ?>">
              <img src="<?= htmlspecialchars($foto, ENT_QUOTES, 'UTF-8') ?>"
                   alt="<?= htmlspecialchars($altFoto, ENT_QUOTES, 'UTF-8') ?>"
                   loading="lazy">
              <span class="galeri-caption">
                <i class="bi bi-zoom-in me-1"></i><?= htmlspecialchars($judulFoto, ENT_QUOTES, 'UTF-8') ?>
              </span>
            </button>
          <?php endforeach; ?>
        <?php else: ?>
          <!-- Placeholder gradient bila foto belum diletakkan di assets/img/ -->
          <div class="galeri-item foto-placeholder">
            <i class="bi bi-image-fill"></i>
            <span>Foto sekolah belum tersedia &mdash; letakkan file di <code>assets/img/kampus.jpg</code></span>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <p class="kampus-note text-center text-muted small mt-4">
      <i class="bi bi-camera me-1"></i>
      Total foto sekolah terdeteksi: <strong><?= count($fotoKampus) ?></strong> &mdash;
      tambahkan <code>kampus-2.jpg</code>, <code>kampus-3.jpg</code>, dst. untuk galeri multi-foto.
    </p>
  </div>
</section>

<!-- Modal pratinjau foto ukuran penuh -->
<div class="modal fade" id="modalFotoKampus" tabindex="-1" aria-labelledby="modalFotoKampusLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content modal-foto">
      <div class="modal-header">
        <h5 class="modal-title" id="modalFotoKampusLabel">Foto Sekolah SMK PGRI 2 Ponorogo</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body text-center">
        <img id="fotoModalImg" src="" alt="Pratinjau foto sekolah SMK PGRI 2 Ponorogo" class="img-fluid">
      </div>
    </div>
  </div>
</div>

<script>
// EVENT: click - galeri foto sekolah membuka modal pratinjau ukuran penuh.
// Bootstrap sudah dimuat oleh footer (terjadi sebelum user mengklik),
// sehingga pemanggilan bootstrap.Modal aman memakai event delegation.
(function () {
  'use strict';
  document.addEventListener('click', function (e) {
    var target = e.target;
    var trigger = (target && target.closest) ? target.closest('.galeri-item[data-src]') : null;
    if (!trigger) return;
    e.preventDefault();

    var imgSrc = trigger.getAttribute('data-src') || '';
    var imgAlt = trigger.getAttribute('data-alt') || '';
    var judul  = trigger.getAttribute('data-caption') || 'Foto Sekolah SMK PGRI 2 Ponorogo';

    var img = document.getElementById('fotoModalImg');
    if (img) { img.src = imgSrc; img.alt = imgAlt; }

    var label = document.getElementById('modalFotoKampusLabel');
    if (label) label.textContent = judul;

    if (window.bootstrap && document.getElementById('modalFotoKampus')) {
      bootstrap.Modal.getOrCreateInstance(document.getElementById('modalFotoKampus')).show();
    }
  });
})();
</script>

<!-- ================= INFORMASI PPDB ================= -->
<section class="section" id="informasi">
  <div class="container">
    <div class="section-head">
      <span class="section-kicker">Informasi</span>
      <h2 class="section-title">Jadwal &amp; Syarat Penerimaan Siswa Baru</h2>
      <p class="section-desc">
        Berikut informasi singkat pelaksanaan PPDB SMK PGRI 2 Ponorogo.
        Pastikan Anda membaca seluruh ketentuan sebelum mengisi formulir.
      </p>
    </div>

    <div class="row g-4">
      <div class="col-lg-7">
        <div class="card app-card h-100">
          <div class="card-body p-4">
            <h5 class="card-title mb-3"><i class="bi bi-calendar-week-fill text-indigo me-2"></i>Jadwal Pelaksanaan</h5>
            <ul class="timeline">
              <li>
                <span class="timeline-dot"></span>
                <div>
                  <strong>12 Mei - 20 Juni 2026</strong>
                  <span>Pendaftaran online melalui formulir di website ini</span>
                </div>
              </li>
              <li>
                <span class="timeline-dot"></span>
                <div>
                  <strong>22 - 26 Juni 2026</strong>
                  <span>Verifikasi berkas dan pengumuman hasil seleksi</span>
                </div>
              </li>
              <li>
                <span class="timeline-dot"></span>
                <div>
                  <strong>29 Juni 2026</strong>
                  <span>Daftar ulang calon siswa diterima</span>
                </div>
              </li>
              <li>
                <span class="timeline-dot"></span>
                <div>
                  <strong>13 Juli 2026</strong>
                  <span>Masa Pengenalan Lingkungan Sekolah (MPLS)</span>
                </div>
              </li>
            </ul>
          </div>
        </div>
      </div>
      <div class="col-lg-5">
        <div class="card app-card h-100">
          <div class="card-body p-4">
            <h5 class="card-title mb-3"><i class="bi bi-clipboard2-check-fill text-teal me-2"></i>Syarat Umum</h5>
            <ul class="check-list">
              <li><i class="bi bi-check2-circle"></i> Lulus SMP/MTs/sederajat</li>
              <li><i class="bi bi-check2-circle"></i> Memiliki NISN (10 digit)</li>
              <li><i class="bi bi-check2-circle"></i> Usia maksimal 21 tahun</li>
              <li><i class="bi bi-check2-circle"></i> Mengisi formulir pendaftaran online</li>
              <li><i class="bi bi-check2-circle"></i> Menyerahkan berkas saat daftar ulang</li>
            </ul>
            <div class="alert alert-info alert-note mb-0" role="alert">
              <i class="bi bi-lightbulb-fill me-2"></i>
              Pendaftaran <strong>gratis</strong>, tidak dipungut biaya apa pun.
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ================= JURUSAN ================= -->
<section class="section section-alt" id="jurusan">
  <div class="container">
    <div class="section-head">
      <span class="section-kicker">Pilihan Jurusan</span>
      <h2 class="section-title">Konsentrasi Keahlian</h2>
      <p class="section-desc">Pilih jurusan yang sesuai dengan minat dan bakatmu.</p>
    </div>

    <div class="row g-4 justify-content-center">
      <div class="col-md-6 col-lg-5">
        <div class="card major-card h-100">
          <div class="card-body p-4 p-lg-5 text-center">
            <div class="major-icon major-icon-rpl"><i class="bi bi-code-slash"></i></div>
            <h4 class="major-name">RPL</h4>
            <div class="major-full">Rekayasa Perangkat Lunak</div>
            <p class="major-desc">
              Belajar membangun aplikasi, website, dan game: pemrograman,
              basis data, jaringan, hingga pengujian perangkat lunak.
            </p>
            <ul class="major-points">
              <li><i class="bi bi-dot"></i> Pemrograman Web &amp; Mobile</li>
              <li><i class="bi bi-dot"></i> Basis Data &amp; Jaringan</li>
              <li><i class="bi bi-dot"></i> Proyek perangkat lunak nyata</li>
            </ul>
          </div>
        </div>
      </div>
      <div class="col-md-6 col-lg-5">
        <div class="card major-card h-100">
          <div class="card-body p-4 p-lg-5 text-center">
            <div class="major-icon major-icon-tkj"><i class="bi bi-hdd-network-fill"></i></div>
            <h4 class="major-name">TKJ</h4>
            <div class="major-full">Teknik Komputer &amp; Jaringan</div>
            <p class="major-desc">
              Merakit, mengelola, dan memelihara komputer serta jaringan:
              dari kabel, router, server, hingga keamanan jaringan.
            </p>
            <ul class="major-points">
              <li><i class="bi bi-dot"></i> Administrasi Server &amp; Cloud</li>
              <li><i class="bi bi-dot"></i> Instalasi Jaringan LAN/WAN</li>
              <li><i class="bi bi-dot"></i> Keamanan &amp; Perawatan Jaringan</li>
            </ul>
          </div>
        </div>
      </div>
    </div>

    <div class="text-center mt-5">
      <?php if ($pendaftaranBuka): ?>
        <a href="daftar.php" class="btn btn-hero-primary btn-lg px-5">
          <i class="bi bi-rocket-takeoff-fill me-2"></i>DAFTAR SEKARANG
        </a>
        <p class="mt-3 text-muted small">Isi formulir pendaftaran online &mdash; hanya butuh 3 menit.</p>
      <?php else: ?>
        <a href="daftar.php" class="btn btn-hero-primary btn-lg px-5 btn-nonaktif"
           aria-disabled="true" onclick="return false;"
           title="Pendaftaran sedang ditutup">
          <i class="bi bi-rocket-takeoff-fill me-2"></i>DAFTAR SEKARANG
        </a>
        <p class="mt-3 text-muted small">
          <i class="bi bi-lock-fill me-1"></i>Pendaftaran sedang ditutup &mdash; pantau halaman beranda.
        </p>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
