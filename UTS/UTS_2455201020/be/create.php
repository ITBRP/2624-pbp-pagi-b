<?php
require_once __DIR__ . '/assets/env.php';

wajib_method('POST');

list($d, $file, $err) = validasi_input();
if ($err) {
    gagal(400, 'Data error', $err);
}

$db = koneksi();
$nama = $file ? simpan_gambar($file) : '';

try {
    $stmt = $db->prepare('INSERT INTO peserta_lari (pelari, nomor, usia, jarak, komunitas, potret) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->bind_param('ssisss', $d['pelari'], $d['nomor'], $d['usia'], $d['jarak'], $d['komunitas'], $nama);
    $stmt->execute();
    $id = $db->insert_id;
    $stmt->close();
} catch (Throwable $e) {
    hapus_gambar($nama);
    throw $e;
}

kirim(201, [
    'status' => 'success',
    'msg'    => 'Process success',
    'data'   => format_row(cari($db, $id)),
]);
