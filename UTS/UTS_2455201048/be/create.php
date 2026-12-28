<?php
// Menambah data penitipan
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=UTF-8');

// Mengirim jawaban JSON lalu menghentikan program
function kirimRespons($kodeHttp, $isiRespons)
{
    http_response_code($kodeHttp);
    echo json_encode($isiRespons);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    kirimRespons(405, ['status' => 'error', 'msg' => 'Method tidak diizinkan']);
}

include('assets/env.php');

// ===== 1. Ambil dan periksa isian form =====
$daftarPesan = [];

// Nama hewan: 2-30 karakter, hanya huruf dan spasi
$namaHewan = '';
if (isset($_POST['titip_hewan']) && is_string($_POST['titip_hewan'])) {
    $namaHewan = trim($_POST['titip_hewan']);
}
if ($namaHewan == '') {
    $daftarPesan['hewan'] = 'Nama hewan wajib diisi.';
} elseif (mb_strlen($namaHewan) < 2 || mb_strlen($namaHewan) > 30) {
    $daftarPesan['hewan'] = 'Nama hewan harus 2-30 karakter.';
} elseif (!preg_match('/^[\p{L} ]+$/uD', $namaHewan)) {
    $daftarPesan['hewan'] = 'Nama hewan hanya boleh huruf dan spasi.';
}

// Jenis hewan: harus salah satu pilihan
$jenisHewan = '';
if (isset($_POST['titip_jenis']) && is_string($_POST['titip_jenis'])) {
    $jenisHewan = $_POST['titip_jenis'];
}
if (trim($jenisHewan) == '') {
    $daftarPesan['jenis'] = 'Jenis hewan wajib diisi.';
} elseif (!in_array($jenisHewan, ['Kucing', 'Anjing', 'Kelinci'], true)) {
    $daftarPesan['jenis'] = 'Jenis hewan harus Kucing, Anjing, atau Kelinci.';
}

// Nomor kandang: huruf A-D lalu 2 angka, contoh B07
$nomorKandang = '';
if (isset($_POST['titip_kandang']) && is_string($_POST['titip_kandang'])) {
    $nomorKandang = $_POST['titip_kandang'];
}
if (trim($nomorKandang) == '') {
    $daftarPesan['kandang'] = 'Nomor kandang wajib diisi.';
} elseif (!preg_match('/^[A-D]/', $nomorKandang)) {
    $daftarPesan['kandang'] = 'Blok kandang hanya A sampai D.';
} elseif (!preg_match('/^[A-D][0-9]{2}$/D', $nomorKandang)) {
    $daftarPesan['kandang'] = 'Setelah huruf harus 2 angka, contoh B07.';
}

// Lama menginap: bilangan bulat 1-21
$lamaMenginap = '';
if (isset($_POST['titip_malam']) && is_string($_POST['titip_malam'])) {
    $lamaMenginap = $_POST['titip_malam'];
}
if (trim($lamaMenginap) == '') {
    $daftarPesan['malam'] = 'Lama menginap wajib diisi.';
} elseif (!preg_match('/^[0-9]+$/D', $lamaMenginap) || $lamaMenginap < 1 || $lamaMenginap > 21) {
    $daftarPesan['malam'] = 'Lama menginap harus bilangan bulat 1-21.';
}

// Catatan perawatan: 10-150 karakter
$catatanPerawatan = '';
if (isset($_POST['titip_perawatan']) && is_string($_POST['titip_perawatan'])) {
    // Enter dihitung satu karakter
    $catatanPerawatan = trim(str_replace("\r\n", "\n", $_POST['titip_perawatan']));
}
if ($catatanPerawatan == '') {
    $daftarPesan['perawatan'] = 'Catatan perawatan wajib diisi.';
} elseif (mb_strlen($catatanPerawatan) < 10 || mb_strlen($catatanPerawatan) > 150) {
    $daftarPesan['perawatan'] = 'Catatan perawatan harus 10-150 karakter.';
}

// ===== 2. Periksa foto (boleh tidak diisi) =====
$adaFotoBaru = false;
$akhiranFile = '';

if (isset($_FILES['titip_foto']) && $_FILES['titip_foto']['error'] !== UPLOAD_ERR_NO_FILE) {
    $fileFoto = $_FILES['titip_foto'];
    $batasUkuran = 2 * 1024 * 1024; // 2 MB
    $jenisDiizinkan = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];

    if ($fileFoto['error'] === UPLOAD_ERR_INI_SIZE || $fileFoto['size'] > $batasUkuran) {
        $daftarPesan['foto'] = 'Ukuran gambar maksimal 2 MB.';
    } elseif ($fileFoto['error'] !== UPLOAD_ERR_OK) {
        $daftarPesan['foto'] = 'Gambar gagal diunggah.';
    } else {
        $akhiranFile = strtolower(pathinfo($fileFoto['name'], PATHINFO_EXTENSION));

        // Isi file diperiksa juga, jadi ganti nama file saja tidak cukup
        if (isset($jenisDiizinkan[$akhiranFile]) && mime_content_type($fileFoto['tmp_name']) === $jenisDiizinkan[$akhiranFile]) {
            $adaFotoBaru = true;
        } else {
            $daftarPesan['foto'] = 'Foto harus gambar JPG, JPEG, atau PNG.';
        }
    }
}

// Jika ada yang salah, tidak ada yang disimpan
if (count($daftarPesan) > 0) {
    kirimRespons(400, ['status' => 'error', 'msg' => 'Data error', 'errors' => $daftarPesan]);
}

// ===== 3. Simpan foto dan data =====
$namaFoto = '';
if ($adaFotoBaru) {
    $namaFoto = uniqid('hewan_') . '.' . $akhiranFile;
    if (!move_uploaded_file($fileFoto['tmp_name'], 'assets/img/' . $namaFoto)) {
        kirimRespons(500, ['status' => 'error', 'msg' => 'Server error']);
    }
}

// INSERT menambah satu baris. Setiap tanda tanya menampung nilai untuk satu kolom.
$sql = "
    INSERT INTO penitipan_hewan (hewan, jenis, kandang, malam, perawatan, foto)
    VALUES (?, ?, ?, ?, ?, ?)
";

// mysqli_prepare menyiapkan pola query. Nilai dikirim terpisah agar diperlakukan sebagai data.
$stmt = mysqli_prepare($koneksi, $sql);
// Mulai dengan false agar kegagalan menyiapkan query juga ditangani pemeriksaan di bawah.
$hasil = false;
if ($stmt) {
    // Isi tanda tanya sesuai urutan kolom. Nilai pertama masuk ke kolom hewan.
    $hasil = mysqli_stmt_execute($stmt, [$namaHewan, $jenisHewan, $nomorKandang, $lamaMenginap, $catatanPerawatan, $namaFoto]);
}

// Jika query gagal, hapus gambar baru yang telanjur diunggah
if (!$hasil) {
    if ($adaFotoBaru) {
        unlink('assets/img/' . $namaFoto);
    }
    kirimRespons(500, ['status' => 'error', 'msg' => 'Server error']);
}

// Database menyimpan nama file. Susun URL lengkap agar browser bisa menampilkan gambar.
$urlFoto = '';
if ($namaFoto != '') {
    $urlFoto = $base_url . 'assets/img/' . rawurlencode($namaFoto);
}

kirimRespons(201, [
    'status' => 'success',
    'msg' => 'Data penitipan berhasil ditambahkan!',
    'data' => [
        'id' => $koneksi->insert_id,
        'hewan' => $namaHewan,
        'jenis' => $jenisHewan,
        'kandang' => $nomorKandang,
        'malam' => $lamaMenginap,
        'perawatan' => $catatanPerawatan,
        'foto' => $namaFoto,
        'foto_url' => $urlFoto
    ]
]);
