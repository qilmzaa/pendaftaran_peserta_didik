<?php
/**
 * admin/logout.php - Menghancurkan sesi admin dengan benar
 * (data sesi + cookie sesi dihapus), lalu kembali ke halaman login.
 */
require_once __DIR__ . '/includes/auth.php';

logout_sekarang();

// Sesi baru hanya untuk membawa pesan sukses logout.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Location: login.php?alert=keluar');
exit;
