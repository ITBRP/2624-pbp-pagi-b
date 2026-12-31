<?php
// API baca. Ambil daftar dan saring berdasarkan nama.
require_once __DIR__.'/../assets/cek-token.php';
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['status'=>'error','msg'=>'Gunakan GET.']);
    exit();
}
$q = $_GET['q'] ?? '';
if (!is_string($q) || mb_strlen($q)>80) {
    http_response_code(400);
    echo json_encode(['status'=>'error','msg'=>'Pencarian maksimal 80 karakter.']);
    exit();
}
$stmt = $koneksi->prepare('SELECT id, nama FROM merek_mobil WHERE nama LIKE ? ORDER BY id DESC');
$pola = '%'.trim($q).'%';
if (!$stmt || !$stmt->bind_param('s', $pola) || !$stmt->execute()) {
    http_response_code(500);
    echo json_encode(['status'=>'error','msg'=>'Periksa instalasi tabel merek_mobil.']);
    exit();
}
echo json_encode(['status'=>'success','msg'=>'Merek Mobil','data'=>$stmt->get_result()->fetch_all(MYSQLI_ASSOC)]);
