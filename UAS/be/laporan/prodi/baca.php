<?php
// PA-020 · Anggota per prodi. Wajib Bearer token.
require_once __DIR__ . '/../../assets/cek-token.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    galatApi(405, 'Gunakan GET.');
}
// Tanpa JOIN, sehingga setiap anggota dihitung satu kali.
$stmt = $koneksi->prepare(
    'SELECT program_studi,
            CAST(SUM(aktif = 1) AS UNSIGNED) AS aktif,
            COUNT(*) AS total
     FROM anggota
     GROUP BY program_studi
     ORDER BY program_studi'
);
if (!$stmt || !$stmt->execute()) {
    galatApi(500, 'Gagal membaca data anggota.');
}
$data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
echo json_encode([
    'status' => 'success',
    'msg'    => $data ? 'Data ditemukan.' : 'Belum ada data anggota.',
    'data'   => $data
]);