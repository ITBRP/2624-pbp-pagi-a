<?php
// Simpan paket wisata baru dari form create.html dan kirim hasilnya dalam format JSON.
// Header ini memberi tahu jQuery bahwa isi respons berupa JSON dengan teks UTF-8.
header("Content-Type: application/json; charset=UTF-8");

// API ini menerima POST untuk menambah data.
// Jika metode lain dipakai, kirim status 405. exit() menghentikan PHP agar proses di bawah tidak ikut berjalan.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    // json_encode mengubah array PHP menjadi teks JSON. echo mengirimnya ke pemanggil API.
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// VALIDASI ISIAN FORM
// PHP membaca nilai input berdasarkan atribut name pada form.
// Kumpulkan pesan per kolom. Jika input tur_paket salah, kirim pesannya dengan kunci paket.
$errors = [];

// Nama paket wajib diisi dengan panjang 5 sampai 75 karakter.
if (!isset($_POST['tur_paket']) || !is_string($_POST['tur_paket'])) {
    $errors['paket'] = 'tur_paket is required';
} else {
    $tur_paket = trim($_POST['tur_paket']);
    // trim membuang spasi di ujung isian. mb_strlen menghitung jumlah karakter.
    if ($tur_paket == '' || mb_strlen($tur_paket) < 5 || mb_strlen($tur_paket) > 75) {
        $errors['paket'] = 'Nama paket harus 5 sampai 75 karakter';
    }
}

// Jenis rute wajib dipilih sesuai nilai ENUM yang tersedia di database.
if (!isset($_POST['tur_rute']) || !is_string($_POST['tur_rute'])) {
    $errors['rute'] = 'tur_rute is required';
} else {
    $tur_rute = trim($_POST['tur_rute']);
    // Nilai harus sama persis dengan pilihan Alam, Budaya, atau Kuliner.
    if (!in_array($tur_rute, ['Alam', 'Budaya', 'Kuliner'], true)) {
        $errors['rute'] = 'Jenis rute harus Alam, Budaya, atau Kuliner';
    }
}

// Batas tamu wajib berupa bilangan bulat antara 4 sampai 40.
if (!isset($_POST['tur_kapasitas']) || !is_string($_POST['tur_kapasitas'])) {
    $errors['kapasitas'] = 'tur_kapasitas is required';
} else {
    $tur_kapasitas = trim($_POST['tur_kapasitas']);
    // preg_match memastikan isian hanya terdiri dari digit 0 sampai 9.
    // Nilai pecahan dan teks tidak diterima.
    if ($tur_kapasitas == '' || !preg_match('/^[0-9]+$/D', $tur_kapasitas) || (int)$tur_kapasitas < 4 || (int)$tur_kapasitas > 40) {
        $errors['kapasitas'] = 'Batas tamu harus bilangan bulat antara 4 sampai 40';
    }
}

// Titik kumpul wajib mengikuti pola POS, satu spasi, lalu huruf kapital A sampai F.
if (!isset($_POST['tur_pos']) || !is_string($_POST['tur_pos'])) {
    $errors['pos'] = 'tur_pos is required';
} else {
    $tur_pos = trim($_POST['tur_pos']);
    // ^ dan $ membatasi seluruh isian. [A-F] menerima satu huruf kapital A sampai F.
    if (!preg_match('/^POS [A-F]$/D', $tur_pos)) {
        $errors['pos'] = 'Gunakan format POS A sampai POS F dengan satu spasi';
    }
}

// Agenda utama wajib diisi dengan panjang 15 sampai 200 karakter.
if (!isset($_POST['tur_agenda']) || !is_string($_POST['tur_agenda'])) {
    $errors['agenda'] = 'tur_agenda is required';
} else {
    $tur_agenda = trim($_POST['tur_agenda']);
    if ($tur_agenda == '' || mb_strlen($tur_agenda) < 15 || mb_strlen($tur_agenda) > 200) {
        $errors['agenda'] = 'Agenda utama harus 15 sampai 200 karakter';
    }
}

// VALIDASI GAMBAR
// Gambar bersifat opsional. Tanpa gambar, simpan nama file sebagai teks kosong.
$statusPanorama = false;
$namaPanorama = '';

if (isset($_FILES['tur_panorama']) && $_FILES['tur_panorama']['error'] !== UPLOAD_ERR_NO_FILE) {
    // Gunakan $file untuk membaca nama asli, lokasi sementara, dan status unggahan.
    $file = $_FILES['tur_panorama'];

    // UPLOAD_ERR_OK menandakan PHP berhasil menerima file.
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors['panorama'] = 'Gambar gagal diunggah';
    } elseif ($file['size'] > 2 * 1024 * 1024) {
        // Ukuran gambar maksimal 2 MB.
        $errors['panorama'] = 'Ukuran gambar maksimal 2 MB';
    } else {
        // Cocokkan ekstensi dengan jenis gambar yang terbaca dari isi file.
        $allowed = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png'
        ];

        // Ambil ekstensi lalu ubah ke huruf kecil.
        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        // getimagesize memeriksa isi file gambar, bukan hanya nama ekstensinya.
        $infoGambar = @getimagesize($file['tmp_name']);

        if (
            !isset($allowed[$fileExt]) ||
            $infoGambar === false ||
            $infoGambar['mime'] !== $allowed[$fileExt]
        ) {
            $errors['panorama'] = 'File harus berupa gambar JPG, JPEG atau PNG';
        } else {
            $statusPanorama = true;
        }
    }
}

// Kirim semua kesalahan sekaligus dan hentikan proses sebelum menyimpan data.
if (count($errors) > 0) {
    // Status 400 memicu fungsi error di jQuery.
    // Form dapat menampilkan pesan di bawah isian yang salah.
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data error',
        'errors' => $errors
    ]);
    exit();
}

// Setelah semua isian benar, muat koneksi database dan alamat backend dari env.php.
include('assets/env.php');

// Jika pengguna memilih gambar, buat nama file baru dan pindahkan ke folder assets/img.
if ($statusPanorama) {
    // random_bytes membuat 16 byte acak. bin2hex mengubahnya menjadi 32 karakter.
    // Nama acak mencegah dua gambar dengan nama sama saling menimpa.
    $namaPanorama = bin2hex(random_bytes(16)) . '.' . $fileExt;

    // __DIR__ menunjuk ke folder be.
    // Pindahkan file sementara ke assets/img.
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/assets/img/' . $namaPanorama)) {
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'msg' => 'Gambar gagal disimpan'
        ]);
        exit();
    }
}

// INSERT menambah satu baris di tabel paket_wisata.
// Setiap tanda tanya menampung nilai untuk satu kolom.
$sql = "
    INSERT INTO paket_wisata (paket, rute, kapasitas, pos, agenda, panorama)
    VALUES (?, ?, ?, ?, ?, ?)
";

// mysqli_prepare menyiapkan pola query.
// Nilai dari form dikirim terpisah agar diperlakukan sebagai data.
$stmt = mysqli_prepare($koneksi, $sql);

// Mulai dengan false agar kegagalan menyiapkan query juga ditangani.
$result = false;

if ($stmt) {
    // bind_param menghubungkan enam nilai dengan enam tanda tanya.
    // s berarti string dan i berarti integer.
    mysqli_stmt_bind_param(
        $stmt,
        "ssisss",
        $tur_paket,
        $tur_rute,
        $tur_kapasitas,
        $tur_pos,
        $tur_agenda,
        $namaPanorama
    );

    // Jalankan query setelah semua nilai berhasil dihubungkan.
    $result = mysqli_stmt_execute($stmt);
}

// Jika query gagal, hapus gambar baru yang telanjur diunggah.
if (!$result) {
    if ($statusPanorama) {
        // unlink menghapus file dari penyimpanan karena namanya gagal disimpan ke database.
        unlink(__DIR__ . '/assets/img/' . $namaPanorama);
    }

    // Kembalikan status 500 jika server gagal menyimpan data.
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Database menyimpan nama file.
// Susun URL lengkap agar browser bisa menampilkan gambar.
$urlPanorama = '';

if ($namaPanorama != '') {
    // rawurlencode mengubah karakter khusus pada nama file agar dapat digunakan dalam URL.
    $urlPanorama = $base_url . 'assets/img/' . rawurlencode($namaPanorama);
}

// Status 201 berarti data baru berhasil dibuat.
// Kirim kembali data tersebut sebagai JSON.
http_response_code(201);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => [
        // insert_id berisi ID yang baru dibuat MySQL untuk baris ini.
        'id' => $koneksi->insert_id,
        'paket' => $tur_paket,
        'rute' => $tur_rute,
        'kapasitas' => (int)$tur_kapasitas,
        'pos' => $tur_pos,
        'agenda' => $tur_agenda,
        'panorama' => $namaPanorama,
        'panorama_url' => $urlPanorama
    ]
]);
