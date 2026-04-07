<?php
include '../koneksi.php';

// ambil data
$nama = $_POST['nama'];
$email = $_POST['email'];
$password = $_POST['password'];
$konfirmasi = $_POST['konfirmasi'];
$role = $_POST['role'];

// validasi password
if ($password != $konfirmasi) {
    echo "Password tidak sama!";
    exit;
}

// sanitasi untuk keamanan (basic)
$nama = mysqli_real_escape_string($conn, $nama);
$email = mysqli_real_escape_string($conn, $email);
$password = mysqli_real_escape_string($conn, $password);
$role = mysqli_real_escape_string($conn, $role);

// insert ke database users (plain text untuk praktek saja)
$queryInsertUser = "INSERT INTO users (nama, email, password, role)
VALUES ('$nama', '$email', '$password', '$role')";

if (mysqli_query($conn, $queryInsertUser)) {
    $id_user = mysqli_insert_id($conn);
    
    // Jika role adalah mitra, insert juga ke tabel mitra
    if ($role === 'mitra') {
        $queryInsertMitra = "INSERT INTO mitra (id_user, status) 
        VALUES ('$id_user', 'pending')";
        
        if (mysqli_query($conn, $queryInsertMitra)) {
            header("Location: ../public/daftarMasuk.php?status=daftar_sukses_mitra");
        } else {
            echo "Error insert mitra: " . mysqli_error($conn);
            exit;
        }
    } else {
        // customer atau admin
        header("Location: ../public/daftarMasuk.php?status=daftar_sukses");
    }
    exit;
} else {
    echo "Error: " . mysqli_error($conn);
    exit;
}
?>