<?php
// Perbarui data mobil sesuai ID yang dikirim dari edit.html.
// Header ini memberi tahu jQuery bahwa isi respons berupa JSON dengan teks UTF-8.
header("Content-Type: application/json; charset=UTF-8");

// API ini menerima POST dari form atau PUT dari klien seperti Postman.
// Jika metode lain dipakai, kirim status 405. exit() menghentikan PHP agar proses di bawah tidak ikut berjalan.
if ($_SERVER['REQUEST_METHOD'] !== 'PUT' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    // json_encode mengubah array PHP menjadi teks JSON. echo mengirimnya ke pemanggil API.
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
    ]);
    exit();
}

// CEK ID
// Baca id dari bagian ?id= pada URL dan periksa apakah nilainya bilangan bulat.
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
// Tolak ID yang hilang, salah format, nol, atau negatif sebelum menjalankan query.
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
    // Content-Type memberi tahu PHP cara membaca data yang dikirim. Gunakan teks kosong jika header ini tidak ada.
    $tipe = $_SERVER['CONTENT_TYPE'] ?? '';
    if (str_starts_with($tipe, 'application/x-www-form-urlencoded')) {
        // Baca isi PUT seperti a=1&b=2, lalu pisahkan nama dan nilainya agar validasi bisa memakai $_POST.
        parse_str(file_get_contents('php://input'), $_POST);
    } elseif (function_exists('request_parse_body') && str_starts_with($tipe, 'multipart/form-data;')) {
        // Jika fungsi ini tersedia, pisahkan isian biasa ke $_POST dan file unggahan ke $_FILES.
        [$_POST, $_FILES] = request_parse_body();
    } else {
        // Format yang dikirim tidak dapat dibaca. Beri tahu pengguna format yang bisa dipakai.
        http_response_code(415);
        echo json_encode(['status' => 'error', 'msg' => 'Gunakan POST untuk upload gambar atau PUT dengan form-urlencoded']);
        exit();
    }
}

// Muat koneksi MySQL dan alamat backend dari pengaturan lokal.
include('assets/env.php');

// WHERE membatasi pencarian di tabel cars ke baris dengan ID yang diminta.
$q = "SELECT * FROM cars WHERE id = $id";
// Jalankan SELECT. Jika MySQL gagal menjalankannya, beri tahu pemanggil lewat status 500.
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
// Query bisa berhasil tanpa menemukan baris. Kembalikan 404 jika ID tersebut tidak ada.
if (!$row) {
    http_response_code(404);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data not found'
    ]);
    exit();
}

// VALIDASI ISIAN FORM
// PHP membaca nilai input dengan name="car_brand" dari $_POST['car_brand'].
// Kumpulkan pesan per kolom. Jika car_brand salah, kirim pesannya dengan kunci brand.
$errors = [];

// isset memeriksa apakah data tersedia. is_string memastikan nilainya berbentuk teks.
// Tanda ! membalik hasil pemeriksaan. Dengan ||, satu syarat yang gagal sudah cukup untuk mencatat kesalahan.
// Merek harus berisi 2 sampai 50 karakter setelah spasi di kedua ujung dibuang.
if(!isset($_POST['car_brand']) || !is_string($_POST['car_brand'])){
    $errors['brand'] = 'car_brand is required';
}else{
    $car_brand = trim($_POST['car_brand']);
    // trim membuang spasi di ujung isian. mb_strlen menghitung karakter, termasuk huruf seperti é.
    if(mb_strlen($car_brand) < 2 || mb_strlen($car_brand) > 50){
        $errors['brand'] = 'Merek harus 2 sampai 50 karakter';
    }
}

// Model boleh memuat huruf, angka, dan spasi. Contoh yang diterima adalah Avanza 15.
if(!isset($_POST['car_model']) || !is_string($_POST['car_model'])){
    $errors['model'] = 'car_model is required';
}else{
    $car_model = trim($_POST['car_model'], ' ');
    // Pola memeriksa seluruh teks dari ^ sampai $. \p{L} menerima huruf seperti é dan \d menerima angka.
    // Huruf u membuat pola membaca UTF-8. D memastikan $ cocok tepat di ujung teks.
    // Spasi juga diizinkan. {1,50} membatasi panjangnya antara 1 dan 50 karakter.
    if(!preg_match('/^[\p{L}\d ]{1,50}$/uD', $car_model)){
        $errors['model'] = 'Model wajib diisi, maksimal 50 karakter berupa huruf, angka dan spasi';
    }
}

// Tahun mobil minimal 1990. date('Y') membuat batas atas mengikuti tahun berjalan.
if(!isset($_POST['car_year']) || !is_string($_POST['car_year'])){
    $errors['year'] = 'car_year is required';
}else{
    $car_year = $_POST['car_year'];
    // preg_match memeriksa pola. ^ dan $ membatasi seluruh isian, sedangkan [0-9]{4} berarti tepat empat digit.
    if(!preg_match('/^[0-9]{4}$/D', $car_year) || $car_year < 1990 || $car_year > date('Y')){
        $errors['year'] = 'Tahun harus 4 digit dari 1990 sampai tahun ini';
    }
}

// Harga harus berupa bilangan bulat positif. Masukkan 250000000 tanpa titik atau simbol Rp.
if(!isset($_POST['car_price']) || !is_string($_POST['car_price'])){
    $errors['price'] = 'car_price is required';
}else{
    $car_price = $_POST['car_price'];
    // Pola [0-9]+ meminta satu digit atau lebih. Batas atas mengikuti kapasitas kolom INT di MySQL.
    if(!preg_match('/^[0-9]+$/D', $car_price) || $car_price < 1 || $car_price > 2147483647){
        $errors['price'] = 'Harga harus bilangan bulat antara 1 dan 2147483647';
    }
}

// Jika transmisi tidak dikirim, gunakan nilai lama dari database. Jika dikirim, periksa nilainya.
if(!isset($_POST['car_transmission'])){
    $car_transmission = $row['transmission'];
}else{
    $car_transmission = is_string($_POST['car_transmission']) ? $_POST['car_transmission'] : '';
    // in_array memeriksa apakah nilai yang dikirim termasuk dalam daftar yang diizinkan.
    if(!in_array($car_transmission, ['manual', 'automatic'])){
        $errors['transmission'] = 'Pilih transmisi manual atau otomatis';
    }
}

// VALIDASI GAMBAR
// $statusPhoto baru bernilai true setelah gambar lolos pemeriksaan.
$statusPhoto = false;
// Pertahankan nama file lama jika pengguna tidak memilih pengganti.
$namaPhoto = $row['photo'] ?? '';

// PHP menyimpan informasi unggahan di $_FILES. Lewati pemeriksaan jika pengguna tidak memilih file.
if(isset($_FILES['car_photo']) && $_FILES['car_photo']['error'] !== UPLOAD_ERR_NO_FILE){
    // Gunakan $file untuk membaca nama asli, lokasi sementara, dan status unggahan ini.
    $file = $_FILES['car_photo'];
    // UPLOAD_ERR_OK menandakan PHP berhasil menerima file. Setelah itu periksa isinya.
    if($file['error'] !== UPLOAD_ERR_OK){
        $errors['photo'] = 'Gambar gagal diunggah';
    }else{
        // Cocokkan ekstensi dengan jenis file yang terbaca dari isi gambar.
        $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
        // Ambil ekstensi lalu ubah ke huruf kecil agar JPG dan jpg diperiksa dengan aturan yang sama.
        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        // mime_content_type membaca file sementara. Mengganti nama file lain menjadi .jpg saja tidak cukup.
        if(!isset($allowed[$fileExt]) || mime_content_type($file['tmp_name']) !== $allowed[$fileExt]){
            $errors['photo'] = 'File harus JPG, JPEG atau PNG';
        }else{
            $statusPhoto = true;
        }
    }
}

// Kirim semua kesalahan sekaligus dan hentikan proses sebelum menyimpan perubahan.
if(count($errors) > 0){
    // Status 400 memicu fungsi error di jQuery. Form menampilkan pesan di bawah isian yang salah.
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data error',
        'errors' => $errors
    ]);
    exit();
}

if($statusPhoto){
    // random_bytes membuat 16 byte acak. bin2hex mengubahnya menjadi 32 karakter untuk nama file baru.
    // Dengan nama ini, dua foto yang sama-sama bernama foto.jpg bisa disimpan tanpa saling menimpa.
    $namaPhoto = bin2hex(random_bytes(16)) . '.' . $fileExt;
    // __DIR__ menunjuk ke folder be. Pindahkan file sementara ke assets/img sebelum menyimpan namanya di database.
    if(!move_uploaded_file($file['tmp_name'], __DIR__ . '/assets/img/' . $namaPhoto)){
        http_response_code(500);
        echo json_encode(['status' => 'error', 'msg' => 'Gambar gagal disimpan']);
        exit();
    }
}

// UPDATE mengubah kolom di tabel cars. Tanda tanya terakhir mengisi ID pada WHERE agar hanya satu baris yang berubah.
$sql = "
    UPDATE cars SET brand = ?, model = ?, year = ?, price = ?, transmission = ?, photo = ?
    WHERE id = ?
";

// mysqli_prepare menyiapkan pola query. Nilai dari form dikirim terpisah agar diperlakukan sebagai data.
$stmt = mysqli_prepare($koneksi, $sql);
// Mulai dengan false agar kegagalan menyiapkan query juga ditangani oleh pemeriksaan di bawah.
$result = false;
if($stmt){
    // mysqli_stmt_execute menjalankan query dengan nilai dari array di bawah.
    // Isi tanda tanya sesuai urutan kolom. Nilai pertama, $car_brand, masuk ke kolom brand.
    $result = mysqli_stmt_execute($stmt, [$car_brand, $car_model, $car_year, $car_price, $car_transmission, $namaPhoto, $id]);
}

// Jika query gagal, hapus gambar baru yang telanjur diunggah.
if(!$result){
    if($statusPhoto){
        // unlink menghapus file dari penyimpanan karena namanya gagal disimpan ke database.
        unlink(__DIR__ . '/assets/img/' . $namaPhoto);
    }
    // Kembalikan status 500 jika server gagal menyimpan data.
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Hapus file lama setelah data berhasil diubah.
if($statusPhoto){
    // basename mengambil nama file saja. __DIR__ menunjuk ke folder tempat kode PHP ini berada.
    $fileLama = __DIR__ . '/assets/img/' . basename($row['photo'] ?? '');
    // Panggil unlink hanya jika file benar-benar ada di folder gambar.
    if (is_file($fileLama)) {
        unlink($fileLama);
    }
}

// Database menyimpan nama file. Susun URL lengkap agar browser bisa menampilkan gambar.
$urlPhoto = '';
if($namaPhoto != ''){
    // rawurlencode mengubah karakter khusus pada nama file agar dapat digunakan dalam URL.
    $urlPhoto = $base_url . 'assets/img/' . rawurlencode($namaPhoto);
}

// Kirim ID yang sama beserta nilai terbaru agar pemanggil dapat melihat hasil perubahan.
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
