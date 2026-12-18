<?php
// Ambil satu data penyewa stan bazar untuk mengisi form di edit.html.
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
include('assets/env.php');

// WHERE membatasi pencarian pada tabel stan_bazar berdasarkan ID yang diminta.
$q = "SELECT * FROM stan_bazar WHERE id = $id";

// Jalankan SELECT. Jika MySQL gagal menjalankannya, kirim status 500.
$result = $koneksi->query($q);
if (!$result) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// ID bersifat unik, jadi cukup ambil satu baris dengan nama kolom sebagai kunci.
$row = $result->fetch_assoc();

// Kembalikan 404 jika data dengan ID tersebut tidak ditemukan.
if (!$row) {
    http_response_code(404);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data not found'
    ]);
    exit();
}

// Database menyimpan nama file logo.
// Browser memerlukan alamat gambar untuk menampilkan pratinjau.
$row['logo_url'] = '';
if (!empty($row['logo'])) {
    // rawurlencode membuat nama file aman dipakai di URL.
    $row['logo_url'] = $base_url . 'assets/img/' . rawurlencode($row['logo']);
}

// Kirim satu objek agar form edit bisa membaca data penyewa.
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => $row
]);
