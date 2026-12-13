<?php
// File env-contoh.php di-copy ke folder yang sama. Beri nama env.php pada hasil copy.
// Edit hanya env.php. Jangan hapus atau ubah file contoh.
// Urutannya adalah host, pengguna, kata sandi, nama database, lalu port MySQL.
mysqli_report(MYSQLI_REPORT_OFF);
$koneksi = new mysqli('127.0.0.1', 'root', '', 'kampus_26_pagib', 3306);

if ($koneksi->connect_error) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'msg' => 'Periksa koneksi database di be/assets/env.php']);
    exit();
}
$koneksi->set_charset('utf8mb4');

// URL gambar otomatis mengikuti alamat server dan letak folder be.
// Contoh URL backend di XAMPP adalah http://localhost/belajargit-pagi-b/pbp/be/
// HTTP_HOST berisi alamat server. dirname mengambil lokasi folder dari alamat file PHP yang dijalankan.
$base_url = 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']) . '/';
