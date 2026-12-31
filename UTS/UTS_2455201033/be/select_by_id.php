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

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'ID tidak valid'
    ]);
    exit();
}

include('assets/env.php');

$stmt = mysqli_prepare($koneksi, "SELECT id, minuman, resep, takaran, metode, langkah, hasil FROM resep_kopi WHERE id = ?");
if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

mysqli_stmt_bind_param($stmt, 'i', $id);
if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

$result = mysqli_stmt_get_result($stmt);
$row = $result ? $result->fetch_assoc() : null;
mysqli_stmt_close($stmt);

if (!$row) {
    http_response_code(404);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data not found'
    ]);
    exit();
}

$row['id'] = (int)$row['id'];
$row['takaran'] = (int)$row['takaran'];
$row['hasil_url'] = !empty($row['hasil'])
    ? $base_url . 'assets/img/' . rawurlencode($row['hasil'])
    : '';

http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => $row
]);
