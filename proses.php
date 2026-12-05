<?php
/**
 * proses.php - Memproses formulir pendaftaran (hanya POST).
 * Alur: validasi server -> cek duplikat NISN -> INSERT prepared statement
 *       -> redirect Post/Redirect/Get ke hasil.php?id=...
 */
session_start();
require_once __DIR__ . '/config/koneksi.php';

// Hanya metode POST yang diterima.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: daftar.php');
    exit;
}

/** Kembali ke formulir membawa data lama + pesan error (pola PRG). */
function kembali_ke_formulir(array $dataLama, array $fieldErrors, $pesanGlobal)
{
    $_SESSION['data_lama']    = $dataLama;
    $_SESSION['field_errors'] = $fieldErrors;
    $_SESSION['error_global'] = $pesanGlobal;
    header('Location: daftar.php');
    exit;
}

// ============================================================
// 0. Cek status & kuota pendaftaran SEBELUM validasi/INSERT.
//    (logika bersama: includes/pengaturan.php)
// ============================================================
require_once __DIR__ . '/includes/pengaturan.php';

$infoPendaftaran = info_pendaftaran($koneksi);
if (!$infoPendaftaran['bisa']) {
    // Pendaftaran ditutup atau kuota penuh -> tolak di server.
    kembali_ke_formulir([], [], $infoPendaftaran['pesan']);
}

// ============================================================
// 1. Baca & bersihkan input (trim semua nilai string)
// ============================================================
$ambil = function ($key) {
    $v = isset($_POST[$key]) ? $_POST[$key] : '';
    if (is_string($v)) {
        $v = trim($v);
    }
    return $v;
};

$data = [
    'nama_lengkap'  => $ambil('nama_lengkap'),
    'nisn'          => $ambil('nisn'),
    'tempat_lahir'  => $ambil('tempat_lahir'),
    'tanggal_lahir' => $ambil('tanggal_lahir'),
    'jenis_kelamin' => $ambil('jenis_kelamin'),
    'alamat'        => $ambil('alamat'),
    'asal_sekolah'  => $ambil('asal_sekolah'),
    'no_hp'         => $ambil('no_hp'),
    'jurusan'       => $ambil('jurusan'),
];

// ============================================================
// 2. Validasi server (aturan yang sama dengan sisi klien)
// ============================================================
$errors = [];

// --- Nama lengkap ---
if ($data['nama_lengkap'] === '') {
    $errors['nama_lengkap'] = 'Nama lengkap wajib diisi.';
} elseif (strlen($data['nama_lengkap']) > 100) {
    $errors['nama_lengkap'] = 'Nama lengkap maksimal 100 karakter.';
} elseif (!preg_match('/^[A-Za-zÀ-ÿ\s.\'-]+$/', $data['nama_lengkap'])) {
    $errors['nama_lengkap'] = 'Nama lengkap hanya boleh berisi huruf, spasi, titik, dan tanda hubung.';
}

// --- NISN: tepat 10 digit angka, disimpan sebagai teks ---
if ($data['nisn'] === '') {
    $errors['nisn'] = 'NISN wajib diisi.';
} elseif (!preg_match('/^\d{10}$/', $data['nisn'])) {
    $errors['nisn'] = 'NISN harus berupa tepat 10 digit angka.';
}

// --- Tempat lahir ---
if ($data['tempat_lahir'] === '') {
    $errors['tempat_lahir'] = 'Tempat lahir wajib diisi.';
} elseif (strlen($data['tempat_lahir']) > 50) {
    $errors['tempat_lahir'] = 'Tempat lahir maksimal 50 karakter.';
}

// --- Tanggal lahir: wajib, format valid, tidak boleh masa depan ---
$batasTanggal = date('Y-m-d');
if ($data['tanggal_lahir'] === '') {
    $errors['tanggal_lahir'] = 'Tanggal lahir wajib diisi.';
} elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['tanggal_lahir'])
          || !strtotime($data['tanggal_lahir'])) {
    $errors['tanggal_lahir'] = 'Format tanggal lahir tidak valid.';
} elseif ($data['tanggal_lahir'] > $batasTanggal) {
    $errors['tanggal_lahir'] = 'Tanggal lahir tidak boleh di masa depan.';
}

// --- Jenis kelamin: whitelist ---
if (!in_array($data['jenis_kelamin'], ['Laki-laki', 'Perempuan'], true)) {
    $errors['jenis_kelamin'] = 'Silakan pilih jenis kelamin.';
}

// --- Alamat ---
if ($data['alamat'] === '') {
    $errors['alamat'] = 'Alamat wajib diisi.';
} elseif (strlen($data['alamat']) > 2000) {
    $errors['alamat'] = 'Alamat terlalu panjang.';
}

// --- Asal sekolah ---
if ($data['asal_sekolah'] === '') {
    $errors['asal_sekolah'] = 'Asal sekolah wajib diisi.';
} elseif (strlen($data['asal_sekolah']) > 100) {
    $errors['asal_sekolah'] = 'Asal sekolah maksimal 100 karakter.';
}

// --- Nomor HP: hanya angka, diawali +62 atau 0, panjang 10-15 digit ---
if ($data['no_hp'] === '') {
    $errors['no_hp'] = 'Nomor HP wajib diisi.';
} elseif (!preg_match('/^(?:\+62|0)\d{8,12}$/', $data['no_hp'])
          || strlen($data['no_hp']) < 10 || strlen($data['no_hp']) > 15) {
    $errors['no_hp'] = 'Nomor HP tidak valid. Gunakan angka saja, diawali +62 atau 0, panjang 10-15 digit.';
}

// --- Jurusan: whitelist ---
if (!in_array($data['jurusan'], ['RPL', 'TKJ'], true)) {
    $errors['jurusan'] = 'Silakan pilih jurusan RPL atau TKJ.';
}

// --- Pernyataan persetujuan (wajib di sisi klien; opsional agar tetap
//     kompatibel bila formulir dikirim tanpa checkbox consent) ---
// Tidak menjadi syarat penyimpanan data.

if (!empty($errors)) {
    $pesan = 'Formulir belum valid. Silakan periksa kembali ' . count($errors) . ' isian yang ditandai merah.';
    if (isset($errors['nisn']) || isset($errors['no_hp'])) {
        $pesan = 'Formulir belum valid. Silakan periksa kembali isian yang ditandai merah.';
    }
    kembali_ke_formulir($data, $errors, $pesan);
}

// ============================================================
// 3. Cek duplikat NISN di server SEBELUM insert
// ============================================================
$cekStmt = $koneksi->prepare('SELECT id FROM pendaftaran WHERE nisn = ? LIMIT 1');
$cekStmt->bind_param('s', $data['nisn']);
$cekStmt->execute();
$cekStmt->store_result();

if ($cekStmt->num_rows > 0) {
    $cekStmt->close();
    kembali_ke_formulir(
        $data,
        ['nisn' => 'NISN sudah terdaftar. Silakan gunakan NISN lain.'],
        'NISN sudah terdaftar. Pendaftaran dengan NISN tersebut tidak dapat diproses.'
    );
}
$cekStmt->close();

// ============================================================
// 4. INSERT dengan prepared statement
// ============================================================
$sql = 'INSERT INTO pendaftaran
            (nama_lengkap, nisn, tempat_lahir, tanggal_lahir, jenis_kelamin,
             alamat, asal_sekolah, no_hp, jurusan)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)';

try {
    $stmt = $koneksi->prepare($sql);
    $stmt->bind_param(
        'sssssssss',
        $data['nama_lengkap'],
        $data['nisn'],
        $data['tempat_lahir'],
        $data['tanggal_lahir'],
        $data['jenis_kelamin'],
        $data['alamat'],
        $data['asal_sekolah'],
        $data['no_hp'],
        $data['jurusan']
    );
    $stmt->execute();
    $idBaru = $stmt->insert_id;
    $stmt->close();

    // Bersihkan sesi pendaftaran (jika ada sisa).
    unset($_SESSION['data_lama'], $_SESSION['field_errors'], $_SESSION['error_global']);

    // Post/Redirect/Get: cegah duplikasi data saat refresh.
    header('Location: hasil.php?id=' . $idBaru);
    exit;
} catch (mysqli_sql_exception $e) {
    // Tangani error MySQL duplicate entry (1062) sebagai cadangan.
    if ((int) $e->getCode() === 1062 || strpos($e->getMessage(), 'Duplicate entry') !== false) {
        kembali_ke_formulir(
            $data,
            ['nisn' => 'NISN sudah terdaftar. Silakan gunakan NISN lain.'],
            'NISN sudah terdaftar. Pendaftaran dengan NISN tersebut tidak dapat diproses.'
        );
    }

    // Kegagalan database lainnya.
    error_log('PPDB INSERT gagal: ' . $e->getMessage());
    kembali_ke_formulir(
        $data,
        [],
        'Maaf, data gagal disimpan karena gangguan database. Silakan coba lagi.'
    );
}
