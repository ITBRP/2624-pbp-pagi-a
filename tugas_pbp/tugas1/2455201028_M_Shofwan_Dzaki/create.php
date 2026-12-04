
<?php

header("Content-Type: application/json; charset=UTF-8");

include "koneksi.php";

// 1. Memeriksa method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Method Salah!'
    ]);

    exit;
}

// 2. Menyiapkan errors
$errors = [];

// 3. Validasi title
if (!isset($_POST['title']) || trim($_POST['title']) == '') {
    $errors['title'] = "Title tidak boleh kosong";
} elseif (strlen(trim($_POST['title'])) < 3) {
    $errors['title'] = "Minimal 3 karakter";
}

// 4. Validasi author
if (!isset($_POST['author']) || trim($_POST['author']) == '') {
    $errors['author'] = "Author tidak boleh kosong";
} elseif (preg_match('/\d/', $_POST['author'])) {
    $errors['author'] = "Author tidak boleh mengandung angka";
}

// 5. Validasi publisher
if (!isset($_POST['publisher']) || trim($_POST['publisher']) == '') {
    $errors['publisher'] = "Publisher tidak boleh kosong";
} elseif (strlen(trim($_POST['publisher'])) > 100) {
    $errors['publisher'] = "Maksimal 100 karakter";
}

// 6. Validasi published_year
if (!isset($_POST['published_year']) ||
    !preg_match('/^\d{4}$/', $_POST['published_year'])) {
    $errors['published_year'] = "Format tahun tidak valid";
}

// 7. Validasi ISBN
if (!isset($_POST['isbn']) || trim($_POST['isbn']) == '') {
    $errors['isbn'] = "ISBN tidak boleh kosong";
} elseif (!preg_match('/^[0-9-]{10,}$/', $_POST['isbn'])) {
    $errors['isbn'] = "Minimal 10 karakter, hanya angka dan -";
}

// 8. Validasi cover (opsional)
$nama_cover = null;

if (isset($_FILES['cover']) && $_FILES['cover']['error'] !== UPLOAD_ERR_NO_FILE) {

    if ($_FILES['cover']['error'] !== UPLOAD_ERR_OK) {
        $errors['cover'] = "Upload cover gagal";
    } else {
        $ext = strtolower(pathinfo($_FILES['cover']['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, ['jpg', 'jpeg', 'png'])) {
            $errors['cover'] = "Format cover harus JPG, JPEG, atau PNG";
        }
    }
}

// 9. Jika ada error
if (count($errors) > 0) {
    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Data error',
        'errors' => $errors
    ]);

    exit;
}

// 10. Upload cover
if (isset($_FILES['cover']) && $_FILES['cover']['error'] === UPLOAD_ERR_OK) {

    $folder = "uploads/";

    if (!is_dir($folder)) {
        mkdir($folder, 0755, true);
    }

    $nama_cover = uniqid() . "." . $ext;

    if (!move_uploaded_file(
        $_FILES['cover']['tmp_name'],
        $folder . $nama_cover
    )) {
        http_response_code(500);

        echo json_encode([
            'status' => 'error',
            'msg' => 'Upload cover gagal'
        ]);

        exit;
    }
}

// 11. Memasukkan data ke database
$sql = "INSERT INTO buku
        (title, author, publisher, published_year, isbn, cover)
        VALUES (?, ?, ?, ?, ?, ?)";

$stmt = mysqli_prepare($koneksi, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "ssssss",
    $title,
    $author,
    $publisher,
    $tahun,
    $isbn,
    $nama_cover
);

$title = trim($_POST['title']);
$author = trim($_POST['author']);
$publisher = trim($_POST['publisher']);
$tahun = $_POST['published_year'];
$isbn = trim($_POST['isbn']);

if (mysqli_stmt_execute($stmt)) {

    http_response_code(201);

    echo json_encode([
        'status' => 'success',
        'msg' => 'Process success',
        'data' => [
            'id' => mysqli_insert_id($koneksi),
            'title' => $title,
            'author' => $author,
            'publisher' => $publisher,
            'published_year' => $tahun,
            'isbn' => $isbn,
            'cover' => $nama_cover
        ]
    ], JSON_PRETTY_PRINT);

} else {

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
}

?>
