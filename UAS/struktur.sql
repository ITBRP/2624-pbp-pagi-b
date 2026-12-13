-- Jalankan di database baru khusus kelas ini.
CREATE TABLE pengguna (id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(50) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE mobil (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nomor_polisi VARCHAR(24) NOT NULL UNIQUE,
    model VARCHAR(160) NOT NULL,
    transmisi VARCHAR(160) NOT NULL,
    tarif_per_hari INT NOT NULL,
    foto VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pelanggan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_pelanggan VARCHAR(24) NOT NULL UNIQUE,
    nama VARCHAR(160) NOT NULL,
    telepon VARCHAR(160) NOT NULL,
    alamat VARCHAR(160) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE penyewaan (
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

CREATE TABLE pengembalian (
    id INT AUTO_INCREMENT PRIMARY KEY,
    penyewaan_id INT NOT NULL UNIQUE,
    tanggal_kembali DATE NOT NULL,
    kondisi VARCHAR(32),
    biaya_akhir BIGINT NOT NULL,
    FOREIGN KEY (penyewaan_id) REFERENCES penyewaan(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
