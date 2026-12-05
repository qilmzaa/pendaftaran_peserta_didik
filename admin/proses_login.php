<?php
/**
 * admin/proses_login.php - Memverifikasi login administrator (hanya POST).
 * Alur: CSRF -> pembatasan percobaan -> prepared statement -> password_verify()
 *       -> session_regenerate_id(true) -> redirect Post/Redirect/Get.
 */
require_once __DIR__ . '/includes/auth.php';

// Hanya metode POST yang diterima.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

/** Kembali ke halaman login membawa pesan error (pola PRG). */
function kembali_login($pesan)
{
    $_SESSION['login_error'] = $pesan;
    header('Location: login.php');
    exit;
}

// ============================================================
// 1. Token CSRF wajib valid (hash_equals)
// ============================================================
if (!csrf_valid()) {
    kembali_login('Token keamanan tidak valid. Silakan muat ulang halaman login.');
}

// ============================================================
// 2. Pembatasan percobaan: 5 kali gagal -> kunci 5 menit
// ============================================================
$sisaKunci = login_terkunci();
if ($sisaKunci > 0) {
    kembali_login(
        'Terlalu banyak percobaan login. Coba lagi dalam '
        . (int) ceil($sisaKunci / 60) . ' menit.'
    );
}

// ============================================================
// 3. Baca & bersihkan input
// ============================================================
$username = isset($_POST['username']) && is_string($_POST['username'])
    ? trim($_POST['username']) : '';
$password = isset($_POST['password']) && is_string($_POST['password'])
    ? $_POST['password'] : '';
$ingat    = !empty($_POST['ingat']);

// Simpan username lama agar tidak perlu diketik ulang.
$_SESSION['login_username'] = $username;

if ($username === '' || $password === '') {
    kembali_login('Username dan password wajib diisi.');
}

// ============================================================
// 4. Cek kredensial (prepared statement + password_verify)
// ============================================================
require_once __DIR__ . '/../config/koneksi.php';

try {
    $stmt = $koneksi->prepare(
        'SELECT id, username, password, nama FROM admin WHERE username = ? LIMIT 1'
    );
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $akun = $stmt->get_result()->fetch_assoc();
    $stmt->close();
} catch (Throwable $e) {
    error_log('Login gagal membaca akun: ' . $e->getMessage());
    kembali_login('Terjadi gangguan database. Silakan coba lagi.');
}

// Pesan error generik: TIDAK membocorkan mana yang salah.
$cocok = false;
if ($akun !== null && $akun['password'] !== '') {
    $cocok = password_verify($password, $akun['password']);
}

if (!$cocok) {
    $jmlGagal = login_gagal_dicatat();
    if ($jmlGagal >= 5) {
        kembali_login('Username atau password salah. Login dikunci selama 5 menit.');
    }
    $sisa = 5 - $jmlGagal;
    kembali_login('Username atau password salah. Sisa percobaan: ' . $sisa . '.');
}

// ============================================================
// 5. Login sukses
// ============================================================
login_tandai_berhasil($akun['username'], $akun['nama'] !== '' && $akun['nama'] !== null
    ? $akun['nama'] : $akun['username']);
login_ingat_saya($ingat);
unset($_SESSION['login_username']);

header('Location: index.php');
exit;
