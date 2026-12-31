<?php
// Copy file ini menjadi env.php di folder yang sama.
// Edit hanya env.php. Jangan hapus atau ubah file contoh.
mysqli_report(MYSQLI_REPORT_OFF);
$koneksi = new mysqli('127.0.0.1', 'root', '', 'uts_2455201033', 3306);

if ($koneksi->connect_error) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'msg' => 'Periksa koneksi database di be/assets/env.php']);
    exit();
}

$koneksi->set_charset('utf8mb4');

$base_url = 'http://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/';
