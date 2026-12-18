<?php
require_once __DIR__ . '/assets/env.php';
require_once __DIR__ . '/assets/helper.php';

cek_method('GET');

$res = $koneksi->query("SELECT * FROM setoran_sampah ORDER BY id DESC");
if (!$res) {
    json_response(500, [
        'status' => 'error',
        'msg'    => 'Server error'
    ]);
}

$list = [];
while ($row = $res->fetch_assoc()) {
    $list[] = format_row($row, $base_url);
}

json_response(200, [
    'status' => 'success',
    'msg'    => 'Process success',
    'data'   => $list
]);