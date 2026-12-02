<?php
header("Content-Type: application/json; charset=UTF-8");

function response($code, $data)
{
    http_response_code($code);
    echo json_encode($data, JSON_PRETTY_PRINT);
    exit;
}

// Pastikan metode POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    response(405, [
        "status" => "error",
        "msg" => "Method not allowed"
    ]);
}

try {
    // 1. Koneksi database buku
    $conn = new PDO(
        "mysql:host=localhost;dbname=buku;charset=utf8mb4",
        "root",
        ""
    );

    $conn->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    // 2. Ambil data dari form-data
    $title = trim($_POST["title"] ?? "");
    $author = trim($_POST["author"] ?? "");
    $publisher = trim($_POST["publisher"] ?? "");
    $year = trim($_POST["published_year"] ?? "");
    $isbn = trim($_POST["isbn"] ?? "");

    $errors = [];

    // 3. Validasi title
    if (strlen($title) < 3) {
        $errors["title"] = "Minimal 3 karakter";
    }

    // 4. Validasi author
    if ($author === "" || preg_match('/\d/', $author)) {
        $errors["author"] = "Tidak boleh mengandung angka";
    }

    // 5. Validasi publisher
    if ($publisher === "" || strlen($publisher) > 100) {
        $errors["publisher"] = "Maksimal 100 karakter";
    }

    // 6. Validasi tahun
    if (!preg_match('/^\d{4}$/', (string) $year)) {
        $errors["published_year"] = "Format tahun tidak valid";
    }

    // 7. Validasi ISBN
    if (
        strlen($isbn) < 10 ||
        !preg_match('/^[0-9-]+$/', $isbn)
    ) {
        $errors["isbn"] =
            "Format minimal 10 karakter, hanya angka dan '-'";
    }

    // 8. Validasi cover (opsional)
    $coverName = null;

    if (
        isset($_FILES["cover"]) &&
        $_FILES["cover"]["error"] !== UPLOAD_ERR_NO_FILE
    ) {
        if ($_FILES["cover"]["error"] !== UPLOAD_ERR_OK) {
            $errors["cover"] = "Gagal mengupload file";
        } else {
            $file = $_FILES["cover"];
            $mime = mime_content_type($file["tmp_name"]);

            $allowed = [
                "image/jpeg" => "jpg",
                "image/png" => "png"
            ];

            if (!isset($allowed[$mime])) {
                $errors["cover"] =
                    "Format file tidak valid (hanya JPEG, jpeg, jpg, png)";
            } else {
                $coverName = uniqid("cover_", true)
                    . "." . $allowed[$mime];
            }
        }
    }

    // Jika terdapat error validasi
    if (!empty($errors)) {
        response(400, [
            "status" => "error",
            "msg" => "Data error",
            "errors" => $errors
        ]);
    }

    // 9. Simpan cover jika ada
    if ($coverName !== null) {
        $uploadDir = __DIR__ . "/uploads/";

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        if (
            !move_uploaded_file(
                $_FILES["cover"]["tmp_name"],
                $uploadDir . $coverName
            )
        ) {
            throw new Exception("Gagal menyimpan cover");
        }
    }

    // 10. Simpan data ke tabel buku
    $sql = "INSERT INTO buku
            (title, author, publisher, publisher_year, isbn, cover)
            VALUES
            (:title, :author, :publisher, :year, :isbn, :cover)";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ":title" => $title,
        ":author" => $author,
        ":publisher" => $publisher,
        ":year" => $year,
        ":isbn" => $isbn,
        ":cover" => $coverName
    ]);

    // 11. Ambil ID data baru
    $id = (int) $conn->lastInsertId();

    // 12. Response berhasil
    response(201, [
        "status" => "success",
        "msg" => "Process success",
        "data" => [
            "id" => $id,
            "title" => $title,
            "author" => $author,
            "publisher" => $publisher,
            "published_year" => (int) $year,
            "isbn" => $isbn,
            "cover" => $coverName
        ]
    ]);

} catch (Exception $e) {
    response(500, [
        "status" => "error",
        "msg" => "Server error"
    ]);
}
?>