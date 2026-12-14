<?php
ini_set('display_errors', '0');
header('Content-Type: application/json');

// Mengirim jawaban JSON lalu menghentikan program
function kirimRespons($kodeHttp, $isiRespons)
{
    http_response_code($kodeHttp);
    echo json_encode($isiRespons);
    exit;
}

// Menolak metode yang salah
if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    kirimRespons(405, ['status' => 'error', 'msg' => 'Method tidak diizinkan']);
}

// ID harus berupa angka bulat positif
$idHewan = '';
if (isset($_GET['id']) && is_string($_GET['id'])) {
    $idHewan = $_GET['id'];
}
if (!preg_match('/^[1-9][0-9]*$/D', $idHewan)) {
    kirimRespons(400, ['status' => 'error', 'msg' => 'ID tidak valid']);
}

// Mengambil isian form, hasilnya teks kosong jika tidak dikirim
function ambilIsian($namaInput)
{
    if (isset($_POST[$namaInput]) && is_string($_POST[$namaInput])) {
        return $_POST[$namaInput];
    }
    return '';
}

// Menyiapkan satu data sebelum dikirim
function rapikanData($data, $alamatBackend)
{
    $data['id'] = (int) $data['id'];
    $data['malam'] = (int) $data['malam'];
    $data['foto_url'] = '';
    if ($data['foto'] != '') {
        $data['foto_url'] = $alamatBackend . 'assets/img/' . $data['foto'];
    }
    return $data;
}

try {
    require 'assets/env.php';
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $koneksi = new mysqli($namaServer, $namaPengguna, $kataSandi, $namaDatabase);
    $koneksi->set_charset('utf8mb4');

    // Cari data berdasarkan ID
    $perintah = $koneksi->prepare('SELECT * FROM penitipan_hewan WHERE id = ?');
    $perintah->bind_param('i', $idHewan);
    $perintah->execute();
    $dataLama = $perintah->get_result()->fetch_assoc();
    if (!$dataLama) {
        kirimRespons(404, ['status' => 'error', 'msg' => 'Data not found']);
    }

    // 1. Ambil isian form
    $namaHewan = trim(ambilIsian('titip_hewan'));
    $jenisHewan = ambilIsian('titip_jenis');
    $nomorKandang = ambilIsian('titip_kandang');
    $lamaMenginap = ambilIsian('titip_malam');
    $catatanPerawatan = trim(str_replace("\r\n", "\n", ambilIsian('titip_perawatan')));

    // 2. Periksa setiap isian
    $daftarPesan = [];

    if ($namaHewan == '') {
        $daftarPesan['hewan'] = 'Nama hewan wajib diisi.';
    } elseif (!preg_match('/^[\p{L} ]{2,30}$/uD', $namaHewan)) {
        $daftarPesan['hewan'] = 'Nama hewan 2-30 karakter, hanya huruf dan spasi.';
    }

    if (trim($jenisHewan) == '') {
        $daftarPesan['jenis'] = 'Jenis hewan wajib diisi.';
    } elseif (!in_array($jenisHewan, ['Kucing', 'Anjing', 'Kelinci'], true)) {
        $daftarPesan['jenis'] = 'Jenis hewan harus Kucing, Anjing, atau Kelinci.';
    }

    // Kandang: huruf A-D lalu tepat 2 angka
    if (trim($nomorKandang) == '') {
        $daftarPesan['kandang'] = 'Nomor kandang wajib diisi.';
    } elseif (!preg_match('/^[A-D][0-9]{2}$/D', $nomorKandang)) {
        $daftarPesan['kandang'] = 'Isi satu huruf kapital A sampai D lalu 2 angka, contoh B07.';
    }

    if (trim($lamaMenginap) == '') {
        $daftarPesan['malam'] = 'Lama menginap wajib diisi.';
    } elseif (!preg_match('/^[0-9]+$/D', $lamaMenginap) || $lamaMenginap < 1 || $lamaMenginap > 21) {
        $daftarPesan['malam'] = 'Lama menginap harus bilangan bulat 1-21.';
    }

    if ($catatanPerawatan == '') {
        $daftarPesan['perawatan'] = 'Catatan perawatan wajib diisi.';
    } elseif (!preg_match('/^.{10,150}$/usD', $catatanPerawatan)) {
        $daftarPesan['perawatan'] = 'Catatan perawatan 10-150 karakter.';
    }

    // 3. Periksa foto (boleh tidak diisi)
    $adaFotoBaru = false;
    $akhiranFile = '';
    if (isset($_FILES['titip_foto']) && $_FILES['titip_foto']['error'] != UPLOAD_ERR_NO_FILE) {
        $fileFoto = $_FILES['titip_foto'];
        $batasUkuran = 2 * 1024 * 1024; // 2 MB

        if ($fileFoto['error'] == UPLOAD_ERR_INI_SIZE || $fileFoto['size'] > $batasUkuran) {
            $daftarPesan['foto'] = 'Ukuran gambar maksimal 2 MB.';
        } elseif ($fileFoto['error'] != UPLOAD_ERR_OK) {
            $daftarPesan['foto'] = 'Gambar gagal diunggah.';
        } else {
            $akhiranFile = strtolower(pathinfo($fileFoto['name'], PATHINFO_EXTENSION));
            $infoGambar = getimagesize($fileFoto['tmp_name']);
            $akhiranBenar = in_array($akhiranFile, ['jpg', 'jpeg', 'png']);
            $isiBenar = $infoGambar && in_array($infoGambar['mime'], ['image/jpeg', 'image/png']);

            if ($akhiranBenar && $isiBenar) {
                $adaFotoBaru = true;
            } else {
                $daftarPesan['foto'] = 'Foto harus gambar JPG, JPEG, atau PNG.';
            }
        }
    }

    // 4. Jika ada yang salah, jangan simpan apa pun
    if (count($daftarPesan) > 0) {
        kirimRespons(400, ['status' => 'error', 'msg' => 'Data error', 'errors' => $daftarPesan]);
    }

    // 5. Pakai foto lama kalau tidak ada foto baru
    $namaFoto = $dataLama['foto'];
    if ($adaFotoBaru) {
        $namaFoto = uniqid('hewan_') . '.' . $akhiranFile;
        if (!move_uploaded_file($fileFoto['tmp_name'], 'assets/img/' . $namaFoto)) {
            kirimRespons(500, ['status' => 'error', 'msg' => 'Server error']);
        }
    }

    $perintah = $koneksi->prepare('UPDATE penitipan_hewan SET hewan = ?, jenis = ?, kandang = ?, malam = ?, perawatan = ?, foto = ? WHERE id = ?');
    $perintah->bind_param('sssissi', $namaHewan, $jenisHewan, $nomorKandang, $lamaMenginap, $catatanPerawatan, $namaFoto, $idHewan);
    $perintah->execute();

    // 6. Hapus foto lama setelah data berhasil diubah
    if ($adaFotoBaru && $dataLama['foto'] != '' && is_file('assets/img/' . $dataLama['foto'])) {
        unlink('assets/img/' . $dataLama['foto']);
    }

    $dataBaru = [
        'id' => $idHewan,
        'hewan' => $namaHewan,
        'jenis' => $jenisHewan,
        'kandang' => $nomorKandang,
        'malam' => $lamaMenginap,
        'perawatan' => $catatanPerawatan,
        'foto' => $namaFoto
    ];
    kirimRespons(200, ['status' => 'success', 'msg' => 'Process success', 'data' => rapikanData($dataBaru, $alamatBackend)]);
} catch (Throwable $kesalahan) {
    error_log($kesalahan->getMessage());
    kirimRespons(500, ['status' => 'error', 'msg' => 'Server error']);
}
