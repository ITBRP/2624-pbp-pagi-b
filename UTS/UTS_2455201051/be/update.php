<?php
// Perbarui data resep sesuai ID yang dikirim dari edit.html.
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
        'msg' => 'ID tidak valid'
    ]);
    exit();
}

// Form jQuery memakai POST. Untuk PUT, baca data dari isi request.
if ($_SERVER['REQUEST_METHOD'] == 'PUT') {
    // Content-Type memberi tahu PHP cara membaca data yang dikirim. Gunakan teks kosong jika header ini tidak ada.
    $tipe_kiriman = $_SERVER['CONTENT_TYPE'] ?? '';
    if (str_starts_with($tipe_kiriman, 'application/x-www-form-urlencoded')) {
        // Baca isi PUT seperti a=1&b=2, lalu pisahkan nama dan nilainya agar validasi bisa memakai $_POST.
        parse_str(file_get_contents('php://input'), $_POST);
    } elseif (function_exists('request_parse_body') && str_starts_with($tipe_kiriman, 'multipart/form-data;')) {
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

// WHERE membatasi pencarian di tabel resep_kopi ke baris dengan ID yang diminta.
$sql_cari = "SELECT * FROM resep_kopi WHERE id = $id";
// Jalankan SELECT. Jika MySQL gagal menjalankannya, beri tahu pemanggil lewat status 500.
$hasil_cari = $koneksi->query($sql_cari);
if (!$hasil_cari) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Data lama diperlukan jika pengguna tidak memilih gambar baru.
$data_lama = $hasil_cari->fetch_assoc();
// Query bisa berhasil tanpa menemukan baris. Kembalikan 404 jika ID tersebut tidak ada.
if (!$data_lama) {
    http_response_code(404);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Data not found'
    ]);
    exit();
}

// VALIDASI ISIAN FORM
// PHP membaca nilai input dengan name="seduh_minuman" dari $_POST['seduh_minuman'].
// Kumpulkan pesan per kolom. Jika seduh_minuman salah, kirim pesannya dengan kunci minuman.
$errors = [];

// Ambil semua isian teks dulu. isset memeriksa apakah data dikirim. is_string memastikan nilainya berbentuk teks.
// Jika tidak dikirim, nilainya dijadikan teks kosong supaya diperlakukan sama dengan isian kosong.
// trim membuang spasi di kedua ujung, sehingga isian yang hanya berisi spasi juga menjadi kosong.
$isian_minuman = isset($_POST['seduh_minuman']) && is_string($_POST['seduh_minuman']) ? trim($_POST['seduh_minuman']) : '';
$isian_resep   = isset($_POST['seduh_resep'])   && is_string($_POST['seduh_resep'])   ? trim($_POST['seduh_resep'])   : '';
$isian_takaran = isset($_POST['seduh_takaran']) && is_string($_POST['seduh_takaran']) ? trim($_POST['seduh_takaran']) : '';
$isian_metode  = isset($_POST['seduh_metode'])  && is_string($_POST['seduh_metode'])  ? trim($_POST['seduh_metode'])  : '';
$isian_langkah = isset($_POST['seduh_langkah']) && is_string($_POST['seduh_langkah']) ? trim($_POST['seduh_langkah']) : '';

// Nama minuman harus berisi 3 sampai 50 karakter.
if($isian_minuman === ''){
    $errors['minuman'] = 'Nama minuman wajib diisi';
// mb_strlen menghitung karakter (bukan byte), jadi huruf seperti é dihitung satu karakter.
}elseif(mb_strlen($isian_minuman) < 3 || mb_strlen($isian_minuman) > 50){
    $errors['minuman'] = 'Nama minuman harus 3 sampai 50 karakter';
}

// Kode resep harus berpola tiga huruf kecil, tanda hubung, lalu 2 digit. Contoh yang benar adalah kop-37.
// Pemeriksaan dibuat bertahap supaya pesannya menjelaskan aturan mana yang dilanggar.
if($isian_resep === ''){
    $errors['resep'] = 'Kode resep wajib diisi';
// strlen menghitung panjang teks. Kode yang benar selalu 6 karakter.
}elseif(strlen($isian_resep) !== 6){
    $errors['resep'] = 'Kode resep harus 6 karakter dengan pola abc-12';
// Pola ^[a-zA-Z]{3} berarti tiga karakter pertama harus huruf, baik huruf kecil maupun besar.
}elseif(!preg_match('/^[a-zA-Z]{3}/', $isian_resep)){
    $errors['resep'] = 'Tiga karakter pertama kode resep harus huruf';
// Pola ^[a-z]{3} berarti tiga karakter pertama harus huruf kecil. Nilai KOP-37 ditolak di sini.
}elseif(!preg_match('/^[a-z]{3}/', $isian_resep)){
    $errors['resep'] = 'Tiga huruf pada kode resep harus huruf kecil.';
// Karakter keempat harus tanda hubung.
}elseif($isian_resep[3] !== '-'){
    $errors['resep'] = 'Setelah tiga huruf harus ada tanda hubung (-)';
// Pola lengkap. [0-9]{2} berarti tepat dua digit 0 sampai 9. D memastikan $ cocok tepat di ujung teks.
}elseif(!preg_match('/^[a-z]{3}-[0-9]{2}$/D', $isian_resep)){
    $errors['resep'] = 'Dua karakter terakhir kode resep harus digit 0 sampai 9';
}

// Takaran kopi harus bilangan bulat dari 5 sampai 60.
if($isian_takaran === ''){
    $errors['takaran'] = 'Takaran kopi wajib diisi';
// Pola [0-9]+ meminta satu digit atau lebih. Teks seperti abc atau 18.5 ditolak di sini.
}elseif(!preg_match('/^[0-9]+$/D', $isian_takaran)){
    $errors['takaran'] = 'Takaran kopi harus bilangan bulat tanpa huruf, titik, atau pecahan';
// strlen lebih dari 3 berarti angkanya sudah pasti di atas 60. Pemeriksaan ini mencegah angka yang terlalu panjang.
}elseif(strlen($isian_takaran) > 3 || (int) $isian_takaran < 5 || (int) $isian_takaran > 60){
    $errors['takaran'] = 'Takaran kopi harus antara 5 sampai 60 gram';
}

// Metode seduh harus sama persis dengan salah satu pilihan. Periksa lagi di PHP karena data bisa dikirim lewat Postman.
if($isian_metode === ''){
    $errors['metode'] = 'Metode seduh wajib dipilih';
// in_array dengan true di akhir membandingkan teks secara persis, termasuk huruf besar dan kecil.
}elseif(!in_array($isian_metode, ['Tubruk', 'Espreso', 'Filter'], true)){
    $errors['metode'] = 'Pilih metode seduh Tubruk, Espreso, atau Filter';
}

// Cara penyajian harus berisi 20 sampai 220 karakter.
if($isian_langkah === ''){
    $errors['langkah'] = 'Cara penyajian wajib diisi';
}elseif(mb_strlen($isian_langkah) < 20 || mb_strlen($isian_langkah) > 220){
    $errors['langkah'] = 'Cara penyajian harus 20 sampai 220 karakter';
}

// VALIDASI GAMBAR
// $status_foto baru bernilai true setelah ada gambar baru yang lolos pemeriksaan.
$status_foto = false;
// Pertahankan nama file lama jika pengguna tidak memilih pengganti.
$nama_foto = $data_lama['hasil'] ?? '';

// PHP menyimpan informasi unggahan di $_FILES. Lewati pemeriksaan jika pengguna tidak memilih file.
if(isset($_FILES['seduh_hasil']) && $_FILES['seduh_hasil']['error'] !== UPLOAD_ERR_NO_FILE){
    // Gunakan $berkas untuk membaca nama asli, ukuran, lokasi sementara, dan status unggahan ini.
    $berkas = $_FILES['seduh_hasil'];
    // Dua kode ini berarti file lebih besar dari batas yang diizinkan PHP atau form.
    if($berkas['error'] === UPLOAD_ERR_INI_SIZE || $berkas['error'] === UPLOAD_ERR_FORM_SIZE){
        $errors['hasil'] = 'Ukuran gambar maksimal 2 MB';
    // UPLOAD_ERR_OK menandakan PHP berhasil menerima file. Selain itu berarti unggahan gagal.
    }elseif($berkas['error'] !== UPLOAD_ERR_OK){
        $errors['hasil'] = 'Gambar gagal diunggah';
    // Ukuran dalam byte. 2 * 1024 * 1024 adalah 2 MB.
    }elseif($berkas['size'] > 2 * 1024 * 1024){
        $errors['hasil'] = 'Ukuran gambar maksimal 2 MB';
    }else{
        // Cocokkan ekstensi dengan jenis file yang terbaca dari isi gambar.
        $tipe_yang_diizinkan = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
        // Ambil ekstensi lalu ubah ke huruf kecil agar JPG dan jpg diperiksa dengan aturan yang sama.
        $ekstensi_berkas = strtolower(pathinfo($berkas['name'], PATHINFO_EXTENSION));
        // mime_content_type membaca isi file sementara. Mengganti nama file lain menjadi .jpg saja tidak cukup.
        if(!isset($tipe_yang_diizinkan[$ekstensi_berkas]) || mime_content_type($berkas['tmp_name']) !== $tipe_yang_diizinkan[$ekstensi_berkas]){
            $errors['hasil'] = 'File harus JPG, JPEG atau PNG';
        }else{
            $status_foto = true;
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

if($status_foto){
    // random_bytes membuat 16 byte acak. bin2hex mengubahnya menjadi 32 karakter untuk nama file baru.
    // Dengan nama ini, dua foto yang sama-sama bernama sajian.png bisa disimpan tanpa saling menimpa.
    $nama_foto = bin2hex(random_bytes(16)) . '.' . $ekstensi_berkas;
    // __DIR__ menunjuk ke folder be. Pindahkan file sementara ke assets/img sebelum menyimpan namanya di database.
    if(!move_uploaded_file($berkas['tmp_name'], __DIR__ . '/assets/img/' . $nama_foto)){
        http_response_code(500);
        echo json_encode(['status' => 'error', 'msg' => 'Gambar gagal disimpan']);
        exit();
    }
}

// takaran disimpan sebagai angka. (int) mengubah teks "20" menjadi angka 20.
$takaran_angka = (int) $isian_takaran;

// UPDATE mengubah kolom di tabel resep_kopi. Tanda tanya terakhir mengisi ID pada WHERE agar hanya satu baris yang berubah.
$sql = "
    UPDATE resep_kopi SET minuman = ?, resep = ?, takaran = ?, metode = ?, langkah = ?, hasil = ?
    WHERE id = ?
";

// mysqli_prepare menyiapkan pola query. Nilai dari form dikirim terpisah agar diperlakukan sebagai data.
$perintah = mysqli_prepare($koneksi, $sql);
// Mulai dengan false agar kegagalan menyiapkan query juga ditangani oleh pemeriksaan di bawah.
$hasil_eksekusi = false;
if($perintah){
    // mysqli_stmt_execute menjalankan query dengan nilai dari array di bawah.
    // Isi tanda tanya sesuai urutan kolom. Nilai pertama, $isian_minuman, masuk ke kolom minuman.
    $hasil_eksekusi = mysqli_stmt_execute($perintah, [$isian_minuman, $isian_resep, $takaran_angka, $isian_metode, $isian_langkah, $nama_foto, $id]);
}

// Jika query gagal, hapus gambar baru yang telanjur diunggah.
if(!$hasil_eksekusi){
    if($status_foto){
        // unlink menghapus file dari penyimpanan karena namanya gagal disimpan ke database.
        unlink(__DIR__ . '/assets/img/' . $nama_foto);
    }
    // Kembalikan status 500 jika server gagal menyimpan data.
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'msg' => 'Server error'
    ]);
    exit();
}

// Hapus file lama setelah data berhasil diubah. Ini hanya dilakukan jika ada gambar baru.
if($status_foto){
    // basename mengambil nama file saja. __DIR__ menunjuk ke folder tempat kode PHP ini berada.
    $file_lama = __DIR__ . '/assets/img/' . basename($data_lama['hasil'] ?? '');
    // Panggil unlink hanya jika file benar-benar ada di folder gambar.
    if (is_file($file_lama)) {
        unlink($file_lama);
    }
}

// Database menyimpan nama file. Susun URL lengkap agar browser bisa menampilkan gambar.
$alamat_foto = '';
if($nama_foto != ''){
    // rawurlencode mengubah karakter khusus pada nama file agar dapat digunakan dalam URL.
    $alamat_foto = $alamat_dasar_backend . 'assets/img/' . rawurlencode($nama_foto);
}

// Kirim ID yang sama beserta nilai terbaru agar pemanggil dapat melihat hasil perubahan.
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'msg' => 'Process success',
    'data' => [
        'id' => $id,
        'minuman' => $isian_minuman,
        'resep' => $isian_resep,
        'takaran' => $takaran_angka,
        'metode' => $isian_metode,
        'langkah' => $isian_langkah,
        'hasil' => $nama_foto,
        'hasil_url' => $alamat_foto
    ]
]);
