<?php
// PB-015 · Statistik armada. Pertahankan include untuk sesi dan koneksi MySQL.
require_once __DIR__ . '/../../assets/cek-sesi.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['status'=>'error','msg'=>'Metode tidak didukung.']);
    exit();
}
// Tabel mobil+penyewaan. Parameter tidak ada.
// Ganti respons 501 di bawah dengan pekerjaan pada Issue. Lihat be/contoh/baca.php.
http_response_code(501);
echo json_encode(['status'=>'error','msg'=>'PB-015 belum diimplementasikan.']);
