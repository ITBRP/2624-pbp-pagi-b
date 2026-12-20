<?php
$host = '127.0.0.1';
$user = 'root';
$pass = '';
$db   = 'db_banksampah_2455201050';

$koneksi = new mysqli($host, $user, $pass, $db);
if ($koneksi->connect_error) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'status' => 'error',
        'msg'    => 'Server error'
    ]);
    exit();
}

$base_url = 'http://localhost/2624-pbp-pagi-b/UTS/UTS_2455201050/be/';