<?php
require_once __DIR__ . '/assets/env.php';
require_once __DIR__ . '/assets/helper.php';

cek_method('GET');
$id = cek_id($_GET['id'] ?? null);

$stmt = $koneksi->prepare("SELECT * FROM setoran_sampah WHERE id = ?");
if (!$stmt) {
    json_response(500, ['status' => 'error', 'msg' => 'Server error']);
}

$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
$row = $res->fetch_assoc();
$stmt->close();

if (!$row) {
    json_response(404, [
        'status' => 'error',
        'msg'    => 'Data not found'
    ]);
}

json_response(200, [
    'status' => 'success',
    'msg'    => 'Process success',
    'data'   => format_row($row, $base_url)
]);