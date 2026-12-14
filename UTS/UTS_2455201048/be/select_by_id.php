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

// ID harus berupa angka bulat positif
$idHewan = '';
if (isset($_GET['id']) && is_string($_GET['id'])) {
    $idHewan = $_GET['id'];
}
if (!preg_match('/^[1-9][0-9]*$/D', $idHewan)) {
    kirimRespons(400, ['status' => 'error', 'msg' => 'ID tidak valid']);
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

    // Cari data berdasarkan ID
    $perintah = $koneksi->prepare('SELECT * FROM penitipan_hewan WHERE id = ?');
    $perintah->bind_param('i', $idHewan);
    $perintah->execute();
    $dataLama = $perintah->get_result()->fetch_assoc();
    if (!$dataLama) {
        kirimRespons(404, ['status' => 'error', 'msg' => 'Data not found']);
    }

    kirimRespons(200, ['status' => 'success', 'msg' => 'Process success', 'data' => rapikanData($dataLama, $alamatBackend)]);
} catch (Throwable $kesalahan) {
    error_log($kesalahan->getMessage());
    kirimRespons(500, ['status' => 'error', 'msg' => 'Server error']);
}
