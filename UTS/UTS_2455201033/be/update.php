<?php
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] !== 'PUT' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'ID tidak valid'
    ]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $tipe = $_SERVER['CONTENT_TYPE'] ?? '';
    if (str_starts_with($tipe, 'application/x-www-form-urlencoded')) {
        parse_str(file_get_contents('php://input'), $_POST);
    } elseif (function_exists('request_parse_body') && str_starts_with($tipe, 'multipart/form-data;')) {
        [$_POST, $_FILES] = request_parse_body();
    } else {
        http_response_code(415);
        echo json_encode([
            'status' => 'error',
            'msg' => 'Gunakan POST untuk upload gambar atau PUT dengan form-urlencoded'
        ]);
        exit();
    }
}

include('assets/env.php');

$stmtSelect = mysqli_prepare($koneksi, "SELECT id, minuman, resep, takaran, metode, langkah, hasil FROM resep_kopi WHERE id = ?");
if (!$stmtSelect) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

mysqli_stmt_bind_param($stmtSelect, 'i', $id);
if (!mysqli_stmt_execute($stmtSelect)) {
    mysqli_stmt_close($stmtSelect);
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

$resultSelect = mysqli_stmt_get_result($stmtSelect);
$row = $resultSelect ? $resultSelect->fetch_assoc() : null;
mysqli_stmt_close($stmtSelect);

if (!$row) {
    http_response_code(404);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data not found'
    ]);
    exit();
}

$errors = [];

if (!isset($_POST['seduh_minuman']) || !is_string($_POST['seduh_minuman'])) {
    $errors['minuman'] = 'Nama minuman wajib diisi.';
} else {
    $seduh_minuman = trim($_POST['seduh_minuman']);
    if ($seduh_minuman === '' || mb_strlen($seduh_minuman) < 3 || mb_strlen($seduh_minuman) > 50) {
        $errors['minuman'] = 'Nama minuman harus 3 sampai 50 karakter.';
    }
}

if (!isset($_POST['seduh_resep']) || !is_string($_POST['seduh_resep'])) {
    $errors['resep'] = 'Kode resep wajib diisi.';
} else {
    $seduh_resep = $_POST['seduh_resep'];
    if (trim($seduh_resep) === '') {
        $errors['resep'] = 'Kode resep wajib diisi.';
    } elseif (!preg_match('/^[a-z]{3}-[0-9]{2}$/D', $seduh_resep)) {
        if (preg_match('/^[A-Za-z]{3}-[0-9]{2}$/D', $seduh_resep)) {
            $errors['resep'] = 'Tiga huruf pada kode resep harus huruf kecil.';
        } else {
            $errors['resep'] = 'Kode resep harus 3 huruf kecil, tanda hubung, lalu 2 digit.';
        }
    }
}

if (!isset($_POST['seduh_takaran']) || !is_string($_POST['seduh_takaran'])) {
    $errors['takaran'] = 'Takaran kopi wajib diisi.';
} else {
    $seduh_takaran = $_POST['seduh_takaran'];
    if (trim($seduh_takaran) === '') {
        $errors['takaran'] = 'Takaran kopi wajib diisi.';
    } elseif (!preg_match('/^[0-9]+$/D', $seduh_takaran)) {
        $errors['takaran'] = 'Takaran kopi harus berupa bilangan bulat antara 5 sampai 60.';
    } else {
        $takaranInt = (int)$seduh_takaran;
        if ($takaranInt < 5 || $takaranInt > 60) {
            $errors['takaran'] = 'Takaran kopi harus antara 5 sampai 60 gram.';
        }
    }
}

$allowedMetode = ['Tubruk', 'Espreso', 'Filter'];
if (!isset($_POST['seduh_metode']) || !is_string($_POST['seduh_metode'])) {
    $errors['metode'] = 'Metode seduh wajib dipilih.';
} else {
    $seduh_metode = $_POST['seduh_metode'];
    if (trim($seduh_metode) === '') {
        $errors['metode'] = 'Metode seduh wajib dipilih.';
    } elseif (!in_array($seduh_metode, $allowedMetode, true)) {
        $errors['metode'] = 'Metode seduh harus Tubruk, Espreso, atau Filter.';
    }
}

if (!isset($_POST['seduh_langkah']) || !is_string($_POST['seduh_langkah'])) {
    $errors['langkah'] = 'Cara penyajian wajib diisi.';
} else {
    $seduh_langkah = trim($_POST['seduh_langkah']);
    if ($seduh_langkah === '' || mb_strlen($seduh_langkah) < 20 || mb_strlen($seduh_langkah) > 220) {
        $errors['langkah'] = 'Cara penyajian harus 20 sampai 220 karakter.';
    }
}

$statusHasil = false;
$namaHasil = $row['hasil'] ?? '';

if (isset($_FILES['seduh_hasil']) && $_FILES['seduh_hasil']['error'] !== UPLOAD_ERR_NO_FILE) {
    $file = $_FILES['seduh_hasil'];
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        $errors['hasil'] = 'Ukuran gambar maksimal 2 MB.';
    } elseif ($file['error'] !== UPLOAD_ERR_OK) {
        $errors['hasil'] = 'Gambar gagal diunggah.';
    } else {
        $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!isset($allowed[$fileExt]) || mime_content_type($file['tmp_name']) !== $allowed[$fileExt]) {
            $errors['hasil'] = 'File harus JPG, JPEG, atau PNG.';
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $errors['hasil'] = 'Ukuran gambar maksimal 2 MB.';
        } else {
            $statusHasil = true;
        }
    }
}

if (count($errors) > 0) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data error',
        'errors' => $errors
    ]);
    exit();
}

if ($statusHasil) {
    $namaHasil = bin2hex(random_bytes(16)) . '.' . $fileExt;
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/assets/img/' . $namaHasil)) {
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'msg' => 'Server error'
        ]);
        exit();
    }
}

$sql = "
    UPDATE resep_kopi SET minuman = ?, resep = ?, takaran = ?, metode = ?, langkah = ?, hasil = ?
    WHERE id = ?
";

$stmt = mysqli_prepare($koneksi, $sql);
$result = false;
if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'ssisssi', $seduh_minuman, $seduh_resep, $takaranInt, $seduh_metode, $seduh_langkah, $namaHasil, $id);
    $result = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

if (!$result) {
    if ($statusHasil) {
        $uploadedFile = __DIR__ . '/assets/img/' . $namaHasil;
        if (is_file($uploadedFile)) {
            unlink($uploadedFile);
        }
    }
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

if ($statusHasil && !empty($row['hasil'])) {
    $fileLama = __DIR__ . '/assets/img/' . basename($row['hasil']);
    if (is_file($fileLama)) {
        unlink($fileLama);
    }
}

$urlHasil = '';
if ($namaHasil !== '') {
    $urlHasil = $base_url . 'assets/img/' . rawurlencode($namaHasil);
}

http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => [
        'id' => $id,
        'minuman' => $seduh_minuman,
        'resep' => $seduh_resep,
        'takaran' => $takaranInt,
        'metode' => $seduh_metode,
        'langkah' => $seduh_langkah,
        'hasil' => $namaHasil,
        'hasil_url' => $urlHasil
    ]
]);
