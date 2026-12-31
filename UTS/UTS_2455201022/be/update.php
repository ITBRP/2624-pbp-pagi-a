
<?php

header("Content-Type: application/json; charset=UTF-8");

// ==================================================
// 1. PEMERIKSAAN METHOD
// ==================================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);

    exit();
}

// ==================================================
// 2. VALIDASI ID
// ==================================================

if (
    !isset($_GET['id']) ||
    !is_string($_GET['id']) ||
    !preg_match('/^[1-9][0-9]*$/D', $_GET['id']) ||
    filter_var($_GET['id'], FILTER_VALIDATE_INT) === false
) {
    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'msg' => 'ID tidak valid'
    ]);

    exit();
}

$id = (int) $_GET['id'];

// ==================================================
// 3. KONEKSI DATABASE
// ==================================================

require_once __DIR__ . '/assets/env.php';

// ==================================================
// 4. CEK DATA LAMA
// ==================================================

$sql = "SELECT * FROM laporan_temuan WHERE id = ?";

$stmt = mysqli_prepare($koneksi, $sql);

if (!$stmt) {
    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);

    exit();
}

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$dataLama = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$dataLama) {
    http_response_code(404);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Data not found'
    ]);

    exit();
}

// ==================================================
// 5. VALIDASI INPUT
// ==================================================

$errors = [];

// Nama benda
if (!isset($_POST['temu_benda']) ||
    !is_string($_POST['temu_benda'])) {

    $errors['benda'] = 'Nama benda wajib diisi.';

} else {

    $benda = trim($_POST['temu_benda']);

    if ($benda === '') {
        $errors['benda'] = 'Nama benda wajib diisi.';

    } elseif (
        mb_strlen($benda) < 3 ||
        mb_strlen($benda) > 45 ||
        !preg_match('/^[a-zA-Z0-9 ]+$/D', $benda)
    ) {
        $errors['benda'] =
            'Nama benda harus 3-45 karakter dan hanya boleh huruf, angka, serta spasi.';
    }
}

// Jumlah
if (!isset($_POST['temu_jumlah']) ||
    !is_string($_POST['temu_jumlah'])) {

    $errors['jumlah'] = 'Jumlah benda wajib diisi.';

} else {

    $jumlahInput = trim($_POST['temu_jumlah']);

    if ($jumlahInput === '') {
        $errors['jumlah'] = 'Jumlah benda wajib diisi.';

    } elseif (
        !preg_match('/^[0-9]+$/D', $jumlahInput) ||
        (int)$jumlahInput < 1 ||
        (int)$jumlahInput > 15
    ) {
        $errors['jumlah'] =
            'Jumlah harus bilangan bulat antara 1 sampai 15.';

    } else {
        $jumlah = (int)$jumlahInput;
    }
}

// Lokasi
if (!isset($_POST['temu_lokasi']) ||
    !is_string($_POST['temu_lokasi'])) {

    $errors['lokasi'] = 'Kode lokasi wajib diisi.';

} else {

    $lokasi = trim($_POST['temu_lokasi']);

    if ($lokasi === '') {
        $errors['lokasi'] = 'Kode lokasi wajib diisi.';

    } elseif (!preg_match('/^[A-Z]-[1-6]-[0-9]{2}$/D', $lokasi)) {
        $errors['lokasi'] =
            'Format lokasi harus satu huruf kapital, tanda hubung, lantai 1-6, tanda hubung, dan dua digit. Contoh: A-2-08.';
    }
}

// Ciri khusus
if (!isset($_POST['temu_ciri']) ||
    !is_string($_POST['temu_ciri'])) {

    $errors['ciri'] = 'Ciri khusus wajib diisi.';

} else {

    $ciri = trim($_POST['temu_ciri']);

    if ($ciri === '') {
        $errors['ciri'] = 'Ciri khusus wajib diisi.';

    } elseif (
        mb_strlen($ciri) < 10 ||
        mb_strlen($ciri) > 160
    ) {
        $errors['ciri'] =
            'Ciri khusus harus 10-160 karakter.';
    }
}

// Status
if (!isset($_POST['temu_status']) ||
    !is_string($_POST['temu_status'])) {

    $errors['status'] = 'Status pengambilan wajib dipilih.';

} else {

    $status = $_POST['temu_status'];

    if (!in_array($status, ['Disimpan', 'Diambil'], true)) {
        $errors['status'] =
            'Status hanya boleh Disimpan atau Diambil.';
    }
}

// ==================================================
// 6. VALIDASI GAMBAR BARU
// ==================================================

$namaBukti = $dataLama['bukti'];
$fileBaru = null;
$fileExt = '';

if (
    isset($_FILES['temu_bukti']) &&
    $_FILES['temu_bukti']['error'] !== UPLOAD_ERR_NO_FILE
) {

    $fileBaru = $_FILES['temu_bukti'];

    if ($fileBaru['error'] !== UPLOAD_ERR_OK) {

        $errors['bukti'] =
            'Gambar gagal diunggah. Periksa ukuran file.';

    } elseif ($fileBaru['size'] > 2 * 1024 * 1024) {

        $errors['bukti'] =
            'Ukuran gambar maksimal 2 MB.';

    } else {

        $allowed = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png'
        ];

        $fileExt = strtolower(
            pathinfo(
                $fileBaru['name'],
                PATHINFO_EXTENSION
            )
        );

        $mime = mime_content_type($fileBaru['tmp_name']);

        if (
            !isset($allowed[$fileExt]) ||
            $mime !== $allowed[$fileExt] ||
            getimagesize($fileBaru['tmp_name']) === false
        ) {
            $errors['bukti'] =
                'File harus berupa gambar JPG, JPEG, atau PNG.';
        }
    }
}

// ==================================================
// 7. KIRIM SEMUA ERROR
// ==================================================

if (count($errors) > 0) {

    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Data error',
        'errors' => $errors
    ]);

    exit();
}

// ==================================================
// 8. SIMPAN GAMBAR BARU JIKA ADA
// ==================================================

if ($fileBaru !== null) {

    $namaBukti = bin2hex(random_bytes(16)) . '.' . $fileExt;

    $tujuan = __DIR__ . '/assets/img/' . $namaBukti;

    if (!move_uploaded_file($fileBaru['tmp_name'], $tujuan)) {

        http_response_code(500);

        echo json_encode([
            'status' => 'error',
            'msg' => 'Server error'
        ]);

        exit();
    }
}

// ==================================================
// 9. UPDATE DATABASE
// ==================================================

$sql = "UPDATE laporan_temuan
        SET benda = ?,
            jumlah = ?,
            lokasi = ?,
            ciri = ?,
            status = ?,
            bukti = ?
        WHERE id = ?";

$stmt = mysqli_prepare($koneksi, $sql);

if (!$stmt) {

    if ($fileBaru !== null) {
        unlink(__DIR__ . '/assets/img/' . $namaBukti);
    }

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);

    exit();
}

mysqli_stmt_bind_param(
    $stmt,
    "sissssi",
    $benda,
    $jumlah,
    $lokasi,
    $ciri,
    $status,
    $namaBukti,
    $id
);

$berhasil = mysqli_stmt_execute($stmt);

mysqli_stmt_close($stmt);

if (!$berhasil) {

    if ($fileBaru !== null) {
        unlink(__DIR__ . '/assets/img/' . $namaBukti);
    }

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);

    exit();
}

// ==================================================
// 10. HAPUS GAMBAR LAMA SETELAH UPDATE BERHASIL
// ==================================================

if (
    $fileBaru !== null &&
    !empty($dataLama['bukti'])
) {

    $gambarLama = __DIR__ . '/assets/img/' .
                  basename($dataLama['bukti']);

    if (is_file($gambarLama)) {
        unlink($gambarLama);
    }
}

// ==================================================
// 11. BENTUK URL GAMBAR
// ==================================================

$buktiUrl = '';

if ($namaBukti !== '') {

    $buktiUrl = $base_url . 'assets/img/' .
                rawurlencode($namaBukti);
}

// ==================================================
// 12. KIRIM RESPONS SUKSES
// ==================================================

http_response_code(200);

echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => [
        'id' => $id,
        'benda' => $benda,
        'jumlah' => $jumlah,
        'lokasi' => $lokasi,
        'ciri' => $ciri,
        'status' => $status,
        'bukti' => $namaBukti,
        'bukti_url' => $buktiUrl
    ]
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

