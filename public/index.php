<?php
session_start();
$loggedIn = isset($_SESSION['id_user']);
$userName = $_SESSION['nama'] ?? '';
$userRole = $_SESSION['role'] ?? '';
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Jasafy</title>

<link rel="stylesheet" href="css/style.css">

<style>
body { font-family: 'Be Vietnam Pro', sans-serif; }
</style>

</head>

<body class="bg-slate-50 text-slate-600">

<!-- NAVBAR -->
<header class="fixed w-full bg-white/90 backdrop-blur z-50 shadow-sm">
  <div class="max-w-6xl mx-auto flex justify-between items-center py-4 px-6">
    <h1 class="text-2xl font-bold text-blue-600">Jasafy</h1>

    <nav class="hidden md:flex gap-8 text-sm font-medium">
      <a href="#home" class="hover:text-blue-500">Home</a>
      <a href="#layanan" class="hover:text-blue-500">Layanan</a>
      <a href="#mitra" class="hover:text-blue-500">Mitra</a>
      <a href="#artikel" class="hover:text-blue-500">News</a>
      <a href="#faq" class="hover:text-blue-500">FAQ</a>
    </nav>

    <div class="flex gap-3 items-center">
      <?php if ($loggedIn): ?>
        <a href="pageservice.php" class="bg-blue-500 text-white px-4 py-2 rounded-lg hover:bg-blue-600 text-sm">Order Now</a>
        
        <!-- Toko Saya Button (Logged In) -->
        <?php if ($userRole === 'customer_mitra'): ?>
          <!-- User is mitra: Direct link to dashboard -->
          <a href="dashboardmitra.php" class="bg-slate-100 text-slate-700 px-4 py-2 rounded-lg hover:bg-slate-200 text-sm">Toko Saya</a>
        <?php else: ?>
          <!-- User is logged in but NOT mitra: Show prompt to register -->
          <a href="formmitra.php" class="bg-slate-100 text-slate-700 px-4 py-2 rounded-lg hover:bg-slate-200 text-sm" onclick="alert('Silakan daftar sebagai mitra terlebih dahulu'); return false;">Toko Saya</a>
        <?php endif; ?>
        
        <!-- Profile Display & Logout -->
        <div class="flex items-center gap-3">
          <div class="flex items-center gap-2 bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-full text-sm">
            <img src="https://i.pravatar.cc/40?u=<?= urlencode($_SESSION['id_user']) ?>" alt="Profile" class="w-8 h-8 rounded-full object-cover">
            <span class="hidden md:inline">Hai, <?= htmlspecialchars(explode(' ', $userName)[0] ?: 'User') ?></span>
          </div>
          <a href="logout.php" class="bg-red-500 text-white px-4 py-2 rounded-lg hover:bg-red-600 text-sm" onclick="if(!confirm('Apakah Anda yakin ingin logout?')) return false;">Logout</a>
        </div>
      <?php else: ?>
        <a href="pageservice.php" class="bg-blue-500 text-white px-4 py-2 rounded-lg hover:bg-blue-600 text-sm">Order Now</a>
        
        <!-- Toko Saya Button (Not Logged In) -->
        <a href="daftarMasuk.php" class="bg-slate-100 text-slate-700 px-4 py-2 rounded-lg hover:bg-slate-200 text-sm">Toko Saya</a>
        
        <!-- Login Button -->
        <a href="daftarMasuk.php" class="border border-blue-500 text-blue-500 px-4 py-2 rounded-lg hover:bg-blue-50 text-sm">Login</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<!-- HERO -->
<section id="home" class="h-screen relative overflow-hidden">

  <div id="slider" class="flex w-[200%] h-full transition duration-700">
    <img src="fotofoto/Cleaning.jpg" class="w-full object-cover">
    <img src="fotofoto/pindahan.jpg" class="w-full object-cover">
  </div>

  <div class="absolute inset-0 bg-black/50"></div>

  <div class="absolute top-1/2 left-10 -translate-y-1/2 text-white max-w-xl">
    <h1 class="text-5xl font-bold mb-4">
      Jasa Cleaning & Pindahan <br>
      <span class="text-blue-300">Lebih Praktis & Modern</span>
    </h1>

    <p class="mb-6">
      Solusi terbaik untuk kebutuhan kebersihan & mobilitas kamu.
    </p>

    <div class="flex gap-4">
      <a href="pageservice.php" class="bg-blue-500 px-6 py-3 rounded-lg hover:bg-blue-600">Order Sekarang</a>
      <a href="#mitra" class="border px-6 py-3 rounded-lg hover:bg-white/20">Gabung Mitra</a>
    </div>
  </div>

</section>

<!--layanan-->
<section id="layanan" class="py-20 bg-blue-50">
<div class="max-w-6xl mx-auto px-6">

<!-- JUDUL (NETRAL, ELEGAN) -->
<h2 class="text-3xl font-bold text-slate-700 text-center mb-12">
Layanan Kami
</h2>

<!-- GRID -->
<div class="max-w-4xl mx-auto grid md:grid-cols-2 gap-6">

<!-- CLEANING -->
<div class="bg-white rounded-2xl shadow-md overflow-hidden h-[460px] flex flex-col hover:shadow-xl transition">

<img src="fotofoto/CS.jpg" class="w-full h-44 object-cover">

<div class="p-5 flex flex-col flex-grow">

<h3 class="text-lg font-semibold text-slate-700 mb-2">
Cleaning Service
</h3>

<p class="text-sm text-slate-500 mb-3">
Solusi kebersihan untuk kamar kos atau rumah kamu.
</p>

<ul class="text-sm text-slate-500 mb-3 space-y-1">
<li>✔ Bersih kamar</li>
<li>✔ Bersih kamar mandi</li>
<li>✔ Deep cleaning</li>
<li>✔ Cuci & setrika</li>
</ul>

<p class="font-semibold text-blue-500 mb-3">
Mulai dari Rp 60 ribu / jam
</p>

<a href="pageservice.php" class="mt-auto self-start inline-flex items-center gap-2 bg-blue-500 text-white px-4 py-2 text-sm rounded-lg hover:bg-blue-600 transition">
Lihat layanan →
</a>

</div>
</div>

<!-- MOBILITAS -->
<div class="bg-white rounded-2xl shadow-md overflow-hidden h-[460px] flex flex-col hover:shadow-xl transition">

<img src="fotofoto/pindahankos.jpg" class="w-full h-44 object-cover">

<div class="p-5 flex flex-col flex-grow">

<h3 class="text-lg font-semibold text-slate-700 mb-2">
Mobilitas
</h3>

<p class="text-sm text-slate-500 mb-3">
Solusi pindahan dan angkut barang tanpa ribet.
</p>

<ul class="text-sm text-slate-500 mb-3 space-y-1">
<li>✔ Pindahan kos</li>
<li>✔ Angkut barang</li>
<li>✔ Pick-up barang</li>
<li>✔ Kurir lokal</li>
</ul>

<p class="font-semibold text-blue-500 mb-3">
Mulai dari Rp 100 ribu
</p>

<a href="pageservice.php" class="mt-auto self-start inline-flex items-center gap-2 bg-blue-500 text-white px-4 py-2 text-sm rounded-lg hover:bg-blue-600 transition">
Lihat layanan →
</a>

</div>
</div>

</div>
</div>
</section>

<!-- MITRA -->
<section id="mitra" class="py-20">
<div class="max-w-6xl mx-auto px-6 flex flex-col md:flex-row items-center gap-10">

<div class="flex-1">
<h1 class="text-4xl font-bold text-[#1a3953] mb-4">
Bangun Karir <br>
<span class="text-blue-500">Bersama Jasafy</span>
</h1>

<p class="text-base text-slate-500 mb-6">
Bergabunglah dengan tim profesional kami dan dapatkan pemasukan stabil dengan dukungan penuh dari Jasafy.
</p>

<a href="formmitra.php" class="bg-blue-500 text-white px-6 py-3 rounded-lg hover:bg-blue-600">
Daftar Sekarang →
</a>
</div>

<img src="fotofoto/mitra.jpg" class="w-full md:w-1/2 rounded-2xl shadow-lg">

</div>
</section>


<!-- NEWS -->

<section id="artikel" class="py-20">
<div class="max-w-6xl mx-auto px-6">

<!-- HEADER -->
<div class="flex justify-between items-center mb-8">
    <h2 class="text-3xl font-bold text-[#1a3953]">News</h2>
    <a href="https://www.kompas.com" target="_blank" rel="noopener noreferrer" class="bg-gray-100 px-4 py-2 rounded-lg text-sm hover:bg-blue-100 transition">
        Lihat Semua
    </a>
</div>

<!-- LIST ARTIKEL -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">

<!-- CARD -->
<a href="https://www.kompas.com" target="_blank" rel="noopener noreferrer" class="block bg-white rounded-2xl shadow-md overflow-hidden hover:-translate-y-1 transition">
    <img src="fotofoto/kulkas.jpeg" class="w-full h-44 object-cover">
    <div class="p-5">
        <span class="text-orange-500 text-sm font-semibold">Home Service</span>
        <h3 class="font-semibold text-lg mt-2 text-[#1a3953]">
            6 Cara Menghilangkan Bau Kulkas Berdasarkan Penyebabnya
        </h3>
        <p class="text-sm text-gray-500 mt-2">Feb 25, 2026 · 6 menit membaca</p>
    </div>
</a>

<!-- CARD -->
<a href="https://www.kompas.com" target="_blank" rel="noopener noreferrer" class="block bg-white rounded-2xl shadow-md overflow-hidden hover:-translate-y-1 transition">
    <img src="fotofoto/karpet.jpg" class="w-full h-44 object-cover">
    <div class="p-5">
        <span class="text-orange-500 text-sm font-semibold">Home Service</span>
        <h3 class="font-semibold text-lg mt-2 text-[#1a3953]">
            Cara Paling Efektif Membersihkan Karpet dari Noda kopi
        </h3>
        <p class="text-sm text-gray-500 mt-2">Feb 23, 2026 · 8 menit membaca</p>
    </div>
</a>

<!-- CARD -->
<a href="https://www.kompas.com" target="_blank" rel="noopener noreferrer" class="block bg-white rounded-2xl shadow-md overflow-hidden hover:-translate-y-1 transition">
    <img src="fotofoto/AC.jpg" class="w-full h-44 object-cover">
    <div class="p-5">
        <span class="text-orange-500 text-sm font-semibold">Home Service</span>
        <h3 class="font-semibold text-lg mt-2 text-[#1a3953]">
            AC Portable vs. AC Split, Mana yang Lebih Cocok?
        </h3>
        <p class="text-sm text-gray-500 mt-2">Feb 23, 2026 · 5 menit membaca</p>
    </div>
</a>

<!-- CARD -->
<a href="https://www.kompas.com" target="_blank" rel="noopener noreferrer" class="block bg-white rounded-2xl shadow-md overflow-hidden hover:-translate-y-1 transition">
    <img src="fotofoto/remote.webp" class="w-full h-44 object-cover">
    <div class="p-5">
        <span class="text-orange-500 text-sm font-semibold">Home Service</span>
        <h3 class="font-semibold text-lg mt-2 text-[#1a3953]">
            8 Penyebab Layar Remote AC Tidak Muncul
        </h3>
        <p class="text-sm text-gray-500 mt-2">Feb 20, 2026 · 4 menit membaca</p>
    </div>
</a>

</div>
</div>
</section>

<section id="faq" class="py-20 bg-blue-50">
<div class="max-w-3xl mx-auto px-6">

<h2 class="text-3xl font-semibold mb-10 text-slate-800 text-center">
Pertanyaan Umum
</h2>

<div class="space-y-4">

<div class="bg-white rounded-xl shadow-sm overflow-hidden">
<button class="faq-btn w-full flex justify-between items-center p-5">
<span class="font-medium text-slate-700">Peralatan disediakan?</span>
<span class="faq-icon transition-transform duration-300">⌄</span>
</button>
<div class="faq-content max-h-0 overflow-hidden px-5 transition-all duration-300">
<p class="text-sm text-slate-500 pb-5">
Ya, semua alat disediakan oleh Jasafy.
</p>
</div>
</div>

<div class="bg-white rounded-xl shadow-sm overflow-hidden">
<button class="faq-btn w-full flex justify-between items-center p-5">
<span class="font-medium text-slate-700">Bisa pesan mendadak?</span>
<span class="faq-icon transition-transform duration-300">⌄</span>
</button>
<div class="faq-content max-h-0 overflow-hidden px-5 transition-all duration-300">
<p class="text-sm text-slate-500 pb-5">
Bisa selama slot masih tersedia.
</p>
</div>
</div>

<div class="bg-white rounded-xl shadow-sm overflow-hidden">
<button class="faq-btn w-full flex justify-between items-center p-5">
<span class="font-medium text-slate-700">Apakah aman?</span>
<span class="faq-icon transition-transform duration-300">⌄</span>
</button>
<div class="faq-content max-h-0 overflow-hidden px-5 transition-all duration-300">
<p class="text-sm text-slate-500 pb-5">
Semua mitra sudah diverifikasi.
</p>
</div>
</div>

</div>
</div>
</section>
<script>
document.addEventListener("DOMContentLoaded", function () {

  const buttons = document.querySelectorAll(".faq-btn");

  buttons.forEach(btn => {
    btn.addEventListener("click", function () {

      const content = this.nextElementSibling;
      const icon = this.querySelector(".faq-icon");

      // tutup semua
      document.querySelectorAll(".faq-content").forEach(c => {
        if (c !== content) {
          c.style.maxHeight = null;
        }
      });

      document.querySelectorAll(".faq-icon").forEach(i => {
        if (i !== icon) {
          i.style.transform = "rotate(0deg)";
        }
      });

      // toggle
      if (content.style.maxHeight) {
        content.style.maxHeight = null;
        icon.style.transform = "rotate(0deg)";
      } else {
        content.style.maxHeight = content.scrollHeight + "px";
        icon.style.transform = "rotate(180deg)";
      }

    });
  });

});
</script>

<!-- FOOTER -->
<footer class="bg-slate-900 text-white py-12">
<div class="max-w-6xl mx-auto px-6 grid md:grid-cols-4 gap-6">

<div>
<h3 class="font-bold text-lg">Jasafy</h3>
<p class="text-sm">Platform jasa modern untuk cleaning & mobilitas.</p>
</div>

<div>
<h4 class="font-semibold mb-2">Company</h4>
<p>About</p>
<p>Service</p>
</div>

<div>
<h4 class="font-semibold mb-2">Support</h4>
<p>FAQ</p>
<p>Privacy</p>
</div>

<div>
<h4 class="font-semibold mb-2">Contact</h4>
<p>0812-3456-7890</p>
<p>jasafy@email.com</p>
</div>

</div>

<p class="text-center text-sm mt-6">© 2026 Jasafy</p>
</footer>

<script>
let i=0;
const slider=document.getElementById("slider");
setInterval(()=>{
i=(i+1)%2;
slider.style.transform=`translateX(-${i*50}%)`;
},3000);
</script>

</body>
</html>