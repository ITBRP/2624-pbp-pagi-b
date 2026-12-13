// Setiap fitur menghubungkan empat tugas dan satu contoh uji GET.
var daftarModul = [
    {
        "nama": "Profil petugas",
        "kode": [
            "PB-001",
            "PB-017",
            "PB-033",
            "PB-049"
        ],
        "path": "akun/profil",
        "grup": "Akun",
        "baca": "Profil saya",
        "aksi": "Perbarui profil",
        "parameter": "",
        "kolom": [
            "username",
            "nama",
            "telepon"
        ]
    },
    {
        "nama": "Aktivitas masuk",
        "kode": [
            "PB-002",
            "PB-018",
            "PB-034",
            "PB-050"
        ],
        "path": "akun/aktivitas",
        "grup": "Akun",
        "baca": "Riwayat login",
        "aksi": "Ganti password",
        "parameter": "",
        "kolom": [
            "id",
            "waktu_masuk"
        ]
    },
    {
        "nama": "Katalog mobil",
        "kode": [
            "PB-003",
            "PB-019",
            "PB-035",
            "PB-051"
        ],
        "path": "mobil/katalog",
        "grup": "Mobil",
        "baca": "Daftar armada",
        "aksi": "Tambah mobil",
        "parameter": "?q=Avanza",
        "kolom": [
            "id",
            "nomor_polisi",
            "model",
            "tarif_per_hari"
        ]
    },
    {
        "nama": "Tarif mobil",
        "kode": [
            "PB-004",
            "PB-020",
            "PB-036",
            "PB-052"
        ],
        "path": "mobil/detail",
        "grup": "Mobil",
        "baca": "Detail kendaraan",
        "aksi": "Edit tarif dan model",
        "parameter": "?id=1",
        "kolom": [
            "id",
            "model",
            "tarif_per_hari"
        ]
    },
    {
        "nama": "Foto kendaraan",
        "kode": [
            "PB-005",
            "PB-021",
            "PB-037",
            "PB-053"
        ],
        "path": "mobil/foto",
        "grup": "Mobil",
        "baca": "Armada tanpa foto",
        "aksi": "Unggah foto",
        "parameter": "?q=Avanza",
        "kolom": [
            "id",
            "nomor_polisi",
            "model"
        ]
    },
    {
        "nama": "Administrasi armada",
        "kode": [
            "PB-006",
            "PB-022",
            "PB-038",
            "PB-054"
        ],
        "path": "mobil/hapus",
        "grup": "Mobil",
        "baca": "Mobil tanpa transaksi",
        "aksi": "Hapus kendaraan",
        "parameter": "?q=Innova",
        "kolom": [
            "id",
            "model",
            "nomor_polisi"
        ]
    },
    {
        "nama": "Data pelanggan",
        "kode": [
            "PB-007",
            "PB-023",
            "PB-039",
            "PB-055"
        ],
        "path": "pelanggan/daftar",
        "grup": "Pelanggan",
        "baca": "Daftar pelanggan",
        "aksi": "Tambah pelanggan",
        "parameter": "?q=Dina",
        "kolom": [
            "id",
            "kode_pelanggan",
            "nama"
        ]
    },
    {
        "nama": "Kontak pelanggan",
        "kode": [
            "PB-008",
            "PB-024",
            "PB-040",
            "PB-056"
        ],
        "path": "pelanggan/detail",
        "grup": "Pelanggan",
        "baca": "Detail pelanggan",
        "aksi": "Edit kontak",
        "parameter": "?id=1",
        "kolom": [
            "id",
            "nama",
            "telepon"
        ]
    },
    {
        "nama": "Administrasi pelanggan",
        "kode": [
            "PB-009",
            "PB-025",
            "PB-041",
            "PB-057"
        ],
        "path": "pelanggan/hapus",
        "grup": "Pelanggan",
        "baca": "Pelanggan tanpa sewa",
        "aksi": "Hapus pelanggan",
        "parameter": "?q=Beni",
        "kolom": [
            "id",
            "kode_pelanggan",
            "nama"
        ]
    },
    {
        "nama": "Penyewaan mobil",
        "kode": [
            "PB-010",
            "PB-026",
            "PB-042",
            "PB-058"
        ],
        "path": "sewa/baru",
        "grup": "Penyewaan",
        "baca": "Armada tersedia",
        "aksi": "Catat penyewaan",
        "parameter": "?transmisi=Manual",
        "kolom": [
            "id",
            "model",
            "tarif_per_hari"
        ]
    },
    {
        "nama": "Perpanjangan sewa",
        "kode": [
            "PB-011",
            "PB-027",
            "PB-043",
            "PB-059"
        ],
        "path": "sewa/durasi",
        "grup": "Penyewaan",
        "baca": "Sewa aktif",
        "aksi": "Perpanjang sewa",
        "parameter": "",
        "kolom": [
            "id",
            "model",
            "durasi_hari",
            "total"
        ]
    },
    {
        "nama": "Pengembalian mobil",
        "kode": [
            "PB-012",
            "PB-028",
            "PB-044",
            "PB-060"
        ],
        "path": "kembali/proses",
        "grup": "Pengembalian",
        "baca": "Transaksi belum selesai",
        "aksi": "Catat pengembalian",
        "parameter": "?id=1",
        "kolom": [
            "id",
            "mobil_id",
            "tanggal_mulai",
            "tarif"
        ]
    },
    {
        "nama": "Perawatan kendaraan",
        "kode": [
            "PB-013",
            "PB-029",
            "PB-045",
            "PB-061"
        ],
        "path": "servis/jadwal",
        "grup": "Servis",
        "baca": "Mobil perlu servis",
        "aksi": "Mulai servis",
        "parameter": "",
        "kolom": [
            "id",
            "nomor_polisi",
            "model"
        ]
    },
    {
        "nama": "Penyelesaian servis",
        "kode": [
            "PB-014",
            "PB-030",
            "PB-046",
            "PB-062"
        ],
        "path": "servis/selesai",
        "grup": "Servis",
        "baca": "Servis berjalan",
        "aksi": "Selesaikan servis",
        "parameter": "",
        "kolom": [
            "id",
            "model",
            "tanggal_mulai"
        ]
    },
    {
        "nama": "Kinerja kendaraan",
        "kode": [
            "PB-015",
            "PB-031",
            "PB-047",
            "PB-063"
        ],
        "path": "laporan/armada",
        "grup": "Laporan",
        "baca": "Statistik armada",
        "aksi": "Cetak pemakaian mobil",
        "parameter": "",
        "kolom": [
            "model",
            "jumlah_sewa",
            "total_hari"
        ]
    },
    {
        "nama": "Pendapatan rental",
        "kode": [
            "PB-016",
            "PB-032",
            "PB-048",
            "PB-064"
        ],
        "path": "laporan/pendapatan",
        "grup": "Laporan",
        "baca": "Pendapatan harian",
        "aksi": "Cetak pendapatan periode",
        "parameter": "",
        "kolom": [
            "tanggal_kembali",
            "transaksi",
            "pendapatan"
        ]
    }
];
