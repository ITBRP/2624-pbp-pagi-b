<?php
require_once __DIR__ . '/assets/env.php';

wajib_method('DELETE');
$id = ambil_id();

$db = koneksi();
$row = cari($db, $id);
if (!$row) {
    gagal(404, 'Data not found');
}

$stmt = $db->prepare('DELETE FROM peserta_lari WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->close();

hapus_gambar($row['potret']);

kirim(200, [
    'status' => 'success',
    'msg'    => 'Delete data success',
    'data'   => ['id' => $id],
]);
