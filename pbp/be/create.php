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

$errors = [];

if (!isset($_POST['book_title'])) {
    $errors['book_title'] = "book_title tidak dikirim";
} else {
    // jika book_title dikirim;
    $book_title = $_POST['book_title'];
    // cek isinya benar gak min 3 karakter dan string
    // echo strlen($book_title);
    if ($book_title == '') {
        $errors['book_title'] = "book_title min 3 karakter string";
    }
    // if(strlen($book_title) == 0){
    //     $errors['book_title'] = "book_title min 3 karakter string";
    // }
}


if (!isset($_POST['book_author'])) {
    $errors['book_author'] = "book_author tidak dikirim";
} else {
    // jika book_title dikirim;
    $book_author = $_POST['book_author'];
    // cek isinya tidak boleh angka
    if ($book_author == '') {
        $errors['book_author'] = "book_author tidak boleh kosong";
    } else {
        if (!preg_match('/^[a-zA-Z]+$/D', $book_author)) {
            $errors['book_author'] = "book_author tidak boleh ada angka";
        }
    }
}

if (!isset($_POST['book_publisher'])) {
    $errors['book_publisher'] = "book_publisher tidak dikirim";
} else {
    // jika book_title dikirim;
    $book_publisher = $_POST['book_publisher'];
    // cek isinya tidak boleh angka
    if ($book_publisher == '') {
        $errors['book_publisher'] = "book_publisher tidak boleh kosong";
    } else {
        if (strlen($book_publisher) > 100) {
            $errors['book_publisher'] = "book_publisher maksimal 100 karakter";
        }
    }
}

if (!isset($_POST['book_published_year'])) {
    $errors['book_published_year'] = "book_published_year tidak dikirim";
} else {
    // jika book_title dikirim;
    $book_published_year = $_POST['book_published_year'];
    // cek isinya tidak boleh angka
    if ($book_published_year == '') {
        $errors['book_published_year'] = "book_published_year tidak boleh kosong";
    } else {
        if (!preg_match('/^[0-9]{4}$/D', $book_published_year)) {
            $errors['book_published_year'] = "book_published_year format tahun salah";
        }
    }
}

if (!isset($_POST['book_isbn'])) {
    $errors['book_isbn'] = "book_isbn tidak dikirim";
} else {
    // jika book_title dikirim;
    $book_isbn = $_POST['book_isbn'];
    // cek isinya tidak boleh angka
    if ($book_isbn == '') {
        $errors['book_isbn'] = "book_isbn tidak boleh kosong";
    } else {
        if (!preg_match('/^[0-9-]{5,}$/D', $book_isbn)) {
            $errors['book_isbn'] = "book_isbn formatnya harus angka min 5 digit dan simbol -";
        }
    }
}


$statusCover = false;
$namaCover = '';
$fileExt = '';
if (isset($_FILES['book_cover'])) {
    // User memilih file
    if ($_FILES['book_cover']['error'] !== UPLOAD_ERR_NO_FILE) {
        $allowed = ['jpg', 'jpeg', 'png'];
        $fileName = $_FILES['book_cover']['name'];
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if (!in_array($fileExt, $allowed)) {
            $errors['book_cover'] = "File harus jpg atau png";
        } else {
            $statusCover = true; // photo valid, siap disave
        }
    }

}

if (count($errors) > 0) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data tidak valid',
        'errors' => $errors
    ]);
    exit();
}

// proses insert
// $koneksi = mysqli_connect('127.0.0.1', 'root', 'root', 'kampus_26_pagia', '952');
$koneksi = new mysqli('localhost', 'root', '', 'kampus_26_pagia');

if ($koneksi->connect_error) {
    die(json_encode([
        'status' => 'error',
        'msg' => 'Koneksi database gagal'
    ]));
}

if ($statusCover) {
    if ($statusCover) {
        $namaCover = md5(date('dmyhis')) . "." . $fileExt;
        move_uploaded_file($_FILES['book_cover']['tmp_name'], 'img/' . $namaCover);
    }
    $sql = "INSERT INTO buku (title, author, publisher, published_year, isbn, cover) 
    VALUES('$book_title', '$book_author', '$book_publisher', '$book_published_year', '$book_isbn', '$namaCover')";
} else {
    $sql = "INSERT INTO buku (title, author, publisher, published_year, isbn) 
    VALUES('$book_title', '$book_author', '$book_publisher', '$book_published_year', '$book_isbn')";
}
mysqli_query($koneksi, $sql);


echo json_encode([
    'status' => 'success',
    "msg" => "Process success",
    'data' => [
        'id' => $koneksi->insert_id,
        'title' => $book_title,
        'author' => $book_author,
        'publisher' => $book_publisher,
        'published_year' => $book_published_year,
        'isbn' => $book_isbn,
        'cover' => $namaCover,
    ]
]);






