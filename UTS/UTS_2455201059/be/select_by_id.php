<?php
header("Content-Type: application/json; charset=UTF-8");

// Kirim respons JSON beserta kode HTTP, lalu berhenti.
function kirim($kode, $isi) {
    http_response_code($kode);
    echo json_encode($isi);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    kirim(405, ['status' => 'error', 'msg' => 'Method tidak diizinkan']);
}

// ID harus bilangan bulat positif.
$id = $_GET['id'] ?? '';
if (!is_string($id) || !preg_match('/^[1-9][0-9]*$/D', $id)) {
    kirim(400, ['status' => 'error', 'msg' => 'ID tidak valid']);
}

include('assets/env.php');

// Cari data berdasarkan ID.
$stmt = mysqli_prepare($koneksi, "SELECT * FROM jadwal_jemput WHERE id = ?");
if (!$stmt || !mysqli_stmt_execute($stmt, [$id])) {
    kirim(500, ['status' => 'error', 'msg' => 'Server error']);
}
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$data) {
    kirim(404, ['status' => 'error', 'msg' => 'Data not found']);
}
$data['peta_url'] = $data['peta'] === '' ? '' : $base_url . 'assets/img/' . rawurlencode($data['peta']);
kirim(200, ['status' => 'success', 'msg' => 'Process success', 'data' => $data]);