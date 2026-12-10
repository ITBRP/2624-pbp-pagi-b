<?php
header("Content-Type: application/json; charset=UTF-8");

// CEK METHOD HARUS GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit;
}

// KONEKSI DATABASE
include('env.php');

// CEK KONEKSI ERROR
if ($koneksi->connect_error) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit;
}

// QUERY AMBIL SEMUA DATA
$q = "SELECT * FROM cars ORDER BY id DESC";
$result = $koneksi->query($q);
$data = [];

while ($row = $result->fetch_assoc()) {
    // Jika ada cover, bentuk URL
    if (!empty($row['photo'])) {
        $row['photo_url'] = "http://php.test/kampus/belajargit-pagi-b/pbp/be/img/" . $row['photo'];
    }
    $data[] = $row;
}

// JIKA DATA KOSONG
if (count($data) == 0) {
    http_response_code(200);
    echo json_encode([
        'status' => 'success',
        'msg' => 'Tidak ada data',
        'data' => []
    ]);
    exit;
}

// BERHASIL AMBIL DATA
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => $data
]);