<?php
require_once __DIR__ . '/assets/env.php';

wajib_method('GET');

$db = koneksi();
$hasil = $db->query('SELECT id, pelari, nomor, usia, jarak, komunitas, potret FROM peserta_lari ORDER BY id DESC');
$data = [];
while ($row = $hasil->fetch_assoc()) {
    $data[] = format_row($row);
}

kirim(200, [
    'status' => 'success',
    'msg'    => 'Process success',
    'data'   => $data,
]);
