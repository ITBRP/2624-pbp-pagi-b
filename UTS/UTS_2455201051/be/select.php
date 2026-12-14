<?php
// Kirim daftar resep ke tabel di select.html, mulai dari ID terbesar.
// Header ini memberi tahu jQuery bahwa isi respons berupa JSON dengan teks UTF-8.
header("Content-Type: application/json; charset=UTF-8");

// API ini menerima GET untuk membaca daftar.
// Jika metode lain dipakai, kirim status 405. exit() menghentikan PHP agar proses di bawah tidak ikut berjalan.
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    // json_encode mengubah array PHP menjadi teks JSON. echo mengirimnya ke pemanggil API.
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// Gunakan koneksi MySQL dan alamat backend yang dibuat di env.php.
include('assets/env.php');

// Siapkan alamat folder gambar. real_escape_string menangani karakter khusus saat alamat dimasukkan ke SQL.
// Jika nama file kosong, IF mengembalikan teks kosong untuk hasil_url.
$alamat_folder_gambar = $koneksi->real_escape_string($alamat_dasar_backend . 'assets/img/');
// CONCAT menyambung alamat folder dengan nama file. AS memberi hasilnya nama hasil_url.
// ORDER BY id DESC menempatkan ID terbesar (data terbaru) di baris pertama.
$sql = "
    SELECT *,
           IF(hasil != '', CONCAT('$alamat_folder_gambar', hasil), '') AS hasil_url
    FROM resep_kopi
    ORDER BY id DESC
";
// Jalankan SELECT. Jika MySQL gagal menjalankannya, beri tahu pemanggil lewat status 500.
$hasil_query = $koneksi->query($sql);
if (!$hasil_query) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Ambil semua baris sebagai array dengan nama kolom sebagai kunci.
// Contohnya, $daftar_resep[0]['minuman'] membaca nilai minuman pada baris pertama jika ada data.
$daftar_resep = $hasil_query->fetch_all(MYSQLI_ASSOC);

// JIKA DATA KOSONG
// Daftar kosong tetap dikirim sebagai array agar frontend bisa memeriksa panjangnya.
if (count($daftar_resep) == 0) {
    echo json_encode([
        'status' => 'success',
        'msg' => 'Tidak ada data',
        'data' => []
    ]);
    exit();
}

// Status 200 menandakan permintaan berhasil. jQuery membaca daftar ini melalui respons.data.
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => $daftar_resep
]);
