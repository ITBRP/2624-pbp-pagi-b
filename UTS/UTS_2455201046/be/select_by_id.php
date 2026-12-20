
<?php
// Ambil satu jadwal lapangan berdasarkan ID.
header("Content-Type: application/json; charset=UTF-8");

// Memeriksa method request
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// CEK ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'ID harus berupa bilangan bulat positif'
    ]);
    exit();
}

// Memanggil koneksi database dan base URL
include(__DIR__ . '/assets/env.php');

// Mengambil satu data jadwal lapangan berdasarkan ID
$q = "SELECT * FROM jadwal_lapangan WHERE id = $id";

$result = $koneksi->query($q);

if (!$result) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Mengambil satu baris data
$row = $result->fetch_assoc();

// Jika data tidak ditemukan
if (!$row) {
    http_response_code(404);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data not found'
    ]);
    exit();
}

// Membuat URL gambar
$row['logo_url'] = '';

if (!empty($row['logo'])) {
    $row['logo_url'] = $base_url . 'assets/img/' . rawurlencode($row['logo']);
}

// Mengirim data berhasil
http_response_code(200);

echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => $row
]);
