<?php
// Ambil satu pengiriman untuk mengisi form di edit.html.
// Header ini memberi tahu jQuery bahwa isi respons berupa JSON dengan teks UTF-8.
header("Content-Type: application/json; charset=UTF-8");

// API ini hanya menerima GET. Metode lain dijawab 405.
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// CEK ID
// Baca id dari ?id= pada URL. FILTER_VALIDATE_INT mengembalikan false jika bukan bilangan bulat.
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
// Tolak ID yang kosong, bukan angka, nol, atau negatif sebelum menjalankan query.
if (!$id || $id < 1) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'ID tidak valid'
    ]);
    exit();
}

// Muat koneksi MySQL ($koneksi) dan alamat backend ($base_url) dari env.php.
include('assets/env.php');

// $id sudah dipastikan bilangan bulat positif, jadi aman dipakai langsung di query.
$result = $koneksi->query("SELECT id, resi, jenis, penerima, berat, alamat, paket FROM pengiriman_paket WHERE id = $id");
if (!$result) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Query bisa berhasil tanpa menemukan baris. Kembalikan 404 jika ID tersebut tidak ada.
$row = $result->fetch_assoc();
if (!$row) {
    http_response_code(404);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data not found'
    ]);
    exit();
}

// Susun URL lengkap gambar agar browser bisa menampilkannya.
$paketUrl = '';
if ($row['paket'] !== null && $row['paket'] !== '') {
    $paketUrl = $base_url . 'assets/img/' . rawurlencode($row['paket']);
}

http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => [
        'id' => (int) $row['id'],
        'resi' => $row['resi'],
        'jenis' => $row['jenis'],
        'penerima' => $row['penerima'],
        'berat' => (int) $row['berat'],
        'alamat' => $row['alamat'],
        'paket' => (string) $row['paket'],
        'paket_url' => $paketUrl
    ]
]);
