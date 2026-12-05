<?php
/**
 * admin/includes/admin_header.php
 * Bagian atas setiap halaman admin: proteksi login + sidebar + topbar.
 * Variabel opsional:
 *   $judul_halaman -> judul tab & judul topbar (string)
 *   $halaman_aktif -> 'dashboard' | 'data'
 */
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../includes/pengaturan.php';

wajib_login();

if (!isset($judul_halaman)) {
    $judul_halaman = 'Dashboard - Admin PPDB SMK PGRI 2 Ponorogo';
}
if (!isset($halaman_aktif)) {
    $halaman_aktif = '';
}
$aktif_dashboard = ($halaman_aktif === 'dashboard') ? 'active' : '';
$aktif_data      = ($halaman_aktif === 'data')      ? 'active' : '';

$adminNama    = isset($_SESSION['admin_nama']) ? $_SESSION['admin_nama'] : 'Admin';
$adminUser    = isset($_SESSION['admin_username']) ? $_SESSION['admin_username'] : 'admin';
$statusSekarang = status_pendaftaran($koneksi);

// Pesan flash (hasil aksi: ubah kuota, toggle status, hapus data, dll.)
$flash = null;
if (!empty($_SESSION['flash_admin']) && is_array($_SESSION['flash_admin'])) {
    $flash = $_SESSION['flash_admin'];
    unset($_SESSION['flash_admin']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($judul_halaman, ENT_QUOTES, 'UTF-8') ?></title>

  <!-- Bootstrap 5 (lokal) -->
  <link rel="stylesheet" href="../assets/vendor/bootstrap/css/bootstrap.min.css">
  <!-- Bootstrap Icons (lokal) -->
  <link rel="stylesheet" href="../assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
  <!-- Style panel admin -->
  <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">

<div class="admin-wrap">

  <!-- ================= SIDEBAR ================= -->
  <aside class="admin-sidebar" id="adminSidebar" aria-label="Menu admin">
    <div class="sidebar-brand">
      <span class="sidebar-brand-icon"><i class="bi bi-mortarboard-fill"></i></span>
      <span class="sidebar-brand-text">
        <strong>SMK PGRI 2 Ponorogo</strong>
        <small>Panel PPDB</small>
      </span>
    </div>

    <nav class="sidebar-nav">
      <span class="sidebar-label">Menu Utama</span>
      <a class="sidebar-link <?= $aktif_dashboard ?>" href="index.php">
        <i class="bi bi-speedometer2"></i><span>Dashboard</span>
      </a>
      <a class="sidebar-link <?= $aktif_data ?>" href="data.php">
        <i class="bi bi-people-fill"></i><span>Data Pendaftar</span>
      </a>
      <a class="sidebar-link" href="../index.php" target="_blank" rel="noopener">
        <i class="bi bi-globe2"></i><span>Lihat Situs</span>
      </a>

      <span class="sidebar-label mt-3">Akun</span>
      <a class="sidebar-link sidebar-link-logout" href="logout.php">
        <i class="bi bi-box-arrow-left"></i><span>Logout</span>
      </a>
    </nav>

    <div class="sidebar-foot">
      <span class="sidebar-status <?= $statusSekarang === 'buka' ? 'status-buka' : 'status-tutup' ?>">
        <i class="bi bi-circle-fill"></i>
        Pendaftaran <?= $statusSekarang === 'buka' ? 'Dibuka' : 'Ditutup' ?>
      </span>
      <small>&copy; <?= date('Y') ?> SMK PGRI 2 Ponorogo</small>
    </div>
  </aside>
  <div class="sidebar-overlay" id="sidebarOverlay" hidden></div>

  <!-- ================= KONTEN ================= -->
  <div class="admin-content">

    <!-- Topbar: judul halaman + nama admin -->
    <header class="admin-topbar">
      <button class="btn btn-sidebar-toggle" type="button" id="btnSidebar"
              aria-label="Buka menu" aria-controls="adminSidebar" aria-expanded="false">
        <i class="bi bi-list"></i>
      </button>
      <h1 class="topbar-judul"><?= htmlspecialchars($judul_halaman, ENT_QUOTES, 'UTF-8') ?></h1>
      <div class="topbar-user">
        <span class="topbar-status <?= $statusSekarang === 'buka' ? 'status-buka' : 'status-tutup' ?>">
          <i class="bi bi-circle-fill"></i>
          <?= $statusSekarang === 'buka' ? 'Pendaftaran Dibuka' : 'Pendaftaran Ditutup' ?>
        </span>
        <span class="topbar-avatar"><i class="bi bi-person-fill"></i></span>
        <span class="topbar-nama">
          <strong><?= htmlspecialchars($adminNama, ENT_QUOTES, 'UTF-8') ?></strong>
          <small>@<?= htmlspecialchars($adminUser, ENT_QUOTES, 'UTF-8') ?></small>
        </span>
        <a class="btn btn-logout-kecil" href="logout.php" title="Logout">
          <i class="bi bi-box-arrow-right"></i><span>Logout</span>
        </a>
      </div>
    </header>

    <main class="admin-main">

      <!-- Pesan flash dari aksi sebelumnya -->
      <?php if ($flash !== null): ?>
        <div class="alert alert-<?= e($flash['tipe']) ?> alert-dismissible fade show" role="alert" id="flashAdmin">
          <i class="bi bi-<?= e($flash['ikon']) ?> me-2"></i><?= e($flash['pesan']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      <?php endif; ?>
