<?php 
header("Content-Type: application/json; charset=UTF-8");
// cek method
// cek payload
// insert ke db

if(!$_SERVER['REQUEST_METHOD'] == 'POST'){
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'msg' => 'method salah',
    ]);
    exit();
}

$errors = [];

// cek paylod
if(!isset($_POST['car_brand'])){
    $errors['car_brand'] = 'car_brand is required';
}else{
    $car_brand = $_POST['car_brand'];
    if(strlen($car_brand) < 2){
        $errors['car_brand'] = 'minimal 2 karakter';
    }
}

if(!isset($_POST['car_model'])){
    $errors['car_model'] = 'car_model is required';
}else{
    $car_model = $_POST['car_model'];
    if($car_model==''){
        $errors['car_model'] = 'tidak boleh kosong';
    }else{
        if(!preg_match('/^[a-zA-Z0-9]+$/', $car_model)){
            $errors['car_model'] = 'tidak boleh karakter spesial';
        }
    }
    
}

if(!isset($_POST['car_year'])){
    $errors['car_year'] = 'car_year is required';
}else{
    $car_year = $_POST['car_year'];
    if($car_year==''){
        $errors['car_year'] = 'tidak boleh kosong';
    }else{
        if(!preg_match('/^[0-9]{4}$/', $car_year)){ 
            $errors['car_year'] = 'format tahun salah';
        }else{
            if($car_year<1990 || $car_year > date('Y')){
                $errors['car_year'] = 'tahun minimal 1990 sampai tahun ini';
            }
        }
    }
    
}

if(!isset($_POST['car_price'])){
    $errors['car_price'] = 'car_price is required';
}else{
    $car_price = $_POST['car_price'];
    if($car_price==''){
        $errors['car_price'] = 'tidak boleh kosong';
    }else{
        if(!preg_match('/^[0-9]+$/', $car_price)){ 
            $errors['car_price'] = 'format angka salah';
        }
    }
    
}

if(!isset($_POST['car_transmission'])){
    $errors['car_transmission'] = 'car_transmission is required';
}else{
    $car_transmission = $_POST['car_transmission'];
    if($car_transmission==''){
        $errors['car_transmission'] = 'tidak boleh kosong';
    }else{
        if($car_transmission !== 'manual' && $car_transmission !== 'automatic'){ 
            $errors['car_transmission'] = 'transmission salah';
        }
    }
    
}

$statusPhoto = false;
$namaPhoto = '';
$fileExt = '';

if (isset($_FILES['car_photo'])) {

    // User memilih file
    if ($_FILES['car_photo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $allowed = ['jpg', 'jpeg', 'png'];
        $fileName = $_FILES['car_photo']['name'];//photomobil.jpg
        $fileExt  = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if (!in_array($fileExt, $allowed)) {
            $errors['car_photo'] = "File harus jpg, jpeg atau png";
        } else {
            $statusPhoto = true; // photo valid, siap disave
        }
    }

}

if(count($errors)>0){
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'msg' => 'data error',
        'errors' => $errors
    ]);
    exit();
}

// insert ke db
$koneksi = new mysqli('127.0.0.1', 'root', 'root', 'kampus_26_pagib', '952');

if($statusPhoto){
    $namaPhoto = md5(date('dmyhis')) . "." . $fileExt;
    $sql = "
        INSERT INTO cars (brand, model, year, price, transmission, photo) 
        VALUES('$car_brand','$car_model',$car_year,$car_price,'$car_transmission','$namaPhoto')
    ";
    move_uploaded_file($_FILES['car_photo']['tmp_name'], 'img/' . $namaPhoto);
}else{
    $sql = "
        INSERT INTO cars (brand, model, year, price, transmission) 
        VALUES('$car_brand','$car_model',$car_year,$car_price,'$car_transmission')
    ";
}

mysqli_query($koneksi, $sql);

echo json_encode([
    'status' => 'success',
    'msg' => 'proses success',
    'data' => [
        'id' => $koneksi->insert_id,
        'brand' => $car_brand,
        'model' => $car_model,
        'year' => $car_year,
        'price' => $car_price,
        'transmission' => $car_transmission,
        'photo' => $namaPhoto,
    ]
]);