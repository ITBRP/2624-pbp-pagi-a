# Petunjuk UAS

**Perpustakaan · Pagi A · PBP 2026**  
24 fitur untuk 24 mahasiswa. Setiap mahasiswa mengerjakan empat Issue pada satu fitur dari API sampai tampilan. [Cari Issue kelas](https://github.com/ITBRP/2624-pbp-pagi-a/issues) dan gunakan filter `assignee:@me` sesudah dosen menetapkan akun.

## Mulai dari sini

1. Pastikan pekerjaan lokal aman. Dari repo kelas jalankan `git fetch origin`, `git switch master` lalu `git pull --ff-only origin master`. Untuk salinan baru di htdocs gunakan `git clone -b master https://github.com/ITBRP/2624-pbp-pagi-a.git`.
2. Jalankan Apache dan MySQL di XAMPP dengan PHP 8.0+, mysqli dengan mysqlnd dan mbstring. Di [phpMyAdmin](http://localhost/phpmyadmin/) buat **database kosong** `uas_pbp26_pa` dengan utf8mb4. Tabel akan dibuat dari browser. Tidak perlu impor SQL, npm atau Composer.
3. Baca [petunjuk lokal](http://localhost/2624-pbp-pagi-a/UAS/petunjuk.html). XAMPP standar memakai MySQL di `127.0.0.1:3306` dengan pengguna `root` dan sandi kosong. Bila berbeda, salin `be/assets/env-contoh.php` menjadi `be/assets/env.php` lalu sesuaikan. Untuk PHP di host dan MySQL Docker gunakan port yang dipublikasikan, misalnya 952. Untuk PHP dalam container lihat bagian Docker di petunjuk.
   URL lengkap frontend mengikuti protokol, host, port dan folder halaman. Tidak perlu mengatur alamat API manual.
4. Buka [install.php](http://localhost/2624-pbp-pagi-a/UAS/install.php) sekali untuk memasang tabel, data contoh dan akun latihan. Masuk ke [aplikasi](http://localhost/2624-pbp-pagi-a/UAS/) memakai `admin` / `admin`. Sandi admin yang sudah ada tetap berlaku. Hanya untuk localhost.
5. Buka **Data master → Kategori Buku**. Cari Teknologi, tambah Referensi, ubah, cetak PDF dan hapus data latihanmu. Sesuaikan semua URL dengan nama folder repo dan port Apache lokal.

## Struktur dan cara kerja

- Jangan commit `be/assets/env.php`. Gunakan data latihan untuk screenshot.
- `fe/assets/env.js` dan `be/assets/env.php` adalah file lokal yang diabaikan Git. Menu bersama ada di `fe/assets/menu.js`. Jangan simpan kata sandi di JavaScript. Bootstrap dan jQuery sudah tersedia. Gambar unggahan masuk ke `be/assets/img/`.
- `be/contoh/baca.php`, `be/contoh/aksi.php`, `fe/contoh/baca.html` dan `fe/contoh/aksi.html` menunjukkan CRUD serta cetak. Lihat `be/migrations/` untuk susunan tabel dan `tugas/` untuk salinan setiap Issue.
- Selama M1, uji API dengan sesi login. HTTP 501 berarti file tugas belum diimplementasikan. Akses langsung fitur dari peta tugas tetap tersedia.
- Saat M2, hapus komentar `<!-- MENU NONAKTIF -->` di baris pertama file baca milikmu. Muat ulang agar menu muncul. Cukup edit file yang ditunjuk Issue.
- Setiap minggu buat satu branch dari master terbaru sesuai nama di Issue. Buat satu PR ke **master** dengan kode, nomor Issue dan bukti uji. Hindari data pribadi, sandi, cookie dan env lokal. Setelah review dan merge, dosen menutup Issue.
- Setiap kartu bernilai 25% dari paket individu. Sertakan bukti hasil normal, kasus batas atau gagal, dan perbandingan dengan sumber data. M5 untuk integrasi serta revisi.

### Urutan demonstrasi per minggu

Instalasi, data awal, login, logout, navigasi, dan contoh API sudah tersedia di branch master. Setelah login, buka **Cek API minggu 1** di beranda. Jalankan pemeriksaan pada salinan kelas yang sudah memuat PR mahasiswa. Tampilan ini membaca API lokal, bukan nilai mahasiswa.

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


Simpan laporan transaksi sebagai PDF, cocokkan angka dengan data sumber, lalu uji logout dan akses API tanpa sesi.
