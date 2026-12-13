<?php
// Perbarui data buku sesuai ID yang dikirim dari edit.html.
header("Content-Type: application/json; charset=UTF-8");

// CEK METHOD
if ($_SERVER['REQUEST_METHOD'] !== 'PUT' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// CEK ID
// Baca id dari bagian ?id= pada URL dan periksa apakah nilainya bilangan bulat.
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'ID harus berupa bilangan bulat positif'
    ]);
    exit();
}

// Form jQuery memakai POST. Untuk PUT, baca data dari isi request.
if ($_SERVER['REQUEST_METHOD'] == 'PUT') {
    $tipe = $_SERVER['CONTENT_TYPE'] ?? '';
    if (str_starts_with($tipe, 'application/x-www-form-urlencoded')) {
        parse_str(file_get_contents('php://input'), $_POST);
    } elseif (function_exists('request_parse_body') && str_starts_with($tipe, 'multipart/form-data;')) {
        [$_POST, $_FILES] = request_parse_body();
    } else {
        http_response_code(415);
        echo json_encode(['status' => 'error', 'msg' => 'Gunakan POST untuk upload gambar atau PUT dengan form-urlencoded']);
        exit();
    }
}

// AMBIL DATA BERDASARKAN ID
include('assets/env.php');

$q = "SELECT * FROM buku WHERE id = $id";
$result = $koneksi->query($q);
if (!$result) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Data lama diperlukan jika pengguna tidak memilih gambar baru.
$row = $result->fetch_assoc();
if (!$row) {
    http_response_code(404);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data not found'
    ]);
    exit();
}

// CEK PAYLOAD
// Kumpulkan pesan per kolom. Jika book_title salah, kirim pesannya dengan kunci title.
$errors = [];

if(!isset($_POST['book_title']) || !is_string($_POST['book_title'])){
    $errors['title'] = 'book_title is required';
}else{
    $book_title = trim($_POST['book_title']);
    if(mb_strlen($book_title) < 3 || mb_strlen($book_title) > 150){
        $errors['title'] = 'Judul harus 3 sampai 150 karakter';
    }
}

if(!isset($_POST['book_author']) || !is_string($_POST['book_author'])){
    $errors['author'] = 'book_author is required';
}else{
    $book_author = trim($_POST['book_author']);
    if($book_author == '' || mb_strlen($book_author) > 100 || preg_match('/\d/u', $book_author)){
        $errors['author'] = 'Nama penulis wajib diisi, maksimal 100 karakter dan tanpa angka';
    }
}

if(!isset($_POST['book_publisher']) || !is_string($_POST['book_publisher'])){
    $errors['publisher'] = 'book_publisher is required';
}else{
    $book_publisher = trim($_POST['book_publisher']);
    if($book_publisher == '' || mb_strlen($book_publisher) > 100){
        $errors['publisher'] = 'Penerbit wajib diisi dan maksimal 100 karakter';
    }
}

if(!isset($_POST['book_published_year']) || !is_string($_POST['book_published_year'])){
    $errors['published_year'] = 'book_published_year is required';
}else{
    $book_published_year = $_POST['book_published_year'];
    if(!preg_match('/^[0-9]{4}$/D', $book_published_year) || $book_published_year < 1901 || $book_published_year > 2155){
        $errors['published_year'] = 'Tahun terbit harus 4 digit antara 1901 dan 2155';
    }
}

if(!isset($_POST['book_isbn']) || !is_string($_POST['book_isbn'])){
    $errors['isbn'] = 'book_isbn is required';
}else{
    $book_isbn = $_POST['book_isbn'];
    if(!preg_match('/^[0-9-]{10,20}$/D', $book_isbn) || !preg_match('/[0-9]/', $book_isbn)){
        $errors['isbn'] = 'ISBN harus 10 sampai 20 karakter, hanya angka dan tanda hubung';
    }
}

// CEK FILE
$statusCover = false;
$namaCover = $row['cover'] ?? '';

if(isset($_FILES['book_cover']) && $_FILES['book_cover']['error'] !== UPLOAD_ERR_NO_FILE){
    $file = $_FILES['book_cover'];
    if($file['error'] !== UPLOAD_ERR_OK){
        $errors['cover'] = 'Gambar gagal diunggah';
    }else{
        // Cocokkan ekstensi dengan jenis file yang terbaca dari isi gambar.
        $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if(!isset($allowed[$fileExt]) || mime_content_type($file['tmp_name']) !== $allowed[$fileExt]){
            $errors['cover'] = 'File harus JPG, JPEG atau PNG';
        }else{
            $statusCover = true;
        }
    }
}

// Kirim semua kesalahan sekaligus dan hentikan proses sebelum menyimpan perubahan.
if(count($errors) > 0){
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data error',
        'errors' => $errors
    ]);
    exit();
}

if($statusCover){
    // Beri nama acak agar file dengan nama asli yang sama tidak saling menimpa.
    $namaCover = bin2hex(random_bytes(16)) . '.' . $fileExt;
    if(!move_uploaded_file($file['tmp_name'], __DIR__ . '/assets/img/' . $namaCover)){
        http_response_code(500);
        echo json_encode(['status' => 'error', 'msg' => 'Gambar gagal disimpan']);
        exit();
    }
}

// UPDATE DATA
$sql = "
    UPDATE buku SET title = ?, author = ?, publisher = ?, published_year = ?, isbn = ?, cover = ?
    WHERE id = ?
";

// Urutan nilai pada mysqli_stmt_execute mengikuti urutan tanda tanya di query.
$stmt = mysqli_prepare($koneksi, $sql);
$result = false;
if($stmt){
    $result = mysqli_stmt_execute($stmt, [$book_title, $book_author, $book_publisher, $book_published_year, $book_isbn, $namaCover, $id]);
}

// Jika query gagal, hapus gambar baru yang telanjur diunggah.
if(!$result){
    if($statusCover){
        unlink(__DIR__ . '/assets/img/' . $namaCover);
    }
    if($koneksi->errno == 1062){
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'msg' => 'Data error',
            'errors' => ['isbn' => 'ISBN sudah digunakan']
        ]);
        exit();
    }
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Hapus file lama setelah data berhasil diubah.
if($statusCover){
    $fileLama = __DIR__ . '/assets/img/' . basename($row['cover'] ?? '');
    if (is_file($fileLama)) {
        unlink($fileLama);
    }
}

$urlCover = '';
if($namaCover != ''){
    $urlCover = $base_url . 'assets/img/' . rawurlencode($namaCover);
}

http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => [
        'id' => $id,
        'title' => $book_title,
        'author' => $book_author,
        'publisher' => $book_publisher,
        'published_year' => $book_published_year,
        'isbn' => $book_isbn,
        'cover' => $namaCover,
        'cover_url' => $urlCover
    ]
]);
