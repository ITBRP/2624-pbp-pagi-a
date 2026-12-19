
<?php

header('Content-Type: application/json');

require_once 'assets/env.php';

// Pastikan menggunakan metode DELETE
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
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

// Mengambil data gambar sebelum menghapus data
$sql = "SELECT mural_rancangan
        FROM mural
        WHERE id = ?";

$stmt = $koneksi->prepare($sql);

if (!$stmt) {
    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Gagal menyiapkan query.'
    ]);

    exit();
}

$stmt->bind_param('i', $id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(404);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Data mural tidak ditemukan.'
    ]);

    $stmt->close();
    exit();
}

$data = $result->fetch_assoc();
$rancangan = $data['mural_rancangan'];

$stmt->close();

// Menghapus data dari database
$sql = "DELETE FROM mural WHERE id = ?";

$stmt = $koneksi->prepare($sql);

if (!$stmt) {
    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Gagal menyiapkan query hapus.'
    ]);

    exit();
}

$stmt->bind_param('i', $id);

if ($stmt->execute()) {

    // Hapus file gambar jika tersimpan di folder lokal
    $nama_file = basename(parse_url(
        $rancangan,
        PHP_URL_PATH
    ));

    $lokasi_file = __DIR__ . '/assets/img/' . $nama_file;

    if (is_file($lokasi_file)) {
        unlink($lokasi_file);
    }

    echo json_encode([
        'status' => 'success',
        'msg' => 'Data mural berhasil dihapus.'
    ]);

} else {

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Gagal menghapus data mural.'
    ]);

}

$stmt->close();
$koneksi->close();

?>
