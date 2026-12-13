CREATE TABLE IF NOT EXISTS pengembalian (
    id INT AUTO_INCREMENT PRIMARY KEY,
    peminjaman_id INT NOT NULL UNIQUE,
    tanggal_kembali DATE NOT NULL,
    kondisi VARCHAR(32),
    hari_terlambat INT NOT NULL,
    FOREIGN KEY (peminjaman_id) REFERENCES peminjaman(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
