-- Jalankan di database baru khusus kelas ini.
CREATE TABLE pengguna (id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(50) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE buku (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_buku VARCHAR(24) NOT NULL UNIQUE,
    judul VARCHAR(160) NOT NULL,
    penulis VARCHAR(160) NOT NULL,
    stok_tersedia INT NOT NULL,
    sampul VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE anggota (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_anggota VARCHAR(24) NOT NULL UNIQUE,
    nama VARCHAR(160) NOT NULL,
    program_studi VARCHAR(160) NOT NULL,
    telepon VARCHAR(160) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE peminjaman (
    id INT AUTO_INCREMENT PRIMARY KEY,
    anggota_id INT NOT NULL,
    buku_id INT NOT NULL,
    tanggal_pinjam DATE NOT NULL,
    batas_pengembalian DATE NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'Aktif',
    FOREIGN KEY (anggota_id) REFERENCES anggota(id),
    FOREIGN KEY (buku_id) REFERENCES buku(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pengembalian (
    id INT AUTO_INCREMENT PRIMARY KEY,
    peminjaman_id INT NOT NULL UNIQUE,
    tanggal_kembali DATE NOT NULL,
    kondisi VARCHAR(32),
    hari_terlambat INT NOT NULL,
    FOREIGN KEY (peminjaman_id) REFERENCES peminjaman(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
