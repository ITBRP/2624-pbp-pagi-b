<?php
// Perbarui data mobil sesuai ID yang dikirim dari edit.html.
header("Content-Type: application/json; charset=UTF-8");

// CEK METHOD
if ($_SERVER['REQUEST_METHOD'] !== 'PUT' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// CEK ID
// Baca id dari bagian ?id= pada URL dan periksa apakah nilainya bilangan bulat.
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'ID harus berupa bilangan bulat positif'
    ]);
    exit();
}

// Form jQuery memakai POST. Untuk PUT, baca data dari isi request.
if ($_SERVER['REQUEST_METHOD'] == 'PUT') {
    $tipe = $_SERVER['CONTENT_TYPE'] ?? '';
    if (str_starts_with($tipe, 'application/x-www-form-urlencoded')) {
        parse_str(file_get_contents('php://input'), $_POST);
    } elseif (function_exists('request_parse_body') && str_starts_with($tipe, 'multipart/form-data;')) {
        [$_POST, $_FILES] = request_parse_body();
    } else {
        http_response_code(415);
        echo json_encode(['status' => 'error', 'msg' => 'Gunakan POST untuk upload gambar atau PUT dengan form-urlencoded']);
        exit();
    }
}

// AMBIL DATA BERDASARKAN ID
include('assets/env.php');

$q = "SELECT * FROM cars WHERE id = $id";
$result = $koneksi->query($q);
if (!$result) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Data lama diperlukan jika pengguna tidak memilih gambar baru.
$row = $result->fetch_assoc();
if (!$row) {
    http_response_code(404);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data not found'
    ]);
    exit();
}

// CEK PAYLOAD
// Kumpulkan pesan per kolom. Jika car_brand salah, kirim pesannya dengan kunci brand.
$errors = [];

if(!isset($_POST['car_brand']) || !is_string($_POST['car_brand'])){
    $errors['brand'] = 'car_brand is required';
}else{
    $car_brand = trim($_POST['car_brand']);
    if(mb_strlen($car_brand) < 2 || mb_strlen($car_brand) > 50){
        $errors['brand'] = 'Merek harus 2 sampai 50 karakter';
    }
}

if(!isset($_POST['car_model']) || !is_string($_POST['car_model'])){
    $errors['model'] = 'car_model is required';
}else{
    $car_model = trim($_POST['car_model'], ' ');
    // \p{L} mencakup huruf beraksen, misalnya é.
    if(!preg_match('/^[\p{L}\d ]{1,50}$/uD', $car_model)){
        $errors['model'] = 'Model wajib diisi, maksimal 50 karakter berupa huruf, angka dan spasi';
    }
}

if(!isset($_POST['car_year']) || !is_string($_POST['car_year'])){
    $errors['year'] = 'car_year is required';
}else{
    $car_year = $_POST['car_year'];
    if(!preg_match('/^[0-9]{4}$/D', $car_year) || $car_year < 1990 || $car_year > date('Y')){
        $errors['year'] = 'Tahun harus 4 digit dari 1990 sampai tahun ini';
    }
}

if(!isset($_POST['car_price']) || !is_string($_POST['car_price'])){
    $errors['price'] = 'car_price is required';
}else{
    $car_price = $_POST['car_price'];
    if(!preg_match('/^[0-9]+$/D', $car_price) || $car_price < 1 || $car_price > 2147483647){
        $errors['price'] = 'Harga harus bilangan bulat antara 1 dan 2147483647';
    }
}

if(!isset($_POST['car_transmission'])){
    $car_transmission = $row['transmission'];
}else{
    $car_transmission = is_string($_POST['car_transmission']) ? $_POST['car_transmission'] : '';
    if(!in_array($car_transmission, ['manual', 'automatic'])){
        $errors['transmission'] = 'Pilih transmisi manual atau otomatis';
    }
}

// CEK FILE
$statusPhoto = false;
$namaPhoto = $row['photo'] ?? '';

if(isset($_FILES['car_photo']) && $_FILES['car_photo']['error'] !== UPLOAD_ERR_NO_FILE){
    $file = $_FILES['car_photo'];
    if($file['error'] !== UPLOAD_ERR_OK){
        $errors['photo'] = 'Gambar gagal diunggah';
    }else{
        // Cocokkan ekstensi dengan jenis file yang terbaca dari isi gambar.
        $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if(!isset($allowed[$fileExt]) || mime_content_type($file['tmp_name']) !== $allowed[$fileExt]){
            $errors['photo'] = 'File harus JPG, JPEG atau PNG';
        }else{
            $statusPhoto = true;
        }
    }
}

// Kirim semua kesalahan sekaligus dan hentikan proses sebelum menyimpan perubahan.
if(count($errors) > 0){
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data error',
        'errors' => $errors
    ]);
    exit();
}

if($statusPhoto){
    // Beri nama acak agar file dengan nama asli yang sama tidak saling menimpa.
    $namaPhoto = bin2hex(random_bytes(16)) . '.' . $fileExt;
    if(!move_uploaded_file($file['tmp_name'], __DIR__ . '/assets/img/' . $namaPhoto)){
        http_response_code(500);
        echo json_encode(['status' => 'error', 'msg' => 'Gambar gagal disimpan']);
        exit();
    }
}

// UPDATE DATA
$sql = "
    UPDATE cars SET brand = ?, model = ?, year = ?, price = ?, transmission = ?, photo = ?
    WHERE id = ?
";

// Urutan nilai pada mysqli_stmt_execute mengikuti urutan tanda tanya di query.
$stmt = mysqli_prepare($koneksi, $sql);
$result = false;
if($stmt){
    $result = mysqli_stmt_execute($stmt, [$car_brand, $car_model, $car_year, $car_price, $car_transmission, $namaPhoto, $id]);
}

// Jika query gagal, hapus gambar baru yang telanjur diunggah.
if(!$result){
    if($statusPhoto){
        unlink(__DIR__ . '/assets/img/' . $namaPhoto);
    }
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Hapus file lama setelah data berhasil diubah.
if($statusPhoto){
    $fileLama = __DIR__ . '/assets/img/' . basename($row['photo'] ?? '');
    if (is_file($fileLama)) {
        unlink($fileLama);
    }
}

$urlPhoto = '';
if($namaPhoto != ''){
    $urlPhoto = $base_url . 'assets/img/' . rawurlencode($namaPhoto);
}

http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => [
        'id' => $id,
        'brand' => $car_brand,
        'model' => $car_model,
        'year' => $car_year,
        'price' => $car_price,
        'transmission' => $car_transmission,
        'photo' => $namaPhoto,
        'photo_url' => $urlPhoto
    ]
]);
