<?php
include 'koneksi.php';
$result = mysqli_query($conn, 'SELECT * FROM booking_detail LIMIT 20');
while($r = mysqli_fetch_assoc($result)) {
    print_r($r);
    echo "\n";
}
?>