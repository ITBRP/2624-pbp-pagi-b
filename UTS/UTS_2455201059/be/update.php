<?php
header("Content-Type: application/json; charset=UTF-8");

// Kirim respons JSON beserta kode HTTP, lalu berhenti.
function kirim($kode, $isi) {
    http_response_code($kode);
    echo json_encode($isi);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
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

// Validasi ulang, aturannya sama dengan create.php.
$errors = [];

// Ambil lima isian wajib. Tolak jika tidak dikirim, kosong, atau hanya spasi.
$input = [];
foreach (['halte', 'trayek', 'pengemudi', 'kuota', 'waktu'] as $kolom) {
    $nama = 'jemput_' . $kolom;
    if (!isset($_POST[$nama]) || !is_string($_POST[$nama]) || trim($_POST[$nama]) === '') {
        $errors[$kolom] = $nama . ' wajib diisi';
    } else {
        $input[$kolom] = $_POST[$nama];
    }
}

// Halte harus sama persis dengan salah satu pilihan.
if (isset($input['halte']) && !in_array($input['halte'], ['Stasiun', 'Terminal', 'Asrama'], true)) {
    $errors['halte'] = 'Pilih Stasiun, Terminal, atau Asrama';
}

// Trayek: dua digit, garis miring, dua huruf kapital. Contoh 12/AB.
if (isset($input['trayek']) && !preg_match('#^[0-9]{2}/[A-Z]{2}$#D', $input['trayek'])) {
    $errors['trayek'] = 'Format: dua digit, garis miring, dua huruf kapital (12/AB)';
}

// Pengemudi: 3 sampai 60 karakter, hanya huruf dan spasi.
if (isset($input['pengemudi'])) {
    $input['pengemudi'] = trim($input['pengemudi']);
    if (!preg_match('/^[\p{L} ]{3,60}$/uD', $input['pengemudi'])) {
        $errors['pengemudi'] = 'Nama harus 3 sampai 60 karakter, hanya huruf dan spasi';
    }
}

// Kuota: bilangan bulat 4 sampai 30.
if (isset($input['kuota']) && (!preg_match('/^[0-9]+$/D', $input['kuota']) || $input['kuota'] < 4 || $input['kuota'] > 30)) {
    $errors['kuota'] = 'Kuota harus bilangan bulat 4 sampai 30';
}

// Waktu harus sama persis dengan salah satu pilihan.
if (isset($input['waktu']) && !in_array($input['waktu'], ['Pagi', 'Siang', 'Sore'], true)) {
    $errors['waktu'] = 'Pilih Pagi, Siang, atau Sore';
}

// Gambar opsional: JPG, JPEG, atau PNG, maksimal 2 MB.
$adaPeta = false;
$namaPeta = '';
if (isset($_FILES['jemput_peta']) && $_FILES['jemput_peta']['error'] !== UPLOAD_ERR_NO_FILE) {
    $file = $_FILES['jemput_peta'];
    // UPLOAD_ERR_INI_SIZE: file melebihi batas upload di php.ini.
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || ($file['error'] === UPLOAD_ERR_OK && $file['size'] > 2 * 1024 * 1024)) {
        $errors['peta'] = 'Ukuran gambar maksimal 2 MB';
    } elseif ($file['error'] !== UPLOAD_ERR_OK) {
        $errors['peta'] = 'Gambar gagal diunggah';
    } else {
        // Ekstensi harus cocok dengan isi file.
        $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!isset($allowed[$ext]) || mime_content_type($file['tmp_name']) !== $allowed[$ext]) {
            $errors['peta'] = 'File harus JPG, JPEG atau PNG';
        } else {
            $adaPeta = true;
        }
    }
}

// Kirim semua kesalahan sekaligus sebelum menyimpan apa pun.
if (count($errors) > 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'msg' => 'Data error', 'errors' => $errors]);
    exit();
}

// Tanpa file baru, nama gambar lama dipertahankan.
$namaPeta = $data['peta'];
if ($adaPeta) {
    $namaPeta = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!@move_uploaded_file($file['tmp_name'], __DIR__ . '/assets/img/' . $namaPeta)) {
        kirim(500, ['status' => 'error', 'msg' => 'Server error']);
    }
}

$sql = "UPDATE jadwal_jemput SET halte = ?, trayek = ?, pengemudi = ?, kuota = ?, waktu = ?, peta = ? WHERE id = ?";
$stmt = mysqli_prepare($koneksi, $sql);
if (!$stmt || !mysqli_stmt_execute($stmt, [
    $input['halte'], $input['trayek'], $input['pengemudi'], $input['kuota'], $input['waktu'], $namaPeta, $id
])) {
    if ($adaPeta) {
        unlink(__DIR__ . '/assets/img/' . $namaPeta);
    }
    kirim(500, ['status' => 'error', 'msg' => 'Server error']);
}

// Gambar lama dihapus setelah perubahan berhasil disimpan.
$lama = __DIR__ . '/assets/img/' . $data['peta'];
if ($adaPeta && $data['peta'] !== '' && is_file($lama)) {
    unlink($lama);
}

$data = [
    'id' => (int) $id,
    'halte' => $input['halte'],
    'trayek' => $input['trayek'],
    'pengemudi' => $input['pengemudi'],
    'kuota' => (int) $input['kuota'],
    'waktu' => $input['waktu'],
    'peta' => $namaPeta
];
$data['peta_url'] = $data['peta'] === '' ? '' : $base_url . 'assets/img/' . rawurlencode($data['peta']);
kirim(200, ['status' => 'success', 'msg' => 'Process success', 'data' => $data]);