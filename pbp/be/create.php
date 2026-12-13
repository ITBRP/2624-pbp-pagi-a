<?php
// Simpan buku baru dari form create.html dan kirim hasilnya dalam format JSON.
// Header ini memberi tahu jQuery bahwa isi respons berupa JSON dengan teks UTF-8.
header("Content-Type: application/json; charset=UTF-8");

// API ini menerima POST untuk menambah data.
// Jika metode lain dipakai, kirim status 405. exit() menghentikan PHP agar proses di bawah tidak ikut berjalan.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    // json_encode mengubah array PHP menjadi teks JSON. echo mengirimnya ke pemanggil API.
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// VALIDASI ISIAN FORM
// PHP membaca nilai input dengan name="book_title" dari $_POST['book_title'].
// Kumpulkan pesan per kolom. Jika book_title salah, kirim pesannya dengan kunci title.
$errors = [];

// isset memeriksa apakah data tersedia. is_string memastikan nilainya berbentuk teks.
// Tanda ! membalik hasil pemeriksaan. Dengan ||, satu syarat yang gagal sudah cukup untuk mencatat kesalahan.
// Judul harus berisi 3 sampai 150 karakter setelah spasi di kedua ujung dibuang.
if(!isset($_POST['book_title']) || !is_string($_POST['book_title'])){
    $errors['title'] = 'book_title is required';
}else{
    $book_title = trim($_POST['book_title']);
    // trim membuang spasi di ujung isian. mb_strlen menghitung karakter, termasuk huruf seperti é.
    if(mb_strlen($book_title) < 3 || mb_strlen($book_title) > 150){
        $errors['title'] = 'Judul harus 3 sampai 150 karakter';
    }
}

// Nama penulis wajib diisi dan maksimal 100 karakter. Pola \d mencari angka yang dilarang dalam nama.
if(!isset($_POST['book_author']) || !is_string($_POST['book_author'])){
    $errors['author'] = 'book_author is required';
}else{
    $book_author = trim($_POST['book_author']);
    if($book_author == '' || mb_strlen($book_author) > 100 || preg_match('/\d/u', $book_author)){
        $errors['author'] = 'Nama penulis wajib diisi, maksimal 100 karakter dan tanpa angka';
    }
}

// Periksa nama penerbit setelah trim agar isian yang hanya berisi spasi dianggap kosong.
if(!isset($_POST['book_publisher']) || !is_string($_POST['book_publisher'])){
    $errors['publisher'] = 'book_publisher is required';
}else{
    $book_publisher = trim($_POST['book_publisher']);
    if($book_publisher == '' || mb_strlen($book_publisher) > 100){
        $errors['publisher'] = 'Penerbit wajib diisi dan maksimal 100 karakter';
    }
}

// Tahun terbit harus terdiri dari empat digit dan berada dalam rentang 1901 sampai 2155.
if(!isset($_POST['book_published_year']) || !is_string($_POST['book_published_year'])){
    $errors['published_year'] = 'book_published_year is required';
}else{
    $book_published_year = $_POST['book_published_year'];
    // preg_match memeriksa pola. ^ dan $ membatasi seluruh isian, sedangkan [0-9]{4} berarti tepat empat digit.
    if(!preg_match('/^[0-9]{4}$/D', $book_published_year) || $book_published_year < 1901 || $book_published_year > 2155){
        $errors['published_year'] = 'Tahun terbit harus 4 digit antara 1901 dan 2155';
    }
}

// ISBN boleh memuat angka dan tanda hubung, dengan panjang 10 sampai 20 karakter.
if(!isset($_POST['book_isbn']) || !is_string($_POST['book_isbn'])){
    $errors['isbn'] = 'book_isbn is required';
}else{
    $book_isbn = $_POST['book_isbn'];
    // [0-9-] menerima digit atau tanda hubung. {10,20} membatasi jumlah karakter.
    // Pola kedua memastikan ada setidaknya satu angka. Deretan tanda hubung saja akan ditolak.
    if(!preg_match('/^[0-9-]{10,20}$/D', $book_isbn) || !preg_match('/[0-9]/', $book_isbn)){
        $errors['isbn'] = 'ISBN harus 10 sampai 20 karakter, hanya angka dan tanda hubung';
    }
}

// VALIDASI GAMBAR
// $statusCover baru bernilai true setelah gambar lolos pemeriksaan.
$statusCover = false;
// Tanpa gambar, simpan nama file sebagai teks kosong.
$namaCover = '';

// PHP menyimpan informasi unggahan di $_FILES. Lewati pemeriksaan jika pengguna tidak memilih file.
if(isset($_FILES['book_cover']) && $_FILES['book_cover']['error'] !== UPLOAD_ERR_NO_FILE){
    // Gunakan $file untuk membaca nama asli, lokasi sementara, dan status unggahan ini.
    $file = $_FILES['book_cover'];
    // UPLOAD_ERR_OK menandakan PHP berhasil menerima file. Setelah itu periksa isinya.
    if($file['error'] !== UPLOAD_ERR_OK){
        $errors['cover'] = 'Gambar gagal diunggah';
    }else{
        // Cocokkan ekstensi dengan jenis file yang terbaca dari isi gambar.
        $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
        // Ambil ekstensi lalu ubah ke huruf kecil agar JPG dan jpg diperiksa dengan aturan yang sama.
        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        // mime_content_type membaca file sementara. Mengganti nama file lain menjadi .jpg saja tidak cukup.
        if(!isset($allowed[$fileExt]) || mime_content_type($file['tmp_name']) !== $allowed[$fileExt]){
            $errors['cover'] = 'File harus JPG, JPEG atau PNG';
        }else{
            $statusCover = true;
        }
    }
}

// Kirim semua kesalahan sekaligus dan hentikan proses sebelum menyimpan perubahan.
if(count($errors) > 0){
    // Status 400 memicu fungsi error di jQuery. Form menampilkan pesan di bawah isian yang salah.
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data error',
        'errors' => $errors
    ]);
    exit();
}

// Setelah semua isian benar, muat koneksi database dan alamat backend dari env.php.
include('assets/env.php');

if($statusCover){
    // random_bytes membuat 16 byte acak. bin2hex mengubahnya menjadi 32 karakter untuk nama file baru.
    // Dengan nama ini, dua foto yang sama-sama bernama foto.jpg bisa disimpan tanpa saling menimpa.
    $namaCover = bin2hex(random_bytes(16)) . '.' . $fileExt;
    // __DIR__ menunjuk ke folder be. Pindahkan file sementara ke assets/img sebelum menyimpan namanya di database.
    if(!move_uploaded_file($file['tmp_name'], __DIR__ . '/assets/img/' . $namaCover)){
        http_response_code(500);
        echo json_encode(['status' => 'error', 'msg' => 'Gambar gagal disimpan']);
        exit();
    }
}

// INSERT menambah satu baris di tabel buku. Setiap tanda tanya menampung nilai untuk satu kolom.
$sql = "
    INSERT INTO buku (title, author, publisher, published_year, isbn, cover)
    VALUES (?, ?, ?, ?, ?, ?)
";

// mysqli_prepare menyiapkan pola query. Nilai dari form dikirim terpisah agar diperlakukan sebagai data.
$stmt = mysqli_prepare($koneksi, $sql);
// Mulai dengan false agar kegagalan menyiapkan query juga ditangani oleh pemeriksaan di bawah.
$result = false;
if($stmt){
    // mysqli_stmt_execute menjalankan query dengan nilai dari array di bawah.
    // Isi tanda tanya sesuai urutan kolom. Nilai pertama, $book_title, masuk ke kolom title.
    $result = mysqli_stmt_execute($stmt, [$book_title, $book_author, $book_publisher, $book_published_year, $book_isbn, $namaCover]);
}

// Jika query gagal, hapus gambar baru yang telanjur diunggah.
if(!$result){
    if($statusCover){
        // unlink menghapus file dari penyimpanan karena namanya gagal disimpan ke database.
        unlink(__DIR__ . '/assets/img/' . $namaCover);
    }
    // Kode MySQL 1062 berarti nilai unik sudah ada. Tampilkan pesan ini di bawah input ISBN.
    if($koneksi->errno == 1062){
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'msg' => 'Data error',
            'errors' => ['isbn' => 'ISBN sudah digunakan']
        ]);
        exit();
    }
    // Kembalikan status 500 jika server gagal menyimpan data.
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Database menyimpan nama file. Susun URL lengkap agar browser bisa menampilkan gambar.
$urlCover = '';
if($namaCover != ''){
    // rawurlencode mengubah karakter khusus pada nama file agar dapat digunakan dalam URL.
    $urlCover = $base_url . 'assets/img/' . rawurlencode($namaCover);
}

// Status 201 berarti data baru berhasil dibuat. Kirim kembali data tersebut sebagai JSON.
http_response_code(201);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => [
        // insert_id berisi ID yang baru dibuat MySQL untuk baris ini.
        'id' => $koneksi->insert_id,
        'title' => $book_title,
        'author' => $book_author,
        'publisher' => $book_publisher,
        'published_year' => $book_published_year,
        'isbn' => $book_isbn,
        'cover' => $namaCover,
        'cover_url' => $urlCover
    ]
]);
