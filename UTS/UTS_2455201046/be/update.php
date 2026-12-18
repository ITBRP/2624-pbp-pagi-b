
<?php
// Perbarui data jadwal lapangan berdasarkan ID.
header("Content-Type: application/json; charset=UTF-8");

// Memeriksa method request
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'PUT') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// CEK ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'ID harus berupa bilangan bulat positif'
    ]);
    exit();
}

// Membaca data PUT jika menggunakan form-urlencoded
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $tipe = $_SERVER['CONTENT_TYPE'] ?? '';

    if (str_starts_with($tipe, 'application/x-www-form-urlencoded')) {
        parse_str(file_get_contents('php://input'), $_POST);
    } else {
        http_response_code(415);
        echo json_encode([
            'status' => 'error',
            'msg' => 'Gunakan POST untuk upload gambar atau PUT dengan form-urlencoded'
        ]);
        exit();
    }
}

// Memanggil koneksi database dan base URL
include(__DIR__ . '/assets/env.php');

// Mengambil data lama berdasarkan ID
$q = "SELECT * FROM jadwal_lapangan WHERE id = $id";
$result = $koneksi->query($q);

if (!$result) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Mengambil data lama
$row = $result->fetch_assoc();

if (!$row) {
    http_response_code(404);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data not found'
    ]);
    exit();
}

// VALIDASI ISIAN FORM
$errors = [];

// VALIDASI LAPANGAN
if (!isset($_POST['main_lapangan']) || !is_string($_POST['main_lapangan'])) {
    $errors['lapangan'] = 'Lapangan wajib diisi';
} else {
    $lapangan = trim($_POST['main_lapangan']);

    if (!in_array($lapangan, ['Utara', 'Selatan', 'Timur'])) {
        $errors['lapangan'] = 'Pilihan lapangan tidak valid';
    }
}

// VALIDASI JAM MULAI
if (!isset($_POST['main_mulai']) || !is_string($_POST['main_mulai'])) {
    $errors['mulai'] = 'Jam mulai wajib diisi';
} else {
    $mulai = trim($_POST['main_mulai']);

    if (!preg_match('/^(0[6-9]|1[0-9]|2[01]):00$/D', $mulai)) {
        $errors['mulai'] = 'Jam mulai harus antara 06:00 sampai 21:00';
    }
}

// VALIDASI NAMA TIM
if (!isset($_POST['main_tim']) || !is_string($_POST['main_tim'])) {
    $errors['tim'] = 'Nama tim wajib diisi';
} else {
    $tim = trim($_POST['main_tim']);

    if (!preg_match('/^[\p{L}\d ]{3,40}$/uD', $tim)) {
        $errors['tim'] = 'Nama tim harus 3-40 karakter berupa huruf, angka dan spasi';
    }
}

// VALIDASI DURASI
if (!isset($_POST['main_durasi']) || !is_string($_POST['main_durasi'])) {
    $errors['durasi'] = 'Lama bermain wajib diisi';
} else {
    $durasi = $_POST['main_durasi'];

    if (!preg_match('/^[0-9]+$/D', $durasi) || (int)$durasi < 1 || (int)$durasi > 3) {
        $errors['durasi'] = 'Lama bermain harus bilangan bulat antara 1 sampai 3';
    } else {
        $durasi = (int)$durasi;
    }
}

// VALIDASI OLAHRAGA
if (!isset($_POST['main_olahraga']) || !is_string($_POST['main_olahraga'])) {
    $errors['olahraga'] = 'Olahraga wajib diisi';
} else {
    $olahraga = trim($_POST['main_olahraga']);

    if (!in_array($olahraga, ['Futsal', 'Basket', 'Voli'])) {
        $errors['olahraga'] = 'Pilihan olahraga tidak valid';
    }
}

// VALIDASI GAMBAR
$statusLogo = false;
$namaLogo = $row['logo'] ?? '';
$fileExt = '';

if (isset($_FILES['main_logo']) && $_FILES['main_logo']['error'] !== UPLOAD_ERR_NO_FILE) {
    $file = $_FILES['main_logo'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors['logo'] = 'Gambar gagal diunggah';
    } else {
        $allowed = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png'
        ];

        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!isset($allowed[$fileExt])) {
            $errors['logo'] = 'File harus JPG, JPEG atau PNG';
        } elseif (mime_content_type($file['tmp_name']) !== $allowed[$fileExt]) {
            $errors['logo'] = 'Format gambar tidak valid';
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $errors['logo'] = 'Ukuran gambar maksimal 2 MB';
        } else {
            $statusLogo = true;
        }
    }
}

// Mengirim pesan jika terdapat kesalahan input
if (count($errors) > 0) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data error',
        'errors' => $errors
    ]);
    exit();
}

// Upload gambar baru jika tersedia
if ($statusLogo) {
    $namaLogo = bin2hex(random_bytes(16)) . '.' . $fileExt;

    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/assets/img/' . $namaLogo)) {
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'msg' => 'Gambar gagal disimpan'
        ]);
        exit();
    }
}

// Query untuk memperbarui data jadwal lapangan
$sql = "
    UPDATE jadwal_lapangan
    SET lapangan = ?, mulai = ?, tim = ?, durasi = ?, olahraga = ?, logo = ?
    WHERE id = ?
";

$stmt = mysqli_prepare($koneksi, $sql);

$result = false;

if ($stmt) {
    $result = mysqli_stmt_execute($stmt, [
        $lapangan,
        $mulai,
        $tim,
        $durasi,
        $olahraga,
        $namaLogo,
        $id
    ]);
}

// Jika penyimpanan database gagal
if (!$result) {
    if ($statusLogo) {
        unlink(__DIR__ . '/assets/img/' . $namaLogo);
    }

    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Hapus gambar lama setelah data berhasil diperbarui
if ($statusLogo && !empty($row['logo'])) {
    $fileLama = __DIR__ . '/assets/img/' . basename($row['logo']);

    if (is_file($fileLama)) {
        unlink($fileLama);
    }
}

// Membuat URL gambar
$urlLogo = '';

if ($namaLogo != '') {
    $urlLogo = $base_url . 'assets/img/' . rawurlencode($namaLogo);
}

// Mengirim response berhasil
http_response_code(200);

echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => [
        'id' => $id,
        'lapangan' => $lapangan,
        'mulai' => $mulai,
        'tim' => $tim,
        'durasi' => $durasi,
        'olahraga' => $olahraga,
        'logo' => $namaLogo,
        'logo_url' => $urlLogo
    ]
]);
