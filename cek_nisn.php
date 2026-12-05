<?php
/**
 * cek_nisn.php - Endpoint AJAX pengecekan NISN duplikat.
 * Mengembalikan JSON: { "valid": bool, "terdaftar": bool, "pesan": string }
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config/koneksi.php';

// Hanya menerima GET dengan parameter nisn.
$nisn = isset($_GET['nisn']) ? trim((string) $_GET['nisn']) : '';

if ($nisn === '') {
    echo json_encode([
        'valid'     => false,
        'terdaftar' => false,
        'pesan'     => 'NISN belum diisi.',
    ]);
    exit;
}

// Format: tepat 10 digit angka.
if (!preg_match('/^\d{10}$/', $nisn)) {
    echo json_encode([
        'valid'     => false,
        'terdaftar' => false,
        'pesan'     => 'NISN harus 10 digit angka.',
    ]);
    exit;
}

try {
    $stmt = $koneksi->prepare('SELECT id FROM pendaftaran WHERE nisn = ? LIMIT 1');
    $stmt->bind_param('s', $nisn);
    $stmt->execute();
    $stmt->store_result();
    $terdaftar = $stmt->num_rows > 0;
    $stmt->close();

    echo json_encode([
        'valid'     => true,
        'terdaftar' => $terdaftar,
        'pesan'     => $terdaftar
            ? 'NISN sudah terdaftar.'
            : 'NISN tersedia dan belum terdaftar.',
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'valid'     => false,
        'terdaftar' => false,
        'pesan'     => 'Gagal memeriksa NISN. Coba lagi.',
    ]);
}
