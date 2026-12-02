
<?php
header("Content-Type: application/json; charset=UTF-8");

// Memeriksa method request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method Salah!'
    ]);
    exit;
}

// Menampung error validasi
$errors = [];

// Mengambil data dari form
$title = trim($_POST['title'] ?? '');
$author = trim($_POST['author'] ?? '');
$publisher = trim($_POST['publisher'] ?? '');
$published_year = trim($_POST['published_year'] ?? '');
$isbn = trim($_POST['isbn'] ?? '');

// 1. Validasi title
if ($title === '') {
    $errors['title'] = "Title tidak boleh kosong";
} elseif (strlen($title) < 3) {
    $errors['title'] = "Minimal 3 karakter";
} elseif (strlen($title) > 150) {
    $errors['title'] = "Maksimal 150 karakter";
}

// 2. Validasi author
if ($author === '') {
    $errors['author'] = "Author tidak boleh kosong";
} elseif (preg_match('/\d/', $author)) {
    $errors['author'] = "Tidak boleh mengandung angka";
} elseif (strlen($author) > 100) {
    $errors['author'] = "Maksimal 100 karakter";
}

// 3. Validasi publisher
if ($publisher === '') {
    $errors['publisher'] = "Publisher tidak boleh kosong";
} elseif (strlen($publisher) > 100) {
    $errors['publisher'] = "Maksimal 100 karakter";
}

// 4. Validasi published_year
if ($published_year === '') {
    $errors['published_year'] = "Tahun terbit tidak boleh kosong";
} elseif (!preg_match('/^\d{4}$/', $published_year)) {
    $errors['published_year'] = "Format tahun tidak valid";
}

// 5. Validasi ISBN
if ($isbn === '') {
    $errors['isbn'] = "ISBN tidak boleh kosong";
} elseif (
    strlen($isbn) < 10 ||
    strlen($isbn) > 20 ||
    !preg_match('/^[0-9-]+$/', $isbn)
) {
    $errors['isbn'] = "Format minimal 10 karakter, maksimal 20 karakter, hanya angka dan '-'";
}

// 6. Validasi cover (Optional)
$coverName = null;

if (isset($_FILES['cover']) && $_FILES['cover']['error'] !== UPLOAD_ERR_NO_FILE) {

    if ($_FILES['cover']['error'] !== UPLOAD_ERR_OK) {
        $errors['cover'] = "Gagal mengupload file";
    } else {

        $extension = strtolower(
            pathinfo($_FILES['cover']['name'], PATHINFO_EXTENSION)
        );

        $allowed = ['jpg', 'jpeg', 'png'];

        if (!in_array($extension, $allowed, true)) {
            $errors['cover'] = "Format file tidak valid (hanya JPG, JPEG, PNG)";
        } else {

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($_FILES['cover']['tmp_name']);

            if (!in_array($mime, ['image/jpeg', 'image/png'], true)) {
                $errors['cover'] = "File harus berupa gambar JPEG atau PNG";
            }
        }
    }
}

// Response jika validasi gagal
if (!empty($errors)) {
    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Data error',
        'errors' => $errors
    ]);

    exit;
}

// Proses database
$uploadedPath = null;

try {

    // Koneksi database
    $pdo = new PDO(
        "mysql:host=localhost;dbname=api_perpustakaan;charset=utf8mb4",
        "root",
        "",
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );

    // Upload cover jika ada
    if (isset($_FILES['cover']) && $_FILES['cover']['error'] === UPLOAD_ERR_OK) {

        $uploadDir = __DIR__ . '/uploads/';

        // Membuat folder uploads jika belum ada
        if (!is_dir($uploadDir)) {
            if (!mkdir($uploadDir, 0777, true) && !is_dir($uploadDir)) {
                throw new Exception("Gagal membuat folder uploads");
            }
        }

        // Membuat nama file unik
        $extension = strtolower(
            pathinfo($_FILES['cover']['name'], PATHINFO_EXTENSION)
        );

        $coverName = bin2hex(random_bytes(16)) . '.' . $extension;

        $uploadedPath = $uploadDir . $coverName;

        // Memindahkan file ke folder uploads
        if (!move_uploaded_file($_FILES['cover']['tmp_name'], $uploadedPath)) {
            throw new Exception("Gagal menyimpan cover");
        }
    }

    // Query menyimpan data buku
    $sql = "INSERT INTO books
            (title, author, publisher, published_year, isbn, cover)
            VALUES
            (:title, :author, :publisher, :published_year, :isbn, :cover)";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':title' => $title,
        ':author' => $author,
        ':publisher' => $publisher,
        ':published_year' => $published_year,
        ':isbn' => $isbn,
        ':cover' => $coverName
    ]);

    // Response Success
    http_response_code(201);

    echo json_encode([
        'status' => 'success',
        'msg' => 'Process success',
        'data' => [
            'id' => (int) $pdo->lastInsertId(),
            'title' => $title,
            'author' => $author,
            'publisher' => $publisher,
            'published_year' => (int) $published_year,
            'isbn' => $isbn,
            'cover' => $coverName
        ]
    ], JSON_PRETTY_PRINT);

} catch (Throwable $e) {

    // Menghapus file jika proses database gagal
    if ($uploadedPath !== null && file_exists($uploadedPath)) {
        unlink($uploadedPath);
    }

    // Mencatat pesan error
    error_log($e->getMessage());

    // Response Error 500
    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
}
