<?php
// Kirim daftar semua pesanan katering, ID terbesar lebih dulu.
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'msg' => 'Method tidak diizinkan']);
    exit();
}

include('assets/env.php');

$result = mysqli_query($koneksi, "SELECT id, acara, menu, porsi, gedung, arahan, denah FROM pesanan_katering ORDER BY id DESC");

if(!$result){
    http_response_code(500);
    echo json_encode(['status' => 'error', 'msg' => 'Server error']);
    exit();
}

$data = [];
while($row = mysqli_fetch_assoc($result)){
    $denah = $row['denah'] === null ? '' : $row['denah'];
    $data[] = [
        'id' => (int) $row['id'],
        'acara' => $row['acara'],
        'menu' => $row['menu'],
        'porsi' => (int) $row['porsi'],
        'gedung' => $row['gedung'],
        'arahan' => $row['arahan'],
        'denah' => $denah,
        'denah_url' => $denah != '' ? $base_url . 'assets/img/' . rawurlencode($denah) : ''
    ];
}

// Jika kosong, $data tetap [] sehingga JSON berisi "data": [].
http_response_code(200);
echo json_encode(['status' => 'success', 'msg' => 'Process success', 'data' => $data]);
