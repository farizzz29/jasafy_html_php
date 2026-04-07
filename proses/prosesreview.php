<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);

include '../koneksi.php';

try {
    // CEK LOGIN
    if(!isset($_SESSION['id_user'])){
        throw new Exception('login_dulu');
    }

    $id_user = $_SESSION['id_user'];

    // AMBIL DATA POST
    $id_booking = $_POST['id_booking'] ?? '';
    $rating = $_POST['rating'] ?? '';
    $komentar = $_POST['komentar'] ?? '';
    $komentar_cepat = $_POST['komentar_cepat'] ?? '';
    $sembunyikan_username = isset($_POST['sembunyikan_username']) ? 1 : 0;

    // VALIDASI
    if(empty($id_booking) || empty($rating)){
        throw new Exception('Data tidak lengkap');
    }

    // Santize input
    $id_booking = intval($id_booking);
    $id_layanan = intval($id_layanan);
    $rating = intval($rating);

    if($rating < 1 || $rating > 5){
        throw new Exception('Rating tidak valid');
    }

    // CEK APAKAH SUDAH REVIEW BOOKING INI
    $cek = mysqli_query($conn, "SELECT id_review FROM review WHERE id_booking = $id_booking AND id_user = $id_user");
    if(mysqli_num_rows($cek) > 0){
        throw new Exception('Anda sudah memberikan review untuk booking ini');
    }

    // Get id_layanan from booking if not provided
    if($id_layanan == 0) {
        $booking_q = mysqli_query($conn, "SELECT id_layanan FROM booking WHERE id_booking = $id_booking");
        if($b = mysqli_fetch_assoc($booking_q)) {
            $id_layanan = $b['id_layanan'];
        }
    }

    // INSERT REVIEW
    $komentar = mysqli_real_escape_string($conn, $komentar);
    $komentar_cepat = mysqli_real_escape_string($conn, $komentar_cepat);

    $query = "INSERT INTO review 
    (id_booking, id_user, rating, komentar, komentar_cepat, sembunyikan_username)
    VALUES 
    ($id_booking, $id_user, $rating, '$komentar', '$komentar_cepat', $sembunyikan_username)";

    if(!mysqli_query($conn, $query)){
        throw new Exception('Database error: ' . mysqli_error($conn));
    }

    $id_review = mysqli_insert_id($conn);

    // HANDLE UPLOAD MEDIA
    if(isset($_FILES['media']) && !empty($_FILES['media']['name'][0])){
        $files = $_FILES['media'];
        $upload_dir = '../uploads/reviews/';

        // Buat folder jika belum ada
        if(!is_dir($upload_dir)){
            mkdir($upload_dir, 0777, true);
        }

        for($i = 0; $i < count($files['name']); $i++){
            if($files['error'][$i] == 0){
                $file_name = $files['name'][$i];
                $file_tmp = $files['tmp_name'][$i];
                $file_type = $files['type'][$i];

                // Tentukan tipe
                $tipe = strpos($file_type, 'image') !== false ? 'image' : 'video';

                // Generate nama file unik
                $ext = pathinfo($file_name, PATHINFO_EXTENSION);
                $new_name = time() . '_' . $i . '_' . $id_review . '.' . $ext;
                $file_path = $upload_dir . $new_name;

                if(move_uploaded_file($file_tmp, $file_path)){
                    // Simpan ke database
                    mysqli_query($conn, "INSERT INTO review_media (id_review, tipe, path_file, urutan)
                    VALUES ($id_review, '$tipe', '$new_name', $i)");
                }
            }
        }
    }

    echo json_encode(['success' => true, 'message' => 'Review berhasil dikirim']);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>