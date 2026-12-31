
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

require __DIR__ . '/assets/env.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    // Menggunakan koneksi dari env.php
    $conn = $koneksi;

    $res = $conn->query("SELECT * FROM jadwal_jemput ORDER BY id DESC");

    $data = [];

    while ($r = $res->fetch_assoc()) {
        $peta = (string)$r['peta'];

        $data[] = [
            'id' => (int)$r['id'],
            'halte' => $r['halte'],
            'trayek' => $r['trayek'],
            'pengemudi' => $r['pengemudi'],
            'kuota' => (int)$r['kuota'],
            'waktu' => $r['waktu'],
            'peta' => $peta,
            'peta_url' => $peta !== '' ? $base_url . 'assets/img/' . $peta : ''
        ];
    }

    out(200, [
        'status' => 'success',
        'msg' => 'Process success',
        'data' => $data
    ]);

} catch (Throwable $e) {
    out(500, [
        'status' => 'error',
        'msg' => 'Server error'
    ]);
}
