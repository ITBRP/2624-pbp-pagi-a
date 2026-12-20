
<?php

header("Content-Type: application/json; charset=UTF-8");

// =====================================
// 1. CEK METHOD REQUEST
// =====================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');

    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);

    exit();
}


// =====================================
// 2. VALIDASI DATA FORM
// =====================================

$errors = [];


// VALIDASI NAMA HEWAN

$titip_hewan = trim($_POST['titip_hewan'] ?? '');

if ($titip_hewan === '') {
    $errors['hewan'] = 'Nama hewan wajib diisi';
} elseif (mb_strlen($titip_hewan) < 2 || mb_strlen($titip_hewan) > 30) {
    $errors['hewan'] = 'Nama hewan harus 2 sampai 30 karakter';
} elseif (!preg_match('/^[\p{L} ]+$/u', $titip_hewan)) {
    $errors['hewan'] = 'Nama hewan hanya boleh berisi huruf dan spasi';
}


// VALIDASI JENIS HEWAN

$titip_jenis = $_POST['titip_jenis'] ?? '';

if (!is_string($titip_jenis) || trim($titip_jenis) === '') {
    $errors['jenis'] = 'Jenis hewan wajib dipilih';
} elseif (!in_array($titip_jenis, ['Kucing', 'Anjing', 'Kelinci'], true)) {
    $errors['jenis'] = 'Jenis hewan harus Kucing, Anjing atau Kelinci';
}


// VALIDASI KODE KANDANG

$titip_kandang = trim($_POST['titip_kandang'] ?? '');

if ($titip_kandang === '') {
    $errors['kandang'] = 'Nomor kandang wajib diisi';

} elseif (!preg_match('/^[A-D][0-9]{2}$/D', $titip_kandang)) {

    if (!preg_match('/^[A-D]/', $titip_kandang)) {
        $errors['kandang'] = 'Blok kandang hanya A sampai D.';
    } else {
        $errors['kandang'] = 'Nomor kandang harus 1 huruf kapital A-D diikuti 2 digit, contoh B07';
    }
}


// VALIDASI LAMA MENGINAP

$titip_malam = trim($_POST['titip_malam'] ?? '');

if ($titip_malam === '') {
    $errors['malam'] = 'Lama menginap wajib diisi';

} elseif (!preg_match('/^[0-9]+$/D', $titip_malam)) {
    $errors['malam'] = 'Lama menginap harus berupa bilangan bulat';

} elseif (strlen($titip_malam) > 6 || (int)$titip_malam < 1 || (int)$titip_malam > 21) {
    $errors['malam'] = 'Lama menginap harus antara 1 sampai 21 malam';
}


// VALIDASI CATATAN PERAWATAN

$titip_perawatan = trim($_POST['titip_perawatan'] ?? '');

if ($titip_perawatan === '') {
    $errors['perawatan'] = 'Catatan perawatan wajib diisi';

} elseif (mb_strlen($titip_perawatan) < 10 || mb_strlen($titip_perawatan) > 150) {
    $errors['perawatan'] = 'Catatan perawatan harus 10 sampai 150 karakter';
}


// =====================================
// 3. VALIDASI FOTO
// =====================================

$statusFoto = false;
$namaFoto = '';
$fileExt = '';

if (isset($_FILES['titip_foto']) && is_array($_FILES['titip_foto']['error'])) {

    $errors['foto'] = 'File foto tidak valid';

} elseif (isset($_FILES['titip_foto']) && $_FILES['titip_foto']['error'] !== UPLOAD_ERR_NO_FILE) {

    $file = $_FILES['titip_foto'];

    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {

        $errors['foto'] = 'Ukuran foto maksimal 2 MB';

    } elseif ($file['error'] !== UPLOAD_ERR_OK) {

        $errors['foto'] = 'Foto gagal diunggah';

    } else {

        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($fileExt, ['jpg', 'jpeg', 'png'], true)) {

            $errors['foto'] = 'File harus JPG, JPEG atau PNG';

        } elseif ($file['size'] > 2 * 1024 * 1024) {

            $errors['foto'] = 'Ukuran foto maksimal 2 MB';

        } else {

            $info = @getimagesize($file['tmp_name']);

            if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {

                $errors['foto'] = 'File harus JPG, JPEG atau PNG';

            } else {

                $statusFoto = true;
                $fileExt = ($info[2] === IMAGETYPE_PNG) ? 'png' : 'jpg';

            }
        }
    }

} elseif (isset($_POST['titip_foto']) && is_string($_POST['titip_foto']) && trim($_POST['titip_foto']) !== '') {

    $errors['foto'] = 'Foto harus dikirim sebagai file';
}


// =====================================
// 4. KIRIM PESAN VALIDASI
// =====================================

if (!empty($errors)) {

    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Data error',
        'errors' => $errors
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    exit();
}


// =====================================
// 5. KONEKSI DATABASE
// =====================================

include('assets/env.php');


// =====================================
// 6. UPLOAD FOTO
// =====================================

if ($statusFoto) {

    $namaFoto = bin2hex(random_bytes(16)) . '.' . $fileExt;

    $folderFoto = __DIR__ . '/assets/img/';

    if (!is_dir($folderFoto)) {
        mkdir($folderFoto, 0777, true);
    }

    if (!move_uploaded_file($file['tmp_name'], $folderFoto . $namaFoto)) {

        http_response_code(500);

        echo json_encode([
            'status' => 'error',
            'msg' => 'Foto gagal disimpan'
        ]);

        exit();
    }
}


// =====================================
// 7. INSERT DATA KE DATABASE
// =====================================

$sql = "INSERT INTO penitipan_hewan
        (hewan, jenis, kandang, malam, perawatan, foto)
        VALUES (?, ?, ?, ?, ?, ?)";

try {

    $stmt = mysqli_prepare($koneksi, $sql);

    if (!$stmt) {
        throw new Exception('Query gagal disiapkan');
    }

    $malam = (int)$titip_malam;

    mysqli_stmt_bind_param(
        $stmt,
        "sssiss",
        $titip_hewan,
        $titip_jenis,
        $titip_kandang,
        $malam,
        $titip_perawatan,
        $namaFoto
    );

    $result = mysqli_stmt_execute($stmt);

    if (!$result) {
        throw new Exception('Data gagal disimpan');
    }

    $id = mysqli_insert_id($koneksi);

    mysqli_stmt_close($stmt);

} catch (Throwable $e) {

    if ($statusFoto && $namaFoto !== '') {
        $pathFoto = __DIR__ . '/assets/img/' . $namaFoto;

        if (file_exists($pathFoto)) {
            unlink($pathFoto);
        }
    }

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);

    exit();
}


// =====================================
// 8. URL FOTO
// =====================================

$urlFoto = '';

if ($namaFoto !== '') {
    $urlFoto = $base_url . 'assets/img/' . rawurlencode($namaFoto);
}


// =====================================
// 9. RESPONS BERHASIL
// =====================================

http_response_code(201);

echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => [
        'id' => $id,
        'hewan' => $titip_hewan,
        'jenis' => $titip_jenis,
        'kandang' => $titip_kandang,
        'malam' => $malam,
        'perawatan' => $titip_perawatan,
        'foto' => $namaFoto,
        'foto_url' => $urlFoto
    ]
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

?>
