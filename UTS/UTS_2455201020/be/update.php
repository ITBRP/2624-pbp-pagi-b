<?php
require_once __DIR__ . '/assets/env.php';

wajib_method('POST');
$id = ambil_id();

$db = koneksi();
$lama = cari($db, $id);
if (!$lama) {
    gagal(404, 'Data not found');
}

list($d, $file, $err) = validasi_input();
if ($err) {
    gagal(400, 'Data error', $err);
}

// Tanpa file baru, pertahankan gambar lama
$nama = $file ? simpan_gambar($file) : $lama['potret'];

try {
    $stmt = $db->prepare('UPDATE peserta_lari SET pelari = ?, nomor = ?, usia = ?, jarak = ?, komunitas = ?, potret = ? WHERE id = ?');
    $stmt->bind_param('ssisssi', $d['pelari'], $d['nomor'], $d['usia'], $d['jarak'], $d['komunitas'], $nama, $id);
    $stmt->execute();
    $stmt->close();
} catch (Throwable $e) {
    if ($file) {
        hapus_gambar($nama);
    }
    throw $e;
}

// Hapus file lama hanya setelah perubahan berhasil disimpan
if ($file) {
    hapus_gambar($lama['potret']);
}

kirim(200, [
    'status' => 'success',
    'msg'    => 'Process success',
    'data'   => format_row(cari($db, $id)),
]);
