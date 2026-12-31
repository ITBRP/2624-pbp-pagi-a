<?php
// Hapus satu paket wisata sesuai ID yang dipilih pada tabel di select.html.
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
        'msg' => 'ID tidak valid'
    ]);
    exit();
}

// Muat koneksi MySQL dan alamat backend dari pengaturan lokal.
include(__DIR__ . '/assets/env.php');

// Cari data paket wisata berdasarkan ID yang diminta.
$stmt = $koneksi->prepare("SELECT panorama FROM paket_wisata WHERE id = ?");
if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

$stmt->bind_param("i", $id);
if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Simpan nama foto sebelum data dihapus dari database.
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

// Hapus satu data paket wisata berdasarkan ID.
$stmt = $koneksi->prepare("DELETE FROM paket_wisata WHERE id = ?");
if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

$stmt->bind_param("i", $id);
if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}
$stmt->close();

// HAPUS FILE FOTO JIKA ADA
// Foto dihapus setelah data berhasil dihapus dari database.
if (!empty($row['panorama'])) {
    $fileLama = __DIR__ . '/assets/img/' . basename($row['panorama']);

    if (is_file($fileLama)) {
        unlink($fileLama);
    }
}

// Kirim respons bahwa data berhasil dihapus.
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Delete data success',
    'data' => [
        'id' => $id
    ]
]);
