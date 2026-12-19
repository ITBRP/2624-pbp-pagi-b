<?php
header('Content-Type: application/json; charset=utf-8');

function json_response($code, $payload) {
    http_response_code($code);
    echo json_encode($payload);
    exit();
}

function cek_method($expected) {
    if ($_SERVER['REQUEST_METHOD'] !== $expected) {
        json_response(405, [
            'status' => 'error',
            'msg'    => 'Method tidak diizinkan'
        ]);
    }
}

function cek_id($id_raw) {
    if (!isset($id_raw) || trim((string)$id_raw) === '' || !preg_match('/^[1-9][0-9]*$/', (string)$id_raw)) {
        json_response(400, [
            'status' => 'error',
            'msg'    => 'ID tidak valid'
        ]);
    }
    return (int)$id_raw;
}

function validasi_setoran($post, $files) {
    $errors = [];

    // 1. setor_penyetor: wajib, 3-70 karakter, hanya huruf dan spasi
    $penyetor_raw = isset($post['setor_penyetor']) ? (string)$post['setor_penyetor'] : '';
    $penyetor     = trim($penyetor_raw);
    if ($penyetor === '') {
        $errors['penyetor'] = 'Nama penyetor wajib diisi.';
    } elseif (!preg_match('/^[a-zA-Z ]{3,70}$/', $penyetor_raw) || strlen($penyetor) < 3) {
        $errors['penyetor'] = 'Nama penyetor harus 3–70 karakter dan hanya berisi huruf dan spasi.';
    }

    // 2. setor_anggota: wajib, tepat 6 digit 0-9, pertahankan angka nol di depan
    $anggota_raw = isset($post['setor_anggota']) ? (string)$post['setor_anggota'] : '';
    if (trim($anggota_raw) === '') {
        $errors['anggota'] = 'Nomor anggota wajib diisi.';
    } elseif (!preg_match('/^[0-9]{6}$/', $anggota_raw)) {
        $errors['anggota'] = 'Nomor anggota harus terdiri dari 6 digit.';
    }

    // 3. setor_berat: wajib, bilangan bulat 100-50000, kelipatan 50
    $berat_raw = isset($post['setor_berat']) ? (string)$post['setor_berat'] : '';
    if (trim($berat_raw) === '') {
        $errors['berat'] = 'Berat wajib diisi.';
    } elseif (!preg_match('/^[0-9]+$/', $berat_raw)) {
        $errors['berat'] = 'Berat harus berupa bilangan bulat.';
    } else {
        $berat_val = (int)$berat_raw;
        if ($berat_val < 100 || $berat_val > 50000 || ($berat_val % 50 !== 0)) {
            $errors['berat'] = 'Berat harus antara 100–50000 gram dan kelipatan 50.';
        }
    }

    // 4. setor_bahan: wajib, ENUM('Kertas', 'Plastik', 'Logam', 'Kaca')
    $bahan_raw  = isset($post['setor_bahan']) ? (string)$post['setor_bahan'] : '';
    $opsi_bahan = ['Kertas', 'Plastik', 'Logam', 'Kaca'];
    if (trim($bahan_raw) === '') {
        $errors['bahan'] = 'Jenis bahan wajib dipilih.';
    } elseif (!in_array($bahan_raw, $opsi_bahan, true)) {
        $errors['bahan'] = 'Jenis bahan tidak valid.';
    }

    // 5. setor_kondisi: wajib, ENUM('Kering', 'Basah')
    $kondisi_raw  = isset($post['setor_kondisi']) ? (string)$post['setor_kondisi'] : '';
    $opsi_kondisi = ['Kering', 'Basah'];
    if (trim($kondisi_raw) === '') {
        $errors['kondisi'] = 'Kondisi bahan wajib dipilih.';
    } elseif (!in_array($kondisi_raw, $opsi_kondisi, true)) {
        $errors['kondisi'] = 'Kondisi bahan tidak valid.';
    }

    // 6. setor_bukti: opsional, JPG/JPEG/PNG, maks 2 MB
    $has_file = isset($files['setor_bukti']) && $files['setor_bukti']['error'] !== UPLOAD_ERR_NO_FILE;
    if ($has_file) {
        $file = $files['setor_bukti'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors['bukti'] = 'Gagal mengunggah file gambar.';
        } else {
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed_ext = ['jpg', 'jpeg', 'png'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime  = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            $allowed_mime = ['image/jpeg', 'image/png'];

            if (!in_array($ext, $allowed_ext, true) || !in_array($mime, $allowed_mime, true)) {
                $errors['bukti'] = 'File harus berupa gambar JPG, JPEG, atau PNG.';
            } elseif ($file['size'] > 2 * 1024 * 1024) {
                $errors['bukti'] = 'Ukuran gambar maksimal 2 MB.';
            }
        }
    }

    return [
        'errors'   => $errors,
        'has_file' => $has_file,
        'clean'    => [
            'penyetor' => $penyetor,
            'anggota'  => $anggota_raw,
            'berat'    => isset($berat_val) ? $berat_val : 0,
            'bahan'    => $bahan_raw,
            'kondisi'  => $kondisi_raw,
        ]
    ];
}

function format_row($row, $base_url) {
    $bukti = isset($row['bukti']) ? (string)$row['bukti'] : '';
    return [
        'id'        => (int)$row['id'],
        'penyetor'  => $row['penyetor'],
        'anggota'   => $row['anggota'],
        'berat'     => (int)$row['berat'],
        'bahan'     => $row['bahan'],
        'kondisi'   => $row['kondisi'],
        'bukti'     => $bukti,
        'bukti_url' => $bukti !== '' ? $base_url . 'assets/img/' . $bukti : ''
    ];
}