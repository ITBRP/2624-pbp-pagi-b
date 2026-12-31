CREATE TABLE IF NOT EXISTS penyewaan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pelanggan_id INT NOT NULL,
    mobil_id INT NOT NULL,
    tanggal_mulai DATE NOT NULL,
    durasi_hari INT NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'Aktif',
    tarif INT NOT NULL,
    total BIGINT NOT NULL,
    FOREIGN KEY (pelanggan_id) REFERENCES pelanggan(id),
    FOREIGN KEY (mobil_id) REFERENCES mobil(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
