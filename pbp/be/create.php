<?php
// Simpan mobil baru dari form create.html dan kirim hasilnya dalam format JSON.
// Header ini memberi tahu jQuery bahwa isi respons berupa JSON dengan teks UTF-8.
header("Content-Type: application/json; charset=UTF-8");

// API ini menerima POST untuk menambah data.
// Jika metode lain dipakai, kirim status 405. exit() menghentikan PHP agar proses di bawah tidak ikut berjalan.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    // json_encode mengubah array PHP menjadi teks JSON. echo mengirimnya ke pemanggil API.
    echo json_encode([
        'status' => 'error',
        'msg' => 'Method tidak diizinkan'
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

// Periksa lagi pilihan dari form karena pengguna juga dapat mengirim data langsung lewat Postman.
if(!isset($_POST['car_transmission']) || !is_string($_POST['car_transmission'])){
    $errors['transmission'] = 'car_transmission is required';
}else{
    $car_transmission = $_POST['car_transmission'];
    // in_array memeriksa apakah nilai yang dikirim termasuk dalam daftar yang diizinkan.
    if(!in_array($car_transmission, ['manual', 'automatic'])){
        $errors['transmission'] = 'Pilih transmisi manual atau otomatis';
    }
}

// VALIDASI GAMBAR
// $statusPhoto baru bernilai true setelah gambar lolos pemeriksaan.
$statusPhoto = false;
// Tanpa gambar, simpan nama file sebagai teks kosong.
$namaPhoto = '';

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

// Setelah semua isian benar, muat koneksi database dan alamat backend dari env.php.
include('assets/env.php');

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

// INSERT menambah satu baris di tabel cars. Setiap tanda tanya menampung nilai untuk satu kolom.
$sql = "
    INSERT INTO cars (brand, model, year, price, transmission, photo)
    VALUES (?, ?, ?, ?, ?, ?)
";

// mysqli_prepare menyiapkan pola query. Nilai dari form dikirim terpisah agar diperlakukan sebagai data.
$stmt = mysqli_prepare($koneksi, $sql);
// Mulai dengan false agar kegagalan menyiapkan query juga ditangani oleh pemeriksaan di bawah.
$result = false;
if($stmt){
    // mysqli_stmt_execute menjalankan query dengan nilai dari array di bawah.
    // Isi tanda tanya sesuai urutan kolom. Nilai pertama, $car_brand, masuk ke kolom brand.
    $result = mysqli_stmt_execute($stmt, [$car_brand, $car_model, $car_year, $car_price, $car_transmission, $namaPhoto]);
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

// Database menyimpan nama file. Susun URL lengkap agar browser bisa menampilkan gambar.
$urlPhoto = '';
if($namaPhoto != ''){
    // rawurlencode mengubah karakter khusus pada nama file agar dapat digunakan dalam URL.
    $urlPhoto = $base_url . 'assets/img/' . rawurlencode($namaPhoto);
}

// Status 201 berarti data baru berhasil dibuat. Kirim kembali data tersebut sebagai JSON.
http_response_code(201);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => [
        // insert_id berisi ID yang baru dibuat MySQL untuk baris ini.
        'id' => $koneksi->insert_id,
        'brand' => $car_brand,
        'model' => $car_model,
        'year' => $car_year,
        'price' => $car_price,
        'transmission' => $car_transmission,
        'photo' => $namaPhoto,
        'photo_url' => $urlPhoto
    ]
]);
