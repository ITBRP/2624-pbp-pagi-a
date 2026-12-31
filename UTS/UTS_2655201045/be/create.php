<?php
header("Content-Type: application/json; charset=UTF-8");

// ini tuh untuk metode POST 
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// ini bagian validasi input form
$errors = [];

// untuk tiket
if (!isset($_POST['servis_tiket']) || !is_string($_POST['servis_tiket']) || trim($_POST['servis_tiket']) == '') {
    $errors['tiket'] = 'Nomor tiket wajib diisi';
} else {
    $servis_tiket = $_POST['servis_tiket'];
    if (!preg_match('/^S\/[0-9]{4}$/D', $servis_tiket)) {
        $errors['tiket'] = 'Tiket harus diawali huruf S kapital, /, lalu 4 angka';
    }
}

// untuk diameter roda
if (!isset($_POST['servis_roda']) || !is_string($_POST['servis_roda']) || trim($_POST['servis_roda']) == '') {
    $errors['roda'] = 'Diameter roda wajib diisi';
} else {
    $servis_roda = $_POST['servis_roda'];
    if (!preg_match('/^[0-9]+$/D', $servis_roda)) {
        $errors['roda'] = 'Diameter roda harus berupa bilangan bulat';
    } elseif ($servis_roda < 12) {
        $errors['roda'] = 'Ukuran roda minimal 12 inci.';
    } elseif ($servis_roda > 29) {
        $errors['roda'] = 'Ukuran roda maksimal 29 inci.';
    }
}

// untuk nama pemiliknya
if (!isset($_POST['servis_pemilik']) || !is_string($_POST['servis_pemilik']) || trim($_POST['servis_pemilik']) == '') {
    $errors['pemilik'] = 'Nama pemilik wajib diisi';
} else {
    $servis_pemilik = trim($_POST['servis_pemilik']);
    if (mb_strlen($servis_pemilik) < 3 || mb_strlen($servis_pemilik) > 55 || !preg_match('/^[\p{L} ]+$/u', $servis_pemilik)) {
        $errors['pemilik'] = 'Nama pemilik harus 3 sampai 55 karakter, hanya huruf dan spasi';
    }
}

// servis layanan
if (!isset($_POST['servis_layanan']) || !is_string($_POST['servis_layanan']) || trim($_POST['servis_layanan']) == '') {
    $errors['layanan'] = 'Jenis servis wajib dipilih';
} else {
    $servis_layanan = $_POST['servis_layanan'];
    if (!in_array($servis_layanan, ['Rem', 'Rantai', 'Ban'], true)) {
        $errors['layanan'] = 'Jenis servis harus Rem, Rantai, atau Ban';
    }
}

//servis keluhan
if (!isset($_POST['servis_keluhan']) || !is_string($_POST['servis_keluhan']) || trim($_POST['servis_keluhan']) == '') {
    $errors['keluhan'] = 'Keluhan wajib diisi';
} else {
    $servis_keluhan = trim($_POST['servis_keluhan']);
    if (mb_strlen($servis_keluhan) < 12 || mb_strlen($servis_keluhan) > 180) {
        $errors['keluhan'] = 'Keluhan harus 12 sampai 180 karakter';
    }
}

// validasi foto (opsional)
$statusFoto = false;
$namaFoto = '';

if (isset($_FILES['servis_foto']) && $_FILES['servis_foto']['error'] !== UPLOAD_ERR_NO_FILE) {
    $file = $_FILES['servis_foto'];
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        $errors['foto'] = 'Ukuran gambar maksimal 2 MB';
    } elseif ($file['error'] !== UPLOAD_ERR_OK) {
        $errors['foto'] = 'Gambar gagal diunggah';
    } else {
        $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!isset($allowed[$fileExt]) || mime_content_type($file['tmp_name']) !== $allowed[$fileExt]) {
            $errors['foto'] = 'File harus JPG, JPEG atau PNG';
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $errors['foto'] = 'Ukuran gambar maksimal 2 MB';
        } else {
            $statusFoto = true;
        }
    }
}

// ini kalo ada error validasi kirim respon 400
if (count($errors) > 0) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data error',
        'errors' => $errors
    ]);
    exit();
}

include('assets/env.php');

if ($statusFoto) {
    $namaFoto = bin2hex(random_bytes(16)) . '.' . $fileExt;
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/assets/img/' . $namaFoto)) {
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'msg' => 'Server error'
        ]);
        exit();
    }
}

$sql = "
    INSERT INTO servis_sepeda (tiket, roda, pemilik, layanan, keluhan, foto)
    VALUES (?, ?, ?, ?, ?, ?)
";

$stmt = mysqli_prepare($koneksi, $sql);
$result = false;
if ($stmt) {
    $result = mysqli_stmt_execute($stmt, [$servis_tiket, $servis_roda, $servis_pemilik, $servis_layanan, $servis_keluhan, $namaFoto]);
}

if (!$result) {
    if ($statusFoto) {
        unlink(__DIR__ . '/assets/img/' . $namaFoto);
    }
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

$urlFoto = '';
if ($namaFoto != '') {
    $urlFoto = $base_url . 'assets/img/' . rawurlencode($namaFoto);
}

http_response_code(201);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => [
        'id' => $koneksi->insert_id,
        'tiket' => $servis_tiket,
        'roda' => (int)$servis_roda,
        'pemilik' => $servis_pemilik,
        'layanan' => $servis_layanan,
        'keluhan' => $servis_keluhan,
        'foto' => $namaFoto,
        'foto_url' => $urlFoto
    ]
]);
