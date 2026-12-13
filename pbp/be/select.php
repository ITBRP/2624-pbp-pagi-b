<?php
header("Content-Type: application/json; charset=UTF-8");

// CEK METHOD
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// QUERY AMBIL SEMUA DATA
include('assets/env.php');

// Bentuk URL gambar langsung di query.
$urlGambar = $koneksi->real_escape_string($base_url . 'assets/img/');
$q = "
    SELECT *,
           IF(photo != '', CONCAT('$urlGambar', photo), '') AS photo_url
    FROM cars
    ORDER BY id DESC
";
$result = $koneksi->query($q);
if (!$result) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Ambil semua baris sebagai array dengan nama kolom sebagai kunci.
$data = $result->fetch_all(MYSQLI_ASSOC);

// JIKA DATA KOSONG
if (count($data) == 0) {
    echo json_encode([
        'status' => 'success',
        'msg' => 'Tidak ada data',
        'data' => []
    ]);
    exit();
}

// BERHASIL AMBIL DATA
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => $data
]);
