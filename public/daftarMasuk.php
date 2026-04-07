<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Daftar & Masuk - Jasafy</title>
<link rel="stylesheet" href="css/style.css">
</head>

<body class="bg-gray-50 font-sans">

<!-- HEADER -->
<header class="text-center py-6">
    <a href="index.php" class="text-3xl font-bold text-blue-600">Jasafy</a>
</header>

<?php
$status = isset($_GET['status']) ? $_GET['status'] : '';
?>

<!-- CONTAINER -->
<div class="flex justify-center items-center min-h-[80vh]">

<div class="w-[350px]">

<!-- ================= DAFTAR ================= -->
<div id="formDaftar" class="bg-white p-6 rounded-2xl shadow-md">

<h2 class="text-xl font-bold mb-4 text-center">Daftar</h2>

<form action="../proses/prosesdaftar.php" method="POST" class="space-y-3">

<input type="text" name="nama" placeholder="Nama Lengkap" class="w-full border p-2 rounded-lg" required>

<input type="email" name="email" placeholder="Email" class="w-full border p-2 rounded-lg" required>

<input type="password" name="password" placeholder="Password" class="w-full border p-2 rounded-lg" required>

<input type="password" name="konfirmasi" placeholder="Konfirmasi Password" class="w-full border p-2 rounded-lg" required>

<input type="hidden" name="role" value="customer">

<button type="submit" 
class="w-full bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700">
Daftar
</button>

</form>

<p class="text-sm text-center mt-4">
Sudah punya akun? 
<span onclick="showLogin()" class="text-blue-600 cursor-pointer">Masuk</span>
</p>

</div>

<!-- ================= MASUK ================= -->
<div id="formLogin" class="bg-white p-6 rounded-2xl shadow-md hidden">

<h2 class="text-xl font-bold mb-4 text-center">Masuk</h2>

<form action="../proses/proseslogin.php" method="POST" class="space-y-3">

<input type="email" name="email" placeholder="Email" class="w-full border p-2 rounded-lg" required>

<input type="password" name="password" placeholder="Password" class="w-full border p-2 rounded-lg" required>

<button type="submit" 
class="w-full bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700">
Masuk
</button>

</form>

<p class="text-sm text-center mt-4">
Belum punya akun? 
<span onclick="showDaftar()" class="text-blue-600 cursor-pointer">Daftar</span>
</p>

</div>

</div>
</div>

<!-- ================= POPUP ================= -->
<div id="popup" class="fixed inset-0 bg-black/50 hidden items-center justify-center">

<div class="bg-white p-6 rounded-xl text-center w-[300px]">

<h3 id="popupTitle" class="text-lg font-bold mb-2"></h3>
<p id="popupText" class="mb-4"></p>

<button onclick="closePopup()" 
class="bg-blue-600 text-white px-4 py-2 rounded-lg">
OK
</button>

</div>
</div>

<!-- ================= JS ================= -->
<script>

function showLogin(){
    document.getElementById("formDaftar").classList.add("hidden");
    document.getElementById("formLogin").classList.remove("hidden");
}

function showDaftar(){
    document.getElementById("formLogin").classList.add("hidden");
    document.getElementById("formDaftar").classList.remove("hidden");
}

function openPopup(type){
const popup = document.getElementById("popup");
const title = document.getElementById("popupTitle");
const text = document.getElementById("popupText");

if(type === "daftar"){
title.innerText = "Selamat! 🎉";
text.innerText = "Akun berhasil dibuat.";
}
if(type === "masuk"){
title.innerText = "Berhasil Masuk 👋";
text.innerText = "Selamat datang kembali.";
}

popup.classList.remove("hidden");
popup.classList.add("flex");
}

function closePopup(){
document.getElementById("popup").classList.add("hidden");
}

// AUTO PINDAH KE LOGIN SETELAH DAFTAR
document.addEventListener("DOMContentLoaded", function() {
<?php if ($status == 'daftar_sukses') { ?>
    showLogin();
    openPopup('daftar');

    // 🔥 hapus status dari URL setelah dipakai
    window.history.replaceState({}, document.title, window.location.pathname);
<?php } ?>

});
</script>

</body>
</html>