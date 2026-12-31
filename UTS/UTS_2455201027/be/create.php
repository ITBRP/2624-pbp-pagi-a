<?php
header('Content-Type: application/json; charset=utf-8');

function out($code, $arr) {
    http_response_code($code);
    echo json_encode($arr);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    out(405, ['status' => 'error', 'msg' => 'Method tidak diizinkan']);
}

require __DIR__ . '/assets/env.php';

function post($k) {
    return (isset($_POST[$k]) && is_string($_POST[$k])) ? $_POST[$k] : '';
}

$errors = [];

// halte
$halte = post('jemput_halte');
if (trim($halte) === '') $errors['halte'] = 'Halte wajib dipilih.';
elseif (!in_array($halte, ['Stasiun', 'Terminal', 'Asrama'], true)) $errors['halte'] = 'Halte tidak valid.';

// trayek
$trayek = post('jemput_trayek');
if (trim($trayek) === '') $errors['trayek'] = 'Kode trayek wajib diisi.';
elseif (!preg_match('/^[0-9]{2}/', $trayek)) $errors['trayek'] = 'Dua karakter pertama harus digit 0-9.';
elseif (($trayek[2] ?? '') !== '/') $errors['trayek'] = 'Karakter ketiga harus garis miring (/).';
elseif (!preg_match('/^[0-9]{2}\/[A-Z]{2}$/D', $trayek)) $errors['trayek'] = 'Dua huruf terakhir harus kapital.';

// pengemudi
$pengemudi = trim(post('jemput_pengemudi'));
if ($pengemudi === '') $errors['pengemudi'] = 'Nama pengemudi wajib diisi.';
elseif (mb_strlen($pengemudi) < 3 || mb_strlen($pengemudi) > 60) $errors['pengemudi'] = 'Nama pengemudi harus 3-60 karakter.';
elseif (!preg_match('/^[A-Za-z ]+$/D', $pengemudi)) $errors['pengemudi'] = 'Nama pengemudi hanya boleh huruf dan spasi.';

// kuota
$kuota = trim(post('jemput_kuota'));
if ($kuota === '') $errors['kuota'] = 'Kuota wajib diisi.';
elseif (!preg_match('/^[0-9]+$/D', $kuota)) $errors['kuota'] = 'Kuota harus bilangan bulat.';
elseif (strlen($kuota) > 3 || (int)$kuota < 4 || (int)$kuota > 30) $errors['kuota'] = 'Kuota harus antara 4 sampai 30.';

// waktu
$waktu = post('jemput_waktu');
if (trim($waktu) === '') $errors['waktu'] = 'Waktu berangkat wajib dipilih.';
elseif (!in_array($waktu, ['Pagi', 'Siang', 'Sore'], true)) $errors['waktu'] = 'Waktu tidak valid.';

// peta (opsional)
$f = $_FILES['jemput_peta'] ?? null;
$ada_file = $f && !is_array($f['error']) && $f['error'] !== UPLOAD_ERR_NO_FILE;
$ext = '';
if ($ada_file) {
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) {
        $errors['peta'] = 'Ukuran gambar maksimal 2 MB.';
    } elseif ($f['error'] !== UPLOAD_ERR_OK) {
        $errors['peta'] = 'Gagal mengunggah file.';
    } else {
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        $info = @getimagesize($f['tmp_name']);
        if (!in_array($ext, ['jpg', 'jpeg', 'png'], true) || !$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            $errors['peta'] = 'File harus berupa gambar JPG, JPEG, atau PNG.';
        } elseif ($f['size'] > 2 * 1024 * 1024) {
            $errors['peta'] = 'Ukuran gambar maksimal 2 MB.';
        }
    }
}

if ($errors) {
    out(400, ['status' => 'error', 'msg' => 'Data error', 'errors' => $errors]);
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$namaFile = '';
try {
    // Menggunakan koneksi dari env.php
    $conn = $koneksi;

    if ($ada_file) {
        $namaFile = bin2hex(random_bytes(8)) . '.' . $ext;
        move_uploaded_file($f['tmp_name'], __DIR__ . '/assets/img/' . $namaFile);
    }

    $kuotaInt = (int)$kuota;
    $stmt = $conn->prepare("INSERT INTO jadwal_jemput (halte, trayek, pengemudi, kuota, waktu, peta) VALUES (?,?,?,?,?,?)");
    $stmt->bind_param('sssiss', $halte, $trayek, $pengemudi, $kuotaInt, $waktu, $namaFile);
    $stmt->execute();
    $id = $conn->insert_id;

    out(201, [
        'status' => 'success',
        'msg' => 'Process success',
        'data' => [
            'id' => (int)$id,
            'halte' => $halte,
            'trayek' => $trayek,
            'pengemudi' => $pengemudi,
            'kuota' => $kuotaInt,
            'waktu' => $waktu,
            'peta' => $namaFile,
            'peta_url' => $namaFile !== '' ? $base_url . 'assets/img/' . $namaFile : ''
        ]
    ]);
} catch (Throwable $e) {
    if ($namaFile !== '' && file_exists(__DIR__ . '/assets/img/' . $namaFile)) {
        unlink(__DIR__ . '/assets/img/' . $namaFile);
    }
    out(500, ['status' => 'error', 'msg' => 'Server error']);
}