<?php 
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method Salah !'
    ]);
    exit;
}

require_once 'koneksi.php';
require_once 'helper.php';

try {
    $errors = validasi_buku($conn);

    if (count($errors) > 0) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'msg' => 'Data error',
            'errors' => $errors
        ], JSON_PRETTY_PRINT);
        exit();
    }

    $title = trim($_POST['title']);
    $author = trim($_POST['author']);
    $publisher = trim($_POST['publisher']);
    $published_year = (int)trim((string)$_POST['published_year']);
    $isbn = trim($_POST['isbn']);
    $cover = simpan_cover('');

    $stmt = mysqli_prepare($conn, "INSERT INTO books (title, author, publisher, published_year, isbn, cover) VALUES (?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "sssiss", $title, $author, $publisher, $published_year, $isbn, $cover);
    mysqli_stmt_execute($stmt);
    $new_id = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    http_response_code(201);
    echo json_encode([
        'status' => 'success',
        'msg' => 'Process success',
        'data' => [
            'id' => (int)$new_id,
            'title' => $title,
            'author' => $author,
            'publisher' => $publisher,
            'published_year' => $published_year,
            'isbn' => $isbn,
            'cover' => $cover
        ]
    ], JSON_PRETTY_PRINT);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ], JSON_PRETTY_PRINT);
}
