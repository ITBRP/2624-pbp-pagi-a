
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

// 2. Koneksi database
require_once __DIR__ . '/assets/env.php';

// 3. Ambil seluruh data
$sql = "SELECT id, benda, jumlah, lokasi, ciri, status, bukti
        FROM laporan_temuan
        ORDER BY id DESC";

$result = mysqli_query($koneksi, $sql);

// 4. Periksa query
if (!$result) {
    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);

    exit();
}

// 5. Tampung data
$data = [];

while ($row = mysqli_fetch_assoc($result)) {

    // Buat URL gambar
    $buktiUrl = '';

    if (!empty($row['bukti'])) {
        $buktiUrl = $base_url . 'assets/img/' .
                    rawurlencode($row['bukti']);
    }

    $data[] = [
        'id' => (int)$row['id'],
        'benda' => $row['benda'],
        'jumlah' => (int)$row['jumlah'],
        'lokasi' => $row['lokasi'],
        'ciri' => $row['ciri'],
        'status' => $row['status'],
        'bukti' => $row['bukti'],
        'bukti_url' => $buktiUrl
    ];
}

// 6. Kirim respons
http_response_code(200);

echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => $data
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

mysqli_free_result($result);
