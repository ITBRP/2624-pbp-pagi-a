# UAS · Perpustakaan · Pagi A

1. Gunakan branch `UAS`, letakkan repo di htdocs, lalu nyalakan Apache dan MySQL di XAMPP.
2. Buka [http://localhost/2624-pbp-pagi-a/UAS/](http://localhost/2624-pbp-pagi-a/UAS/) dan sesuaikan nama folder. Buat akun lokal untuk menjalankan instalasi otomatis.
3. Baca **baca-petunjuk.html** di browser untuk rincian instalasi, UI, API dan daftar pekerjaan. Gunakan [Issues kelas](https://github.com/ITBRP/2624-pbp-pagi-a/issues) untuk melihat tugas.
4. Satu fitur terdiri dari empat tugas mingguan. Edit hanya file yang ditunjuk oleh Issue dan buat PR ke `UAS`.

Aplikasi ini disiapkan untuk latihan di komputer lokal. Respons 501 pada file tugas berarti implementasi mahasiswa masih ditunggu.

### Urutan demonstrasi per minggu

Instalasi, data awal, login, logout, navigasi, dan contoh API sudah tersedia di branch UAS. Setelah login, buka **Cek API minggu 1** di beranda. Jalankan pemeriksaan pada salinan kelas yang sudah memuat PR mahasiswa. Tampilan ini membaca API lokal, bukan nilai mahasiswa.

| Minggu | Hasil yang bisa diperiksa |
|---|---|
| 1 | GET berfungsi di atas data contoh. Periksa status, kunci JSON, dan jumlah baris. Frontend mahasiswa belum diperlukan. |
| 2 | Data yang sama tampil di browser. Uji filter, data kosong dan pesan kesalahan. |
| 3 | Uji aksi melalui Postman. Periksa perubahan data, penolakan input dan angka rekap sebelum membuat UI aksi. |
| 4 | Jalankan tindakan dari browser. Muat ulang dan cocokkan hasil dengan database dan laporan. |
| 5 | Uji alur kelas dari masuk sampai keluar. Perbaiki regresi serta integrasikan sisa PR. |

Mahasiswa dapat bekerja paralel memakai data awal. Urutkan demo di tiap minggu dari atas ke bawah pada tabel ini. Lakukan uji hapus pada data latihan tanpa relasi setelah demo transaksi. Jangan hapus data yang diperlukan kelompok lain.

| Prioritas | M1 | M2 | M3 | M4 |
|---|---|---|---|---|
| 1. Akun | PA-001 – PA-002 | PA-025 – PA-026 | PA-049 – PA-050 | PA-073 – PA-074 |
| 2. Buku dan anggota | PA-003 – PA-010 | PA-027 – PA-034 | PA-051 – PA-058 | PA-075 – PA-082 |
| 3. Pinjam, kembali dan reservasi | PA-011 – PA-017 | PA-035 – PA-041 | PA-059 – PA-065 | PA-083 – PA-089 |
| 4. Laporan dan ringkasan | PA-018 – PA-024 | PA-042 – PA-048 | PA-066 – PA-072 | PA-090 – PA-096 |

**Uji penerimaan akhir** · Cari buku dan anggota, pinjam satu buku, lalu periksa bahwa stok turun satu. Kembalikan dalam kondisi Baik. Pastikan stok pulih dan laporan sirkulasi mencatat kedua transaksi.
