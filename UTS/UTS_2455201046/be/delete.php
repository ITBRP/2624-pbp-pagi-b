
<?php
// Hapus satu jadwal lapangan berdasarkan ID.
header("Content-Type: application/json; charset=UTF-8");

// Memeriksa method request
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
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

// Memanggil koneksi database
include(__DIR__ . '/assets/env.php');

// Mengambil data berdasarkan ID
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

// Menyimpan data sebelum dihapus
$row = $result->fetch_assoc();

if (!$row) {
    http_response_code(404);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data not found'
    ]);
    exit();
}

// Menghapus data dari database
$sql = "DELETE FROM jadwal_lapangan WHERE id = $id";
$result = mysqli_query($koneksi, $sql);

if (!$result) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// HAPUS FILE JIKA ADA
$fileLama = __DIR__ . '/assets/img/' . basename($row['logo'] ?? '');

if (is_file($fileLama)) {
    unlink($fileLama);
}

// Mengirim response berhasil
http_response_code(200);

echo json_encode([
    'status' => 'success',
    'msg' => 'Delete data success',
    'data' => [
        'id' => $id
    ]
]);
