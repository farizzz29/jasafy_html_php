<?php
include '../koneksi.php';

// Create user_favorites table if it doesn't exist
$sql = "CREATE TABLE IF NOT EXISTS user_favorites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    layanan_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id_user),
    FOREIGN KEY (layanan_id) REFERENCES layanan(id_layanan),
    UNIQUE KEY unique_favorite (user_id, layanan_id)
)";

if (mysqli_query($conn, $sql)) {
    echo "✓ Table user_favorites created successfully!";
} else {
    echo "Error creating table: " . mysqli_error($conn);
}
?>
