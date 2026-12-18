<?php
// Perbarui data penyewa stan bazar sesuai ID yang dikirim dari edit.html.
// Header ini memberi tahu jQuery bahwa isi respons berupa JSON dengan teks UTF-8.
header("Content-Type: application/json; charset=UTF-8");

// API ini menerima POST dari form atau PUT dari klien seperti Postman.
// Jika metode lain dipakai, kirim status 405.
if ($_SERVER['REQUEST_METHOD'] !== 'PUT' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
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
        'msg' => 'ID harus berupa bilangan bulat positif'
    ]);
    exit();
}

// Form jQuery memakai POST. Untuk PUT, baca data dari isi request.
if ($_SERVER['REQUEST_METHOD'] == 'PUT') {
    // Content-Type memberi tahu PHP cara membaca data yang dikirim.
    $tipe = $_SERVER['CONTENT_TYPE'] ?? '';

    if (str_starts_with($tipe, 'application/x-www-form-urlencoded')) {
        // Baca isi PUT seperti a=1&b=2.
        parse_str(file_get_contents('php://input'), $_POST);
    } elseif (function_exists('request_parse_body') && str_starts_with($tipe, 'multipart/form-data;')) {
        // Pisahkan isian biasa ke $_POST dan file unggahan ke $_FILES.
        [$_POST, $_FILES] = request_parse_body();
    } else {
        // Format yang dikirim tidak dapat dibaca.
        http_response_code(415);
        echo json_encode([
            'status' => 'error',
            'msg' => 'Gunakan POST untuk upload gambar atau PUT dengan form-urlencoded'
        ]);
        exit();
    }
}

// Muat koneksi MySQL dan alamat backend dari pengaturan lokal.
include('assets/env.php');

// Cari data lama berdasarkan ID yang diminta.
$q = "SELECT * FROM stan_bazar WHERE id = $id";

// Jalankan SELECT. Jika MySQL gagal menjalankannya, kirim status 500.
$result = $koneksi->query($q);
if (!$result) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Data lama diperlukan jika pengguna tidak memilih logo baru.
$row = $result->fetch_assoc();

// Kembalikan 404 jika data dengan ID tersebut tidak ditemukan.
if (!$row) {
    http_response_code(404);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data not found'
    ]);
    exit();
}

// VALIDASI ISIAN FORM
// Kumpulkan pesan kesalahan per kolom.
$errors = [];

// Blok harus menggunakan huruf A sampai F, titik dua, dan dua angka.
// Contoh format yang benar: C:14.
if (!isset($_POST['stan_blok']) || !is_string($_POST['stan_blok'])) {
    $errors['blok'] = 'stan_blok is required';
} else {
    $stan_blok = trim($_POST['stan_blok']);

    if (!preg_match('/^[A-F]:[0-9]{2}$/D', $stan_blok)) {
        $errors['blok'] = 'Blok harus berformat A:01 sampai F:99';
    }
}

// Nomor meja harus berupa bilangan bulat 1 sampai 4.
if (!isset($_POST['stan_meja']) || !is_string($_POST['stan_meja'])) {
    $errors['meja'] = 'stan_meja is required';
} else {
    $stan_meja = trim($_POST['stan_meja']);

    if (!preg_match('/^[1-4]$/D', $stan_meja)) {
        $errors['meja'] = 'Nomor meja harus berupa angka 1 sampai 4';
    }
}

// Nama usaha wajib diisi dengan panjang 3 sampai 65 karakter.
if (!isset($_POST['stan_usaha']) || !is_string($_POST['stan_usaha'])) {
    $errors['usaha'] = 'stan_usaha is required';
} else {
    $stan_usaha = trim($_POST['stan_usaha']);

    if (mb_strlen($stan_usaha) < 3 || mb_strlen($stan_usaha) > 65) {
        $errors['usaha'] = 'Nama usaha harus 3 sampai 65 karakter';
    }
}

// Bidang usaha hanya menerima Kuliner, Kerajinan, atau Busana.
if (!isset($_POST['stan_bidang']) || !is_string($_POST['stan_bidang'])) {
    $errors['bidang'] = 'stan_bidang is required';
} else {
    $stan_bidang = $_POST['stan_bidang'];

    if (!in_array($stan_bidang, ['Kuliner', 'Kerajinan', 'Busana'], true)) {
        $errors['bidang'] = 'Bidang usaha harus Kuliner, Kerajinan, atau Busana';
    }
}

// Pilihan listrik hanya menerima Ya atau Tidak.
if (!isset($_POST['stan_listrik']) || !is_string($_POST['stan_listrik'])) {
    $errors['listrik'] = 'stan_listrik is required';
} else {
    $stan_listrik = $_POST['stan_listrik'];

    if (!in_array($stan_listrik, ['Ya', 'Tidak'], true)) {
        $errors['listrik'] = 'Pilihan listrik harus Ya atau Tidak';
    }
}

// VALIDASI LOGO
// Logo bersifat opsional dan nama file lama dipertahankan jika tidak ada logo baru.
$statusLogo = false;
$namaLogo = $row['logo'] ?? '';

// Lewati pemeriksaan jika pengguna tidak memilih file baru.
if (isset($_FILES['stan_logo']) && $_FILES['stan_logo']['error'] !== UPLOAD_ERR_NO_FILE) {
    $file = $_FILES['stan_logo'];

    // UPLOAD_ERR_OK menandakan PHP berhasil menerima file.
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors['logo'] = 'Logo gagal diunggah';
    } elseif ($file['size'] > 2 * 1024 * 1024) {
        // Ukuran maksimal logo adalah 2 MB.
        $errors['logo'] = 'Ukuran logo maksimal 2 MB';
    } else {
        // Cocokkan ekstensi dengan jenis file yang terbaca dari isi gambar.
        $allowed = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png'
        ];

        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $mime = mime_content_type($file['tmp_name']);

        if (!isset($allowed[$fileExt]) || $mime !== $allowed[$fileExt]) {
            $errors['logo'] = 'File harus JPG, JPEG atau PNG';
        } else {
            $statusLogo = true;
        }
    }
}

// Kirim semua kesalahan sekaligus dan hentikan proses sebelum menyimpan perubahan.
if (count($errors) > 0) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data error',
        'errors' => $errors
    ]);
    exit();
}

// Jika ada logo baru, buat nama file acak dan simpan ke folder assets/img.
if ($statusLogo) {
    $namaLogo = bin2hex(random_bytes(16)) . '.' . $fileExt;

    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/assets/img/' . $namaLogo)) {
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'msg' => 'Logo gagal disimpan'
        ]);
        exit();
    }
}

// UPDATE mengubah data penyewa stan berdasarkan ID.
// Nilai dari form dikirim terpisah menggunakan prepared statement.
$sql = "
    UPDATE stan_bazar
    SET blok = ?, meja = ?, usaha = ?, bidang = ?, listrik = ?, logo = ?
    WHERE id = ?
";

// Siapkan query UPDATE.
$stmt = mysqli_prepare($koneksi, $sql);

// Mulai dengan false agar kegagalan menyiapkan query ikut ditangani.
$result = false;

if ($stmt) {
    // Jalankan query dengan nilai sesuai urutan tanda tanya.
    $result = mysqli_stmt_execute($stmt, [
        $stan_blok,
        (int) $stan_meja,
        $stan_usaha,
        $stan_bidang,
        $stan_listrik,
        $namaLogo,
        $id
    ]);
}

// Jika query gagal, hapus logo baru yang telanjur diunggah.
if (!$result) {
    if ($statusLogo) {
        unlink(__DIR__ . '/assets/img/' . $namaLogo);
    }

    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Hapus logo lama setelah data berhasil diubah dan logo baru sudah tersimpan.
if ($statusLogo) {
    $fileLama = __DIR__ . '/assets/img/' . basename($row['logo'] ?? '');

    if (is_file($fileLama)) {
        unlink($fileLama);
    }
}

// Susun URL lengkap agar browser bisa menampilkan logo.
$urlLogo = '';

if ($namaLogo != '') {
    $urlLogo = $base_url . 'assets/img/' . rawurlencode($namaLogo);
}

// Kirim ID yang sama beserta nilai terbaru.
http_response_code(200);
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
        'logo_url' => $urlLogo
    ]
]);
