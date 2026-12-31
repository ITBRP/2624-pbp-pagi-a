# Petunjuk UAS

**Perpustakaan · Pagi A · PBP 2026**  
24 fitur untuk 24 mahasiswa. Setiap mahasiswa mengerjakan empat Issue pada satu fitur dari API sampai tampilan. [Cari Issue kelas](https://github.com/ITBRP/2624-pbp-pagi-a/issues) dan gunakan filter `assignee:@me` sesudah dosen menetapkan akun.

## Mulai dari sini

1. Pastikan pekerjaan lokal aman. Dari repo kelas jalankan `git fetch origin`, `git switch master` lalu `git pull --ff-only origin master`. Untuk salinan baru di htdocs gunakan `git clone -b master https://github.com/ITBRP/2624-pbp-pagi-a.git`.
2. Jalankan Apache dan MySQL di XAMPP dengan PHP 8.0+, mysqli dengan mysqlnd dan mbstring. Di phpMyAdmin buat **database kosong** `uas_pbp26_pa` dengan utf8mb4. Tabel akan dibuat dari browser. Tidak perlu impor SQL, npm atau Composer.
3. Baca `petunjuk.html` di folder aplikasi melalui server PHP lokal. XAMPP standar memakai MySQL di `127.0.0.1:3306` dengan pengguna `root` dan sandi kosong. Bila berbeda, salin `be/assets/env-contoh.php` menjadi `be/assets/env.php` lalu sesuaikan. Untuk PHP di host dan MySQL Docker gunakan port yang dipublikasikan, misalnya 952. Untuk PHP dalam container lihat bagian Docker di petunjuk.
   URL lengkap frontend mengikuti protokol, host, port dan folder halaman. Tidak perlu mengatur alamat API manual.
4. Buka `install.php` dari tautan di petunjuk sekali untuk memasang tabel, data contoh dan akun latihan. Masuk ke aplikasi memakai `admin` / `admin`. Sandi admin yang sudah ada tetap berlaku. Hanya untuk latihan di komputer yang menjalankan server.
5. Buka **Data master → Kategori Buku**. Cari Teknologi, tambah Referensi, ubah, cetak PDF dan hapus data latihanmu. Gunakan alamat server yang sama selama latihan.

## Struktur dan cara kerja

- Jangan commit `be/assets/env.php`. Gunakan data latihan untuk screenshot.
- `fe/assets/env.js` dan `be/assets/env.php` adalah file lokal yang diabaikan Git. Menu bersama ada di `fe/assets/menu.js`. Jangan simpan kata sandi di JavaScript. Bootstrap dan jQuery sudah tersedia. Gambar unggahan masuk ke `be/assets/img/`.
- `be/contoh/baca.php`, `be/contoh/aksi.php`, `fe/contoh/baca.html` dan `fe/contoh/aksi.html` menunjukkan CRUD serta cetak. Lihat `be/migrations/` untuk susunan tabel dan `tugas/` untuk salinan setiap Issue.
- Buat folder dan file sesuai Issue. Setelah membuat `fe/…/baca.html`, muat ulang aplikasi agar menu muncul. Tambahkan file aksi pada folder fitur yang sama.
- Gunakan satu branch dan satu PR ke `master` untuk tiap Issue. Cantumkan kode, nomor Issue dan hasil uji. Samarkan data pribadi, cookie dan sandi. Tiap Issue berbobot 25% dari paket individu.

### Alur pengerjaan

Keempat tugas boleh diselesaikan dalam satu hari. Gunakan API baca untuk menampilkan data, kemudian hubungkan API aksi dengan formulir atau cetakan. Uji hasilnya bersama sebelum menyerahkan PR. Gunakan data latihan untuk penghapusan.

Pilih **Pengujian API mahasiswa → Cek API baca** di beranda untuk memeriksa bentuk respons. Bandingkan isinya dengan data sumber dan contoh JSON di Issue.

| Prioritas | API baca | Tampilan baca | API aksi | Tampilan aksi |
|---|---|---|---|---|
| 1. Akun | PA-001 – PA-002 | PA-025 – PA-026 | PA-049 – PA-050 | PA-073 – PA-074 |
| 2. Buku dan anggota | PA-003 – PA-010 | PA-027 – PA-034 | PA-051 – PA-058 | PA-075 – PA-082 |
| 3. Pinjam, kembali dan reservasi | PA-011 – PA-017 | PA-035 – PA-041 | PA-059 – PA-065 | PA-083 – PA-089 |
| 4. Laporan dan ringkasan | PA-018 – PA-024 | PA-042 – PA-048 | PA-066 – PA-072 | PA-090 – PA-096 |

**Uji penerimaan akhir** · Cari buku dan anggota, pinjam satu buku, lalu periksa bahwa stok turun satu. Kembalikan dalam kondisi Baik. Pastikan stok pulih dan laporan sirkulasi mencatat kedua transaksi.


Simpan laporan transaksi sebagai PDF, cocokkan angka dengan data sumber, lalu uji logout dan akses API tanpa sesi.
