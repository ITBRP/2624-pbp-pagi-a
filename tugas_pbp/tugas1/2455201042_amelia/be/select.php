<?php
header("Content-Type: application/json; charset=UTF-8");

// CEK METHOD HARUS GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit;
}

// KONEKSI DATABASE
$koneksi = new mysqli('127.0.0.1', 'root', 'root', 'kampus_26_pagia', '952');

// CEK KONEKSI ERROR
if ($koneksi->connect_error) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit;
}

// QUERY AMBIL SEMUA DATA
$q = "SELECT * FROM buku ORDER BY id DESC";
$result = $koneksi->query($q);
$data = [];

while ($row = $result->fetch_assoc()) {
    // Jika ada cover, bentuk URL
    if (!empty($row['cover'])) {
        $row['cover_url'] = "https://php.test/kampus/belajargit-pagi-a/pbp/be/img/" . $row['cover'];
    }
    $data[] = $row;
}

// JIKA DATA KOSONG
if (count($data) == 0) {
    http_response_code(200);
    echo json_encode([
        'status' => 'success',
        'msg' => 'Tidak ada data',
        'data' => []
    ]);
    exit;
}

// BERHASIL AMBIL DATA
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => $data
]);