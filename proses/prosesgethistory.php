<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);

include '../koneksi.php';

try {
    if (!isset($_SESSION['id_user'])) {
        echo json_encode(['error' => 'Not logged in', 'code' => 'NO_SESSION']);
        exit;
    }

    $user_id = intval($_SESSION['id_user']);

    // Simple query first - just get from booking table
    $sql = "SELECT * FROM booking WHERE id_user = ? ORDER BY id_booking DESC LIMIT 20";
    
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        throw new Exception('Prepare error: ' . mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, 'i', $user_id);
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception('Execute error: ' . mysqli_stmt_error($stmt));
    }

    $result = mysqli_stmt_get_result($stmt);
    $history = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $history[] = $row;
    }

    echo json_encode($history);

} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>