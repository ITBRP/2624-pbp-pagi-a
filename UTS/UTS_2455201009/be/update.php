<?php
// Ubah pesanan katering berdasarkan ?id=. Form mengirim multipart/form-data lewat POST.
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'msg' => 'Method tidak diizinkan']);
    exit();
}

if(!isset($_GET['id']) || !is_string($_GET['id']) || !preg_match('/^[1-9][0-9]*$/D', $_GET['id'])){
    http_response_code(400);
    echo json_encode(['status' => 'error', 'msg' => 'ID tidak valid']);
    exit();
}
$id = (int) $_GET['id'];

// VALIDASI ISIAN FORM (sama dengan create.php)
$errors = [];

if(!isset($_POST['saji_acara']) || !is_string($_POST['saji_acara'])){
    $errors['acara'] = 'saji_acara is required';
}else{
    $saji_acara = trim($_POST['saji_acara']);
    if(mb_strlen($saji_acara) < 5 || mb_strlen($saji_acara) > 80){
        $errors['acara'] = 'Nama acara harus 5 sampai 80 karakter';
    }
}

if(!isset($_POST['saji_menu']) || !is_string($_POST['saji_menu'])){
    $errors['menu'] = 'saji_menu is required';
}else{
    $saji_menu = $_POST['saji_menu'];
    if(!in_array($saji_menu, ['Ayam', 'Ikan', 'Vegetarian'], true)){
        $errors['menu'] = 'Pilih menu Ayam, Ikan, atau Vegetarian';
    }
}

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

if(!isset($_POST['saji_gedung']) || !is_string($_POST['saji_gedung'])){
    $errors['gedung'] = 'saji_gedung is required';
}else{
    $saji_gedung = trim($_POST['saji_gedung']);
    if(!preg_match('/^[A-Z]{3}\/[1-9]$/D', $saji_gedung)){
        $errors['gedung'] = 'Kode gedung harus tiga huruf kapital, garis miring, lalu angka 1 sampai 9 (contoh FKM/2)';
    }
}

if(!isset($_POST['saji_arahan']) || !is_string($_POST['saji_arahan'])){
    $errors['arahan'] = 'saji_arahan is required';
}else{
    $saji_arahan = trim($_POST['saji_arahan']);
    if(mb_strlen($saji_arahan) < 8 || mb_strlen($saji_arahan) > 120){
        $errors['arahan'] = 'Petunjuk antar harus 8 sampai 120 karakter';
    }
}

// Gambar opsional. Tanpa file baru, gambar lama dipertahankan.
$statusDenah = false;

if(isset($_FILES['saji_denah']) && $_FILES['saji_denah']['error'] !== UPLOAD_ERR_NO_FILE){
    $file = $_FILES['saji_denah'];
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

if(count($errors) > 0){
    http_response_code(400);
    echo json_encode(['status' => 'error', 'msg' => 'Data error', 'errors' => $errors]);
    exit();
}

include('assets/env.php');

// Ambil data lama untuk memastikan ID ada dan mengetahui gambar lama.
$stmt = mysqli_prepare($koneksi, "SELECT denah FROM pesanan_katering WHERE id = ?");
$ok = false;
if($stmt){
    $ok = mysqli_stmt_execute($stmt, [$id]);
}
if(!$ok){
    http_response_code(500);
    echo json_encode(['status' => 'error', 'msg' => 'Server error']);
    exit();
}
$lama = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if(!$lama){
    http_response_code(404);
    echo json_encode(['status' => 'error', 'msg' => 'Data not found']);
    exit();
}
$denahLama = $lama['denah'] === null ? '' : $lama['denah'];

// Tanpa file baru, nama gambar lama tetap dipakai.
$namaDenah = $denahLama;
if($statusDenah){
    $namaDenah = bin2hex(random_bytes(16)) . '.' . $fileExt;
    if(!move_uploaded_file($file['tmp_name'], __DIR__ . '/assets/img/' . $namaDenah)){
        http_response_code(500);
        echo json_encode(['status' => 'error', 'msg' => 'Server error']);
        exit();
    }
}

$sql = "UPDATE pesanan_katering SET acara = ?, menu = ?, porsi = ?, gedung = ?, arahan = ?, denah = ? WHERE id = ?";
$stmt = mysqli_prepare($koneksi, $sql);
$result = false;
if($stmt){
    $result = mysqli_stmt_execute($stmt, [$saji_acara, $saji_menu, $saji_porsi, $saji_gedung, $saji_arahan, $namaDenah, $id]);
}

if(!$result){
    if($statusDenah){
        unlink(__DIR__ . '/assets/img/' . $namaDenah);
    }
    http_response_code(500);
    echo json_encode(['status' => 'error', 'msg' => 'Server error']);
    exit();
}

// Hapus gambar lama hanya setelah perubahan berhasil disimpan.
if($statusDenah && $denahLama != ''){
    $pathLama = __DIR__ . '/assets/img/' . $denahLama;
    if(is_file($pathLama)){
        unlink($pathLama);
    }
}

http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => [
        'id' => $id,
        'acara' => $saji_acara,
        'menu' => $saji_menu,
        'porsi' => $saji_porsi,
        'gedung' => $saji_gedung,
        'arahan' => $saji_arahan,
        'denah' => $namaDenah,
        'denah_url' => $namaDenah != '' ? $base_url . 'assets/img/' . rawurlencode($namaDenah) : ''
    ]
]);
