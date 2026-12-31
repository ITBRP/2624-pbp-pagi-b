# Petunjuk UAS

**Rental Mobil · Pagi B · PBP 2026**  
16 fitur untuk 16 mahasiswa. Setiap mahasiswa mengerjakan empat Issue pada satu fitur dari API sampai tampilan. [Cari Issue kelas](https://github.com/ITBRP/2624-pbp-pagi-b/issues) dan gunakan filter `assignee:@me` sesudah dosen menetapkan akun.

## Mulai dari sini

1. Pastikan pekerjaan lokal aman. Dari repo kelas jalankan `git fetch origin`, `git switch master` lalu `git pull --ff-only origin master`. Untuk salinan baru di htdocs gunakan `git clone -b master https://github.com/ITBRP/2624-pbp-pagi-b.git`.
2. Jalankan Apache dan MySQL di XAMPP dengan PHP 8.0+, mysqli dengan mysqlnd dan mbstring. Di phpMyAdmin buat **database kosong** `uas_pbp26_pb` dengan utf8mb4. Tabel akan dibuat dari browser. Tidak perlu impor SQL, npm atau Composer.
3. Baca `petunjuk.html` di folder aplikasi melalui server PHP lokal. XAMPP standar memakai MySQL di `127.0.0.1:3306` dengan pengguna `root` dan sandi kosong. Bila berbeda, salin `be/assets/env-contoh.php` menjadi `be/assets/env.php` lalu sesuaikan. Untuk PHP di host dan MySQL Docker gunakan port yang dipublikasikan, misalnya 952. Untuk PHP dalam container lihat bagian Docker di petunjuk.
   URL lengkap frontend mengikuti protokol, host, port dan folder halaman. Tidak perlu mengatur alamat API manual.
4. Buka `install.php` dari tautan di petunjuk sekali untuk memasang tabel, data contoh dan akun latihan. Masuk ke aplikasi memakai `admin` / `admin`. Sandi admin yang sudah ada tetap berlaku. Hanya untuk latihan di komputer yang menjalankan server.
5. Buka **Data master → Merek Mobil**. Cari Toyota, tambah Suzuki, ubah, cetak PDF dan hapus data latihanmu. Gunakan alamat server yang sama selama latihan.

## Struktur dan cara kerja

- Jangan commit `be/assets/env.php`. Gunakan data latihan untuk screenshot.
- `fe/assets/env.js` dan `be/assets/env.php` adalah file lokal yang diabaikan Git. Menu bersama ada di `fe/assets/menu.js`. Jangan simpan kata sandi di JavaScript. Bootstrap dan jQuery sudah tersedia. Gambar unggahan masuk ke `be/assets/img/`.
- `be/contoh/baca.php`, `be/contoh/aksi.php`, `fe/contoh/baca.html` dan `fe/contoh/aksi.html` menunjukkan CRUD serta cetak. Lihat `be/migrations/` untuk susunan tabel dan `tugas/` untuk salinan setiap Issue.
- Selama M1, uji API dengan sesi login. Buat sendiri folder fitur dan file PHP sesuai Issue. Pemeriksa menandai file yang belum ada sebagai **Belum dikerjakan**. Akses langsung fitur dari peta tugas tetap tersedia.
- Buat folder fitur di `fe` dan file `baca.html` pada M2. Setelah aplikasi dimuat ulang, menu muncul otomatis. Pada M3 dan M4 tambahkan file aksi di folder fitur masing-masing.
- Setiap minggu buat satu branch dari master terbaru sesuai nama di Issue. Buat satu PR ke **master** dengan kode, nomor Issue dan bukti uji. Hindari data pribadi, sandi, cookie dan env lokal. Setelah review dan merge, dosen menutup Issue.
- Setiap kartu bernilai 25% dari paket individu. Sertakan bukti hasil normal, kasus batas atau gagal, dan perbandingan dengan sumber data. M5 untuk integrasi serta revisi.

### Urutan demonstrasi per minggu

Instalasi, data awal, login, logout, navigasi, dan contoh API sudah tersedia di branch master. Setelah login, buka **Cek API minggu 1** di beranda. Jalankan pemeriksaan pada salinan kelas yang sudah memuat PR mahasiswa. Tampilan ini membaca API lokal, bukan nilai mahasiswa.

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


Simpan laporan transaksi sebagai PDF, cocokkan angka dengan data sumber, lalu uji logout dan akses API tanpa sesi.
