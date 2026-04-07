<?php
session_start();
include '../koneksi.php';

// CEK LOGIN MITRA
if(!isset($_SESSION['id_user']) || !in_array($_SESSION['role'], ['mitra','customer_mitra'])){
    echo json_encode(['success' => false, 'message' => 'Akses ditolak']);
    exit;
}

$id_user = $_SESSION['id_user'];

// AMBIL DATA MITRA
$queryMitra = mysqli_query($conn, "SELECT id_mitra FROM mitra WHERE id_user = '$id_user'");
$mitra = mysqli_fetch_assoc($queryMitra);
if(!$mitra){
    echo json_encode(['success' => false, 'message' => 'Data mitra tidak ditemukan']);
    exit;
}
$id_mitra = $mitra['id_mitra'];

// AMBIL DATA POST
$id_review = $_POST['id_review'] ?? '';
$balasan = trim($_POST['balasan'] ?? '');

// VALIDASI
if(empty($id_review) || empty($balasan)){
    echo json_encode(['success' => false, 'message' => 'Data tidak lengkap']);
    exit;
}

// CEK APAKAH REVIEW ADA DAN MILIK MITRA INI
$cek = mysqli_query($conn, "
    SELECT r.id_review 
    FROM review r
    JOIN booking b ON r.id_booking = b.id_booking
    JOIN layanan l ON b.id_layanan = l.id_layanan
    WHERE r.id_review = '$id_review' 
    AND l.id_mitra = '$id_mitra'
");
if(mysqli_num_rows($cek) == 0){
    echo json_encode(['success' => false, 'message' => 'Review tidak ditemukan atau tidak memiliki akses']);
    exit;
}

// CEK APAKAH SUDAH ADA BALASAN
$cekReply = mysqli_query($conn, "SELECT id_reply FROM review_replies WHERE id_review = '$id_review'");
if(mysqli_num_rows($cekReply) > 0){
    echo json_encode(['success' => false, 'message' => 'Review ini sudah dibalas']);
    exit;
}

// INSERT BALASAN
$query = "INSERT INTO review_replies (id_review, id_mitra, balasan) VALUES ('$id_review', '$id_mitra', '$balasan')";

if(mysqli_query($conn, $query)){
    echo json_encode(['success' => true, 'message' => 'Balasan berhasil dikirim']);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal mengirim balasan']);
}
?>