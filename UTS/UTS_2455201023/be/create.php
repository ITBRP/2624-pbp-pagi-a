
<?php

header('Content-Type: application/json; charset=utf-8');

require_once 'assets/env.php';

// Fungsi untuk mengirim respons JSON
function kirimRespons($status, $pesan, $errors = [], $kode = 400) {
    http_response_code($kode);

    $hasil = [
        'status' => $status,
        'msg' => $pesan
    ];

    if (!empty($errors)) {
        $hasil['errors'] = $errors;
    }

    echo json_encode($hasil, JSON_UNESCAPED_UNICODE);
    exit();
}

// Periksa metode request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    kirimRespons(
        'error',
        'Metode pengiriman tidak diizinkan. Gunakan POST.',
        [],
        405
    );
}

// Ambil data dari formulir
$dinding = trim($_POST['mural_dinding'] ?? '');
$seniman = trim($_POST['mural_seniman'] ?? '');
$gaya = trim($_POST['mural_gaya'] ?? '');
$luas = $_POST['mural_luas'] ?? '';
$konsep = trim($_POST['mural_konsep'] ?? '');

$errors = [];

// Validasi kode dinding
if ($dinding === '') {
    $errors['mural_dinding'] = 'Kode dinding wajib diisi.';
} elseif (!preg_match('/^[1-5]\.[A-Z]$/', $dinding)) {
    $errors['mural_dinding'] = 'Format kode dinding harus seperti 1.A sampai 5.Z.';
}

// Validasi nama seniman
if ($seniman === '') {
    $errors['mural_seniman'] = 'Nama seniman wajib diisi.';
} elseif (
    mb_strlen($seniman) < 3 ||
    mb_strlen($seniman) > 64 ||
    !preg_match('/^[\p{L} ]+$/u', $seniman)
) {
    $errors['mural_seniman'] = 'Nama seniman harus 3 sampai 64 karakter dan hanya menggunakan huruf serta spasi.';
}

// Validasi gaya mural
$daftar_gaya = ['Geometris', 'Realis', 'Abstrak'];

if ($gaya === '') {
    $errors['mural_gaya'] = 'Gaya mural wajib dipilih.';
} elseif (!in_array($gaya, $daftar_gaya, true)) {
    $errors['mural_gaya'] = 'Pilih gaya Geometris, Realis, atau Abstrak.';
}

// Validasi luas mural
if ($luas === '') {
    $errors['mural_luas'] = 'Luas mural wajib diisi.';
} elseif (
    !ctype_digit((string) $luas) ||
    (int) $luas < 2 ||
    (int) $luas > 80
) {
    $errors['mural_luas'] = 'Luas mural harus bilangan bulat antara 2 sampai 80 m².';
}

// Validasi konsep mural
if ($konsep === '') {
    $errors['mural_konsep'] = 'Konsep mural wajib diisi.';
} elseif (
    mb_strlen($konsep) < 20 ||
    mb_strlen($konsep) > 180
) {
    $errors['mural_konsep'] = 'Konsep mural harus 20 sampai 180 karakter.';
}

// Validasi file rancangan
$file = $_FILES['mural_rancangan'] ?? null;

$tipe_file = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png'
];

if ($file === null) {
    $errors['mural_rancangan'] = 'Gambar rancangan mural wajib diunggah.';
} elseif ($file['error'] !== UPLOAD_ERR_OK) {
    $pesanUpload = [
        UPLOAD_ERR_INI_SIZE => 'Ukuran gambar melebihi batas server.',
        UPLOAD_ERR_FORM_SIZE => 'Ukuran gambar melebihi batas formulir.',
        UPLOAD_ERR_PARTIAL => 'Gambar hanya berhasil diunggah sebagian.',
        UPLOAD_ERR_NO_FILE => 'Gambar rancangan mural wajib diunggah.',
        UPLOAD_ERR_NO_TMP_DIR => 'Folder sementara server tidak tersedia.',
        UPLOAD_ERR_CANT_WRITE => 'Server gagal menulis file gambar.',
        UPLOAD_ERR_EXTENSION => 'Pengunggahan gambar dihentikan oleh server.'
    ];

    $errors['mural_rancangan'] =
        $pesanUpload[$file['error']] ?? 'Terjadi kesalahan saat mengunggah gambar.';
} elseif ($file['size'] > 2 * 1024 * 1024) {
    $errors['mural_rancangan'] = 'Ukuran gambar maksimal 2 MB.';
} else {

    // Periksa jenis file berdasarkan isi gambar
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);

    if (!isset($tipe_file[$mime])) {
        $errors['mural_rancangan'] = 'Format gambar harus JPG, JPEG, atau PNG. SVG tidak diperbolehkan.';
    } elseif (@getimagesize($file['tmp_name']) === false) {
        $errors['mural_rancangan'] = 'File yang diunggah bukan gambar yang valid.';
    }
}

// Jika ditemukan kesalahan, kirim semuanya sekaligus
if (!empty($errors)) {
    kirimRespons(
        'error',
        'Data usulan mural tidak valid. Periksa kembali isian Anda.',
        $errors,
        400
    );
}

// Lokasi penyimpanan gambar
$folder = __DIR__ . '/assets/img/';

// Buat folder jika belum tersedia
if (!is_dir($folder)) {
    if (!mkdir($folder, 0755, true)) {
        kirimRespons(
            'error',
            'Server gagal membuat folder penyimpanan gambar.',
            [],
            500
        );
    }
}

// Nama file gambar dibuat secara acak
$nama_file = bin2hex(random_bytes(16)) . '.' . $tipe_file[$mime];
$lokasi_file = $folder . $nama_file;

// Simpan gambar ke folder backend
if (!move_uploaded_file($file['tmp_name'], $lokasi_file)) {
    kirimRespons(
        'error',
        'Gambar gagal disimpan ke folder server.',
        [],
        500
    );
}

// URL gambar
$rancangan = $base_url . 'assets/img/' . $nama_file;

// Simpan data ke database
$sql = "INSERT INTO usulan_mural (
    mural_dinding,
    mural_seniman,
    mural_gaya,
    mural_luas,
    mural_konsep,
    mural_rancangan
) VALUES (?, ?, ?, ?, ?, ?)";

$stmt = $koneksi->prepare($sql);

if (!$stmt) {
    unlink($lokasi_file);

    kirimRespons(
        'error',
        'Server gagal menyiapkan penyimpanan data mural.',
        [],
        500
    );
}

$luas = (int) $luas;

$stmt->bind_param(
    'sssiss',
    $dinding,
    $seniman,
    $gaya,
    $luas,
    $konsep,
    $rancangan
);

// Simpan data ke database
if ($stmt->execute()) {

    $id = $stmt->insert_id;

    $stmt->close();
    $koneksi->close();

    kirimRespons(
        'success',
        'Usulan mural berhasil ditambahkan ke database.',
        [
            'id' => $id,
            'rancangan' => $rancangan
        ],
        201
    );

} else {

    unlink($lokasi_file);

    $stmt->close();
    $koneksi->close();

    kirimRespons(
        'error',
        'Usulan mural gagal disimpan ke database.',
        [],
        500
    );
}

?>
