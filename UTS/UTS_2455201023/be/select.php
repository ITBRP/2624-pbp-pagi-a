
<?php

header('Content-Type: application/json');

require_once 'assets/env.php';

// Pastikan menggunakan metode GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Metode request tidak diizinkan.'
    ]);

    exit();
}

// Query mengambil semua data mural
$sql = "SELECT
            id,
            mural_dinding,
            mural_seniman,
            mural_gaya,
            mural_luas,
            mural_konsep,
            mural_rancangan
        FROM usulan_mural
        ORDER BY id DESC";

$result = $koneksi->query($sql);

// Periksa kegagalan query
if (!$result) {
    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Gagal mengambil data mural.',
        'debug' => $koneksi->error
    ]);

    exit();
}

// Menampung seluruh data
$data = [];

while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

// Mengirim hasil dalam format JSON
echo json_encode([
    'status' => 'success',
    'msg' => 'Data mural berhasil ditampilkan.',
    'total' => count($data),
    'data' => $data
]);

$koneksi->close();

?>
