<?php
include '../koneksi.php';

$id = $_GET['id'] ?? 0;

// kendaraan (FIX NAMA TABEL)
$qKendaraan = mysqli_query($conn, "
SELECT * FROM layanan_kendaraan 
WHERE id_layanan = '$id'
");

$kendaraan = [];
while($k = mysqli_fetch_assoc($qKendaraan)){
    $kendaraan[] = $k;
}

// sub layanan
$qSub = mysqli_query($conn, "
SELECT * FROM sub_layanan 
WHERE id_layanan = '$id'
");

$sub = [];
while($s = mysqli_fetch_assoc($qSub)){
    $sub[] = $s;
}

$providerData = mysqli_fetch_assoc(mysqli_query($conn, "SELECT m.no_hp AS mitra_hp, m.nama_usaha FROM mitra m JOIN layanan l ON m.id_mitra = l.id_mitra WHERE l.id_layanan = '$id' LIMIT 1"));
$providerHp = $providerData['mitra_hp'] ?? '';
$providerName = $providerData['nama_usaha'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Booking Mobilitas</title>
<link rel="stylesheet" href="css/style.css">

<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500;600&display=swap" rel="stylesheet">

<style>
body { font-family: 'Be Vietnam Pro', sans-serif; }
</style>
</head>

<body class="bg-slate-100">

<div class="max-w-4xl mx-auto mt-6 bg-white rounded-xl shadow-md overflow-hidden">

<div class="grid md:grid-cols-2">

<!-- GAMBAR -->
<div class="h-[500px]">
<img src="https://images.unsplash.com/photo-1593113630400-ea4288922497"
class="w-full h-full object-cover">
</div>

<!-- FORM -->
<div class="p-6 space-y-4 overflow-y-auto max-h-[500px]">
<button type="button" onclick="history.back()" class="px-3 py-2 rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-100">
← Kembali
</button>

<div>
<h1 class="text-2xl font-semibold text-slate-700">Mobilitas</h1>
<p class="text-sm text-slate-500">Pindahan & angkut barang lebih mudah</p>
</div>

<!-- CUSTOMER -->
<div>
<h2 class="text-sm font-medium text-slate-600 mb-2">Informasi Customer</h2>

<input type="text" placeholder="Nama" class="w-full p-2 border rounded-lg text-sm mb-2">
<input type="email" placeholder="Email" class="w-full p-2 border rounded-lg text-sm mb-2">
<input type="text" placeholder="No HP" class="w-full p-2 border rounded-lg text-sm">
</div>

<!-- KENDARAAN -->
<div>
<h2 class="text-sm font-medium text-slate-600 mb-2">Pilih Kendaraan</h2>

<p id="descKendaraan" class="text-xs text-blue-400 mt-1 hidden"></p>

<div class="flex gap-3 overflow-x-auto pb-2">

<div class="flex gap-3 overflow-x-auto pb-2">

<?php foreach($kendaraan as $k): ?>
    <?php
        $icon = "https://img.icons8.com/fluency/96/truck.png";

        if(strtolower($k['jenis_kendaraan']) == "motor"){
            $icon = "https://img.icons8.com/fluency/96/motorcycle.png";
        } elseif(strtolower($k['jenis_kendaraan']) == "mobil"){
            $icon = "https://img.icons8.com/fluency/96/car.png";
        } elseif(strtolower($k['jenis_kendaraan']) == "pickup"){
            $icon = "https://img.icons8.com/fluency/96/pickup.png";
        }
        ?>

<div class="kendaraan min-w-[120px] border rounded-lg p-2 cursor-pointer text-center"
data-harga="<?= $k['harga'] ?>"
data-desc="<?= $k['jenis_kendaraan'] ?>">

<img src="<?= $icon ?>" class="mx-auto w-12">

<p class="text-xs mt-1"><?= $k['jenis_kendaraan'] ?></p>

</div>

<?php endforeach; ?>

</div>

</div>
</div>

<!-- JUMLAH BARANG -->
<div>
<label class="text-sm font-medium text-slate-600">Jumlah Barang</label>
<input type="number" id="barang" value="0" min="0"
class="w-full p-2 border rounded-lg text-sm">

<p class="text-xs text-gray-400 mt-1">
1 = sedikit | 5 = banyak (lemari, kasur, dll)
</p>
</div>

<!-- ADD ON -->
<div>
<h2 class="text-sm font-medium text-slate-600 mb-2">Tambahan Layanan</h2>

<div class="space-y-2 text-sm">

<?php foreach($sub as $s): ?>


<label class="flex justify-between">
<span>
<input type="checkbox" class="addon" value="<?= $s['harga'] ?>">
<?= $s['nama_sub'] ?>
</span>
<span>+<?= number_format($s['harga']) ?></span>
</label>

<?php endforeach; ?>

</div>
</div>

<!-- PICKUP -->
<div>
<label class="text-sm font-medium">Lokasi Jemput</label>
<input id="pickup" class="w-full p-2 border rounded-lg text-sm">
<ul id="listPickup" class="border mt-1 rounded bg-white hidden max-h-32 overflow-y-auto"></ul>

<input id="pickupDetail" placeholder="Detail alamat (gang, no rumah, dll)"
class="w-full mt-2 p-2 border rounded-lg text-sm">
</div>

<!-- TUJUAN -->
<div>
<label class="text-sm font-medium">Lokasi Tujuan</label>
<input id="tujuan" class="w-full p-2 border rounded-lg text-sm">
<ul id="listTujuan" class="border mt-1 rounded bg-white hidden max-h-32 overflow-y-auto"></ul>

<input id="tujuanDetail" placeholder="Detail alamat tujuan"
class="w-full mt-2 p-2 border rounded-lg text-sm">
</div>

<!-- TANGGAL -->
<input type="date" id="tanggal" class="w-full p-2 border rounded-lg text-sm">

<!-- JAM -->
<input type="time" id="jam" class="w-full p-2 border rounded-lg text-sm">

<!-- CATATAN -->
<textarea id="catatan" rows="3"
placeholder="Catatan tambahan (opsional)"
class="w-full p-2 border rounded-lg text-sm"></textarea>

<!-- TOTAL -->
<div class="bg-slate-50 p-3 rounded-lg text-sm">
<p>Jarak: <span id="jarak">0 km</span></p>
<p class="text-blue-400 font-semibold">Total: <span id="total">Rp 0</span></p>
</div>

<button onclick="lanjut()" class="w-full bg-blue-400 text-white py-2 rounded-lg">
Selanjutnya →
</button>


</div>
</div>
</div>

<script>

let hargaKendaraan = 0;
let jarak = 0;
let coordPickup = null;
let coordTujuan = null;

// ===================
// SET MIN DATE (REALTIME)
// ===================
const today = new Date().toISOString().split("T")[0];
document.getElementById("tanggal").setAttribute("min", today);

// ===================
// KENDARAAN + DESKRIPSI
// ===================
document.querySelectorAll(".kendaraan").forEach(item=>{
item.onclick=()=>{
document.querySelectorAll(".kendaraan").forEach(k=>k.classList.remove("border-blue-400"));
item.classList.add("border-blue-400");

hargaKendaraan = parseInt(item.dataset.harga);

// tampil desc
let desc = item.dataset.desc;
let box = document.getElementById("descKendaraan");
box.innerText = desc;
box.classList.remove("hidden");

hitung();
};
});

// ===================
// JARAK (HAVERSINE)
// ===================
function hitungJarak(){
if(coordPickup && coordTujuan){

let R=6371;
let dLat=(coordTujuan.lat-coordPickup.lat)*Math.PI/180;
let dLon=(coordTujuan.lon-coordPickup.lon)*Math.PI/180;

let a=Math.sin(dLat/2)**2+
Math.cos(coordPickup.lat*Math.PI/180)*
Math.cos(coordTujuan.lat*Math.PI/180)*
Math.sin(dLon/2)**2;

let c=2*Math.atan2(Math.sqrt(a),Math.sqrt(1-a));
jarak=(R*c).toFixed(1);

document.getElementById("jarak").innerText=jarak+" km";

hitung();
}
}

// ===================
// TOTAL
// ===================
function hitung(){
let barang=document.getElementById("barang").value || 1;

let addonTotal=0;
document.querySelectorAll(".addon:checked").forEach(a=>{
addonTotal+=parseInt(a.value);
});

let total=hargaKendaraan+(jarak*2000)+(barang*5000)+addonTotal;

document.getElementById("total").innerText=
"Rp "+Math.floor(total).toLocaleString("id-ID");
}

// trigger addon & barang
document.querySelectorAll(".addon").forEach(a=>a.addEventListener("change",hitung));
document.getElementById("barang").addEventListener("input",hitung);

// ===================
// SEARCH LOKASI (FIX STABIL)
// ===================
function setupSearch(inputId,listId,type){

let input=document.getElementById(inputId);
let list=document.getElementById(listId);
let timeout;

input.addEventListener("input",()=>{

clearTimeout(timeout);

timeout=setTimeout(async ()=>{

let q=input.value.trim();

if(q.length<3){
list.classList.add("hidden");
return;
}

try{
let res=await fetch(
"https://nominatim.openstreetmap.org/search?format=json&countrycodes=id&q="+encodeURIComponent(q)
);
let data=await res.json();

list.innerHTML="";
list.classList.remove("hidden");

data.slice(0,5).forEach(place=>{

let li=document.createElement("li");
li.className="p-2 hover:bg-blue-100 cursor-pointer";
li.innerText=place.display_name.split(",").slice(0,3).join(",");

li.onclick=()=>{
input.value=li.innerText;
list.classList.add("hidden");

let coord={lat:+place.lat,lon:+place.lon};

if(type=="pickup") coordPickup=coord;
if(type=="tujuan") coordTujuan=coord;

hitungJarak();
};

list.appendChild(li);
});

}catch(e){
console.log("error lokasi:", e);
}

},400);

});
}

setupSearch("pickup","listPickup","pickup");
setupSearch("tujuan","listTujuan","tujuan");

function lanjut(){

let kendaraan = document.querySelector(".kendaraan.border-blue-400");

// ambil addon
let addons = [];
document.querySelectorAll(".addon:checked").forEach(a=>{
    addons.push({
        nama: a.parentElement.innerText.trim(),
        harga: parseInt(a.value)
    });
});

// ambil total angka
let total = parseInt(
    document.getElementById("total").innerText.replace(/\D/g,'')
) || 0;

localStorage.setItem("bookingData", JSON.stringify({
    type: "mobilitas",
    id_layanan: <?= $id ?>,
    provider_hp: "<?= htmlspecialchars($providerHp) ?>",
    provider_name: "<?= htmlspecialchars($providerName) ?>",
    nama: document.querySelector('input[placeholder="Nama"]').value,
    email: document.querySelector('input[placeholder="Email"]').value,
    hp: document.querySelector('input[placeholder="No HP"]').value,

    kendaraan: kendaraan ? kendaraan.innerText.trim() : "-",
    addons: addons,
    lokasi: document.getElementById("pickup").value + " → " + document.getElementById("tujuan").value,
    pickup_lokasi: document.getElementById("pickup").value,
    pickup_detail: document.getElementById("pickupDetail").value,

    tujuan_lokasi: document.getElementById("tujuan").value,
    tujuan_detail: document.getElementById("tujuanDetail").value,

    catatan: document.getElementById("catatan").value,

    tanggal: document.getElementById("tanggal").value,
    jam: document.getElementById("jam")?.value || "",
    total: total
}));

window.location.href = "confirmbooking.php";
}
</script>

</body>
</html>