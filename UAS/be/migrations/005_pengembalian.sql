CREATE TABLE IF NOT EXISTS pengembalian (
    id INT AUTO_INCREMENT PRIMARY KEY,
    penyewaan_id INT NOT NULL UNIQUE,
    tanggal_kembali DATE NOT NULL,
    kondisi VARCHAR(32),
    biaya_akhir BIGINT NOT NULL,
    FOREIGN KEY (penyewaan_id) REFERENCES penyewaan(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
