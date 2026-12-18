<?php
// Simpan pesanan katering baru dari create.html dan kirim hasilnya dalam format JSON.
header("Content-Type: application/json; charset=UTF-8");

// API ini hanya menerima POST. Metode lain dijawab 405.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'msg' => 'Method tidak diizinkan']);
    exit();
}

// VALIDASI ISIAN FORM. Kunci errors memakai nama kolom, bukan nama input.
$errors = [];

// Nama acara: 5 sampai 80 karakter setelah spasi di ujung dibuang.
if(!isset($_POST['saji_acara']) || !is_string($_POST['saji_acara'])){
    $errors['acara'] = 'saji_acara is required';
}else{
    $saji_acara = trim($_POST['saji_acara']);
    if(mb_strlen($saji_acara) < 5 || mb_strlen($saji_acara) > 80){
        $errors['acara'] = 'Nama acara harus 5 sampai 80 karakter';
    }
}

// Menu: nilainya harus sama persis dengan salah satu pilihan ENUM.
if(!isset($_POST['saji_menu']) || !is_string($_POST['saji_menu'])){
    $errors['menu'] = 'saji_menu is required';
}else{
    $saji_menu = $_POST['saji_menu'];
    if(!in_array($saji_menu, ['Ayam', 'Ikan', 'Vegetarian'], true)){
        $errors['menu'] = 'Pilih menu Ayam, Ikan, atau Vegetarian';
    }
}

// Jumlah porsi: bilangan bulat 10 sampai 500, kelipatan 10.
if(!isset($_POST['saji_porsi']) || !is_string($_POST['saji_porsi'])){
    $errors['porsi'] = 'saji_porsi is required';
}else{
    $porsi_teks = trim($_POST['saji_porsi']);
    if($porsi_teks == ''){
        $errors['porsi'] = 'Jumlah porsi wajib diisi';
    }elseif(!preg_match('/^[0-9]{1,6}$/D', $porsi_teks)){
        $errors['porsi'] = 'Jumlah porsi harus berupa bilangan bulat';
    }else{
        $saji_porsi = (int) $porsi_teks;
        if($saji_porsi < 10 || $saji_porsi > 500){
            $errors['porsi'] = 'Jumlah porsi harus antara 10 dan 500';
        }elseif($saji_porsi % 10 !== 0){
            $errors['porsi'] = 'Jumlah porsi harus kelipatan 10.';
        }
    }
}

// Kode gedung: tiga huruf kapital, garis miring, lalu satu angka 1 sampai 9.
if(!isset($_POST['saji_gedung']) || !is_string($_POST['saji_gedung'])){
    $errors['gedung'] = 'saji_gedung is required';
}else{
    $saji_gedung = trim($_POST['saji_gedung']);
    if(!preg_match('/^[A-Z]{3}\/[1-9]$/D', $saji_gedung)){
        $errors['gedung'] = 'Kode gedung harus tiga huruf kapital, garis miring, lalu angka 1 sampai 9 (contoh FKM/2)';
    }
}

// Petunjuk antar: 8 sampai 120 karakter.
if(!isset($_POST['saji_arahan']) || !is_string($_POST['saji_arahan'])){
    $errors['arahan'] = 'saji_arahan is required';
}else{
    $saji_arahan = trim($_POST['saji_arahan']);
    if(mb_strlen($saji_arahan) < 8 || mb_strlen($saji_arahan) > 120){
        $errors['arahan'] = 'Petunjuk antar harus 8 sampai 120 karakter';
    }
}

// VALIDASI GAMBAR (opsional)
$statusDenah = false;
$namaDenah = '';

if(isset($_FILES['saji_denah']) && $_FILES['saji_denah']['error'] !== UPLOAD_ERR_NO_FILE){
    $file = $_FILES['saji_denah'];
    // Batas upload_max_filesize bawaan XAMPP adalah 2M, file besar bisa ditolak PHP lebih dulu.
    if($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE){
        $errors['denah'] = 'Ukuran gambar maksimal 2 MB';
    }elseif($file['error'] !== UPLOAD_ERR_OK){
        $errors['denah'] = 'Gambar gagal diunggah';
    }else{
        $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if(!isset($allowed[$fileExt]) || mime_content_type($file['tmp_name']) !== $allowed[$fileExt]){
            $errors['denah'] = 'File harus JPG, JPEG atau PNG';
        }elseif($file['size'] > 2 * 1024 * 1024){
            $errors['denah'] = 'Ukuran gambar maksimal 2 MB';
        }else{
            $statusDenah = true;
        }
    }
}

// Kirim semua kesalahan sekaligus dan hentikan proses sebelum menyimpan.
if(count($errors) > 0){
    http_response_code(400);
    echo json_encode(['status' => 'error', 'msg' => 'Data error', 'errors' => $errors]);
    exit();
}

// Setelah semua isian benar, muat koneksi database dan alamat backend.
include('assets/env.php');

if($statusDenah){
    // Nama acak agar dua file bernama sama tidak saling menimpa.
    $namaDenah = bin2hex(random_bytes(16)) . '.' . $fileExt;
    if(!move_uploaded_file($file['tmp_name'], __DIR__ . '/assets/img/' . $namaDenah)){
        http_response_code(500);
        echo json_encode(['status' => 'error', 'msg' => 'Server error']);
        exit();
    }
}

$sql = "INSERT INTO pesanan_katering (acara, menu, porsi, gedung, arahan, denah) VALUES (?, ?, ?, ?, ?, ?)";
$stmt = mysqli_prepare($koneksi, $sql);
$result = false;
if($stmt){
    $result = mysqli_stmt_execute($stmt, [$saji_acara, $saji_menu, $saji_porsi, $saji_gedung, $saji_arahan, $namaDenah]);
}

// Jika query gagal, hapus gambar baru yang telanjur diunggah.
if(!$result){
    if($statusDenah){
        unlink(__DIR__ . '/assets/img/' . $namaDenah);
    }
    http_response_code(500);
    echo json_encode(['status' => 'error', 'msg' => 'Server error']);
    exit();
}

// Susun URL lengkap agar browser bisa menampilkan gambar.
$urlDenah = '';
if($namaDenah != ''){
    $urlDenah = $base_url . 'assets/img/' . rawurlencode($namaDenah);
}

http_response_code(201);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => [
        'id' => $koneksi->insert_id,
        'acara' => $saji_acara,
        'menu' => $saji_menu,
        'porsi' => $saji_porsi,
        'gedung' => $saji_gedung,
        'arahan' => $saji_arahan,
        'denah' => $namaDenah,
        'denah_url' => $urlDenah
    ]
]);
