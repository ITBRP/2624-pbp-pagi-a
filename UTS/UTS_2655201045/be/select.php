<?php
header("Content-Type: application/json; charset=UTF-8");

// ini juga cuma trima metode get
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

include('assets/env.php');

$urlGambar = $koneksi->real_escape_string($base_url . 'assets/img/');
$q = "
    SELECT *,
           IF(foto != '', CONCAT('$urlGambar', foto), '') AS foto_url
    FROM servis_sepeda
    ORDER BY id DESC
";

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

http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => $data
]);
