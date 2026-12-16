<?php
// Ambil satu paket wisata untuk mengisi form di edit.html.
// Header ini memberi tahu jQuery bahwa isi respons berupa JSON dengan teks UTF-8.
header("Content-Type: application/json; charset=UTF-8");

// API ini menerima GET untuk membaca satu data.
// Jika metode lain dipakai, kirim status 405.
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// CEK ID
// Baca id dari bagian ?id= pada URL dan periksa apakah nilainya bilangan bulat.
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// Tolak ID yang hilang, salah format, nol, atau negatif.
if (!$id || $id < 1) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'ID tidak valid'
    ]);
    exit();
}

// Muat koneksi MySQL dan alamat backend dari pengaturan lokal.
include(__DIR__ . '/assets/env.php');

// Cari satu paket wisata berdasarkan ID yang diminta.
$stmt = $koneksi->prepare("SELECT * FROM paket_wisata WHERE id = ?");

if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

$stmt->bind_param("i", $id);

// Jalankan query untuk mengambil data paket wisata.
if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// ID bersifat unik, jadi cukup ambil satu baris dengan nama kolom sebagai kunci.
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

// Jika ID tidak ditemukan, kembalikan status 404.
if (!$row) {
    http_response_code(404);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data not found'
    ]);
    exit();
}

// Database menyimpan nama file. Browser memerlukan alamat gambar untuk menampilkan pratinjau.
$row['panorama_url'] = '';

if (!empty($row['panorama'])) {
    // rawurlencode membuat nama file aman dipakai di URL.
    $row['panorama_url'] = $base_url . 'assets/img/' . rawurlencode($row['panorama']);
}

// Pastikan kapasitas dikirim sebagai bilangan bulat.
$row['kapasitas'] = (int)$row['kapasitas'];

// Kirim satu objek agar form edit bisa langsung membaca res.data.paket.
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => $row
], JSON_UNESCAPED_UNICODE);
