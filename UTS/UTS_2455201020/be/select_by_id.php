<?php
require_once __DIR__ . '/assets/env.php';

wajib_method('GET');
$id = ambil_id();

$db = koneksi();
$row = cari($db, $id);
if (!$row) {
    gagal(404, 'Data not found');
}

kirim(200, [
    'status' => 'success',
    'msg'    => 'Process success',
    'data'   => format_row($row),
]);
