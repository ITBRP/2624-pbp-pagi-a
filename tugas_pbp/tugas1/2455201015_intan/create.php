<?php

header("Content-Type: application/json; charset=UTF-8");

// Memeriksa method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method Salah !'
    ]);
    exit;
}

$errors = [];
if(!isset($_POST['book_title'])) {
    $errors ['book_title'] = "book_title tidak dikirim";
}elseif ($_POST['book_title'] == '') {
    $errors ['book_title'] = "book_title min 3 karakter string";
}

/*
// 1. Validasi title
if (!isset($_POST['title']) || $_POST['title'] === '') {
    $errors['title'] = "Title tidak boleh kosong";
} elseif (strlen($_POST['title']) < 3) {
    $errors['title'] = "Minimal 3 karakter";
}

// 2. Validasi author
if (!isset($_POST['author']) || $_POST['author'] === '') {
    $errors['author'] = "Author tidak boleh kosong";
} elseif (preg_match('/\d/', $_POST['author'])) {
    $errors['author'] = "Tidak boleh mengandung angka";
}

// 3. Validasi publisher
if (!isset($_POST['publisher']) || $_POST['publisher'] === '') {
    $errors['publisher'] = "Publisher tidak boleh kosong";
} elseif (strlen($_POST['publisher']) > 100) {
    $errors['publisher'] = "Maksimal 100 karakter";
}

// 4. Validasi published_year
if (!isset($_POST['published_year']) || $_POST['published_year'] === '') {
    $errors['published_year'] = "Tahun terbit tidak boleh kosong";
} elseif (!preg_match('/^\d{4}$/', $_POST['published_year'])) {
    $errors['published_year'] = "Format tahun tidak valid";
}

// 5. Validasi ISBN
if (!isset($_POST['isbn']) || $_POST['isbn'] === '') {
    $errors['isbn'] = "ISBN tidak boleh kosong";
} elseif (strlen($_POST['isbn']) < 10 || !preg_match('/^[0-9-]+$/', $_POST['isbn'])) {
    $errors['isbn'] = "Format minimal 10 karakter, hanya angka dan '-'";
}

// 6. Validasi cover (optional)
$coverName = null;

if (isset($_FILES['cover']) && $_FILES['cover']['error'] !== UPLOAD_ERR_NO_FILE) {
    $extension = strtolower(pathinfo($_FILES['cover']['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png'];

    if ($_FILES['cover']['error'] !== UPLOAD_ERR_OK || !in_array($extension, $allowed)) {
        $errors['cover'] = "Format file tidak valid (hanya JPG, JPEG, PNG)";
    } else {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        if (!in_array($finfo->file($_FILES['cover']['tmp_name']), ['image/jpeg', 'image/png'])) {
            $errors['cover'] = "File harus berupa gambar JPEG atau PNG";
        }
    }
}

// Response jika validasi gagal
if (count($errors) > 0) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data error',
        'errors' => $errors
    ]);
    exit;
}

// Proses database
try {
    $pdo = new PDO(
        "mysql:host=localhost;dbname=api_perpustakaan;charset=utf8mb4",
        "root",
        ""
    );

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Upload cover jika ada
    if (isset($_FILES['cover']) && $_FILES['cover']['error'] === UPLOAD_ERR_OK) {
        $coverName = basename($_FILES['cover']['name']);
        $uploadDir = __DIR__ . '/uploads/';

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        if (!move_uploaded_file($_FILES['cover']['tmp_name'], $uploadDir . $coverName)) {
            throw new Exception("Gagal menyimpan cover");
        }
    }

    // Menyimpan data buku
    $sql = "INSERT INTO books (title, author, publisher, published_year, isbn, cover)
        VALUES (:title, :author, :publisher, :published_year, :isbn, :cover)";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':title' => $_POST['title'],
        ':author' => $_POST['author'],
        ':publisher' => $_POST['publisher'],
        ':published_year' => $_POST['published_year'],
        ':isbn' => $_POST['isbn'],
        ':cover' => $coverName
    ]);

    // Response success
    http_response_code(201);
    echo json_encode([
        'status' => 'success',
        'msg' => 'Process success',
        'data' => [
            'id' => (int) $pdo->lastInsertId(),
            'title' => $_POST['title'],
            'author' => $_POST['author'],
            'publisher' => $_POST['publisher'],
            'published_year' => (int) $_POST['published_year'],
            'isbn' => $_POST['isbn'],
            'cover' => $coverName
        ]
    ]);
} 
catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "msg" => "Server error"
    ]);
}