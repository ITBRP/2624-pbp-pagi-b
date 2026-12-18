
<?php
// Kirim daftar jadwal lapangan dalam bentuk JSON.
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

// Memanggil koneksi database dan base URL
include(__DIR__ . '/assets/env.php');

// Menyiapkan alamat folder gambar
$urlLogo = $koneksi->real_escape_string($base_url . 'assets/img/');

// Mengambil semua data jadwal lapangan, mulai dari ID terbesar
$q = "
    SELECT *,
           IF(logo != '', CONCAT('$urlLogo', logo), '') AS logo_url
    FROM jadwal_lapangan
    ORDER BY id DESC
";

// Menjalankan query
$result = $koneksi->query($q);

if (!$result) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Mengambil semua data
$data = $result->fetch_all(MYSQLI_ASSOC);

// Jika data kosong
if (count($data) == 0) {
    echo json_encode([
        'status' => 'success',
        'msg' => 'Tidak ada data',
        'data' => []
    ]);
    exit();
}

// Mengirim data berhasil
http_response_code(200);

echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => $data
]);
