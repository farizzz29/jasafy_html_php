<?php
session_start();
include '../koneksi.php';

if (!isset($_SESSION['id_user'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$user_id = $_SESSION['id_user'];
$layanan_id = $_POST['layanan_id'];
$action = $_POST['action']; // 'add' or 'remove'

if ($action == 'add') {
    $query = "INSERT IGNORE INTO user_favorites (user_id, layanan_id) VALUES (?, ?)";
} elseif ($action == 'remove') {
    $query = "DELETE FROM user_favorites WHERE user_id = ? AND layanan_id = ?";
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit;
}

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, 'ii', $user_id, $layanan_id);
$result = mysqli_stmt_execute($stmt);

if ($result) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>