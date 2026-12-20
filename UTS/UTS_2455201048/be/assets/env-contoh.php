<?php
// Copy file ini menjadi env.php, lalu edit hanya env.php.
mysqli_report(MYSQLI_REPORT_OFF);

// Urutan: alamat server, pengguna, kata sandi, nama database, port
$koneksi = new mysqli('127.0.0.1', 'root', '', 'db_penitipan', 3306);

if ($koneksi->connect_error) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'msg' => 'Server error']);
    exit();
}
$koneksi->set_charset('utf8mb4');

// Alamat folder be mengikuti letak proyek secara otomatis
$base_url = 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']) . '/';
