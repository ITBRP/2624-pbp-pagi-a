
<?php

header("Content-Type: application/json; charset=UTF-8");

// 1. Pemeriksaan method
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);

    exit();
}

// 2. Validasi ID
if (
    !isset($_GET['id']) ||
    !is_string($_GET['id']) ||
    !preg_match('/^[1-9][0-9]*$/D', $_GET['id']) ||
    filter_var($_GET['id'], FILTER_VALIDATE_INT) === false
) {
    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'msg' => 'ID tidak valid'
    ]);

    exit();
}

$id = (int) $_GET['id'];

// 3. Koneksi database
require_once __DIR__ . '/assets/env.php';

// 4. Ambil data berdasarkan ID
$sql = "SELECT id, benda, jumlah, lokasi, ciri, status, bukti
        FROM laporan_temuan
        WHERE id = ?";

$stmt = mysqli_prepare($koneksi, $sql);

if (!$stmt) {
    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);

    exit();
}

// 5. Jalankan query
mysqli_stmt_bind_param($stmt, "i", $id);

if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);

    exit();
}

// 6. Ambil hasil query
$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);

// 7. Periksa apakah data ditemukan
if (!$row) {
    mysqli_stmt_close($stmt);

    http_response_code(404);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Data not found'
    ]);

    exit();
}

// 8. Bentuk URL gambar
$buktiUrl = '';

if (!empty($row['bukti'])) {
    $buktiUrl = $base_url . 'assets/img/' .
                rawurlencode($row['bukti']);
}

// 9. Susun objek data
$data = [
    'id' => (int)$row['id'],
    'benda' => $row['benda'],
    'jumlah' => (int)$row['jumlah'],
    'lokasi' => $row['lokasi'],
    'ciri' => $row['ciri'],
    'status' => $row['status'],
    'bukti' => $row['bukti'] ?? '',
    'bukti_url' => $buktiUrl
];

// 10. Kirim respons sukses
mysqli_stmt_close($stmt);

http_response_code(200);

echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => $data
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

