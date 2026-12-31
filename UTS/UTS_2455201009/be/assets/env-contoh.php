<?php
// File env-contoh.php di-copy ke folder yang sama. Beri nama env.php pada hasil copy.
// Edit hanya env.php. Jangan hapus atau ubah file contoh.
mysqli_report(MYSQLI_REPORT_OFF);
// Urutan: alamat server, pengguna, kata sandi, nama database, port.
$koneksi = new mysqli('localhost', 'root', '', 'nama_database', 3306);

if ($koneksi->connect_error) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'msg' => 'Periksa koneksi database di be/assets/env.php']);
    exit();
}
$koneksi->set_charset('utf8mb4');

// URL gambar otomatis mengikuti alamat server dan letak folder be.
$base_url = 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']) . '/';
