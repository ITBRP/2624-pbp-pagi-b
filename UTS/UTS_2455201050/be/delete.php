<?php
require_once __DIR__ . '/assets/env.php';
require_once __DIR__ . '/assets/helper.php';

cek_method('DELETE');
$id = cek_id($_GET['id'] ?? null);

$stmt_cek = $koneksi->prepare("SELECT * FROM setoran_sampah WHERE id = ?");
if (!$stmt_cek) {
    json_response(500, ['status' => 'error', 'msg' => 'Server error']);
}
$stmt_cek->bind_param('i', $id);
$stmt_cek->execute();
$row = $stmt_cek->get_result()->fetch_assoc();
$stmt_cek->close();

if (!$row) {
    json_response(404, [
        'status' => 'error',
        'msg'    => 'Data not found'
    ]);
}

$stmt = $koneksi->prepare("DELETE FROM setoran_sampah WHERE id = ?");
if (!$stmt) {
    json_response(500, ['status' => 'error', 'msg' => 'Server error']);
}
$stmt->bind_param('i', $id);
if (!$stmt->execute()) {
    json_response(500, ['status' => 'error', 'msg' => 'Server error']);
}
$stmt->close();

if ($row['bukti'] !== '' && file_exists(__DIR__ . '/assets/img/' . $row['bukti'])) {
    unlink(__DIR__ . '/assets/img/' . $row['bukti']);
}

json_response(200, [
    'status' => 'success',
    'msg'    => 'Delete data success',
    'data'   => [
        'id' => $id
    ]
]);