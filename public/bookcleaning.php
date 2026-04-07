<?php
include '../koneksi.php';

$id = $_GET['id'] ?? 0;

// ambil sub layanan
$query = mysqli_query($conn, "
SELECT * FROM sub_layanan 
WHERE id_layanan = '$id'
");

$sub = [];

while($row = mysqli_fetch_assoc($query)){
    $sub[] = $row;
}

$providerData = mysqli_fetch_assoc(mysqli_query($conn, "SELECT m.no_hp AS mitra_hp, m.nama_usaha FROM mitra m JOIN layanan l ON m.id_mitra = l.id_mitra WHERE l.id_layanan = '$id' LIMIT 1"));
$providerHp = $providerData['mitra_hp'] ?? '';
$providerName = $providerData['nama_usaha'] ?? ''; 
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Booking Cleaning Service</title>
<link rel="stylesheet" href="css/style.css">
</head>

<body class="bg-slate-100 be vietnam pro">

<div class="max-w-4xl mx-auto mt-6 bg-white rounded-xl shadow-md overflow-hidden">

<div class="grid md:grid-cols-2">

<!-- GAMBAR -->
<div class="h-[500px]">
<img src="https://images.unsplash.com/photo-1581578731548-c64695cc6952"
class="w-full h-full object-cover">
</div>

<!-- FORM -->
<div class="p-6 space-y-4 overflow-y-auto max-h-[500px]">
<button type="button" onclick="history.back()" class="px-3 py-2 rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-100">
← Kembali
</button>

<!-- ================= HEADER ================= -->
<div>
<h1 class="text-2xl font-bold text-slate-700">
Cleaning Service
</h1>
<p class="text-sm text-slate-500">
Pilih layanan sesuai kebutuhan kamu
</p>
</div>
<!-- ================= CUSTOMER ================= -->
<div>
<h2 class="text-sm font-semibold text-slate-600 mb-2">Informasi Customer</h2>

<input type="text" placeholder="Nama"
class="w-full p-2 border rounded-lg text-sm mb-2">

<input type="email" placeholder="Email"
class="w-full p-2 border rounded-lg text-sm mb-2">

<input type="text" placeholder="No HP"
class="w-full p-2 border rounded-lg text-sm">
</div>


<!-- ================= ADD ON ================= -->
<div>
<h2 class="text-sm font-semibold text-slate-600 mb-2">Tambah Layanan</h2>

<div class="space-y-2">

<?php foreach($sub as $s): ?>

<div class="border rounded-lg p-3 cursor-pointer addon"
     data-harga="<?= $s['harga'] ?>"
     data-nama="<?= $s['nama_sub'] ?>">

    <div class="flex justify-between">
        <span><?= $s['nama_sub'] ?></span>
        <span class="btn">+</span>
    </div>

    <p class="harga hidden text-blue-500 text-sm mt-1">
        Rp <?= number_format($s['harga']) ?>
    </p>

</div>

<?php endforeach; ?>

</div>
</div>

<!-- ================= ALAMAT ================= -->
<div>
<textarea rows="2"
class="w-full p-2 border rounded-lg text-sm"
placeholder="Masukkan alamat lengkap"></textarea>
</div>

<!-- LOKASI (1 KOTAK) -->
<div class="relative">
    <label class="text-sm font-semibold text-slate-600">Lokasi</label>

    <!-- INPUT UTAMA -->
    <div onclick="toggleLokasi()"
        class="w-full p-2 border rounded-lg text-sm cursor-pointer bg-white flex justify-between items-center">
        <span id="lokasiText" class="text-slate-400">Pilih Kota & Provinsi</span>
        <span>⌄</span>
    </div>

    <!-- DROPDOWN DALAM FORM -->
    <div id="dropdownLokasi"
        class="hidden mt-2 border rounded-lg bg-white shadow p-3 space-y-2 text-sm">

        <!-- PROVINSI -->
        <select id="provinsi" onchange="updateKota()" class="w-full p-2 border rounded">
            <option value="">Pilih Provinsi</option>
            <option value="jatim">Jawa Timur</option>
            <option value="jakarta">DKI Jakarta</option>
        </select>

        <!-- KOTA -->
        <select id="kota" class="w-full p-2 border rounded">
            <option value="">Pilih Kota</option>
        </select>

        <!-- BUTTON PILIH -->
        <button onclick="setLokasi()"
            class="w-full bg-blue-500 text-white py-2 rounded hover:bg-blue-600">
            Pilih
        </button>

    </div>
</div>
<!-- ================= TANGGAL ================= -->
<input type="date" id="tanggal" class="w-full p-2 border rounded-lg text-sm">

<!-- JAM + DURASI -->
<div class="grid grid-cols-2 gap-2">
<input type="time" id="jam" class="p-2 border rounded-lg text-sm">
<input type="number" min="1" placeholder="Durasi"
class="p-2 border rounded-lg text-sm">
</div>

<!-- STAFF -->
<div class="flex justify-between items-center border rounded-lg p-2">
<span class="text-sm">Jumlah Staff</span>
<div class="flex gap-2 items-center">
<button onclick="kurang()" class="px-2 bg-gray-200 rounded">-</button>
<span id="staff">1</span>
<button onclick="tambah()" class="px-2 bg-blue-400 text-white rounded">+</button>
</div>
</div>

<!-- CATATAN -->
<textarea id="catatan" rows="3"
placeholder="Catatan tambahan (opsional)"
class="w-full p-2 border rounded-lg text-sm"></textarea>

<!-- TOTAL -->
<div class="flex justify-between bg-slate-50 p-3 rounded-lg">
<span class="text-sm text-slate-500">Total</span>
<span id="total" class="font-bold text-blue-500">Rp 0</span>
</div>

<!-- BUTTON -->
<button onclick="lanjut()"
class="w-full bg-blue-500 text-white py-2 rounded-lg hover:bg-blue-600 text-sm">
Selanjutnya →
</button>

</div>
</div>
</div>

<script>
let staff = 1;
let total = 0;

// STAFF
function tambah(){
staff++;
document.getElementById("staff").innerText = staff;
hitung();
}

function kurang(){
if(staff > 1){
staff--;
document.getElementById("staff").innerText = staff;
hitung();
}
}

// ADDON CLICK
document.querySelectorAll(".addon").forEach(item=>{
item.addEventListener("click",()=>{
let harga = parseInt(item.dataset.harga);
let hargaText = item.querySelector(".harga");
let btn = item.querySelector(".btn");

if(item.classList.contains("aktif")){
item.classList.remove("aktif");
hargaText.classList.add("hidden");
btn.innerText = "+";
total -= harga;
} else {
item.classList.add("aktif");
hargaText.classList.remove("hidden");
btn.innerText = "✓";
total += harga;
}

hitung();
});
});

function hitung(){
let final = total * staff;

document.getElementById("total").innerText =
"Rp " + final.toLocaleString("id-ID");
}

// DATA
const dataKota = {
    jatim: ["Surabaya", "Malang", "Sidoarjo"],
    jakarta: ["Jakarta Selatan", "Jakarta Barat"]
};

function toggleLokasi() {
    document.getElementById("dropdownLokasi").classList.toggle("hidden");
}

function updateKota() {
    let prov = document.getElementById("provinsi").value;
    let kotaSelect = document.getElementById("kota");

    kotaSelect.innerHTML = '<option value="">Pilih Kota</option>';

    if (dataKota[prov]) {
        dataKota[prov].forEach(k => {
            kotaSelect.innerHTML += `<option value="${k}">${k}</option>`;
        });
    }
}

function setLokasi() {
    let prov = document.getElementById("provinsi");
    let kota = document.getElementById("kota");

    if (!prov.value || !kota.value) {
        alert("Pilih dulu provinsi & kota");
        return;
    }

    let provText = prov.options[prov.selectedIndex].text;
    let kotaText = kota.value;

    document.getElementById("lokasiText").innerText =
        `${kotaText}, ${provText}`;

    document.getElementById("dropdownLokasi").classList.add("hidden");
}

// set minimal tanggal = hari ini
const today = new Date().toISOString().split("T")[0];
document.getElementById("tanggal").setAttribute("min", today);

function lanjut(){

let addons = [];

document.querySelectorAll(".addon.aktif").forEach(item=>{
    addons.push({
        nama: item.dataset.nama,
        harga: parseInt(item.dataset.harga)
    });
});

localStorage.setItem("bookingData", JSON.stringify({
    type: "cleaning",
    id_layanan: <?= $id ?>,
    provider_hp: "<?= htmlspecialchars($providerHp) ?>",
    provider_name: "<?= htmlspecialchars($providerName) ?>",
    nama: document.querySelector('input[placeholder="Nama"]').value,
    email: document.querySelector('input[placeholder="Email"]').value,
    hp: document.querySelector('input[placeholder="No HP"]').value,
    addons: addons,
    lokasi: document.getElementById("lokasiText").innerText,
    tanggal: document.getElementById("tanggal").value,
    jam: document.getElementById("jam").value,
    total: total * staff,
    staff: staff,
    catatan: document.getElementById("catatan").value
}));

window.location.href = "confirmbooking.php";
}
</script>

</body>
</html>