<?php
// Salin file ini menjadi env.php, lalu edit hanya env.php (jangan commit env.php).

// ---- Pengaturan lokal ----
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'nama_database');
// Sesuaikan "belajargit-pagi-b" dengan nama folder proyek di htdocs.
define('BASE_URL', 'http://localhost/belajargit-pagi-b/UTS/UTS_2455201020/be/');

// ---- Pengaturan umum ----
define('MAX_UPLOAD', 2 * 1024 * 1024); // 2 MB

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

// ---- Respons ----
function kirim($kode, $arr)
{
    http_response_code($kode);
    echo json_encode($arr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function gagal($kode, $msg, $errors = null)
{
    $r = ['status' => 'error', 'msg' => $msg];
    if ($errors !== null) {
        $r['errors'] = $errors;
    }
    kirim($kode, $r);
}

set_exception_handler(function ($e) {
    gagal(500, 'Server error');
});

function wajib_method($method)
{
    if ($_SERVER['REQUEST_METHOD'] !== $method) {
        gagal(405, 'Method tidak diizinkan');
    }
}

// ---- Database ----
function koneksi()
{
    $db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $db->set_charset('utf8mb4');
    return $db;
}

// ID harus bilangan bulat positif (digit 0-9 saja)
function ambil_id()
{
    $id = $_GET['id'] ?? '';
    if (!is_string($id) || !preg_match('/^[0-9]+$/D', $id) || (int) $id < 1) {
        gagal(400, 'ID tidak valid');
    }
    return (int) $id;
}

function cari($db, $id)
{
    $stmt = $db->prepare('SELECT id, pelari, nomor, usia, jarak, komunitas, potret FROM peserta_lari WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row;
}

function format_row($r)
{
    $potret = (string) $r['potret'];
    return [
        'id'         => (int) $r['id'],
        'pelari'     => $r['pelari'],
        'nomor'      => $r['nomor'],
        'usia'       => (int) $r['usia'],
        'jarak'      => $r['jarak'],
        'komunitas'  => $r['komunitas'],
        'potret'     => $potret,
        'potret_url' => $potret !== '' ? BASE_URL . 'assets/img/' . $potret : '',
    ];
}

// ---- Validasi (dipakai create.php dan update.php) ----
function panjang($s)
{
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
}

function teks($k)
{
    return (isset($_POST[$k]) && is_string($_POST[$k])) ? trim($_POST[$k]) : '';
}

function validasi_input()
{
    $err = [];
    $d = [];

    // pelari: 3-65 karakter, hanya huruf dan spasi
    $d['pelari'] = teks('lari_pelari');
    if ($d['pelari'] === '') {
        $err['pelari'] = 'Nama pelari wajib diisi.';
    } elseif (panjang($d['pelari']) < 3 || panjang($d['pelari']) > 65) {
        $err['pelari'] = 'Nama pelari harus 3 sampai 65 karakter.';
    } elseif (!preg_match('/^[A-Za-z ]+$/D', $d['pelari'])) {
        $err['pelari'] = 'Nama pelari hanya boleh berisi huruf dan spasi.';
    }

    // nomor: 3 digit, tanda hubung, 1 huruf kapital
    $d['nomor'] = teks('lari_nomor');
    if ($d['nomor'] === '') {
        $err['nomor'] = 'Nomor dada wajib diisi.';
    } else {
        $p = explode('-', $d['nomor']);
        if (count($p) !== 2) {
            $err['nomor'] = 'Nomor dada harus berupa 3 digit, tanda hubung, lalu 1 huruf kapital (contoh 048-F).';
        } elseif (!preg_match('/^[0-9]{3}$/D', $p[0])) {
            $err['nomor'] = 'Bagian angka nomor dada harus terdiri dari 3 digit.';
        } elseif (!preg_match('/^[A-Z]$/D', $p[1])) {
            $err['nomor'] = 'Bagian huruf nomor dada harus satu huruf kapital.';
        }
    }

    // usia: bilangan bulat 15-65
    $usia = teks('lari_usia');
    $d['usia'] = 0;
    if ($usia === '') {
        $err['usia'] = 'Usia wajib diisi.';
    } elseif (!preg_match('/^[0-9]+$/D', $usia)) {
        $err['usia'] = 'Usia harus berupa bilangan bulat.';
    } elseif ((int) $usia < 15 || (int) $usia > 65) {
        $err['usia'] = 'Usia harus antara 15 sampai 65 tahun.';
    } else {
        $d['usia'] = (int) $usia;
    }

    // jarak: ENUM, harus sama persis
    $d['jarak'] = '';
    if (teks('lari_jarak') === '') {
        $err['jarak'] = 'Kategori jarak wajib dipilih.';
    } elseif (!in_array($_POST['lari_jarak'], ['5K', '10K', '21K'], true)) {
        $err['jarak'] = 'Kategori jarak harus salah satu dari 5K, 10K, atau 21K.';
    } else {
        $d['jarak'] = $_POST['lari_jarak'];
    }

    // komunitas: 3-60 karakter, huruf, angka, spasi
    $d['komunitas'] = teks('lari_komunitas');
    if ($d['komunitas'] === '') {
        $err['komunitas'] = 'Komunitas atau tim wajib diisi.';
    } elseif (panjang($d['komunitas']) < 3 || panjang($d['komunitas']) > 60) {
        $err['komunitas'] = 'Komunitas atau tim harus 3 sampai 60 karakter.';
    } elseif (!preg_match('/^[A-Za-z0-9 ]+$/D', $d['komunitas'])) {
        $err['komunitas'] = 'Komunitas atau tim hanya boleh berisi huruf, angka, dan spasi.';
    }

    // potret: opsional, JPG/JPEG/PNG, maksimal 2 MB
    $file = null;
    if (isset($_FILES['lari_potret']) && is_array($_FILES['lari_potret'])
        && $_FILES['lari_potret']['error'] !== UPLOAD_ERR_NO_FILE) {
        $u = $_FILES['lari_potret'];
        if (is_array($u['error'])) {
            $err['potret'] = 'File gambar tidak valid.';
        } elseif ($u['error'] === UPLOAD_ERR_INI_SIZE || $u['error'] === UPLOAD_ERR_FORM_SIZE) {
            $err['potret'] = 'Ukuran gambar maksimal 2 MB.';
        } elseif ($u['error'] !== UPLOAD_ERR_OK) {
            $err['potret'] = 'Gambar gagal diunggah.';
        } elseif ($u['size'] > MAX_UPLOAD) {
            $err['potret'] = 'Ukuran gambar maksimal 2 MB.';
        } else {
            $ext = strtolower(pathinfo($u['name'], PATHINFO_EXTENSION));
            $info = in_array($ext, ['jpg', 'jpeg', 'png'], true) ? @getimagesize($u['tmp_name']) : false;
            if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
                $err['potret'] = 'Gambar harus berformat JPG, JPEG, atau PNG.';
            } else {
                $file = ['tmp' => $u['tmp_name'], 'ext' => $info[2] === IMAGETYPE_PNG ? 'png' : 'jpg'];
            }
        }
    }

    return [$d, $file, $err];
}

// ---- File gambar ----
function simpan_gambar($file)
{
    $dir = __DIR__ . '/img/';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $nama = bin2hex(random_bytes(8)) . '.' . $file['ext'];
    if (!move_uploaded_file($file['tmp'], $dir . $nama)) {
        throw new RuntimeException('Gagal menyimpan gambar');
    }
    return $nama;
}

function hapus_gambar($nama)
{
    $nama = basename((string) $nama);
    if ($nama === '') {
        return;
    }
    $path = __DIR__ . '/img/' . $nama;
    if (is_file($path)) {
        unlink($path);
    }
}
