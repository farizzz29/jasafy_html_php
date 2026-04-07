<?php
include 'koneksi.php';
$result = mysqli_query($conn, "SHOW COLUMNS FROM booking_detail");
while($r = mysqli_fetch_assoc($result)) {
    print_r($r);
    echo "\n";
}
?>