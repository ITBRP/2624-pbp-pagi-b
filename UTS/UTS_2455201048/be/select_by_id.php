<?php
// Mengambil satu data
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=UTF-8');

// Mengirim jawaban JSON lalu menghentikan program
function kirimRespons($kodeHttp, $isiRespons)
{
    http_response_code($kodeHttp);
    echo json_encode($isiRespons);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    kirimRespons(405, ['status' => 'error', 'msg' => 'Method tidak diizinkan']);
}

// ID harus bilangan bulat positif
$idHewan = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$idHewan || $idHewan < 1) {
    kirimRespons(400, ['status' => 'error', 'msg' => 'ID tidak boleh kosong']);
}

include('assets/env.php');

// Cari data berdasarkan ID
$hasil = $koneksi->query("SELECT * FROM penitipan_hewan WHERE id = $idHewan");
if (!$hasil) {
    kirimRespons(500, ['status' => 'error', 'msg' => 'Server error']);
}
$dataHewan = $hasil->fetch_assoc();
if (!$dataHewan) {
    kirimRespons(404, ['status' => 'error', 'msg' => 'ID tidak ditemukan']);
}

$dataHewan['id'] = (int) $dataHewan['id'];
$dataHewan['malam'] = (int) $dataHewan['malam'];
$dataHewan['foto_url'] = '';
if ($dataHewan['foto'] != '') {
    $dataHewan['foto_url'] = $base_url . 'assets/img/' . rawurlencode($dataHewan['foto']);
}

kirimRespons(200, ['status' => 'success', 'msg' => 'Process success', 'data' => $dataHewan]);
