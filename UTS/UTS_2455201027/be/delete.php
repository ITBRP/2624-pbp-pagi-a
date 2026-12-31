<?php
    header('Content-Type: application/json; charset=utf-8');

    function out($code, $arr) {
        http_response_code($code);
        echo json_encode($arr);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
        out(405, ['status' => 'error', 'msg' => 'Method tidak diizinkan']);
    }

    $id = $_GET['id'] ?? '';

    if (!is_string($id) || !preg_match('/^[1-9][0-9]*$/D', $id)) {
        out(400, ['status' => 'error', 'msg' => 'ID tidak valid']);
    }

    $id = (int)$id;

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    try {
        // Menggunakan koneksi dari env.php
        require __DIR__ . '/assets/env.php';
        $conn = $koneksi;

        // Cek data dan mengambil nama gambar
        $stmt = $conn->prepare("SELECT peta FROM jadwal_jemput WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();

        $r = $stmt->get_result()->fetch_assoc();

        if (!$r) {
            out(404, ['status' => 'error', 'msg' => 'Data not found']);
        }

        // Hapus data dari database
        $stmt = $conn->prepare("DELETE FROM jadwal_jemput WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();

        // Hapus gambar jika tersedia
        $peta = (string)$r['peta'];

        if ($peta !== '') {
            $p = __DIR__ . '/assets/img/' . basename($peta);

            if (is_file($p)) {
                unlink($p);
            }
        }

        out(200, [
            'status' => 'success',
            'msg' => 'Delete data success',
            'data' => ['id' => $id]
        ]);

    } catch (Throwable $e) {
        // Catat detail error ke log Apache
        error_log($e->getMessage());

        out(500, ['status' => 'error', 'msg' => 'Server error']);
    }