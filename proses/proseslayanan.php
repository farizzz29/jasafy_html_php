<?php
session_start();
include "../koneksi.php";

// 🔐 CEK LOGIN
if(!isset($_SESSION['id_user'])){
    echo "login_dulu";
    exit;
}

$id_user = $_SESSION['id_user'];

// 🔍 AMBIL ID MITRA
$mitra = mysqli_query($conn, "SELECT id_mitra FROM mitra WHERE id_user='$id_user'");
$data_mitra = mysqli_fetch_assoc($mitra);

if(!$data_mitra){
    echo "bukan_mitra";
    exit;
}

$id_mitra = $data_mitra['id_mitra'];

// 📥 AMBIL DATA FORM
$judul        = $_POST['judul'];
$jenis        = $_POST['jenis'];
$harga_dasar  = $_POST['harga_dasar'];
$deskripsi    = $_POST['deskripsi'];
$jumlah_staff = isset($_POST['jumlah_staff']) ? $_POST['jumlah_staff'] : NULL;

// 🛑 VALIDASI DASAR
if(empty($judul) || empty($jenis) || empty($harga_dasar)){
    echo "kosong";
    exit;
}

// =====================
// 📸 UPLOAD FOTO
// =====================
$namaFile = $_FILES['foto']['name'];
$tmp = $_FILES['foto']['tmp_name'];

$nama_baru = time() . "_" . str_replace(" ", "_", $namaFile);

move_uploaded_file($tmp, "../uploads/" . $nama_baru);

// =====================
// 💾 INSERT KE LAYANAN
// =====================
$query = "INSERT INTO layanan 
(id_mitra, judul, jenis, harga_dasar, deskripsi, jumlah_staff, foto)
VALUES 
('$id_mitra','$judul','$jenis','$harga_dasar','$deskripsi','$jumlah_staff','$nama_baru')";

mysqli_query($conn, $query);

// 🔑 AMBIL ID TERAKHIR
$id_layanan = mysqli_insert_id($conn);

// =====================
// 📦 SUB LAYANAN (OPTIONAL)
// =====================
if(isset($_POST['nama_sub'])){
    $nama_sub   = $_POST['nama_sub'];
    $custom     = $_POST['custom_sub'];
    $harga_sub  = $_POST['harga_sub'];
    $satuan     = $_POST['satuan'];

    for($i=0; $i<count($nama_sub); $i++){

        // skip kalau kosong
        if(empty($harga_sub[$i])) continue;

        $nama = ($nama_sub[$i] == "other") ? $custom[$i] : $nama_sub[$i];

        mysqli_query($conn, "INSERT INTO sub_layanan 
        (id_layanan, nama_sub, harga, satuan)
        VALUES 
        ('$id_layanan','$nama','$harga_sub[$i]','$satuan[$i]')");
    }
}

// =====================
// 📍 LOKASI
// =====================
if(isset($_POST['lokasi'])){
    foreach($_POST['lokasi'] as $lok){
        if(empty($lok)) continue;

        mysqli_query($conn, "INSERT INTO layanan_lokasi 
        (id_layanan, lokasi)
        VALUES 
        ('$id_layanan','$lok')");
    }
}

// =====================
// 🚗 KENDARAAN (MOBILITAS)
// =====================
if($jenis == "mobilitas" && isset($_POST['kendaraan'])){

    $kendaraan = $_POST['kendaraan'];
    $harga_kendaraan = $_POST['harga_kendaraan'];

    foreach($kendaraan as $k){
        $harga = $harga_kendaraan[$k];

        mysqli_query($conn, "INSERT INTO layanan_kendaraan 
        (id_layanan, jenis_kendaraan, harga)
        VALUES 
        ('$id_layanan','$k','$harga')");
    }
}

// =====================
echo "success";
?>