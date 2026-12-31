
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

$id = $_GET['id'] ?? '';
if (!is_string($id) || !preg_match('/^[1-9][0-9]*$/D', $id)) {
    out(400, ['status' => 'error', 'msg' => 'ID tidak valid']);
}
$id = (int)$id;

require __DIR__ . '/assets/env.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function post($k) {
    return (isset($_POST[$k]) && is_string($_POST[$k])) ? $_POST[$k] : '';
}

$namaBaru = '';

try {
    // Menggunakan koneksi dari env.php
    $conn = $koneksi;

    // Cek data ada
    $stmt = $conn->prepare("SELECT * FROM jadwal_jemput WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $lama = $stmt->get_result()->fetch_assoc();

    if (!$lama) {
        out(404, ['status' => 'error', 'msg' => 'Data not found']);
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

    // peta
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

    $kuotaInt = (int)$kuota;
    $petaLama = (string)$lama['peta'];
    $petaFinal = $petaLama;

    if ($ada_file) {
        $namaBaru = bin2hex(random_bytes(8)) . '.' . $ext;

        if (!move_uploaded_file($f['tmp_name'], __DIR__ . '/assets/img/' . $namaBaru)) {
            throw new RuntimeException('Gagal menyimpan gambar.');
        }

        $petaFinal = $namaBaru;
    }

    $stmt = $conn->prepare("UPDATE jadwal_jemput SET halte=?, trayek=?, pengemudi=?, kuota=?, waktu=?, peta=? WHERE id=?");
    $stmt->bind_param('sssissi', $halte, $trayek, $pengemudi, $kuotaInt, $waktu, $petaFinal, $id);
    $stmt->execute();

    // Hapus file lama setelah berhasil disimpan
    if ($ada_file && $petaLama !== '') {
        $p = __DIR__ . '/assets/img/' . basename($petaLama);
        if (is_file($p)) unlink($p);
    }

    out(200, [
        'status' => 'success',
        'msg' => 'Process success',
        'data' => [
            'id' => $id,
            'halte' => $halte,
            'trayek' => $trayek,
            'pengemudi' => $pengemudi,
            'kuota' => $kuotaInt,
            'waktu' => $waktu,
            'peta' => $petaFinal,
            'peta_url' => $petaFinal !== '' ? $base_url . 'assets/img/' . $petaFinal : ''
        ]
    ]);

} catch (Throwable $e) {
    if ($namaBaru !== '' && is_file(__DIR__ . '/assets/img/' . $namaBaru)) {
        unlink(__DIR__ . '/assets/img/' . $namaBaru);
    }

    out(500, ['status' => 'error', 'msg' => 'Server error']);
}
