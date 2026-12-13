# Kontrak database · Rental mobil

Tugas PB-001 merancang tipe data, batas panjang, nilai default, kunci dan relasi. Nama tabel serta kolom di bawah dipakai bersama oleh tim API dan frontend.

- pengguna · id, username, password_hash
- mobil · id, nomor_polisi, model, transmisi, tarif_per_hari, foto
- pelanggan · id, kode_pelanggan, nama, telepon, alamat
- penyewaan · id, pelanggan_id, mobil_id, tanggal_mulai, durasi_hari, status, tarif, total
- pengembalian · id, penyewaan_id, tanggal_kembali, kondisi, biaya_akhir

## Relasi wajib

penyewaan.mobil_id → mobil.id, penyewaan.pelanggan_id → pelanggan.id, pengembalian.penyewaan_id → penyewaan.id (unik).

Gunakan id sebagai primary key auto increment, username unik, password_hash sepanjang 255 karakter, serta nilai unik untuk nomor_polisi dan kode_pelanggan. Simpan nomor telepon sebagai teks, uang dalam rupiah bulat, tanggal sebagai DATE dan angka stok tanpa pecahan. Sesuaikan ukuran kolom dengan validasi tugas terkait. Simpan nama file gambar, lalu bentuk URL di API.

## Urutan pengerjaan

1. Buat lima file SQL bernomor 001 sampai 005 pada folder ini. Satu file membuat satu tabel. Jalankan melalui tab Impor di phpMyAdmin pada database uji baru sesuai urutan nama file.
2. Pastikan tabel induk dibuat sebelum tabel anak. Jangan menonaktifkan pemeriksaan foreign key. Gunakan InnoDB dan utf8mb4. Jangan menghapus database atau data milik teman.
3. Uji input valid, kode ganda, dan referensi ID yang tidak ada. Ulangi dari awal di database uji kedua yang kosong. Catat hasil pada PR dan sertakan diagram relasi dari phpMyAdmin.
4. Setelah PR migrasi masuk ke UAS, setiap anggota memperbarui branch dan menjalankan migrasi di database lokal masing-masing. Untuk pengujian login, siapkan akun fiktif lokal. Jangan commit kredensial.

## File yang harus dibuat

- `001_create_pengguna.sql`
- `002_create_mobil.sql`
- `003_create_pelanggan.sql`
- `004_create_penyewaan.sql`
- `005_create_pengembalian.sql`
