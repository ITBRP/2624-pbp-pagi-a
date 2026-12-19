<?php
// Ambil satu data penitipan untuk mengisi form di edit.html.
// Header ini memberi tahu jQuery bahwa isi respons berupa JSON dengan teks UTF-8.
header("Content-Type: application/json; charset=UTF-8");

// API ini menerima GET untuk membaca satu data.
// Jika metode lain dipakai, kirim status 405. exit() menghentikan PHP agar proses di bawah tidak ikut berjalan.
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    // json_encode mengubah array PHP menjadi teks JSON. echo mengirimnya ke pemanggil API.
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// CEK ID
// Baca id dari bagian ?id= pada URL. min_range 1 menolak nol dan bilangan negatif.
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
// Tolak ID yang hilang, salah format, nol, atau negatif sebelum menjalankan query.
if (!$id) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'ID tidak valid'
    ]);
    exit();
}

// Muat koneksi MySQL ($koneksi) dan alamat backend ($base_url) dari pengaturan lokal.
include('assets/env.php');

// try/catch menjaga agar kegagalan database selalu berakhir sebagai JSON 500, apa pun pengaturan mysqli_report.
try {
    // WHERE membatasi pencarian di tabel penitipan_hewan ke baris dengan ID yang diminta.
    $q = "SELECT * FROM penitipan_hewan WHERE id = $id";
    // Jalankan SELECT. Jika MySQL gagal menjalankannya, beri tahu pemanggil lewat status 500.
    $result = $koneksi->query($q);
} catch (mysqli_sql_exception $e) {
    $result = false;
}
if (!$result) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// ID bersifat unik, jadi cukup ambil satu baris dengan nama kolom sebagai kunci.
$row = $result->fetch_assoc();
// Query bisa berhasil tanpa menemukan baris. Kembalikan 404 jika ID tersebut tidak ada.
if (!$row) {
    http_response_code(404);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data not found'
    ]);
    exit();
}

// Database menyimpan nama file. Browser memerlukan alamat gambar untuk menampilkan pratinjau.
$foto = (string)($row['foto'] ?? '');
$fotoUrl = '';
if ($foto !== '') {
    // rawurlencode membuat nama file aman dipakai di URL, misalnya spasi menjadi %20.
    $fotoUrl = $base_url . 'assets/img/' . rawurlencode($foto);
}

// Kirim satu objek agar form edit bisa langsung membaca res.data.hewan.
// id dan malam dikirim sebagai angka, sedangkan kandang tetap teks agar nol di depan (B07) tidak hilang.
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => [
        'id' => (int)$row['id'],
        'hewan' => $row['hewan'],
        'jenis' => $row['jenis'],
        'kandang' => $row['kandang'],
        'malam' => (int)$row['malam'],
        'perawatan' => $row['perawatan'],
        'foto' => $foto,
        'foto_url' => $fotoUrl
    ]
], JSON_UNESCAPED_SLASHES);