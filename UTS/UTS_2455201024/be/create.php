<?php
// Simpan data penyewa stan baru dan kirim hasilnya dalam format JSON.
// Header ini memberi tahu jQuery bahwa isi respons berupa JSON dengan teks UTF-8.
header("Content-Type: application/json; charset=UTF-8");

// API ini menerima POST untuk menambah data.
// Jika metode lain dipakai, kirim status 405.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// VALIDASI ISIAN FORM
// Kumpulkan semua pesan kesalahan per kolom.
$errors = [];

// Kode stan wajib diisi dengan format huruf A-F, tanda titik dua, dan dua angka.
if (!isset($_POST['stan_blok']) || !is_string($_POST['stan_blok'])) {
    $errors['blok'] = 'stan_blok is required';
} else {
    $stan_blok = trim($_POST['stan_blok']);

    // Pola [A-F] menerima huruf kapital A sampai F.
    // Pola [0-9]{2} menerima tepat dua angka.
    if (!preg_match('/^[A-F]:[0-9]{2}$/D', $stan_blok)) {
        $errors['blok'] = 'Format kode stan harus seperti C:14';
    }
}

// Jumlah meja wajib berupa bilangan bulat antara 1 sampai 4.
if (!isset($_POST['stan_meja']) || !is_string($_POST['stan_meja'])) {
    $errors['meja'] = 'stan_meja is required';
} else {
    $stan_meja = trim($_POST['stan_meja']);

    // Regex memastikan input hanya berupa satu angka dari 1 sampai 4.
    if (!preg_match('/^[1-4]$/D', $stan_meja)) {
        $errors['meja'] = 'Jumlah meja harus bilangan bulat antara 1 sampai 4';
    }
}

// Nama usaha wajib diisi dan memiliki panjang 3 sampai 65 karakter.
if (!isset($_POST['stan_usaha']) || !is_string($_POST['stan_usaha'])) {
    $errors['usaha'] = 'stan_usaha is required';
} else {
    $stan_usaha = trim($_POST['stan_usaha']);

    if ($stan_usaha == '' ||
        mb_strlen($stan_usaha) < 3 ||
        mb_strlen($stan_usaha) > 65) {

        $errors['usaha'] = 'Nama usaha harus 3 sampai 65 karakter';
    }
}

// Bidang usaha hanya menerima tiga pilihan yang sudah ditentukan.
if (!isset($_POST['stan_bidang']) || !is_string($_POST['stan_bidang'])) {
    $errors['bidang'] = 'stan_bidang is required';
} else {
    $stan_bidang = trim($_POST['stan_bidang']);

    $pilihanBidang = ['Kuliner', 'Kerajinan', 'Busana'];

    if (!in_array($stan_bidang, $pilihanBidang, true)) {
        $errors['bidang'] = 'Bidang usaha harus Kuliner, Kerajinan, atau Busana';
    }
}

// Sambungan listrik hanya menerima pilihan Ya atau Tidak.
if (!isset($_POST['stan_listrik']) || !is_string($_POST['stan_listrik'])) {
    $errors['listrik'] = 'stan_listrik is required';
} else {
    $stan_listrik = trim($_POST['stan_listrik']);

    $pilihanListrik = ['Ya', 'Tidak'];

    if (!in_array($stan_listrik, $pilihanListrik, true)) {
        $errors['listrik'] = 'Sambungan listrik harus Ya atau Tidak';
    }
}

// VALIDASI LOGO
// Logo bersifat opsional. Jika tidak ada gambar, nama file tetap kosong.
$statusLogo = false;
$namaLogo = '';

if (isset($_FILES['stan_logo']) &&
    $_FILES['stan_logo']['error'] !== UPLOAD_ERR_NO_FILE) {

    // Ambil informasi file yang dikirim melalui form.
    $file = $_FILES['stan_logo'];

    // Periksa apakah proses upload berhasil.
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors['logo'] = 'Gambar gagal diunggah';
    } else {

        // Periksa ukuran gambar. Maksimal 2 MB.
        if ($file['size'] > 2 * 1024 * 1024) {
            $errors['logo'] = 'Ukuran gambar maksimal 2 MB';
        } else {

            // Periksa ekstensi file.
            $allowed = [
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png' => 'image/png'
            ];

            $fileExt = strtolower(
                pathinfo($file['name'], PATHINFO_EXTENSION)
            );

            // Periksa tipe MIME berdasarkan isi file.
            $mime = mime_content_type($file['tmp_name']);

            if (!isset($allowed[$fileExt]) ||
                $mime !== $allowed[$fileExt] ||
                getimagesize($file['tmp_name']) === false) {

                $errors['logo'] = 'Logo harus JPG, JPEG, atau PNG';
            } else {
                $statusLogo = true;
            }
        }
    }
}

// Jika terdapat kesalahan validasi, kirim seluruh pesan kesalahan.
// Proses penyimpanan tidak dilakukan jika masih ada input yang salah.
if (count($errors) > 0) {
    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Data error',
        'errors' => $errors
    ]);

    exit();
}

// Setelah semua input benar, muat koneksi database dari env.php.
include('assets/env.php');

// UPLOAD GAMBAR
if ($statusLogo) {

    // Buat nama file acak agar tidak terjadi bentrok nama gambar.
    $namaLogo = bin2hex(random_bytes(16)) . '.' . $fileExt;

    // Tentukan lokasi penyimpanan gambar.
    $folderUpload = __DIR__ . '/assets/img/';

    // Pastikan folder penyimpanan tersedia.
    if (!is_dir($folderUpload)) {
        if (!mkdir($folderUpload, 0775, true)) {
            http_response_code(500);

            echo json_encode([
                'status' => 'error',
                'msg' => 'Folder gambar gagal dibuat'
            ]);

            exit();
        }
    }

    // Pindahkan gambar dari lokasi sementara ke folder assets/img.
    if (!move_uploaded_file(
        $file['tmp_name'],
        $folderUpload . $namaLogo
    )) {
        http_response_code(500);

        echo json_encode([
            'status' => 'error',
            'msg' => 'Gambar gagal disimpan'
        ]);

        exit();
    }
}

// INSERT DATA KE DATABASE
// Tanda tanya digunakan sebagai tempat nilai yang akan dimasukkan.
$sql = "
    INSERT INTO stan_bazar
    (blok, meja, usaha, bidang, listrik, logo)
    VALUES (?, ?, ?, ?, ?, ?)
";

// Siapkan query menggunakan mysqli_prepare.
$stmt = mysqli_prepare($koneksi, $sql);

// Jalankan query dengan data yang sudah divalidasi.
$result = false;

if ($stmt) {

    // mysqli_stmt_execute menerima nilai sesuai urutan tanda tanya.
    $result = mysqli_stmt_execute($stmt, [
        $stan_blok,
        (int) $stan_meja,
        $stan_usaha,
        $stan_bidang,
        $stan_listrik,
        $namaLogo
    ]);
}

// Jika penyimpanan gagal, hapus gambar yang sudah terlanjur diunggah.
if (!$result) {

    if ($statusLogo) {
        unlink(__DIR__ . '/assets/img/' . $namaLogo);
    }

    // Kirim status 500 jika terjadi kesalahan pada database.
    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);

    exit();
}

// Ambil ID data yang baru saja dibuat oleh MySQL.
$id = mysqli_insert_id($koneksi);

// Tutup statement setelah query berhasil dijalankan.
mysqli_stmt_close($stmt);

// Susun URL gambar agar dapat ditampilkan oleh frontend.
$logoUrl = '';

if ($namaLogo != '') {

    $scheme = (
        !empty($_SERVER['HTTPS']) &&
        $_SERVER['HTTPS'] !== 'off'
    ) ? 'https' : 'http';

    $baseUrl = $scheme . '://' . $_SERVER['HTTP_HOST'] .
        rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/';

    $logoUrl = $baseUrl . 'assets/img/' . rawurlencode($namaLogo);
}

// Status 201 menandakan data penyewa berhasil ditambahkan.
http_response_code(201);

echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => [
        'id' => $id,
        'blok' => $stan_blok,
        'meja' => (int) $stan_meja,
        'usaha' => $stan_usaha,
        'bidang' => $stan_bidang,
        'listrik' => $stan_listrik,
        'logo' => $namaLogo,
        'logo_url' => $logoUrl
    ]
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
