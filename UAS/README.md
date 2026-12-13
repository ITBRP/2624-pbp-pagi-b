# UAS · Rental Mobil · Pagi B

1. Gunakan branch `UAS`, letakkan repo di htdocs, lalu nyalakan Apache dan MySQL di XAMPP.
2. Buka [http://localhost/2624-pbp-pagi-b/UAS/](http://localhost/2624-pbp-pagi-b/UAS/) dan sesuaikan nama folder. Buat akun lokal untuk menjalankan instalasi otomatis.
3. Baca **baca-petunjuk.html** di browser untuk rincian instalasi, UI, API dan daftar pekerjaan. Gunakan [Issues kelas](https://github.com/ITBRP/2624-pbp-pagi-b/issues) untuk melihat tugas.
4. Satu fitur terdiri dari empat tugas mingguan. Edit hanya file yang ditunjuk oleh Issue dan buat PR ke `UAS`.

Aplikasi ini disiapkan untuk latihan di komputer lokal. Respons 501 pada file tugas berarti implementasi mahasiswa masih ditunggu.

### Urutan demonstrasi per minggu

Instalasi, data awal, login, logout, navigasi, dan contoh API sudah tersedia di branch UAS. Setelah login, buka **Cek API minggu 1** di beranda. Jalankan pemeriksaan pada salinan kelas yang sudah memuat PR mahasiswa. Tampilan ini membaca API lokal, bukan nilai mahasiswa.

| Minggu | Hasil yang bisa diperiksa |
|---|---|
| 1 | GET berfungsi di atas data contoh. Periksa status, kunci JSON, dan jumlah baris. Frontend mahasiswa belum diperlukan. |
| 2 | Data yang sama tampil di browser. Uji filter, data kosong dan pesan kesalahan. |
| 3 | Uji aksi melalui Postman. Periksa perubahan data, penolakan input dan angka rekap sebelum membuat UI aksi. |
| 4 | Jalankan tindakan dari browser. Muat ulang dan cocokkan hasil dengan database dan laporan. |
| 5 | Uji alur kelas dari masuk sampai keluar. Perbaiki regresi serta integrasikan sisa PR. |

Mahasiswa dapat bekerja paralel memakai data awal. Urutkan demo di tiap minggu dari atas ke bawah pada tabel ini. Lakukan uji hapus pada data latihan tanpa relasi setelah demo transaksi. Jangan hapus data yang diperlukan kelompok lain.

| Prioritas | M1 | M2 | M3 | M4 |
|---|---|---|---|---|
| 1. Akun | PB-001 – PB-002 | PB-017 – PB-018 | PB-033 – PB-034 | PB-049 – PB-050 |
| 2. Mobil dan pelanggan | PB-003 – PB-009 | PB-019 – PB-025 | PB-035 – PB-041 | PB-051 – PB-057 |
| 3. Sewa, kembali dan servis | PB-010 – PB-014 | PB-026 – PB-030 | PB-042 – PB-046 | PB-058 – PB-062 |
| 4. Laporan | PB-015 – PB-016 | PB-031 – PB-032 | PB-047 – PB-048 | PB-063 – PB-064 |

**Uji penerimaan akhir** · Pilih mobil dan pelanggan. Sewa mobil seharga Rp350.000 per hari selama dua hari. Tolak sewa ganda, kembalikan tepat waktu, lalu cocokkan biaya Rp700.000 dengan laporan pendapatan.
