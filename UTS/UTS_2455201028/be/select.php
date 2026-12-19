<?php
// Kirim daftar pengiriman paket ke tabel di select.html, mulai dari ID terbesar.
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

// Muat koneksi MySQL ($koneksi) dan alamat backend ($base_url) dari env.php.
include('assets/env.php');

// ORDER BY id DESC menempatkan data terbaru (ID terbesar) di baris pertama.
$result = $koneksi->query("SELECT id, resi, jenis, penerima, berat, alamat, paket FROM pengiriman_paket ORDER BY id DESC");
if (!$result) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Susun setiap baris menjadi objek sesuai spesifikasi. id dan berat dikirim sebagai angka.
$data = [];
while ($row = $result->fetch_assoc()) {
    // paket_url berisi URL lengkap gambar. Jika tidak ada gambar, paket dan paket_url berupa string kosong.
    $paketUrl = '';
    if ($row['paket'] !== null && $row['paket'] !== '') {
        $paketUrl = $base_url . 'assets/img/' . rawurlencode($row['paket']);
    }
    $data[] = [
        'id' => (int) $row['id'],
        'resi' => $row['resi'],
        'jenis' => $row['jenis'],
        'penerima' => $row['penerima'],
        'berat' => (int) $row['berat'],
        'alamat' => $row['alamat'],
        'paket' => (string) $row['paket'],
        'paket_url' => $paketUrl
    ];
}

// Daftar kosong tetap dikirim sebagai array kosong agar frontend bisa memeriksa panjangnya.
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => $data
]);
