<?php
session_start();
include '../koneksi.php';

header('Content-Type: application/json');

$user_id = $_SESSION['id_user'] ?? 0;

if (!$user_id) {
    echo json_encode(['error' => 'No session']);
    exit;
}

// Check booking table structure
$result = mysqli_query($conn, "DESCRIBE booking");
$columns = [];
while ($row = mysqli_fetch_assoc($result)) {
    $columns[] = $row['Field'];
}

// Check sample bookings - just get all columns
$bookings = mysqli_query($conn, "SELECT * FROM booking LIMIT 5");
$booking_data = [];
while ($row = mysqli_fetch_assoc($bookings)) {
    $booking_data[] = $row;
}

// Check user data
$user = mysqli_query($conn, "SELECT id_user, nama, email FROM users WHERE id_user = $user_id");
$user_data = mysqli_fetch_assoc($user);

// Check layanan table
$layanan_desc = mysqli_query($conn, "DESCRIBE layanan");
$layanan_cols = [];
while ($row = mysqli_fetch_assoc($layanan_desc)) {
    $layanan_cols[] = $row['Field'];
}

echo json_encode([
    'user_id' => $user_id,
    'user_data' => $user_data,
    'booking_columns' => $columns,
    'layanan_columns' => $layanan_cols,
    'sample_bookings' => $booking_data,
    'session_keys' => array_keys($_SESSION)
]);
?>
