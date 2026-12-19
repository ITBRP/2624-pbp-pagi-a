<?php
// Copy file ini menjadi env.php lalu sesuaikan dengan database lokal
mysqli_report(MYSQLI_REPORT_OFF);

$koneksi = new mysqli('127.0.0.1', 'root', '', 'kampus_26_pagia', 3306);

if ($koneksi->connect_error) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

$koneksi->set_charset('utf8mb4');

$base_url = 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']) . '/';
