<?php
// Contoh API GET yang benar-benar dipakai beranda. File tugas berada satu tingkat lebih dalam.
require_once __DIR__ . '/../assets/cek-sesi.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['status'=>'error','msg'=>'Gunakan GET.']);
    exit();
}
// UNION ALL menggabungkan hasil hitung menjadi satu daftar.
$q = "
    SELECT 'Mobil' AS nama, COUNT(*) AS jumlah FROM mobil
    UNION ALL
    SELECT 'Pelanggan' AS nama, COUNT(*) AS jumlah FROM pelanggan
    UNION ALL
    SELECT 'Penyewaan' AS nama, COUNT(*) AS jumlah FROM penyewaan
";
$result = $koneksi->query($q);
if (!$result) {
    http_response_code(500);
    echo json_encode(['status'=>'error','msg'=>'Periksa tabel aplikasi.']);
    exit();
}
echo json_encode(['status'=>'success','msg'=>'Data awal','data'=>$result->fetch_all(MYSQLI_ASSOC)]);
