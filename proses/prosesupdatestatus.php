<?php
session_start();
include '../koneksi.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (!isset($_SESSION['id_user'])) {
    echo json_encode(['success' => false, 'message' => 'login_dulu']);
    exit;
}

$id_user = $_SESSION['id_user'];

// Cek apakah user adalah mitra
$queryMitra = mysqli_query($conn, "SELECT id_mitra FROM mitra WHERE id_user = '$id_user'");
if (!$queryMitra || mysqli_num_rows($queryMitra) == 0) {
    echo json_encode(['success' => false, 'message' => 'Akses ditolak']);
    exit;
}

$mitra = mysqli_fetch_assoc($queryMitra);
$id_mitra = $mitra['id_mitra'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method tidak diizinkan']);
    exit;
}

$action = $_POST['action'] ?? '';
$id_booking = (int)($_POST['id_booking'] ?? 0);

if (!$action || !$id_booking) {
    echo json_encode(['success' => false, 'message' => 'Data tidak lengkap']);
    exit;
}

// Verifikasi bahwa booking ini milik mitra yang login
$queryBooking = mysqli_query($conn, "
    SELECT b.id_booking, b.status FROM booking b
    WHERE b.id_booking = '$id_booking' AND b.id_booking IN (
        SELECT bd.id_booking FROM booking_detail bd
        JOIN layanan l ON bd.nama_layanan = l.judul
        WHERE l.id_mitra = '$id_mitra'
    )
");

if (!$queryBooking || mysqli_num_rows($queryBooking) == 0) {
    echo json_encode(['success' => false, 'message' => 'Booking tidak ditemukan atau akses ditolak']);
    exit;
}

$booking = mysqli_fetch_assoc($queryBooking);
$current_status = $booking['status'];

$new_status = '';
$message = '';

switch ($action) {
    case 'accept':
        if ($current_status === 'Menunggu') {
            $new_status = 'Diproses';
            $message = 'Booking telah diterima dan status diubah ke Diproses';
        } else {
            echo json_encode(['success' => false, 'message' => 'Status booking tidak memungkinkan untuk diterima']);
            exit;
        }
        break;

    case 'complete':
        if ($current_status === 'Diproses') {
            $new_status = 'Selesai';
            $message = 'Booking telah diselesaikan';
        } else {
            echo json_encode(['success' => false, 'message' => 'Status booking tidak memungkinkan untuk diselesaikan']);
            exit;
        }
        break;

    case 'cancel':
        if (in_array($current_status, ['Menunggu', 'Diproses'])) {
            $new_status = 'Dibatalkan';
            $message = 'Booking telah dibatalkan';
        } else {
            echo json_encode(['success' => false, 'message' => 'Status booking tidak memungkinkan untuk dibatalkan']);
            exit;
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Aksi tidak valid']);
        exit;
}

if ($new_status) {
    $update = mysqli_query($conn, "UPDATE booking SET status = '$new_status' WHERE id_booking = '$id_booking'");

    if ($update) {
        echo json_encode(['success' => true, 'message' => $message, 'new_status' => $new_status]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal update status: ' . mysqli_error($conn)]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Tidak ada perubahan status']);
}
?>