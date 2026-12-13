<?php
// PB-009 · Pelanggan tanpa sewa. Pertahankan include untuk sesi dan koneksi MySQL.
require_once __DIR__ . '/../../assets/cek-sesi.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['status'=>'error','msg'=>'Metode tidak didukung.']);
    exit();
}
// Tabel pelanggan+penyewaan. Parameter q.
// Ganti respons 501 di bawah dengan pekerjaan pada Issue. Lihat be/contoh/baca.php.
http_response_code(501);
echo json_encode(['status'=>'error','msg'=>'PB-009 belum diimplementasikan.']);
