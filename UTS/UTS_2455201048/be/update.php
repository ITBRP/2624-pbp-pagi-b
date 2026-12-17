<?php
// Mengubah data penitipan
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

// ID harus bilangan bulat positif
$idHewan = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$idHewan || $idHewan < 1) {
    kirimRespons(400, ['status' => 'error', 'msg' => 'ID tidak boleh kosong']);
}

include('assets/env.php');

// Cari data berdasarkan ID
$hasil = $koneksi->query("SELECT * FROM penitipan_hewan WHERE id = $idHewan");
if (!$hasil) {
    kirimRespons(500, ['status' => 'error', 'msg' => 'Server error']);
}
$dataHewan = $hasil->fetch_assoc();
if (!$dataHewan) {
    kirimRespons(404, ['status' => 'error', 'msg' => 'ID tidak ditemukan']);
}
$fotoLama = $dataHewan['foto'];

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

// ===== 3. Simpan perubahan (foto lama dipakai jika tidak ada foto baru) =====
$namaFoto = $fotoLama;
if ($adaFotoBaru) {
    $namaFoto = uniqid('hewan_') . '.' . $akhiranFile;
    if (!move_uploaded_file($fileFoto['tmp_name'], 'assets/img/' . $namaFoto)) {
        kirimRespons(500, ['status' => 'error', 'msg' => 'Server error']);
    }
}

// Amankan teks sebelum dimasukkan ke perintah SQL (tanda kutip tidak merusak query)
$namaAman = $koneksi->real_escape_string($namaHewan);
$catatanAman = $koneksi->real_escape_string($catatanPerawatan);

$berhasil = $koneksi->query("UPDATE penitipan_hewan SET
    hewan = '$namaAman', jenis = '$jenisHewan', kandang = '$nomorKandang',
    malam = $lamaMenginap, perawatan = '$catatanAman', foto = '$namaFoto'
    WHERE id = $idHewan");
if (!$berhasil) {
    if ($adaFotoBaru) {
        unlink('assets/img/' . $namaFoto);
    }
    kirimRespons(500, ['status' => 'error', 'msg' => 'Server error']);
}

// Foto lama dihapus setelah perubahan berhasil disimpan
if ($adaFotoBaru && $fotoLama != '' && is_file('assets/img/' . $fotoLama)) {
    unlink('assets/img/' . $fotoLama);
}

// Baca lagi data yang tersimpan untuk dikirim sebagai jawaban
$hasil = $koneksi->query("SELECT * FROM penitipan_hewan WHERE id = $idHewan");
if (!$hasil) {
    kirimRespons(500, ['status' => 'error', 'msg' => 'Server error']);
}
$dataHewan = $hasil->fetch_assoc();
$dataHewan['id'] = (int) $dataHewan['id'];
$dataHewan['malam'] = (int) $dataHewan['malam'];
$dataHewan['foto_url'] = '';
if ($dataHewan['foto'] != '') {
    $dataHewan['foto_url'] = $base_url . 'assets/img/' . rawurlencode($dataHewan['foto']);
}

kirimRespons(200, ['status' => 'success', 'msg' => 'Process success', 'data' => $dataHewan]);
