<?php
// Hapus satu data penyewa stan sesuai ID yang dipilih pada tabel di select.html.
// Header ini memberi tahu jQuery bahwa isi respons berupa JSON dengan teks UTF-8.
header("Content-Type: application/json; charset=UTF-8");

// API ini menerima DELETE untuk menghapus data.
// Jika metode lain dipakai, kirim status 405.
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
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
        'msg' => 'ID harus berupa bilangan bulat positif'
    ]);
    exit();
}

// Muat koneksi MySQL dan alamat backend dari pengaturan lokal.
include('assets/env.php');

// WHERE membatasi pencarian di tabel stan_bazar ke baris dengan ID yang diminta.
$q = "SELECT * FROM stan_bazar WHERE id = $id";

// Jalankan SELECT.
$result = $koneksi->query($q);
if (!$result) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Simpan nama logo sebelum barisnya dihapus dari database.
$row = $result->fetch_assoc();

// Kembalikan 404 jika ID tersebut tidak ditemukan.
if (!$row) {
    http_response_code(404);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data not found'
    ]);
    exit();
}

// Hapus satu baris berdasarkan ID.
$sql = "DELETE FROM stan_bazar WHERE id = $id";
$result = mysqli_query($koneksi, $sql);

if (!$result) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// HAPUS FILE JIKA ADA
// Cari file logo di folder assets/img pada server.
$fileLama = __DIR__ . '/assets/img/' . basename($row['logo'] ?? '');

// Hapus logo hanya jika file benar-benar ada.
if (is_file($fileLama)) {
    unlink($fileLama);
}

// Kirim respons setelah data berhasil dihapus.
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Delete data success',
    'data' => ['id' => $id]
]);
