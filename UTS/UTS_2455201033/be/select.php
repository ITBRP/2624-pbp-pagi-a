<?php
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

include('assets/env.php');

$q = "SELECT id, minuman, resep, takaran, metode, langkah, hasil FROM resep_kopi ORDER BY id DESC";
$result = $koneksi->query($q);
if (!$result) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

$data = $result->fetch_all(MYSQLI_ASSOC);

if (count($data) === 0) {
    http_response_code(200);
    echo json_encode([
        'status' => 'success',
        'msg' => 'Tidak ada data',
        'data' => []
    ]);
    exit();
}

foreach ($data as &$row) {
    $row['id'] = (int)$row['id'];
    $row['takaran'] = (int)$row['takaran'];
    $row['hasil_url'] = !empty($row['hasil'])
        ? $base_url . 'assets/img/' . rawurlencode($row['hasil'])
        : '';
}
unset($row);

http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => $data
]);
