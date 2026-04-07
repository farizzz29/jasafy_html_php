<?php
session_start();
include '../koneksi.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if(!isset($_SESSION['id_user'])){
    echo "login_dulu";
    exit;
}

$id_user = $_SESSION['id_user'];

$data = json_decode($_POST['data'], true);

if(!$data){
    echo "data kosong";
    exit;
}

// ambil data utama
$nama = $data['nama'];
$email = $data['email'];
$hp = $data['hp'];
$tipe = $data['type'];
$id_layanan = $data['id_layanan'] ?? 0;
$tanggal = $data['tanggal'];
$jam = $data['jam'] ?? '';
$total = $data['total'];

// simpan ke booking
$statusColumnExists = mysqli_num_rows(mysqli_query($conn, "SHOW COLUMNS FROM booking LIKE 'status'")) > 0;
if (!$statusColumnExists) {
    mysqli_query($conn, "ALTER TABLE booking ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'Menunggu'");
}

$createdAtColumnExists = mysqli_num_rows(mysqli_query($conn, "SHOW COLUMNS FROM booking LIKE 'created_at'")) > 0;
if (!$createdAtColumnExists) {
    mysqli_query($conn, "ALTER TABLE booking ADD COLUMN created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP");
}

$insert = mysqli_query($conn, "
INSERT INTO booking 
(id_user, id_layanan, nama, email, hp, tipe, tanggal, jam, total, status)
VALUES 
('$id_user', '$id_layanan', '$nama', '$email', '$hp', '$tipe', '$tanggal', '$jam', '$total', 'Menunggu')
");

if(!$insert){
    echo "ERROR BOOKING: " . mysqli_error($conn);
    exit;
}

$id_booking = mysqli_insert_id($conn);

// ================= CLEANING =================
if($tipe == "cleaning"){

    $catatan = $data['catatan'] ?? '';

    $q = mysqli_query($conn, "
    INSERT INTO booking_cleaning (
        id_booking,
        lokasi,
        jumlah_staff,
        catatan
    ) VALUES (
        '$id_booking',
        '".$data['lokasi']."',
        '".$data['staff']."',
        '$catatan'
    )
    ");

    if(!$q){
        echo "ERROR CLEANING: " . mysqli_error($conn);
        exit;
    }
}

// ================= MOBILITAS =================
if($tipe == "mobilitas"){

    // 🔥 ambil cara BARU dulu
    $pickup = $data['pickup_lokasi'] ?? '';
    $tujuan = $data['tujuan_lokasi'] ?? '';

    // 🔥 fallback ke cara lama kalau kosong
    if(empty($pickup) || empty($tujuan)){
        $pecah = explode("→", $data['lokasi'] ?? '');
        $pickup = trim($pecah[0] ?? '');
        $tujuan = trim($pecah[1] ?? '');
    }

    // tambahan baru
    $pickup_detail = $data['pickup_detail'] ?? '';
    $tujuan_detail = $data['tujuan_detail'] ?? '';
    $catatan = $data['catatan'] ?? '';
    $kendaraan = $data['kendaraan'] ?? '';

    mysqli_query($conn, "
    INSERT INTO booking_mobilitas (
        id_booking,
        kendaraan,
        pickup,
        tujuan,
        pickup_detail,
        tujuan_detail,
        catatan
    ) VALUES (
        '$id_booking',
        '$kendaraan',
        '$pickup',
        '$tujuan',
        '$pickup_detail',
        '$tujuan_detail',
        '$catatan'
    )
    ");
}

// ================= DETAIL =================
// Tentukan nama layanan utama berdasarkan id_layanan jika tersedia
$nama_layanan_utama = $tipe == 'cleaning' ? 'Cleaning Service' : 'Mobilitas Service';
if(!empty($id_layanan)){
    $serviceQuery = mysqli_query($conn, "SELECT judul FROM layanan WHERE id_layanan = '$id_layanan' LIMIT 1");
    if($serviceQuery && mysqli_num_rows($serviceQuery) > 0){
        $serviceRow = mysqli_fetch_assoc($serviceQuery);
        $nama_layanan_utama = $serviceRow['judul'];
    }
}

$q = mysqli_query($conn, "
INSERT INTO booking_detail (id_booking, nama_layanan, harga)
VALUES ('$id_booking','$nama_layanan_utama','0')
");

if(!$q){
    echo "ERROR DETAIL UTAMA: " . mysqli_error($conn);
    exit;
}

// Addons jika ada
if(!empty($data['addons'])){
    foreach($data['addons'] as $a){

        $nama = $a['nama'];
        $harga = $a['harga'];

        $q = mysqli_query($conn, "
        INSERT INTO booking_detail (id_booking, nama_layanan, harga)
        VALUES ('$id_booking','$nama','$harga')
        ");

        if(!$q){
            echo "ERROR DETAIL ADDON: " . mysqli_error($conn);
            exit;
        }
    }
}

echo "success";