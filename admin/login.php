<?php
/**
 * admin/login.php - Halaman login administrator (split screen).
 * Bila sudah login, langsung dialihkan ke dashboard.
 */
require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['admin_login'])) {
    header('Location: index.php');
    exit;
}

// Pesan error dari proses_login.php (Post/Redirect/Get)
$pesanError = '';
if (!empty($_SESSION['login_error'])) {
    $pesanError = $_SESSION['login_error'];
    unset($_SESSION['login_error']);
}

// Pesan info: logout ('?alert=keluar') atau kunci akun
$pesanInfo = '';
if (isset($_GET['alert']) && $_GET['alert'] === 'keluar') {
    $pesanInfo = 'Anda telah keluar dari panel admin.';
}

// Fallback aset (jangan error bila file belum ada)
$fotoStudy = is_file(__DIR__ . '/../assets/img/study.jpg') ? '../assets/img/study.jpg' : null;
$lambang   = is_file(__DIR__ . '/../assets/img/lambang.png') ? '../assets/img/lambang.png' : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login Admin - PPDB SMK PGRI 2 Ponorogo</title>
  <link rel="stylesheet" href="../assets/vendor/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="../assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="login-body">

<div class="login-split">

  <!-- ============ KOLOM KIRI: FOTO ============ -->
  <aside class="login-foto <?= $fotoStudy ? '' : 'tanpa-foto' ?>"
         <?php if ($fotoStudy): ?>style="background-image: url('<?= e($fotoStudy) ?>')"<?php endif; ?>>
    <div class="login-foto-overlay"></div>

    <!-- Lambang + nama sekolah (pill putih) -->
    <div class="login-brand">
      <span class="login-brand-icon">
        <?php if ($lambang): ?>
          <img src="<?= e($lambang) ?>" alt="Lambang SMK PGRI 2 Ponorogo">
        <?php else: ?>
          <i class="bi bi-mortarboard-fill"></i>
        <?php endif; ?>
      </span>
      <span class="login-brand-teks">SMK PGRI 2 Ponorogo</span>
    </div>

    <!-- Teks besar + indikator titik -->
    <div class="login-foto-teks">
      <h1>Kelola PPDB dengan mudah</h1>
      <p>Pantau pendaftar, statistik, dan buka-tutup pendaftaran dalam satu tempat</p>
      <div class="login-dots" aria-hidden="true">
        <span class="dot dot-aktif"></span>
        <span class="dot"></span>
        <span class="dot"></span>
      </div>
    </div>
  </aside>

  <!-- ============ KOLOM KANAN: FORM ============ -->
  <main class="login-panel">
    <a class="btn-back" href="../index.php">
      <i class="bi bi-arrow-left me-1"></i> Kembali ke Beranda
    </a>

    <div class="login-box">
      <!-- Brand ringkas (hanya tampil di mobile) -->
      <div class="login-brand-mobile">
        <span class="login-brand-icon">
          <?php if ($lambang): ?>
            <img src="<?= e($lambang) ?>" alt="Lambang SMK PGRI 2 Ponorogo">
          <?php else: ?>
            <i class="bi bi-mortarboard-fill"></i>
          <?php endif; ?>
        </span>
        <span>SMK PGRI 2 Ponorogo</span>
      </div>

      <h2 class="login-judul">Selamat Datang, Admin!</h2>
      <p class="login-subjudul">Masuk ke akun admin Anda</p>

      <?php if ($pesanInfo !== ''): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert" id="loginAlert">
          <i class="bi bi-check-circle-fill me-2"></i><?= e($pesanInfo) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      <?php endif; ?>

      <?php if ($pesanError !== ''): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert" id="loginAlert">
          <i class="bi bi-exclamation-octagon-fill me-2"></i><?= e($pesanError) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      <?php endif; ?>

      <!-- EVENT: submit - validasi sisi klien sebelum dikirim -->
      <form id="formLogin" action="proses_login.php" method="post" novalidate>
        <?= csrf_field() ?>

        <div class="mb-3">
          <label for="username" class="form-label">Username</label>
          <div class="input-group input-ikon has-validation">
            <span class="input-group-text"><i class="bi bi-person-fill"></i></span>
            <input type="text" class="form-control" id="username" name="username"
                   placeholder="Masukkan username" autocomplete="username" maxlength="50"
                   value="<?= isset($_SESSION['login_username']) ? e($_SESSION['login_username']) : '' ?>">
            <div class="invalid-feedback" data-error-for="username">Username wajib diisi.</div>
          </div>
        </div>

        <div class="mb-3">
          <label for="password" class="form-label">Password</label>
          <div class="input-group input-ikon has-validation">
            <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
            <input type="password" class="form-control" id="password" name="password"
                   placeholder="Masukkan password" autocomplete="current-password" maxlength="100">
            <!-- EVENT: click - tampilkan/sembunyikan password -->
            <button type="button" class="btn btn-eye" id="btnTogglePassword"
                    aria-label="Tampilkan password" aria-pressed="false">
              <i class="bi bi-eye" id="ikonMata"></i>
            </button>
            <div class="invalid-feedback" data-error-for="password">Password wajib diisi.</div>
          </div>
        </div>

        <div class="form-check mb-4 login-ingat">
          <input class="form-check-input" type="checkbox" id="ingat" name="ingat" value="1">
          <label class="form-check-label" for="ingat">Ingat saya</label>
        </div>

        <button type="submit" class="btn btn-login w-100">
          <span id="loginTeks"><i class="bi bi-box-arrow-in-right me-2"></i>Login</span>
          <span id="loginLoading" class="d-none">
            <span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>Memeriksa...
          </span>
        </button>
      </form>

      <p class="login-catatan text-center text-muted">
        <i class="bi bi-shield-lock-fill me-1"></i>
        Akses khusus panitia PPDB. Percobaan login dibatasi 5 kali.
      </p>
    </div>
  </main>

</div>

<script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/admin.js"></script>
</body>
</html>
