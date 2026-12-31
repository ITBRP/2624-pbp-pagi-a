<?php
// Kirim satu pesanan katering berdasarkan ?id=.
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'msg' => 'Method tidak diizinkan']);
    exit();
}

// ID wajib bilangan bulat positif. Kosong, teks, nol, atau minus ditolak 400.
if(!isset($_GET['id']) || !is_string($_GET['id']) || !preg_match('/^[1-9][0-9]*$/D', $_GET['id'])){
    http_response_code(400);
    echo json_encode(['status' => 'error', 'msg' => 'ID tidak valid']);
    exit();
}
$id = (int) $_GET['id'];

include('assets/env.php');

$stmt = mysqli_prepare($koneksi, "SELECT id, acara, menu, porsi, gedung, arahan, denah FROM pesanan_katering WHERE id = ?");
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

$denah = $row['denah'] === null ? '' : $row['denah'];

http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => [
        'id' => (int) $row['id'],
        'acara' => $row['acara'],
        'menu' => $row['menu'],
        'porsi' => (int) $row['porsi'],
        'gedung' => $row['gedung'],
        'arahan' => $row['arahan'],
        'denah' => $denah,
        'denah_url' => $denah != '' ? $base_url . 'assets/img/' . rawurlencode($denah) : ''
    ]
]);
