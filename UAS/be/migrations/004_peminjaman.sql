CREATE TABLE IF NOT EXISTS peminjaman (
    id INT AUTO_INCREMENT PRIMARY KEY,
    anggota_id INT NOT NULL,
    buku_id INT NOT NULL,
    tanggal_pinjam DATE NOT NULL,
    diperpanjang TINYINT NOT NULL DEFAULT 0, batas_pengembalian DATE NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'Aktif',
    FOREIGN KEY (anggota_id) REFERENCES anggota(id),
    FOREIGN KEY (buku_id) REFERENCES buku(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
