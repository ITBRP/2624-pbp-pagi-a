
<?php
// Mengirim daftar penitipan hewan ke tabel di select.html.
header("Content-Type: application/json; charset=UTF-8");

// API hanya menerima metode GET.
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// Menggunakan koneksi database dari env.php.
include('assets/env.php');

// Menyiapkan alamat folder penyimpanan foto hewan.
$urlGambar = $koneksi->real_escape_string($base_url . 'assets/img/');

// Mengambil seluruh data penitipan hewan.
// CONCAT menggabungkan alamat folder dengan nama file foto.
// Jika foto kosong, foto_url akan berisi teks kosong.
// ORDER BY id DESC menampilkan data terbaru terlebih dahulu.
$q = "
    SELECT
        id,
        hewan,
        jenis,
        kandang,
        malam,
        perawatan,
        foto,
        IF(
            foto IS NOT NULL AND foto != '',
            CONCAT('$urlGambar', foto),
            ''
        ) AS foto_url
    FROM penitipan_hewan
    ORDER BY id DESC
";

// Menjalankan query database.
$result = $koneksi->query($q);

// Memeriksa apakah query berhasil dijalankan.
if (!$result) {
    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Mengambil seluruh hasil query dalam bentuk array asosiatif.
$data = $result->fetch_all(MYSQLI_ASSOC);

// Jika belum ada data penitipan, kirim array kosong.
if (count($data) == 0) {
    http_response_code(200);

    echo json_encode([
        'status' => 'success',
        'msg' => 'Tidak ada data penitipan hewan',
        'data' => []
    ]);
    exit();
}

// Jika data tersedia, kirim respons JSON dengan status HTTP 200.
http_response_code(200);

echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => $data
]);
