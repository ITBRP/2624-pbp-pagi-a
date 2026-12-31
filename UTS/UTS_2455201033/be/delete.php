<?php
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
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

$stmtSelect = mysqli_prepare($koneksi, "SELECT id, hasil FROM resep_kopi WHERE id = ?");
if (!$stmtSelect) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

mysqli_stmt_bind_param($stmtSelect, 'i', $id);
if (!mysqli_stmt_execute($stmtSelect)) {
    mysqli_stmt_close($stmtSelect);
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

$resultSelect = mysqli_stmt_get_result($stmtSelect);
$row = $resultSelect ? $resultSelect->fetch_assoc() : null;
mysqli_stmt_close($stmtSelect);

if (!$row) {
    http_response_code(404);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data not found'
    ]);
    exit();
}

$stmtDelete = mysqli_prepare($koneksi, "DELETE FROM resep_kopi WHERE id = ?");
$resultDelete = false;
if ($stmtDelete) {
    mysqli_stmt_bind_param($stmtDelete, 'i', $id);
    $resultDelete = mysqli_stmt_execute($stmtDelete);
    mysqli_stmt_close($stmtDelete);
}

if (!$resultDelete) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

if (!empty($row['hasil'])) {
    $fileLama = __DIR__ . '/assets/img/' . basename($row['hasil']);
    if (is_file($fileLama)) {
        unlink($fileLama);
    }
}

http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Delete data success',
    'data' => [
        'id' => $id
    ]
]);
