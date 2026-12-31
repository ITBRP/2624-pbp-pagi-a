<?php
// Hapus pesanan katering berdasarkan ?id= beserta file gambarnya.
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'msg' => 'Method tidak diizinkan']);
    exit();
}

if(!isset($_GET['id']) || !is_string($_GET['id']) || !preg_match('/^[1-9][0-9]*$/D', $_GET['id'])){
    http_response_code(400);
    echo json_encode(['status' => 'error', 'msg' => 'ID tidak valid']);
    exit();
}
$id = (int) $_GET['id'];

include('assets/env.php');

// Ambil nama gambar sekaligus memastikan data ada.
$stmt = mysqli_prepare($koneksi, "SELECT denah FROM pesanan_katering WHERE id = ?");
$ok = false;
if($stmt){
    $ok = mysqli_stmt_execute($stmt, [$id]);
}
if(!$ok){
    http_response_code(500);
    echo json_encode(['status' => 'error', 'msg' => 'Server error']);
    exit();
}
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if(!$row){
    http_response_code(404);
    echo json_encode(['status' => 'error', 'msg' => 'Data not found']);
    exit();
}

$stmt = mysqli_prepare($koneksi, "DELETE FROM pesanan_katering WHERE id = ?");
$ok = false;
if($stmt){
    $ok = mysqli_stmt_execute($stmt, [$id]);
}
if(!$ok){
    http_response_code(500);
    echo json_encode(['status' => 'error', 'msg' => 'Server error']);
    exit();
}

// Hapus file gambar jika ada.
if($row['denah'] !== null && $row['denah'] != ''){
    $path = __DIR__ . '/assets/img/' . $row['denah'];
    if(is_file($path)){
        unlink($path);
    }
}

http_response_code(200);
echo json_encode(['status' => 'success', 'msg' => 'Delete data success', 'data' => ['id' => $id]]);
