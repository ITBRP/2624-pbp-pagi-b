<?php
// Daftar semua penitipan, terbaru di atas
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

include('assets/env.php');

$hasil = $koneksi->query('SELECT * FROM penitipan_hewan ORDER BY id DESC');
if (!$hasil) {
    kirimRespons(500, ['status' => 'error', 'msg' => 'Server error']);
}

$daftarHewan = [];
while ($dataHewan = $hasil->fetch_assoc()) {
    $dataHewan['id'] = (int) $dataHewan['id'];
    $dataHewan['malam'] = (int) $dataHewan['malam'];
    $dataHewan['foto_url'] = '';
    if ($dataHewan['foto'] != '') {
        $dataHewan['foto_url'] = $base_url . 'assets/img/' . rawurlencode($dataHewan['foto']);
    }
    $daftarHewan[] = $dataHewan;
}

kirimRespons(200, ['status' => 'success', 'msg' => 'Process success', 'data' => $daftarHewan]);
