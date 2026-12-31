
<?php
header('Content-Type: application/json; charset=utf-8');

function out($code, $arr) {
    http_response_code($code);
    echo json_encode($arr);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    out(405, ['status' => 'error', 'msg' => 'Method tidak diizinkan']);
}

$id = $_GET['id'] ?? '';

if (!is_string($id) || !preg_match('/^[1-9][0-9]*$/D', $id)) {
    out(400, ['status' => 'error', 'msg' => 'ID tidak valid']);
}

$id = (int)$id;

require __DIR__ . '/assets/env.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    // Menggunakan koneksi dari env.php
    $conn = $koneksi;

    $stmt = $conn->prepare("SELECT * FROM jadwal_jemput WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();

    $r = $stmt->get_result()->fetch_assoc();

    if (!$r) {
        out(404, [
            'status' => 'error',
            'msg' => 'Data not found'
        ]);
    }

    $peta = (string)$r['peta'];

    out(200, [
        'status' => 'success',
        'msg' => 'Process success',
        'data' => [
            'id' => (int)$r['id'],
            'halte' => $r['halte'],
            'trayek' => $r['trayek'],
            'pengemudi' => $r['pengemudi'],
            'kuota' => (int)$r['kuota'],
            'waktu' => $r['waktu'],
            'peta' => $peta,
            'peta_url' => $peta !== '' ? $base_url . 'assets/img/' . $peta : ''
        ]
    ]);

} catch (Throwable $e) {
    out(500, [
        'status' => 'error',
        'msg' => 'Server error'
    ]);
}
