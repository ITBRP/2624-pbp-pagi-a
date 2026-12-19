
<?php

header('Content-Type: application/json');

require_once 'assets/env.php';

// Pastikan menggunakan metode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Metode request tidak diizinkan.'
    ]);

    exit();
}

// Mengambil data dari form
$id = $_POST['id'] ?? '';
$dinding = trim($_POST['mural_dinding'] ?? '');
$seniman = trim($_POST['mural_seniman'] ?? '');
$gaya = trim($_POST['mural_gaya'] ?? '');
$luas = $_POST['mural_luas'] ?? '';
$konsep = trim($_POST['mural_konsep'] ?? '');

// Validasi ID
if (!ctype_digit((string) $id) || (int) $id < 1) {
    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'msg' => 'ID tidak valid.'
    ]);

    exit();
}

$id = (int) $id;

// Validasi kode dinding
if (!preg_match('/^[1-5]\.[A-Z]$/', $dinding)) {
    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Kode dinding harus angka 1-5, titik, dan satu huruf kapital.'
    ]);

    exit();
}

// Validasi nama seniman
if (
    mb_strlen($seniman) < 3 ||
    mb_strlen($seniman) > 64 ||
    !preg_match('/^[\p{L} ]+$/u', $seniman)
) {
    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Nama seniman harus 3-64 karakter dan hanya huruf serta spasi.'
    ]);

    exit();
}

// Validasi gaya mural
$daftar_gaya = [
    'Geometris',
    'Realis',
    'Abstrak'
];

if (!in_array($gaya, $daftar_gaya, true)) {
    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Pilihan gaya mural tidak valid.'
    ]);

    exit();
}

// Validasi luas
if (
    !ctype_digit((string) $luas) ||
    (int) $luas < 2 ||
    (int) $luas > 80
) {
    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Luas mural harus bilangan bulat 2-80.'
    ]);

    exit();
}

// Validasi konsep
if (
    mb_strlen($konsep) < 20 ||
    mb_strlen($konsep) > 180
) {
    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Konsep mural harus 20-180 karakter.'
    ]);

    exit();
}

// Periksa apakah data tersedia
$cek = $koneksi->prepare(
    "SELECT id, mural_rancangan
     FROM mural
     WHERE id = ?"
);

if (!$cek) {
    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Gagal memeriksa data.'
    ]);

    exit();
}

$cek->bind_param('i', $id);
$cek->execute();

$result = $cek->get_result();

if ($result->num_rows === 0) {
    http_response_code(404);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Data mural tidak ditemukan.'
    ]);

    $cek->close();
    exit();
}

$data_lama = $result->fetch_assoc();
$cek->close();

$rancangan = $data_lama['mural_rancangan'];
$file_baru = null;
$lokasi_baru = null;

// Jika ada gambar baru yang diunggah
if (
    isset($_FILES['mural_rancangan']) &&
    $_FILES['mural_rancangan']['error'] !== UPLOAD_ERR_NO_FILE
) {

    $file = $_FILES['mural_rancangan'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        http_response_code(400);

        echo json_encode([
            'status' => 'error',
            'msg' => 'Upload gambar gagal.'
        ]);

        exit();
    }

    // Maksimal 2 MB
    if ($file['size'] > 2 * 1024 * 1024) {
        http_response_code(400);

        echo json_encode([
            'status' => 'error',
            'msg' => 'Ukuran gambar maksimal 2 MB.'
        ]);

        exit();
    }

    // Periksa MIME file
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);

    $tipe_file = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png'
    ];

    if (!isset($tipe_file[$mime])) {
        http_response_code(400);

        echo json_encode([
            'status' => 'error',
            'msg' => 'Format gambar harus JPG, JPEG, atau PNG.'
        ]);

        exit();
    }

    $folder = __DIR__ . '/assets/img/';

    if (!is_dir($folder)) {
        mkdir($folder, 0755, true);
    }

    $nama_file = bin2hex(random_bytes(16))
        . '.' . $tipe_file[$mime];

    $lokasi_baru = $folder . $nama_file;

    if (!move_uploaded_file(
        $file['tmp_name'],
        $lokasi_baru
    )) {
        http_response_code(500);

        echo json_encode([
            'status' => 'error',
            'msg' => 'Gagal menyimpan gambar baru.'
        ]);

        exit();
    }

    $rancangan = $base_url . 'assets/img/' . $nama_file;
    $file_baru = $lokasi_baru;
}

// Query update
$sql = "UPDATE mural SET
            mural_dinding = ?,
            mural_seniman = ?,
            mural_gaya = ?,
            mural_luas = ?,
            mural_konsep = ?,
            mural_rancangan = ?
        WHERE id = ?";

$stmt = $koneksi->prepare($sql);

if (!$stmt) {

    if ($file_baru && is_file($file_baru)) {
        unlink($file_baru);
    }

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Gagal menyiapkan query update.'
    ]);

    exit();
}

$luas = (int) $luas;

$stmt->bind_param(
    'sssissi',
    $dinding,
    $seniman,
    $gaya,
    $luas,
    $konsep,
    $rancangan,
    $id
);

// Eksekusi update
if ($stmt->execute()) {

    // Hapus gambar lama jika gambar baru berhasil disimpan
    if ($file_baru) {

        $nama_lama = basename(
            parse_url(
                $data_lama['mural_rancangan'],
                PHP_URL_PATH
            )
        );

        $lokasi_lama = __DIR__
            . '/assets/img/'
            . $nama_lama;

        if (
            is_file($lokasi_lama) &&
            $lokasi_lama !== $file_baru
        ) {
            unlink($lokasi_lama);
        }
    }

    echo json_encode([
        'status' => 'success',
        'msg' => 'Data mural berhasil diperbarui.',
        'id' => $id,
        'rancangan' => $rancangan
    ]);

} else {

    if ($file_baru && is_file($file_baru)) {
        unlink($file_baru);
    }

    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Gagal memperbarui data mural.'
    ]);

}

$stmt->close();
$koneksi->close();

?>
