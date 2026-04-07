<?php
include 'koneksi.php';
$result = mysqli_query($conn, "SELECT l.id_mitra, COUNT(DISTINCT b.id_booking) AS count_bookings FROM booking b JOIN booking_detail bd ON b.id_booking=bd.id_booking JOIN layanan l ON bd.nama_layanan=l.judul GROUP BY l.id_mitra");
while($r = mysqli_fetch_assoc($result)) {
    echo 'id_mitra='.$r['id_mitra'].' count='.$r['count_bookings']."\n";
}
?>