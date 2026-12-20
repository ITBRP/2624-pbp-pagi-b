<?php
require_once __DIR__ . '/assets/env.php';
require_once __DIR__ . '/assets/helper.php';

cek_method('POST');

$hasil = validasi_setoran($_POST, $_FILES);
if (!empty($hasil['errors'])) {
    json_response(400, [
        'status' => 'error',
        'msg'    => 'Data error',
        'errors' => $hasil['errors']
    ]);
}

$nama_file = '';
if ($hasil['has_file']) {
    $ext       = strtolower(pathinfo($_FILES['setor_bukti']['name'], PATHINFO_EXTENSION));
    $nama_file = uniqid('bukti_', true) . '.' . $ext;
    $tujuan    = __DIR__ . '/assets/img/' . $nama_file;
    if (!move_uploaded_file($_FILES['setor_bukti']['tmp_name'], $tujuan)) {
        json_response(500, [
            'status' => 'error',
            'msg'    => 'Server error'
        ]);
    }
}

$data = $hasil['clean'];
$stmt = $koneksi->prepare("INSERT INTO setoran_sampah (penyetor, anggota, berat, bahan, kondisi, bukti) VALUES (?, ?, ?, ?, ?, ?)");
if (!$stmt) {
    if ($nama_file !== '' && file_exists(__DIR__ . '/assets/img/' . $nama_file)) {
        unlink(__DIR__ . '/assets/img/' . $nama_file);
    }
    json_response(500, ['status' => 'error', 'msg' => 'Server error']);
}

$stmt->bind_param('ssisss', $data['penyetor'], $data['anggota'], $data['berat'], $data['bahan'], $data['kondisi'], $nama_file);
if (!$stmt->execute()) {
    if ($nama_file !== '' && file_exists(__DIR__ . '/assets/img/' . $nama_file)) {
        unlink(__DIR__ . '/assets/img/' . $nama_file);
    }
    json_response(500, ['status' => 'error', 'msg' => 'Server error']);
}

$new_id = $stmt->insert_id;
$stmt->close();

$res = $koneksi->query("SELECT * FROM setoran_sampah WHERE id = " . (int)$new_id);
$row = $res->fetch_assoc();

json_response(201, [
    'status' => 'success',
    'msg'    => 'Process success',
    'data'   => format_row($row, $base_url)
]);