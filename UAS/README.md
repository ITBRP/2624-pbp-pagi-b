# Petunjuk UAS

**Rental Mobil · Pagi B · PBP 2026**  
16 fitur untuk 16 mahasiswa. Setiap mahasiswa mengerjakan empat Issue pada satu fitur dari API sampai tampilan. [Cari Issue kelas](https://github.com/ITBRP/2624-pbp-pagi-b/issues) dan gunakan filter `assignee:@me` sesudah dosen menetapkan akun.

## Mulai dari sini

1. Gunakan branch awal `master`. Nama branch tugas tercantum di setiap Issue.
2. Jalankan Apache dan MySQL di XAMPP dengan PHP 8.0+, mysqli dengan mysqlnd dan mbstring. Di phpMyAdmin buat **database kosong** `uas_pbp26_pb` dengan utf8mb4. Tabel akan dibuat dari browser. Tidak perlu impor SQL, npm atau Composer.
3. Salin `fe/assets/env-contoh.js` menjadi `fe/assets/env.js` tanpa mengubah isinya. Salin `be/assets/env-contoh.php` menjadi `be/assets/env.php`. Sesuaikan hanya bila MySQL berbeda dari XAMPP standar. Pertahankan konfigurasi lokal yang sudah cocok.
4. Buka `UAS/install.php` sekali, termasuk untuk proyek lama. Installer menambahkan tabel token tanpa menghapus data. Gunakan akun latihan awal `admin` / `admin` atau sandi yang sudah diubah.
5. Buka **Data master → Merek Mobil**. Cari Toyota, tambah Suzuki, ubah, cetak PDF dan hapus data latihanmu. Gunakan alamat server yang sama selama latihan.

## Login manual di Postman

Buka `UAS/petunjuk.html#postman` lewat Apache untuk melihat URL lengkap sesuai komputer kamu. Buat request sendiri di setiap tab Postman.

1. **POST `be/auth/login.php` · tanpa token**. Pilih **No Auth**. Di **Body → form-data**, buat dua baris Text untuk `username` dan `password`. Nilai awal keduanya `admin`. Klik **Send** dan salin nilai `data.token` tanpa tanda petik. [Isian login](acuan/postman-login.jpg) · [Nilai token yang disalin](acuan/postman-respons.jpg).
2. **GET `be/auth/status.php` · wajib login**. Di tab baru, pilih **Authorization → Bearer Token**. Tempel nilai tadi ke **Token** tanpa mengetik kata Bearer. Klik **Send**. Pastikan HTTP 200 dan `masuk` bernilai `true`. [Kolom Bearer Token](acuan/postman-token.jpg) · [Hasil pemeriksaan](acuan/postman-status.jpg).
3. **API tugas · wajib login**. Buat request baru sesuai metode dan endpoint di Issue. Pasang Bearer Token pada setiap request. Isi Params dan Body sesuai kartu, lalu cocokkan hasilnya. Coba **No Auth** untuk menguji penolakan HTTP 401.
4. **POST `be/auth/logout.php` · wajib login**. Kirim dengan token tanpa Body. Token yang sudah dipakai logout atau berumur 8 jam harus diganti dengan hasil login baru.

Token pada gambar sudah dicabut. Gunakan token sendiri dan rahasiakan selama pengujian.

Di API pribadi gunakan `../../assets/cek-token.php` untuk memperoleh `$pengguna_id`. Frontend mengirim token otomatis pada permintaan jQuery ke `base_url`. Konfigurasi standar tidak perlu diedit. Khusus dua server lokal berbeda, isi `uasBackend` di salinan `env.js` dengan URL lengkap folder API berakhiran `/be/`. Frontend dan backend sama-sama menggunakan Apache dan PHP.

## Struktur dan cara kerja

- Jangan commit `be/assets/env.php`. Gunakan data latihan untuk screenshot.
- `fe/assets/env.js` dan `be/assets/env.php` adalah file lokal yang diabaikan Git. Menu bersama ada di `fe/assets/menu.js`. Jangan simpan kata sandi di JavaScript. Bootstrap dan jQuery sudah tersedia. Gambar unggahan masuk ke `be/assets/img/`.
- `be/contoh/baca.php`, `be/contoh/aksi.php`, `fe/contoh/baca.html` dan `fe/contoh/aksi.html` menunjukkan CRUD serta cetak. Lihat `be/migrations/` untuk susunan tabel dan `tugas/` untuk salinan setiap Issue.
- Buat folder dan file sesuai Issue. Setelah membuat `fe/…/baca.html`, muat ulang aplikasi agar menu muncul. Tambahkan file aksi pada folder fitur yang sama.
- Gunakan checklist pengerjaan dan pengujian di setiap Issue. Samarkan data pribadi, token dan sandi. Tiap Issue berbobot 25% dari paket individu.

### Alur pengerjaan

Keempat tugas boleh diselesaikan dalam satu hari. Gunakan API baca untuk menampilkan data, kemudian hubungkan API aksi dengan formulir atau cetakan. Uji hasilnya bersama sebelum menyerahkan PR. Gunakan data latihan untuk penghapusan.

Pilih **Pengujian API mahasiswa → Cek API baca** di beranda untuk memeriksa bentuk respons. Bandingkan isinya dengan data sumber dan contoh JSON di Issue.

| Prioritas | API baca | Tampilan baca | API aksi | Tampilan aksi |
|---|---|---|---|---|
| 1. Akun | PB-001 – PB-002 | PB-017 – PB-018 | PB-033 – PB-034 | PB-049 – PB-050 |
| 2. Mobil dan pelanggan | PB-003 – PB-009 | PB-019 – PB-025 | PB-035 – PB-041 | PB-051 – PB-057 |
| 3. Sewa, kembali dan servis | PB-010 – PB-014 | PB-026 – PB-030 | PB-042 – PB-046 | PB-058 – PB-062 |
| 4. Laporan | PB-015 – PB-016 | PB-031 – PB-032 | PB-047 – PB-048 | PB-063 – PB-064 |

**Uji penerimaan akhir** · Pilih mobil dan pelanggan. Sewa mobil seharga Rp350.000 per hari selama dua hari. Tolak sewa ganda, kembalikan tepat waktu, lalu cocokkan biaya Rp700.000 dengan laporan pendapatan.


Simpan laporan transaksi sebagai PDF, cocokkan angka dengan data sumber, lalu uji logout dan akses API tanpa token.
