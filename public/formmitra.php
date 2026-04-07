<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Gabung Mitra Jasafy</title>

<link rel="stylesheet" href="css/style.css">
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500;600&display=swap" rel="stylesheet">

<style>
body {
  font-family: 'Be Vietnam Pro', sans-serif;
}
</style>
</head>

<body class="bg-slate-100">

<!-- LOGO -->
<div class="text-center py-6">
<a href="index.php" class="text-3xl font-semibold text-blue-400">Jasafy</a>
</div>

<!-- FORM -->
<section class="max-w-xl mx-auto bg-white p-8 rounded-3xl shadow-lg">

<h2 class="text-2xl font-semibold mb-6 text-center text-slate-800">
Gabung Jadi Mitra
</h2>

<form id="mitraForm" class="space-y-5" enctype="multipart/form-data">

<!-- NAMA USAHA -->
<div>
<label class="text-sm text-slate-600 mb-1 block">Nama Usaha</label>
<input type="text" name="nama_usaha"
class="w-full border border-slate-300 focus:border-blue-400 focus:ring-2 focus:ring-blue-100 outline-none rounded-xl p-3 text-sm transition"
placeholder="Contoh: Jasa Bersih Cepat" required>
</div>

<!-- NO HP -->
<div>
<label class="text-sm text-slate-600 mb-1 block">No HP</label>
<input type="text" name="no_hp"
class="w-full border border-slate-300 focus:border-blue-400 focus:ring-2 focus:ring-blue-100 outline-none rounded-xl p-3 text-sm transition"
placeholder="08xxxxxxxxxx" required>
</div>


<!-- UPLOAD KTP -->
<div>
<h3 class="text-sm font-medium text-slate-600 mb-3">Verifikasi Identitas</h3>

<input type="file" name="foto_ktp" accept="image/*" class="w-full text-sm" required>

<p class="text-xs text-gray-400 mt-1">
Upload KTP untuk proses verifikasi
</p>
</div>

<!-- DESKRIPSI -->
<div>
<label class="text-sm text-slate-600 mb-1 block">Deskripsi Usaha</label>
<textarea name="deskripsi"
class="w-full border border-slate-300 focus:border-blue-400 focus:ring-2 focus:ring-blue-100 outline-none rounded-xl p-3 text-sm transition"
rows="3"
placeholder="Ceritakan layanan kamu..." required></textarea>
</div>

<!-- AGREEMENT -->
<div class="flex items-start gap-2 text-sm">
<input type="checkbox" id="agree" class="mt-1">
<label class="text-slate-500">
Saya menyetujui syarat & ketentuan Jasafy
</label>
</div>
<small class="text-red-500 hidden" id="errAgree">Harus disetujui</small>

<!-- BUTTON -->
<button type="submit"
class="w-full bg-blue-500 hover:bg-blue-600 transition text-white py-3 rounded-xl font-medium shadow-md">
Daftar Sekarang
</button>

</form>
</section>

<!-- POPUP -->
<div id="popup" class="fixed inset-0 bg-black/40 hidden items-center justify-center">
<div class="bg-white p-6 rounded-xl text-center w-72">

<div class="text-green-500 text-2xl mb-2">✔</div>

<h3 class="font-semibold">Berhasil</h3>
<p class="text-sm text-gray-500">
Data sedang diverifikasi
</p>

<button onclick="closePopup()"
class="mt-4 bg-blue-400 text-white px-4 py-2 rounded">
OK
</button>

</div>
</div>

<script>

// SUBMIT FORM
document.getElementById("mitraForm").addEventListener("submit", function(e){
e.preventDefault();

// VALIDASI CHECKBOX
let agree = document.getElementById("agree");
let errAgree = document.getElementById("errAgree");

if (!agree.checked) {
    errAgree.classList.remove("hidden");
    return;
} else {
    errAgree.classList.add("hidden");
}

// KIRIM DATA KE PHP
fetch("../proses/prosesmitra.php", {
    method: "POST",
    body: new FormData(this)
})
.then(res => res.text())
.then(data => {

    console.log(data);

    if(data === "success"){
        const popup = document.getElementById("popup");
        popup.classList.remove("hidden");
        popup.classList.add("flex");
        this.reset();
    } 
    else if(data === "sudah"){
        alert("Kamu sudah terdaftar sebagai mitra");
    }
    else if(data === "login_dulu"){
        alert("Silakan login dulu");
    }
    else {
        alert("Gagal menyimpan");
    }

});
});

// CLOSE POPUP + REDIRECT
function closePopup(){
window.location.href = "dashboardmitra.php";
}

</script>

</body>
</html>