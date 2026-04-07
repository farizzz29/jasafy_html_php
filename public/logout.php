<?php
session_start();
session_destroy();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logout</title>
    <script>
        alert('Anda telah berhasil logout. Terima kasih!');
        window.location.href = 'index.php';
    </script>
</head>
<body>
    <p>Redirecting...</p>
</body>
</html>
