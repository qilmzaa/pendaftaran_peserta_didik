<?php
/**
 * admin/includes/auth.php
 * Sesi aman + helper CSRF + proteksi halaman admin.
 * Halaman admin memanggil wajib_login(); login.php & proses_login.php
 * hanya memakai helper sesi/CSRF-nya.
 */

// --- Sesi dengan cookie aman (httponly + samesite=Lax) ---
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => false,   // http://localhost (tidak HTTPS)
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/** Token CSRF (dibuat sekali per sesi). */
function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Hidden input CSRF untuk dicantumkan di setiap form POST. */
function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

/** Validasi token CSRF memakai hash_equals(). */
function csrf_valid()
{
    $token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    return is_string($token) && $token !== '' && hash_equals(csrf_token(), $token);
}

/** Wajib login: redirect ke halaman login bila sesi belum autentik. */
function wajib_login()
{
    if (empty($_SESSION['admin_login'])) {
        header('Location: login.php');
        exit;
    }
}

/** Batasi percobaan login: 5 kali gagal -> kunci 5 menit. */
function login_terkunci()
{
    if (!empty($_SESSION['kunci_login_sampai'])) {
        if (time() < (int) $_SESSION['kunci_login_sampai']) {
            return (int) $_SESSION['kunci_login_sampai'] - time();
        }
        // Kuncinya sudah lewat - reset hitungan.
        unset($_SESSION['kunci_login_sampai'], $_SESSION['gagal_login']);
    }
    return 0;
}

/** Catat satu kegagalan login; mengunci bila mencapai 5 kali. */
function login_gagal_dicatat()
{
    $_SESSION['gagal_login'] = isset($_SESSION['gagal_login']) ? ((int) $_SESSION['gagal_login'] + 1) : 1;
    if ($_SESSION['gagal_login'] >= 5) {
        $_SESSION['kunci_login_sampai'] = time() + 300;   // kunci 5 menit
    }
    return $_SESSION['gagal_login'];
}

/** Bersihkan hitungan kegagalan (setelah login sukses). */
function login_berhasil_reset()
{
    unset($_SESSION['gagal_login'], $_SESSION['kunci_login_sampai']);
}

/** Tandai login sukses + regenerasi ID sesi (mencegah sesi fixation). */
function login_tandai_berhasil($username, $nama)
{
    session_regenerate_id(true);
    $_SESSION['admin_login']  = true;
    $_SESSION['admin_username'] = $username;
    $_SESSION['admin_nama'] = $nama;
    login_berhasil_reset();
}

/** "Ingat saya": perpanjang masa aktif cookie sesi menjadi 7 hari. */
function login_ingat_saya($aktif)
{
    if ($aktif) {
        setcookie(session_name(), session_id(), [
            'expires'  => time() + 7 * 24 * 60 * 60,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}

/** Logout: hapus data sesi + cookie, lalu hancurkan sesi. */
function logout_sekarang()
{
    $namaSesi = session_name();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie($namaSesi, '', [
            'expires'  => time() - 42000,
            'path'     => $p['path'],
            'domain'   => $p['domain'],
            'secure'   => $p['secure'],
            'httponly' => $p['httponly'],
            'samesite' => isset($p['samesite']) ? $p['samesite'] : 'Lax',
        ]);
    }
    session_destroy();
}

/** Escape aman untuk output. */
function e($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}
