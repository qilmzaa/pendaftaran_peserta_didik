<?php
/**
 * admin/toggle.php - Membuka/menutup pendaftaran (hanya POST + CSRF).
 * Mengubah tabel pengaturan.status_pendaftaran lalu kembali ke dashboard.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/pengaturan.php';

wajib_login();

// Hanya metode POST yang diterima.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

function flash_dashboard($tipe, $ikon, $pesan)
{
    $_SESSION['flash_admin'] = ['tipe' => $tipe, 'ikon' => $ikon, 'pesan' => $pesan];
    header('Location: index.php');
    exit;
}

// Token CSRF wajib valid.
if (!csrf_valid()) {
    flash_dashboard('danger', 'shield-x-fill', 'Token keamanan tidak valid. Silakan coba lagi.');
}

$statusBaru = isset($_POST['status_baru']) && is_string($_POST['status_baru'])
    ? strtolower(trim($_POST['status_baru'])) : '';

if (!in_array($statusBaru, ['buka', 'tutup'], true)) {
    flash_dashboard('danger', 'exclamation-triangle-fill', 'Status pendaftaran tidak dikenali.');
}

pengaturan_simpan($koneksi, 'status_pendaftaran', $statusBaru);

if ($statusBaru === 'buka') {
    flash_dashboard('success', 'check-circle-fill', 'Pendaftaran dibuka kembali. Formulir sudah dapat diisi.');
}
flash_dashboard('success', 'check-circle-fill', 'Pendaftaran ditutup. Formulir dan POST ke proses.php akan ditolak.');
