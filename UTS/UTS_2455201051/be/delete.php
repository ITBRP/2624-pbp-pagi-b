<?php
// Hapus satu resep sesuai ID yang dipilih pada tabel di select.html.
// Header ini memberi tahu jQuery bahwa isi respons berupa JSON dengan teks UTF-8.
header("Content-Type: application/json; charset=UTF-8");

// API ini menerima DELETE untuk menghapus data.
// Jika metode lain dipakai, kirim status 405. exit() menghentikan PHP agar proses di bawah tidak ikut berjalan.
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(405);
    // json_encode mengubah array PHP menjadi teks JSON. echo mengirimnya ke pemanggil API.
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// CEK ID
// Baca id dari bagian ?id= pada URL dan periksa apakah nilainya bilangan bulat.
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
// Tolak ID yang hilang, salah format, nol, atau negatif sebelum menjalankan query.
if (!$id || $id < 1) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'ID tidak valid'
    ]);
    exit();
}

// Muat koneksi MySQL dan alamat backend dari pengaturan lokal.
include('assets/env.php');

// WHERE membatasi pencarian di tabel resep_kopi ke baris dengan ID yang diminta.
$sql_cari = "SELECT * FROM resep_kopi WHERE id = $id";
// Jalankan SELECT. Jika MySQL gagal menjalankannya, beri tahu pemanggil lewat status 500.
$hasil_cari = $koneksi->query($sql_cari);
if (!$hasil_cari) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Simpan nama gambar sebelum barisnya dihapus dari database.
$data_resep = $hasil_cari->fetch_assoc();
// Query bisa berhasil tanpa menemukan baris. Kembalikan 404 jika ID tersebut tidak ada.
if (!$data_resep) {
    http_response_code(404);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data not found'
    ]);
    exit();
}

// WHERE id membatasi penghapusan ke satu baris. Tanpa WHERE, semua baris bisa terhapus.
$sql_hapus = "DELETE FROM resep_kopi WHERE id = $id";
// Jalankan DELETE terlebih dahulu. Jika gagal, hentikan proses supaya file gambar tetap ada.
$hasil_hapus = mysqli_query($koneksi, $sql_hapus);
if (!$hasil_hapus) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// HAPUS FILE JIKA ADA
// Setelah DELETE berhasil, cari file gambar di folder assets/img pada server.
// basename mengambil nama file saja. __DIR__ menunjuk ke folder tempat kode PHP ini berada.
$file_lama = __DIR__ . '/assets/img/' . basename($data_resep['hasil'] ?? '');
// Panggil unlink hanya jika file benar-benar ada di folder gambar.
if (is_file($file_lama)) {
    unlink($file_lama);
}

// Kirim kembali ID yang dihapus agar pemanggil dapat mengenali data yang sudah dihapus.
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Delete data success',
    'data' => ['id' => $id]
]);
