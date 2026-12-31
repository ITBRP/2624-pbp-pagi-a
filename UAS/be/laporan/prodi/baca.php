<?php
// PA-020 · Anggota per prodi. Pertahankan include untuk sesi dan koneksi MySQL.
require_once __DIR__ . '/../../assets/cek-sesi.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['status'=>'error','msg'=>'Metode tidak didukung.']);
    exit();
}
// Tabel anggota. Parameter tidak ada.
// Ganti respons 501 di bawah dengan pekerjaan pada Issue. Lihat be/contoh/baca.php.
$stmt = $koneksi->prepare(
    'SELECT program_studi,
            CAST(SUM(aktif = 1) AS UNSIGNED) AS aktif,
            COUNT(*) AS total
     FROM anggota
     GROUP BY program_studi
     ORDER BY program_studi'
);
if (!$stmt || !$stmt->execute()) {
    http_response_code(500);
    echo json_encode(['status'=>'error','msg'=>'Gagal membaca data anggota.']);
    exit();
}
$data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg'    => $data ? 'Data ditemukan.' : 'Belum ada data anggota.',
    'data'   => $data
]);