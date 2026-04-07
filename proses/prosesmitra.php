<?php
session_start();
include '../koneksi.php';

// CEK LOGIN
if(!isset($_SESSION['id_user'])){
    echo "login_dulu";
    exit;
}

$id_user = $_SESSION['id_user'];

// CEK SUDAH JADI MITRA
$cek = mysqli_query($conn, "SELECT * FROM mitra WHERE id_user = '$id_user'");
if(mysqli_num_rows($cek) > 0){
    echo "sudah";
    exit;
}

// AMBIL DATA
$nama_usaha = $_POST['nama_usaha'];
$no_hp = $_POST['no_hp'];
$deskripsi = $_POST['deskripsi'];

// UPLOAD FOTO
$nama_file = $_FILES['foto_ktp']['name'];
$tmp = $_FILES['foto_ktp']['tmp_name'];

$folder = "../uploads/ktp/";
$nama_baru = time() . "_" . $nama_file;

move_uploaded_file($tmp, $folder . $nama_baru);

// INSERT DB
$nama_usaha = mysqli_real_escape_string($conn, $nama_usaha);
$no_hp = mysqli_real_escape_string($conn, $no_hp);
$deskripsi = mysqli_real_escape_string($conn, $deskripsi);

$query = mysqli_query($conn, "INSERT INTO mitra 
(id_user, nama_usaha, no_hp, foto_ktp, deskripsi, status) 
VALUES 
('$id_user', '$nama_usaha', '$no_hp', '$nama_baru', '$deskripsi', 'pending')");

if($query){
    // Update role user menjadi 'customer_mitra' karena sekarang mereka punya 2 role
    $updateRole = mysqli_query($conn, "UPDATE users SET role = 'customer_mitra' WHERE id_user = '$id_user'");
    
    if($updateRole){
        // Update session juga
        $_SESSION['role'] = 'customer_mitra';
        echo "success";
    } else {
        echo "error_update_role";
    }
} else {
    echo "error";
}