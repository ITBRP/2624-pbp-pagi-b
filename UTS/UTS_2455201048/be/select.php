<?php
ini_set('display_errors', '0');
header('Content-Type: application/json');

// Mengirim jawaban JSON lalu menghentikan program
function kirimRespons($kodeHttp, $isiRespons)
{
    http_response_code($kodeHttp);
    echo json_encode($isiRespons);
    exit;
}

// Menolak metode yang salah
if ($_SERVER['REQUEST_METHOD'] != 'GET') {
    kirimRespons(405, ['status' => 'error', 'msg' => 'Method tidak diizinkan']);
}

// Menyiapkan satu data sebelum dikirim
function rapikanData($data, $alamatBackend)
{
    $data['id'] = (int) $data['id'];
    $data['malam'] = (int) $data['malam'];
    $data['foto_url'] = '';
    if ($data['foto'] != '') {
        $data['foto_url'] = $alamatBackend . 'assets/img/' . $data['foto'];
    }
    return $data;
}

try {
    require 'assets/env.php';
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $koneksi = new mysqli($namaServer, $namaPengguna, $kataSandi, $namaDatabase);
    $koneksi->set_charset('utf8mb4');

    // Data terbaru tampil paling atas
    $hasilQuery = $koneksi->query('SELECT * FROM penitipan_hewan ORDER BY id DESC');
    $daftarHewan = [];
    while ($baris = $hasilQuery->fetch_assoc()) {
        $daftarHewan[] = rapikanData($baris, $alamatBackend);
    }
    kirimRespons(200, ['status' => 'success', 'msg' => 'Process success', 'data' => $daftarHewan]);
} catch (Throwable $kesalahan) {
    error_log($kesalahan->getMessage());
    kirimRespons(500, ['status' => 'error', 'msg' => 'Server error']);
}
