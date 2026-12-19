<?php
// Ubah data pengiriman sesuai ID yang dikirim dari edit.html.
// Header ini memberi tahu jQuery bahwa isi respons berupa JSON dengan teks UTF-8.
header("Content-Type: application/json; charset=UTF-8");

// API ini menerima POST dari form atau PUT dari klien seperti Postman. Metode lain dijawab 405.
if ($_SERVER['REQUEST_METHOD'] !== 'PUT' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// CEK ID: harus bilangan bulat positif.
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'ID tidak valid'
    ]);
    exit();
}

// Form jQuery memakai POST. Untuk PUT, isi request harus dibaca sendiri agar masuk ke $_POST.
if ($_SERVER['REQUEST_METHOD'] == 'PUT') {
    $tipe = $_SERVER['CONTENT_TYPE'] ?? '';
    if (str_starts_with($tipe, 'application/x-www-form-urlencoded')) {
        // Baca isi PUT seperti a=1&b=2, lalu pisahkan nama dan nilainya agar validasi bisa memakai $_POST.
        parse_str(file_get_contents('php://input'), $_POST);
    } elseif (function_exists('request_parse_body') && str_starts_with($tipe, 'multipart/form-data;')) {
        // Tersedia di PHP 8.4 ke atas: pisahkan isian biasa ke $_POST dan file ke $_FILES.
        [$_POST, $_FILES] = request_parse_body();
    } else {
        http_response_code(415);
        echo json_encode(['status' => 'error', 'msg' => 'Gunakan POST untuk upload gambar atau PUT dengan form-urlencoded']);
        exit();
    }
}

// Muat koneksi MySQL ($koneksi) dan alamat backend ($base_url) dari env.php.
include('assets/env.php');

// Ambil data lama. Gambar lama dipertahankan jika pengguna tidak memilih gambar baru.
$result = $koneksi->query("SELECT id, resi, jenis, penerima, berat, alamat, paket FROM pengiriman_paket WHERE id = $id");
if (!$result) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Query bisa berhasil tanpa menemukan baris. Kembalikan 404 jika ID tersebut tidak ada.
$row = $result->fetch_assoc();
if (!$row) {
    http_response_code(404);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data not found'
    ]);
    exit();
}

// VALIDASI ISIAN FORM
// PHP membaca input dengan name="kirim_resi" dari $_POST['kirim_resi'].
// Kumpulkan pesan per kolom. Kunci array ($errors['resi']) memakai nama kolom, bukan nama input.
$errors = [];

// --- Nomor resi: awalan ID kapital + 6 digit, tanpa spasi ---
// "Tidak dikirim", kosong, dan hanya spasi dianggap sama: wajib diisi.
if (!isset($_POST['kirim_resi']) || !is_string($_POST['kirim_resi']) || trim($_POST['kirim_resi']) === '') {
    $errors['resi'] = 'Nomor resi wajib diisi.';
} else {
    // Resi tidak di-trim: spasi di depan/belakang juga termasuk pelanggaran aturan "tanpa spasi".
    $kirim_resi = $_POST['kirim_resi'];
    if (preg_match('/\s/u', $kirim_resi)) {
        $errors['resi'] = 'Nomor resi tidak boleh mengandung spasi.';
    // ^ dan $ membatasi seluruh isian. Modifier D membuat $ tidak menerima baris baru di akhir.
    // [0-9] dipakai (bukan \d) agar hanya digit 0-9 yang diterima.
    } elseif (!preg_match('/^ID[0-9]{6}$/D', $kirim_resi)) {
        $errors['resi'] = 'Nomor resi harus diawali ID kapital diikuti 6 digit angka, contoh ID492681.';
    }
}

// --- Jenis pengiriman: harus persis Reguler atau Kilat ---
if (!isset($_POST['kirim_jenis']) || !is_string($_POST['kirim_jenis']) || trim($_POST['kirim_jenis']) === '') {
    $errors['jenis'] = 'Jenis pengiriman wajib dipilih.';
} else {
    $kirim_jenis = $_POST['kirim_jenis'];
    // Parameter true membuat perbandingan ketat, jadi "reguler" atau "Lain" ditolak.
    if (!in_array($kirim_jenis, ['Reguler', 'Kilat'], true)) {
        $errors['jenis'] = 'Jenis pengiriman harus Reguler atau Kilat.';
    }
}

// --- Nama penerima: 3-65 karakter, hanya huruf dan spasi ---
if (!isset($_POST['kirim_penerima']) || !is_string($_POST['kirim_penerima']) || trim($_POST['kirim_penerima']) === '') {
    $errors['penerima'] = 'Nama penerima wajib diisi.';
} else {
    // trim membuang spasi di ujung isian. mb_strlen menghitung karakter, bukan byte.
    $kirim_penerima = trim($_POST['kirim_penerima']);
    if (mb_strlen($kirim_penerima) < 3 || mb_strlen($kirim_penerima) > 65) {
        $errors['penerima'] = 'Nama penerima harus 3 sampai 65 karakter.';
    // \p{L} berarti huruf dari bahasa apa pun. Satu spasi biasa juga diizinkan.
    } elseif (!preg_match('/^[\p{L} ]+$/u', $kirim_penerima)) {
        $errors['penerima'] = 'Nama penerima hanya boleh berisi huruf dan spasi.';
    }
}

// --- Berat: bilangan bulat 1-25000 ---
if (!isset($_POST['kirim_berat']) || !is_string($_POST['kirim_berat']) || trim($_POST['kirim_berat']) === '') {
    $errors['berat'] = 'Berat wajib diisi.';
} else {
    $kirim_berat = trim($_POST['kirim_berat']);
    // Pola ^[0-9]+$ menolak teks, pecahan (850.5), dan tanda minus. Setelah itu periksa rentangnya.
    if (!preg_match('/^[0-9]+$/D', $kirim_berat) || (int) $kirim_berat < 1 || (int) $kirim_berat > 25000) {
        $errors['berat'] = 'Berat harus bilangan bulat antara 1 dan 25000 gram.';
    } else {
        $kirim_berat = (int) $kirim_berat;
    }
}

// --- Alamat tujuan: 12-180 karakter ---
if (!isset($_POST['kirim_alamat']) || !is_string($_POST['kirim_alamat']) || trim($_POST['kirim_alamat']) === '') {
    $errors['alamat'] = 'Alamat tujuan wajib diisi.';
} else {
    $kirim_alamat = trim($_POST['kirim_alamat']);
    if (mb_strlen($kirim_alamat) < 12 || mb_strlen($kirim_alamat) > 180) {
        $errors['alamat'] = 'Alamat tujuan harus 12 sampai 180 karakter.';
    }
}

// VALIDASI GAMBAR (opsional)
// $statusPaket baru bernilai true setelah gambar lolos pemeriksaan.
$statusPaket = false;
// Tanpa gambar, simpan nama file sebagai teks kosong.
$namaPaket = '';

// PHP menyimpan unggahan di $_FILES. Lewati pemeriksaan jika pengguna tidak memilih file.
if (isset($_FILES['kirim_paket']) && $_FILES['kirim_paket']['error'] !== UPLOAD_ERR_NO_FILE) {
    $file = $_FILES['kirim_paket'];
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        // File lebih besar dari batas upload_max_filesize di php.ini.
        $errors['paket'] = 'Ukuran gambar maksimal 2 MB.';
    } elseif ($file['error'] !== UPLOAD_ERR_OK) {
        $errors['paket'] = 'Gambar gagal diunggah.';
    } else {
        // Cocokkan ekstensi dengan jenis file yang terbaca dari isi file.
        $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        // mime_content_type membaca isi file sementara. Sekadar mengganti nama menjadi .jpg tidak cukup.
        if (!isset($allowed[$fileExt]) || mime_content_type($file['tmp_name']) !== $allowed[$fileExt]) {
            $errors['paket'] = 'File harus berupa gambar JPG, JPEG atau PNG.';
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            // 2 * 1024 * 1024 = 2 MB dalam byte.
            $errors['paket'] = 'Ukuran gambar maksimal 2 MB.';
        } else {
            $statusPaket = true;
        }
    }
}

// Kirim semua kesalahan sekaligus dan hentikan proses sebelum menyimpan apa pun.
if (count($errors) > 0) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data error',
        'errors' => $errors
    ]);
    exit();
}

// Pertahankan gambar lama kecuali ada gambar baru yang lolos validasi.
$paketLama = (string) $row['paket'];
$paketBaru = $paketLama;

if ($statusPaket) {
    // Simpan file baru dengan nama acak. File lama baru dihapus setelah UPDATE berhasil.
    $namaPaket = bin2hex(random_bytes(16)) . '.' . $fileExt;
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/assets/img/' . $namaPaket)) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'msg' => 'Server error']);
        exit();
    }
    $paketBaru = $namaPaket;
}

// WHERE id membatasi perubahan ke satu baris. Tanpa WHERE, semua baris akan berubah.
$sql = "
    UPDATE pengiriman_paket
    SET resi = ?, jenis = ?, penerima = ?, berat = ?, alamat = ?, paket = ?
    WHERE id = ?
";
$stmt = mysqli_prepare($koneksi, $sql);
$result = false;
if ($stmt) {
    // Urutan nilai mengikuti urutan tanda tanya. Nilai terakhir, $id, masuk ke WHERE id.
    $result = mysqli_stmt_execute($stmt, [$kirim_resi, $kirim_jenis, $kirim_penerima, $kirim_berat, $kirim_alamat, $paketBaru, $id]);
}

// Jika query gagal, hapus gambar baru yang telanjur diunggah. Data lama tetap utuh.
if (!$result) {
    if ($statusPaket) {
        unlink(__DIR__ . '/assets/img/' . $namaPaket);
    }
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Hapus file lama setelah perubahan berhasil disimpan.
if ($statusPaket && $paketLama !== '') {
    // basename mengambil nama file saja agar tidak bisa keluar dari folder assets/img.
    $fileLama = __DIR__ . '/assets/img/' . basename($paketLama);
    if (is_file($fileLama)) {
        unlink($fileLama);
    }
}

// Susun URL lengkap gambar agar browser bisa menampilkannya.
$urlPaket = '';
if ($paketBaru !== '') {
    $urlPaket = $base_url . 'assets/img/' . rawurlencode($paketBaru);
}

// Kirim ID yang sama beserta nilai terbaru agar pemanggil dapat melihat hasil perubahan.
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => [
        'id' => $id,
        'resi' => $kirim_resi,
        'jenis' => $kirim_jenis,
        'penerima' => $kirim_penerima,
        'berat' => $kirim_berat,
        'alamat' => $kirim_alamat,
        'paket' => $paketBaru,
        'paket_url' => $urlPaket
    ]
]);
