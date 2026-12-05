<?php
/**
 * includes/header.php
 * Bagian atas setiap halaman: navbar + kontainer pembuka.
 * Variabel opsional:
 *   $judul_halaman -> judul tab (string)
 *   $halaman_aktif -> 'beranda' | 'daftar' | 'hasil'
 */
if (!isset($judul_halaman)) {
    $judul_halaman = 'PPDB SMK PGRI 2 Ponorogo';
}
if (!isset($halaman_aktif)) {
    $halaman_aktif = '';
}
$aktif_beranda = ($halaman_aktif === 'beranda') ? 'active' : '';
$aktif_daftar  = ($halaman_aktif === 'daftar')  ? 'active' : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($judul_halaman, ENT_QUOTES, 'UTF-8') ?></title>

  <!-- Bootstrap 5 (lokal) -->
  <link rel="stylesheet" href="assets/vendor/bootstrap/css/bootstrap.min.css">
  <!-- Bootstrap Icons (lokal) -->
  <link rel="stylesheet" href="assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
  <!-- Style aplikasi (override Bootstrap) -->
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- ================= NAVBAR ================= -->
<nav class="navbar navbar-expand-lg navbar-scroll sticky-top">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
      <span class="brand-icon"><i class="bi bi-mortarboard-fill"></i></span>
      <span class="brand-text">
        <strong>SMK PGRI 2 Ponorogo</strong>
        <small>PPDB Tahun Ajaran 2026/2027</small>
      </span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navUtama"
            aria-controls="navUtama" aria-expanded="false" aria-label="Buka menu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navUtama">
      <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
        <li class="nav-item">
          <a class="nav-link <?= $aktif_beranda ?>" href="index.php">
            <i class="bi bi-house-door-fill me-1 d-none d-sm-inline"></i>Beranda
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="index.php#informasi">
            <i class="bi bi-calendar-event me-1 d-none d-sm-inline"></i>Informasi
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="index.php#jurusan">
            <i class="bi bi-diagram-3-fill me-1 d-none d-sm-inline"></i>Jurusan
          </a>
        </li>
        <li class="nav-item ms-lg-2">
          <a class="btn btn-nav-cta <?= $aktif_daftar ? 'active' : '' ?>" href="daftar.php">
            <i class="bi bi-pencil-square me-1"></i>Daftar
          </a>
        </li>
      </ul>
    </div>
  </div>
</nav>
