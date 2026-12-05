<?php
/**
 * config/koneksi.php
 * Koneksi ke MySQL (MySQLi, prepared statement dipakai di seluruh aplikasi).
 * Konfigurasi standar XAMPP: host localhost, user root, password kosong.
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'db_ppdb');

// Aktifkan tampilan pesan error agar mudah didebug (aman untuk tugas lokal).
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$koneksi = null;

try {
    $koneksi = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    // Wajib: charset utf8mb4 agar data Bahasa Indonesia (dan emoji) aman.
    $koneksi->set_charset('utf8mb4');

    // Pastikan koneksi benar-benar hidup.
    if ($koneksi->connect_errno) {
        throw new Exception($koneksi->connect_error);
    }
} catch (Throwable $e) {
    // Pesan error yang ramah untuk pengguna.
    $pesanKoneksi = '<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Koneksi Gagal - PPDB SMK PGRI 2 Ponorogo</title>
  <style>
    body{font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:#eef2ff;
         display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:16px;}
    .box{background:#fff;border-radius:16px;box-shadow:0 18px 40px rgba(30,41,59,.15);
         max-width:560px;padding:32px;border-top:6px solid #4f46e5;}
    h1{color:#4f46e5;font-size:22px;margin:0 0 12px;}
    p{color:#334155;line-height:1.6;font-size:15px;}
    code{background:#f1f5f9;padding:2px 6px;border-radius:6px;color:#0f172a;}
    ul{color:#475569;line-height:1.8;padding-left:20px;font-size:14px;}
  </style>
</head>
<body>
  <div class="box">
    <h1><i class="bi bi-exclamation-triangle-fill"></i> Koneksi Database Gagal</h1>
    <p>Aplikasi PPDB tidak dapat terhubung ke MySQL.</p>
    <p><strong>Detail:</strong> <code>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</code></p>
    <p>Pastikan:</p>
    <ul>
      <li>Apache dan <strong>MySQL</strong> sudah dijalankan dari <strong>XAMPP Control Panel</strong>.</li>
      <li>Database <code>db_ppdb</code> sudah diimport dari <code>database/db_ppdb.sql</code> lewat phpMyAdmin.</li>
      <li>Konfigurasi di <code>config/koneksi.php</code> (host, user, password) sesuai dengan XAMPP Anda.</li>
    </ul>
  </div>
</body>
</html>';
    header('HTTP/1.1 503 Service Unavailable');
    header('Content-Type: text/html; charset=utf-8');
    echo $pesanKoneksi;
    exit;
}
