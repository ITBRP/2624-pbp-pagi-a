
<?php

header('Content-Type: application/json');

require_once 'assets/env.php';

// Pastikan menggunakan metode GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Metode request tidak diizinkan.'
    ]);

    exit();
}

// Mengambil ID dari URL
$id = $_GET['id'] ?? '';

if (!ctype_digit((string) $id) || (int) $id < 1) {
    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'msg' => 'ID tidak valid.'
    ]);

    exit();
}

$id = (int) $id;

// Mengambil data berdasarkan ID
$sql = "SELECT
            id,
            mural_dinding,
            mural_seniman,
            mural_gaya,
            mural_luas,
            mural_konsep,
            mural_rancangan
        FROM mural
        WHERE id = ?";

$stmt = $koneksi->prepare($sql);

if (!$stmt) {
    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Gagal menyiapkan query database.'
    ]);

    exit();
}

$stmt->bind_param('i', $id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows > 0) {

    $data = $result->fetch_assoc();

    echo json_encode([
        'status' => 'success',
        'msg' => 'Data mural berhasil ditemukan.',
        'data' => $data
    ]);

} else {

    http_response_code(404);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Data mural tidak ditemukan.'
    ]);

}

$stmt->close();
$koneksi->close();

?>
