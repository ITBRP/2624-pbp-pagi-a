
<?php

header("Content-Type: application/json; charset=UTF-8");

// ============================================
// 1. PEMERIKSAAN METHOD
// ============================================

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(405);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);

    exit();
}

// ============================================
// 2. VALIDASI ID
// ============================================

if (
    !isset($_GET['id']) ||
    !is_string($_GET['id']) ||
    !preg_match('/^[1-9][0-9]*$/D', $_GET['id']) ||
    filter_var($_GET['id'], FILTER_VALIDATE_INT) === false
) {
    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'msg' => 'ID tidak valid'
    ]);

    exit();
}

$id = (int) $_GET['id'];

// ============================================
// 3. KONEKSI DATABASE
// ============================================

include('assets/env.php');

// ============================================
// 4. CEK DATA BERDASARKAN ID
// ============================================

$sql = "SELECT id, bukti
        FROM laporan_temuan
        WHERE id = ?";

$stmt = mysqli_prepare($koneksi, $sql);

if (!$stmt) {
    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);

    exit();
}

mysqli_stmt_bind_param($stmt, "i", $id);

if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);

    exit();
}

$result = mysqli_stmt_get_result($stmt);
$dataLama = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

// ============================================
// 5. JIKA DATA TIDAK DITEMUKAN
// ============================================

if (!$dataLama) {
    http_response_code(404);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Data not found'
    ]);

    exit();
}

// ============================================
// 6. HAPUS DATA DARI DATABASE
// ============================================

$sql = "DELETE FROM laporan_temuan WHERE id = ?";

$stmt = mysqli_prepare($koneksi, $sql);

if (!$stmt) {
    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);

    exit();
}

mysqli_stmt_bind_param($stmt, "i", $id);

$berhasil = mysqli_stmt_execute($stmt);

mysqli_stmt_close($stmt);

if (!$berhasil) {
    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);

    exit();
}

// ============================================
// 7. HAPUS FILE GAMBAR JIKA ADA
// ============================================

if (!empty($dataLama['bukti'])) {

    $gambarLama = __DIR__ . '/assets/img/' .
                  basename($dataLama['bukti']);

    if (is_file($gambarLama)) {
        unlink($gambarLama);
    }
}

// ============================================
// 8. RESPONS BERHASIL
// ============================================

http_response_code(200);

echo json_encode([
    'status' => 'success',
    'msg' => 'Delete data success',
    'data' => [
        'id' => $id
    ]
], JSON_UNESCAPED_UNICODE);

