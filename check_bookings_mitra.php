<?php
include 'koneksi.php';
$id_mitra = 1;
$result = mysqli_query($conn, "SELECT b.id_booking,b.nama,b.tipe,b.tanggal,b.jam,b.total,b.status,b.created_at FROM booking b WHERE b.id_booking IN (SELECT bd.id_booking FROM booking_detail bd JOIN layanan l ON bd.nama_layanan = l.judul WHERE l.id_mitra = '$id_mitra')");
$rows = [];
while($r = mysqli_fetch_assoc($result)) {
    $rows[] = $r;
}
echo "count=".count($rows)."\n";
print_r($rows);
?>