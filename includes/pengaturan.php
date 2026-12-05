<?php
/**
 * includes/pengaturan.php
 * Helper bersama untuk status & kuota pendaftaran.
 * Dipakai sisi publik (proses.php, daftar.php, index.php) dan sisi admin
 * agar logika tidak duplikat.
 */

/**
 * Baca satu baris pengaturan (kunci -> nilai). Mengembalikan $default bila kosong/ gagal.
 */
function pengaturan_nilai($koneksi, $kunci, $default = '')
{
    try {
        $stmt = $koneksi->prepare('SELECT nilai FROM pengaturan WHERE kunci = ? LIMIT 1');
        $stmt->bind_param('s', $kunci);
        $stmt->execute();
        $hasil = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($hasil !== null && $hasil['nilai'] !== '') {
            return $hasil['nilai'];
        }
    } catch (Throwable $e) {
        error_log('Gagal membaca pengaturan [' . $kunci . ']: ' . $e->getMessage());
    }
    return $default;
}

/** Simpan/update satu pengaturan. */
function pengaturan_simpan($koneksi, $kunci, $nilai)
{
    $stmt = $koneksi->prepare(
        'INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)'
    );
    $stmt->bind_param('ss', $kunci, $nilai);
    $stmt->execute();
    $stmt->close();
}

/** Status pendaftaran: 'buka' atau 'tutup'. */
function status_pendaftaran($koneksi)
{
    $nilai = strtolower(pengaturan_nilai($koneksi, 'status_pendaftaran', 'buka'));
    return ($nilai === 'tutup') ? 'tutup' : 'buka';
}

/** Kuota pendaftaran (angka bulat positif). */
function kuota_pendaftaran($koneksi)
{
    $kuota = (int) pengaturan_nilai($koneksi, 'kuota', '120');
    return ($kuota > 0) ? $kuota : 1;
}

/** Total pendaftar tersimpan. */
function total_pendaftar($koneksi)
{
    try {
        $stmt = $koneksi->prepare('SELECT COUNT(*) AS jml FROM pendaftaran');
        $stmt->execute();
        $jml = (int) $stmt->get_result()->fetch_assoc()['jml'];
        $stmt->close();
        return $jml;
    } catch (Throwable $e) {
        error_log('Gagal menghitung pendaftar: ' . $e->getMessage());
        return 0;
    }
}

/**
 * Ringkasan kelayakan pendaftaran.
 * @return array{bisa:bool, alasan:string, pesan:string, status:string,
 *               kuota:int, terpakai:int, sisa:int}
 */
function info_pendaftaran($koneksi)
{
    $status   = status_pendaftaran($koneksi);
    $kuota    = kuota_pendaftaran($koneksi);
    $terpakai = total_pendaftar($koneksi);
    $sisa     = max(0, $kuota - $terpakai);

    if ($status === 'tutup') {
        return [
            'bisa' => false, 'alasan' => 'tutup',
            'pesan' => 'Pendaftaran sedang ditutup',
            'status' => $status, 'kuota' => $kuota, 'terpakai' => $terpakai, 'sisa' => $sisa,
        ];
    }
    if ($terpakai >= $kuota) {
        return [
            'bisa' => false, 'alasan' => 'penuh',
            'pesan' => 'Kuota pendaftaran telah penuh',
            'status' => $status, 'kuota' => $kuota, 'terpakai' => $terpakai, 'sisa' => 0,
        ];
    }
    return [
        'bisa' => true, 'alasan' => '',
        'pesan' => 'Pendaftaran dibuka',
        'status' => $status, 'kuota' => $kuota, 'terpakai' => $terpakai, 'sisa' => $sisa,
    ];
}
