// Rute bersama. Setiap empat kode membuka satu fitur.
var daftarModul = [
    {
        "nama": "Profil petugas",
        "kode": [
            "PA-001",
            "PA-025",
            "PA-049",
            "PA-073"
        ],
        "path": "akun/profil",
        "grup": "Akun",
        "baca": "Profil saya",
        "aksi": "Perbarui profil"
    },
    {
        "nama": "Aktivitas masuk",
        "kode": [
            "PA-002",
            "PA-026",
            "PA-050",
            "PA-074"
        ],
        "path": "akun/aktivitas",
        "grup": "Akun",
        "baca": "Riwayat login",
        "aksi": "Ganti password"
    },
    {
        "nama": "Katalog buku",
        "kode": [
            "PA-003",
            "PA-027",
            "PA-051",
            "PA-075"
        ],
        "path": "buku/katalog",
        "grup": "Buku",
        "baca": "Daftar buku",
        "aksi": "Tambah buku"
    },
    {
        "nama": "Identitas buku",
        "kode": [
            "PA-004",
            "PA-028",
            "PA-052",
            "PA-076"
        ],
        "path": "buku/detail",
        "grup": "Buku",
        "baca": "Detail buku",
        "aksi": "Edit identitas"
    },
    {
        "nama": "Sampul buku",
        "kode": [
            "PA-005",
            "PA-029",
            "PA-053",
            "PA-077"
        ],
        "path": "buku/sampul",
        "grup": "Buku",
        "baca": "Buku tanpa sampul",
        "aksi": "Unggah sampul"
    },
    {
        "nama": "Pembersihan katalog",
        "kode": [
            "PA-006",
            "PA-030",
            "PA-054",
            "PA-078"
        ],
        "path": "buku/arsip",
        "grup": "Buku",
        "baca": "Buku tanpa transaksi",
        "aksi": "Hapus buku"
    },
    {
        "nama": "Keanggotaan",
        "kode": [
            "PA-007",
            "PA-031",
            "PA-055",
            "PA-079"
        ],
        "path": "anggota/daftar",
        "grup": "Anggota",
        "baca": "Daftar anggota",
        "aksi": "Daftarkan anggota"
    },
    {
        "nama": "Kontak anggota",
        "kode": [
            "PA-008",
            "PA-032",
            "PA-056",
            "PA-080"
        ],
        "path": "anggota/kontak",
        "grup": "Anggota",
        "baca": "Kartu anggota",
        "aksi": "Edit kontak"
    },
    {
        "nama": "Status anggota",
        "kode": [
            "PA-009",
            "PA-033",
            "PA-057",
            "PA-081"
        ],
        "path": "anggota/status",
        "grup": "Anggota",
        "baca": "Anggota per status",
        "aksi": "Ubah status anggota"
    },
    {
        "nama": "Administrasi anggota",
        "kode": [
            "PA-010",
            "PA-034",
            "PA-058",
            "PA-082"
        ],
        "path": "anggota/hapus",
        "grup": "Anggota",
        "baca": "Anggota tanpa riwayat",
        "aksi": "Hapus anggota"
    },
    {
        "nama": "Peminjaman",
        "kode": [
            "PA-011",
            "PA-035",
            "PA-059",
            "PA-083"
        ],
        "path": "pinjam/baru",
        "grup": "Peminjaman",
        "baca": "Buku tersedia",
        "aksi": "Catat peminjaman"
    },
    {
        "nama": "Perpanjangan",
        "kode": [
            "PA-012",
            "PA-036",
            "PA-060",
            "PA-084"
        ],
        "path": "pinjam/perpanjang",
        "grup": "Peminjaman",
        "baca": "Pinjaman aktif",
        "aksi": "Perpanjang batas"
    },
    {
        "nama": "Riwayat pinjam",
        "kode": [
            "PA-013",
            "PA-037",
            "PA-061",
            "PA-085"
        ],
        "path": "pinjam/riwayat",
        "grup": "Peminjaman",
        "baca": "Riwayat per anggota",
        "aksi": "Cetak bukti pinjam"
    },
    {
        "nama": "Pengembalian",
        "kode": [
            "PA-014",
            "PA-038",
            "PA-062",
            "PA-086"
        ],
        "path": "kembali/proses",
        "grup": "Pengembalian",
        "baca": "Pinjaman belum kembali",
        "aksi": "Catat pengembalian"
    },
    {
        "nama": "Riwayat kembali",
        "kode": [
            "PA-015",
            "PA-039",
            "PA-063",
            "PA-087"
        ],
        "path": "kembali/riwayat",
        "grup": "Pengembalian",
        "baca": "Daftar pengembalian",
        "aksi": "Cetak tanda terima"
    },
    {
        "nama": "Reservasi buku",
        "kode": [
            "PA-016",
            "PA-040",
            "PA-064",
            "PA-088"
        ],
        "path": "reservasi/antrean",
        "grup": "Reservasi",
        "baca": "Antrean reservasi",
        "aksi": "Buat reservasi"
    },
    {
        "nama": "Tindak lanjut reservasi",
        "kode": [
            "PA-017",
            "PA-041",
            "PA-065",
            "PA-089"
        ],
        "path": "reservasi/status",
        "grup": "Reservasi",
        "baca": "Antrean siap dihubungi",
        "aksi": "Tutup reservasi"
    },
    {
        "nama": "Keterlambatan",
        "kode": [
            "PA-018",
            "PA-042",
            "PA-066",
            "PA-090"
        ],
        "path": "laporan/terlambat",
        "grup": "Laporan",
        "baca": "Lewat jatuh tempo",
        "aksi": "Cetak rekap keterlambatan"
    },
    {
        "nama": "Popularitas buku",
        "kode": [
            "PA-019",
            "PA-043",
            "PA-067",
            "PA-091"
        ],
        "path": "laporan/populer",
        "grup": "Laporan",
        "baca": "Buku sering dipinjam",
        "aksi": "Cetak peringkat periode"
    },
    {
        "nama": "Statistik program studi",
        "kode": [
            "PA-020",
            "PA-044",
            "PA-068",
            "PA-092"
        ],
        "path": "laporan/prodi",
        "grup": "Laporan",
        "baca": "Anggota per prodi",
        "aksi": "Cetak aktivitas prodi"
    },
    {
        "nama": "Kondisi koleksi",
        "kode": [
            "PA-021",
            "PA-045",
            "PA-069",
            "PA-093"
        ],
        "path": "laporan/kondisi",
        "grup": "Laporan",
        "baca": "Buku kembali rusak",
        "aksi": "Cetak kondisi periode"
    },
    {
        "nama": "Ketersediaan koleksi",
        "kode": [
            "PA-022",
            "PA-046",
            "PA-070",
            "PA-094"
        ],
        "path": "laporan/stok",
        "grup": "Laporan",
        "baca": "Stok menipis",
        "aksi": "Cetak rekap stok"
    },
    {
        "nama": "Sirkulasi harian",
        "kode": [
            "PA-023",
            "PA-047",
            "PA-071",
            "PA-095"
        ],
        "path": "laporan/harian",
        "grup": "Laporan",
        "baca": "Transaksi hari ini",
        "aksi": "Cetak sirkulasi periode"
    },
    {
        "nama": "Dashboard perpustakaan",
        "kode": [
            "PA-024",
            "PA-048",
            "PA-072",
            "PA-096"
        ],
        "path": "laporan/ringkasan",
        "grup": "Laporan",
        "baca": "Indikator layanan",
        "aksi": "Cetak ringkasan layanan"
    }
];
