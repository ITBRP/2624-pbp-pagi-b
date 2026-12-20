<?php
require_once __DIR__ . '/assets/env.php';
require_once __DIR__ . '/assets/helper.php';

cek_method('POST');
$id = cek_id($_GET['id'] ?? null);

$stmt_cek = $koneksi->prepare("SELECT * FROM setoran_sampah WHERE id = ?");
if (!$stmt_cek) {
    json_response(500, ['status' => 'error', 'msg' => 'Server error']);
}
$stmt_cek->bind_param('i', $id);
$stmt_cek->execute();
$lama = $stmt_cek->get_result()->fetch_assoc();
$stmt_cek->close();

if (!$lama) {
    json_response(404, [
        'status' => 'error',
        'msg'    => 'Data not found'
    ]);
}

$hasil = validasi_setoran($_POST, $_FILES);
if (!empty($hasil['errors'])) {
    json_response(400, [
        'status' => 'error',
        'msg'    => 'Data error',
        'errors' => $hasil['errors']
    ]);
}

$nama_file_baru = $lama['bukti'];
$file_diupload  = '';

if ($hasil['has_file']) {
    $ext           = strtolower(pathinfo($_FILES['setor_bukti']['name'], PATHINFO_EXTENSION));
    $file_diupload = uniqid('bukti_', true) . '.' . $ext;
    $tujuan        = __DIR__ . '/assets/img/' . $file_diupload;
    if (!move_uploaded_file($_FILES['setor_bukti']['tmp_name'], $tujuan)) {
        json_response(500, ['status' => 'error', 'msg' => 'Server error']);
    }
    $nama_file_baru = $file_diupload;
}

$data = $hasil['clean'];
$stmt = $koneksi->prepare("UPDATE setoran_sampah SET penyetor = ?, anggota = ?, berat = ?, bahan = ?, kondisi = ?, bukti = ? WHERE id = ?");
if (!$stmt) {
    if ($file_diupload !== '' && file_exists(__DIR__ . '/assets/img/' . $file_diupload)) {
        unlink(__DIR__ . '/assets/img/' . $file_diupload);
    }
    json_response(500, ['status' => 'error', 'msg' => 'Server error']);
}

$stmt->bind_param('ssisssi', $data['penyetor'], $data['anggota'], $data['berat'], $data['bahan'], $data['kondisi'], $nama_file_baru, $id);
if (!$stmt->execute()) {
    if ($file_diupload !== '' && file_exists(__DIR__ . '/assets/img/' . $file_diupload)) {
        unlink(__DIR__ . '/assets/img/' . $file_diupload);
    }
    json_response(500, ['status' => 'error', 'msg' => 'Server error']);
}
$stmt->close();

if ($file_diupload !== '' && $lama['bukti'] !== '' && file_exists(__DIR__ . '/assets/img/' . $lama['bukti'])) {
    unlink(__DIR__ . '/assets/img/' . $lama['bukti']);
}

$res = $koneksi->query("SELECT * FROM setoran_sampah WHERE id = " . (int)$id);
$row = $res->fetch_assoc();

json_response(200, [
    'status' => 'success',
    'msg'    => 'Process success',
    'data'   => format_row($row, $base_url)
]);