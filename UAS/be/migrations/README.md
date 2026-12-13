# Kontrak database · Perpustakaan

Tugas PA-001 merancang tipe data, batas panjang, nilai default, kunci dan relasi. Nama tabel serta kolom di bawah dipakai bersama oleh tim API dan frontend.

- pengguna · id, username, password_hash
- buku · id, kode_buku, judul, penulis, stok_tersedia, sampul
- anggota · id, kode_anggota, nama, program_studi, telepon
- peminjaman · id, anggota_id, buku_id, tanggal_pinjam, batas_pengembalian, status
- pengembalian · id, peminjaman_id, tanggal_kembali, kondisi, hari_terlambat

## Relasi wajib

peminjaman.anggota_id → anggota.id, peminjaman.buku_id → buku.id, pengembalian.peminjaman_id → peminjaman.id (unik).

Gunakan id sebagai primary key auto increment, username unik, password_hash sepanjang 255 karakter, serta nilai unik untuk kode_buku dan kode_anggota. Simpan nomor telepon sebagai teks, uang dalam rupiah bulat, tanggal sebagai DATE dan angka stok tanpa pecahan. Sesuaikan ukuran kolom dengan validasi tugas terkait. Simpan nama file gambar, lalu bentuk URL di API.

## Urutan pengerjaan

1. Buat lima file SQL bernomor 001 sampai 005 pada folder ini. Satu file membuat satu tabel. Jalankan melalui tab Impor di phpMyAdmin pada database uji baru sesuai urutan nama file.
2. Pastikan tabel induk dibuat sebelum tabel anak. Jangan menonaktifkan pemeriksaan foreign key. Gunakan InnoDB dan utf8mb4. Jangan menghapus database atau data milik teman.
3. Uji input valid, kode ganda, dan referensi ID yang tidak ada. Ulangi dari awal di database uji kedua yang kosong. Catat hasil pada PR dan sertakan diagram relasi dari phpMyAdmin.
4. Setelah PR migrasi masuk ke UAS, setiap anggota memperbarui branch dan menjalankan migrasi di database lokal masing-masing. Untuk pengujian login, siapkan akun fiktif lokal. Jangan commit kredensial.

## File yang harus dibuat

- `001_create_pengguna.sql`
- `002_create_buku.sql`
- `003_create_anggota.sql`
- `004_create_peminjaman.sql`
- `005_create_pengembalian.sql`
