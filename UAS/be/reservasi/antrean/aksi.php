<?php
// PA-064 · Buat reservasi. Pertahankan include untuk sesi dan koneksi MySQL.
require_once __DIR__ . '/../../assets/cek-sesi.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status'=>'error','msg'=>'Metode tidak didukung.']);
    exit();
}
// Tabel reservasi+buku+anggota. Parameter anggota_id, buku_id, tanggal.
// Ganti respons 501 di bawah dengan pekerjaan pada Issue. Lihat be/contoh/catatan.php.
http_response_code(501);
echo json_encode(['status'=>'error','msg'=>'PA-064 belum diimplementasikan.']);
