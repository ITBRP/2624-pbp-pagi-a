
<?php
// API untuk menambahkan laporan barang temuan.
header("Content-Type: application/json; charset=UTF-8");

// 1. PEMERIKSAAN METHOD
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// 2. VALIDASI INPUT
$errors = [];

// Nama benda: wajib, 3-45 karakter, hanya huruf, angka, dan spasi.
if (!isset($_POST['temu_benda']) || !is_string($_POST['temu_benda'])) {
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
        $errors['benda'] = 'Nama benda harus 3-45 karakter dan hanya boleh huruf, angka, serta spasi.';
    }
}

// Jumlah: wajib berupa bilangan bulat 1-15.
if (!isset($_POST['temu_jumlah']) || !is_string($_POST['temu_jumlah'])) {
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
        $errors['jumlah'] = 'Jumlah harus bilangan bulat antara 1 sampai 15.';
    } else {
        $jumlah = (int)$jumlahInput;
    }
}

// Lokasi: satu huruf kapital, tanda hubung,
// lantai 1-6, tanda hubung, dan dua digit.
if (!isset($_POST['temu_lokasi']) || !is_string($_POST['temu_lokasi'])) {
    $errors['lokasi'] = 'Kode lokasi wajib diisi.';
} else {
    $lokasi = trim($_POST['temu_lokasi']);

    if ($lokasi === '') {
        $errors['lokasi'] = 'Kode lokasi wajib diisi.';
    } elseif (!preg_match('/^[A-Z]-[1-6]-[0-9]{2}$/D', $lokasi)) {
        $errors['lokasi'] = 'Format lokasi harus satu huruf kapital, tanda hubung, lantai 1-6, tanda hubung, dan dua digit. Contoh: A-2-08.';
    }
}

// Ciri khusus: wajib, 10-160 karakter.
if (!isset($_POST['temu_ciri']) || !is_string($_POST['temu_ciri'])) {
    $errors['ciri'] = 'Ciri khusus wajib diisi.';
} else {
    $ciri = trim($_POST['temu_ciri']);

    if ($ciri === '') {
        $errors['ciri'] = 'Ciri khusus wajib diisi.';
    } elseif (
        mb_strlen($ciri) < 10 ||
        mb_strlen($ciri) > 160
    ) {
        $errors['ciri'] = 'Ciri khusus harus 10-160 karakter.';
    }
}

// Status: hanya menerima dua nilai ENUM.
if (!isset($_POST['temu_status']) || !is_string($_POST['temu_status'])) {
    $errors['status'] = 'Status pengambilan wajib dipilih.';
} else {
    $status = $_POST['temu_status'];

    if (!in_array($status, ['Disimpan', 'Diambil'], true)) {
        $errors['status'] = 'Status hanya boleh Disimpan atau Diambil.';
    }
}

// 3. VALIDASI GAMBAR
$file = null;
$fileExt = '';
$namaBukti = '';
$adaGambar = false;

if (isset($_FILES['temu_bukti']) &&
    $_FILES['temu_bukti']['error'] !== UPLOAD_ERR_NO_FILE) {

    $file = $_FILES['temu_bukti'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors['bukti'] = 'Gambar gagal diunggah. Periksa ukuran file.';
    } elseif ($file['size'] > 2 * 1024 * 1024) {
        $errors['bukti'] = 'Ukuran gambar maksimal 2 MB.';
    } else {
        $allowed = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png'
        ];

        $fileExt = strtolower(
            pathinfo($file['name'], PATHINFO_EXTENSION)
        );

        $mime = mime_content_type($file['tmp_name']);

        if (
            !isset($allowed[$fileExt]) ||
            $mime !== $allowed[$fileExt] ||
            getimagesize($file['tmp_name']) === false
        ) {
            $errors['bukti'] = 'File harus berupa gambar JPG, JPEG, atau PNG.';
        } else {
            $adaGambar = true;
        }
    }
}

// 4. KIRIM SEMUA ERROR JIKA VALIDASI GAGAL
if (count($errors) > 0) {
    http_response_code(400);

    echo json_encode([
        'status' => 'error',
        'msg' => 'Data error',
        'errors' => $errors
    ]);
    exit();
}

// 5. KONEKSI DATABASE
require_once __DIR__ . '/assets/env.php';

// 6. SIMPAN GAMBAR JIKA ADA
if ($adaGambar) {
    $namaBukti = bin2hex(random_bytes(16)) . '.' . $fileExt;

    $tujuan = __DIR__ . '/assets/img/' . $namaBukti;

    if (!move_uploaded_file($file['tmp_name'], $tujuan)) {
        http_response_code(500);

        echo json_encode([
            'status' => 'error',
            'msg' => 'Server error'
        ]);
        exit();
    }
}

// 7. INSERT DATA KE DATABASE
$sql = "INSERT INTO laporan_temuan
        (benda, jumlah, lokasi, ciri, status, bukti)
        VALUES (?, ?, ?, ?, ?, ?)";

$stmt = mysqli_prepare($koneksi, $sql);

if (!$stmt) {
    if ($adaGambar) {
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
    "sissss",
    $benda,
    $jumlah,
    $lokasi,
    $ciri,
    $status,
    $namaBukti
);

$result = mysqli_stmt_execute($stmt);

// 8. PERIKSA HASIL PENYIMPANAN
if (!$result) {
    if ($adaGambar) {
        unlink(__DIR__ . '/assets/img/' . $namaBukti);
    }

    mysqli_stmt_close($stmt);

    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// 9. SIAPKAN URL GAMBAR
$buktiUrl = '';

if ($namaBukti !== '') {
    $buktiUrl = $base_url . 'assets/img/' . rawurlencode($namaBukti);
}

// 10. KIRIM RESPONS SUKSES
$idBaru = mysqli_insert_id($koneksi);

mysqli_stmt_close($stmt);

http_response_code(201);

echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => [
        'id' => $idBaru,
        'benda' => $benda,
        'jumlah' => $jumlah,
        'lokasi' => $lokasi,
        'ciri' => $ciri,
        'status' => $status,
        'bukti' => $namaBukti,
        'bukti_url' => $buktiUrl
    ]
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
