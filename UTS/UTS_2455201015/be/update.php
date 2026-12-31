<?php
// Perbarui data paket wisata sesuai ID yang dikirim dari edit.html.
// Header ini memberi tahu jQuery bahwa isi respons berupa JSON dengan teks UTF-8.
header("Content-Type: application/json; charset=UTF-8");

// API ini menerima POST dari form edit.
// Jika metode lain dipakai, kirim status 405.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// CEK ID
// Baca id dari bagian ?id= pada URL dan periksa apakah nilainya bilangan bulat.
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// Tolak ID yang hilang, salah format, nol, atau negatif.
if (!$id || $id < 1) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'ID tidak valid'
    ]);
    exit();
}

// Muat koneksi MySQL dan alamat backend dari pengaturan lokal.
include(__DIR__ . '/assets/env.php');

// Cari data paket wisata berdasarkan ID yang diminta.
$stmt = $koneksi->prepare("SELECT * FROM paket_wisata WHERE id = ?");
if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

$stmt->bind_param("i", $id);

if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Data lama diperlukan jika pengguna tidak memilih foto baru.
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

// Jika ID tidak ditemukan, kembalikan status 404.
if (!$row) {
    http_response_code(404);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data not found'
    ]);
    exit();
}

// VALIDASI ISIAN FORM
// Kumpulkan pesan kesalahan per kolom agar frontend dapat menampilkannya.
$errors = [];

// Nama paket wajib diisi dan harus 5 sampai 75 karakter.
if (!isset($_POST['tur_paket']) || !is_string($_POST['tur_paket'])) {
    $errors['paket'] = 'Nama paket wajib diisi';
} else {
    $tur_paket = trim($_POST['tur_paket']);

    if ($tur_paket === '' || mb_strlen($tur_paket) < 5 || mb_strlen($tur_paket) > 75) {
        $errors['paket'] = 'Nama paket harus 5 sampai 75 karakter';
    }
}

// Rute wajib dipilih dan harus sesuai pilihan yang tersedia.
if (!isset($_POST['tur_rute']) || !is_string($_POST['tur_rute'])) {
    $errors['rute'] = 'Rute wajib dipilih';
} else {
    $tur_rute = trim($_POST['tur_rute']);

    if (!in_array($tur_rute, ['Alam', 'Budaya', 'Kuliner'], true)) {
        $errors['rute'] = 'Rute harus Alam, Budaya, atau Kuliner';
    }
}

// Kapasitas wajib berupa angka bulat ASCII dan berada pada rentang 4 sampai 40.
if (!isset($_POST['tur_kapasitas']) || !is_string($_POST['tur_kapasitas'])) {
    $errors['kapasitas'] = 'Kapasitas wajib diisi';
} else {
    $tur_kapasitas = trim($_POST['tur_kapasitas']);

    if (
        !preg_match('/^[0-9]+$/D', $tur_kapasitas) ||
        (int)$tur_kapasitas < 4 ||
        (int)$tur_kapasitas > 40
    ) {
        $errors['kapasitas'] = 'Kapasitas harus berupa bilangan bulat antara 4 sampai 40';
    }
}

// Pos wajib mengikuti pola POS A sampai POS F.
if (!isset($_POST['tur_pos']) || !is_string($_POST['tur_pos'])) {
    $errors['pos'] = 'Pos wajib diisi';
} else {
    $tur_pos = trim($_POST['tur_pos']);

    if (!preg_match('/^POS [A-F]$/D', $tur_pos)) {
        $errors['pos'] = 'Pos harus menggunakan format POS A sampai POS F';
    }
}

// Agenda wajib diisi dan harus 15 sampai 200 karakter.
if (!isset($_POST['tur_agenda']) || !is_string($_POST['tur_agenda'])) {
    $errors['agenda'] = 'Agenda wajib diisi';
} else {
    $tur_agenda = trim($_POST['tur_agenda']);

    if ($tur_agenda === '' || mb_strlen($tur_agenda) < 15 || mb_strlen($tur_agenda) > 200) {
        $errors['agenda'] = 'Agenda harus 15 sampai 200 karakter';
    }
}

// VALIDASI FOTO
// Pertahankan nama foto lama jika pengguna tidak memilih foto pengganti.
$statusPanorama = false;
$namaPanorama = $row['panorama'] ?? '';
$file = null;
$fileExt = '';

if (
    isset($_FILES['tur_panorama']) &&
    $_FILES['tur_panorama']['error'] !== UPLOAD_ERR_NO_FILE
) {

    $file = $_FILES['tur_panorama'];

    // Periksa apakah file berhasil diterima oleh PHP.
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors['panorama'] = 'Foto gagal diunggah';
    } elseif ($file['size'] > 2 * 1024 * 1024) {
        $errors['panorama'] = 'Ukuran foto maksimal 2 MB';
    } else {
        // Periksa ekstensi dan jenis file berdasarkan isi gambar.
        $allowed = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png'
        ];

        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $infoGambar = getimagesize($file['tmp_name']);

        if (
            !isset($allowed[$fileExt]) ||
            $infoGambar === false ||
            $infoGambar['mime'] !== $allowed[$fileExt]
        ) {
            $errors['panorama'] = 'Foto harus berformat JPG, JPEG, atau PNG';
        } else {
            $statusPanorama = true;
        }
    }
}

// Jika terdapat kesalahan, hentikan proses sebelum mengubah database.
if (count($errors) > 0) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data error',
        'errors' => $errors
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

// Jika pengguna memilih foto baru, simpan dengan nama acak.
if ($statusPanorama) {
    $namaPanorama = bin2hex(random_bytes(16)) . '.' . $fileExt;

    if (!move_uploaded_file(
        $file['tmp_name'],
        __DIR__ . '/assets/img/' . $namaPanorama
    )) {
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'msg' => 'Foto gagal disimpan'
        ]);
        exit();
    }
}

// Ubah data paket wisata berdasarkan ID.
// Kolom panorama tetap berisi nama foto lama jika tidak ada foto baru.
$tur_kapasitas = (int)$tur_kapasitas;

$sql = "
    UPDATE paket_wisata
    SET paket = ?, rute = ?, kapasitas = ?, pos = ?, agenda = ?, panorama = ?
    WHERE id = ?
";

$stmt = $koneksi->prepare($sql);

if (!$stmt) {
    if ($statusPanorama) {
        unlink(__DIR__ . '/assets/img/' . $namaPanorama);
    }

    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

$stmt->bind_param(
    "ssisssi",
    $tur_paket,
    $tur_rute,
    $tur_kapasitas,
    $tur_pos,
    $tur_agenda,
    $namaPanorama,
    $id
);

// Jalankan UPDATE. Jika gagal, hapus foto baru yang telanjur disimpan.
if (!$stmt->execute()) {
    $stmt->close();

    if ($statusPanorama) {
        unlink(__DIR__ . '/assets/img/' . $namaPanorama);
    }

    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

$stmt->close();

// Hapus foto lama hanya setelah UPDATE database berhasil dan foto baru digunakan.
if ($statusPanorama && !empty($row['panorama'])) {
    $fileLama = __DIR__ . '/assets/img/' . basename($row['panorama']);

    if (is_file($fileLama)) {
        unlink($fileLama);
    }
}

// Susun URL foto agar browser dapat menampilkan gambar.
$panoramaUrl = '';

if ($namaPanorama !== '') {
    $panoramaUrl = $base_url . 'assets/img/' . rawurlencode($namaPanorama);
}

// Kirim data terbaru setelah berhasil diperbarui.
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => [
        'id' => $id,
        'paket' => $tur_paket,
        'rute' => $tur_rute,
        'kapasitas' => $tur_kapasitas,
        'pos' => $tur_pos,
        'agenda' => $tur_agenda,
        'panorama' => $namaPanorama,
        'panorama_url' => $panoramaUrl
    ]
], JSON_UNESCAPED_UNICODE);
