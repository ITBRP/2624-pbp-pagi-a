
<?php
header("Content-Type: application/json; charset=UTF-8");

// ======================================
// 1. MEMERIKSA METHOD
// ======================================
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Method Salah !'
    ]);
    exit;
}

// ======================================
// 2. SIMULASI ERROR 500
// ======================================
if (isset($_POST['simulate_500']) && $_POST['simulate_500'] === '1') {

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);

    exit;
}

$errors = [];

// ======================================
// 3. VALIDASI TITLE
// ======================================
if (!isset($_POST['title']) || $_POST['title'] === '') {
    $errors['title'] = "Title tidak boleh kosong";
} elseif (strlen($_POST['title']) < 3) {
    $errors['title'] = "Minimal 3 karakter";
}

// ======================================
// 4. VALIDASI AUTHOR
// ======================================
if (!isset($_POST['author']) || $_POST['author'] === '') {
    $errors['author'] = "Author tidak boleh kosong";
} elseif (preg_match('/\d/', $_POST['author'])) {
    $errors['author'] = "Tidak boleh mengandung angka";
}

// ======================================
// 5. VALIDASI PUBLISHER
// ======================================
if (!isset($_POST['publisher']) || $_POST['publisher'] === '') {
    $errors['publisher'] = "Publisher tidak boleh kosong";
} elseif (strlen($_POST['publisher']) > 100) {
    $errors['publisher'] = "Maksimal 100 karakter";
}

// ======================================
// 6. VALIDASI PUBLISHED YEAR
// ======================================
if (!isset($_POST['published_year']) || $_POST['published_year'] === '') {
    $errors['published_year'] = "Tahun terbit tidak boleh kosong";
} elseif (!preg_match('/^\d{4}$/', $_POST['published_year'])) {
    $errors['published_year'] = "Format tahun tidak valid";
}

// ======================================
// 7. VALIDASI ISBN
// ======================================
if (!isset($_POST['isbn']) || $_POST['isbn'] === '') {
    $errors['isbn'] = "ISBN tidak boleh kosong";
} elseif (
    strlen($_POST['isbn']) < 10 ||
    !preg_match('/^[0-9-]+$/', $_POST['isbn'])
) {
    $errors['isbn'] = "Format minimal 10 karakter, hanya angka dan '-'";
}

// ======================================
// 8. VALIDASI COVER
// ======================================
$coverName = null;
$extension = null;

if (
    isset($_FILES['cover']) &&
    $_FILES['cover']['error'] !== UPLOAD_ERR_NO_FILE
) {

    $extension = strtolower(
        pathinfo($_FILES['cover']['name'], PATHINFO_EXTENSION)
    );

    $allowed = ['jpg', 'jpeg', 'png'];

    if (
        $_FILES['cover']['error'] !== UPLOAD_ERR_OK ||
        !in_array($extension, $allowed)
    ) {

        $errors['cover'] = "Format file tidak valid (hanya JPEG, jpeg, jpg, png)";

    } else {

        $finfo = new finfo(FILEINFO_MIME_TYPE);

        $mime = $finfo->file($_FILES['cover']['tmp_name']);

        if (!in_array($mime, ['image/jpeg', 'image/png'])) {
            $errors['cover'] = "Format file tidak valid (hanya JPEG, jpeg, jpg, png)";
        }
    }
}

// ======================================
// 9. RESPONSE ERROR 400
// ======================================
if (!empty($errors)) {

    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Data error',
        'errors' => $errors
    ], JSON_PRETTY_PRINT);

    exit;
}

// ======================================
// 10. PROSES DATABASE
// ======================================
try {

    $pdo = new PDO(
        "mysql:host=localhost;dbname=api_perpustakaan;charset=utf8mb4",
        "root",
        ""
    );

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    // Upload cover jika ada
    if (
        isset($_FILES['cover']) &&
        $_FILES['cover']['error'] === UPLOAD_ERR_OK
    ) {

        $coverName = uniqid('cover_', true) . '.' . $extension;

        $uploadDir = __DIR__ . '/uploads/';

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        if (!move_uploaded_file(
            $_FILES['cover']['tmp_name'],
            $uploadDir . $coverName
        )) {
            throw new Exception("Gagal menyimpan cover");
        }
    }

    // INSERT DATA BUKU
    $sql = "INSERT INTO books
            (title, author, publisher, published_year, isbn, cover)
            VALUES
            (:title, :author, :publisher, :published_year, :isbn, :cover)";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':title' => $_POST['title'],
        ':author' => $_POST['author'],
        ':publisher' => $_POST['publisher'],
        ':published_year' => $_POST['published_year'],
        ':isbn' => $_POST['isbn'],
        ':cover' => $coverName
    ]);

    // ======================================
    // 11. RESPONSE SUCCESS 201
    // ======================================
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
    ], JSON_PRETTY_PRINT);

} catch (Throwable $e) {

    error_log($e->getMessage());

    // ======================================
    // 12. RESPONSE ERROR 500
    // ======================================
    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
}
