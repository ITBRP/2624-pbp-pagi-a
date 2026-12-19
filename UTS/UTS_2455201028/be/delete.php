<?php
// Hapus satu pengiriman beserta file gambarnya sesuai ID yang dipilih di select.html.
// Header ini memberi tahu jQuery bahwa isi respons berupa JSON dengan teks UTF-8.
header("Content-Type: application/json; charset=UTF-8");

// API ini hanya menerima DELETE. Metode lain dijawab 405.
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// CEK ID: harus bilangan bulat positif.
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'ID tidak valid'
    ]);
    exit();
}

// Muat koneksi MySQL ($koneksi) dari env.php.
include('assets/env.php');

// Cari data dulu untuk memastikan ID ada dan untuk mengetahui nama file gambarnya.
$result = $koneksi->query("SELECT id, paket FROM pengiriman_paket WHERE id = $id");
if (!$result) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

$row = $result->fetch_assoc();
if (!$row) {
    http_response_code(404);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data not found'
    ]);
    exit();
}

// WHERE id membatasi penghapusan ke satu baris. Jika DELETE gagal, hentikan agar file gambar tetap ada.
$result = $koneksi->query("DELETE FROM pengiriman_paket WHERE id = $id");
if (!$result) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Setelah baris terhapus, hapus juga file gambarnya jika ada.
// basename mengambil nama file saja agar tidak bisa keluar dari folder assets/img.
if ($row['paket'] !== null && $row['paket'] !== '') {
    $fileLama = __DIR__ . '/assets/img/' . basename($row['paket']);
    if (is_file($fileLama)) {
        unlink($fileLama);
    }
}

http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Delete data success',
    'data' => [
        'id' => $id
    ]
]);
