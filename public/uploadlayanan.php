<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Upload Jasa</title>

<link rel="stylesheet" href="css/style.css">
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500;600&display=swap" rel="stylesheet">

<style>
body { font-family: 'Be Vietnam Pro', sans-serif; }
</style>

</head>

<body class="bg-gray-100">

<!-- LOGO -->
<div class="text-center py-6">
    <a href="index.php" class="text-3xl font-bold text-blue-600">Jasafy.</a>
</div>

<div class="max-w-3xl mx-auto mt-10 bg-white rounded-2xl shadow-md p-6">

    <!-- HEADER -->
    <div class="mb-6 text-center">
        <h1 class="text-2xl font-semibold text-gray-800">
            Upload Layanan Jasa
        </h1>
        <p class="text-sm text-gray-500">
            Tambahkan layanan yang kamu tawarkan
        </p>
    </div>

    <form id="layananForm" class="space-y-6" enctype="multipart/form-data">

        <!-- JUDUL -->
        <div>
            <label class="text-sm font-medium">Judul Layanan</label>
            <input name= "judul" type="text" class="w-full p-2 border rounded-lg text-sm" required>
        </div>

        <!-- JENIS -->
        <div>
            <label class="text-sm font-medium">Jenis Layanan</label>
            <select name= "jenis" id="jenis" onchange="handleJenis()"
                class="w-full p-2 border rounded-lg text-sm" required>
                <option value="">-- Pilih Layanan --</option>
                <option value="cleaning">Cleaning Service</option>
                <option value="mobilitas">Mobilitas</option>
            </select>
        </div>

        <!-- JUMLAH STAFF (CLEANING) -->
        <div id="staffBox" class="hidden">
            <label class="text-sm font-medium">Jumlah Staff</label>
            <input name="jumlah_staff" type="number" min="1"
                class="w-full p-2 border rounded-lg text-sm"
                placeholder="Contoh: 2 orang">
        </div>

        <!-- KENDARAAN (MOBILITAS) -->
        <div id="kendaraanBox" class="hidden space-y-2">

            <label class="text-sm font-medium">Kendaraan & Harga</label>

            <div class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="kendaraan[]" value="motor" onchange="toggleHarga(this)">
                <span class="w-16">Motor</span>
                <input type="number" name="harga_kendaraan[motor]"  placeholder="Harga"
                    class="p-2 border rounded-lg text-sm hidden">
            </div>

            <div class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="kendaraan[]" value="mobil" onchange="toggleHarga(this)">
                <span class="w-16">Mobil</span>
                <input type="number" name="harga_kendaraan[mobil]" placeholder="Harga"
                    class="p-2 border rounded-lg text-sm hidden">
            </div>

            <div class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="kendaraan[]" value="pickup" onchange="toggleHarga(this)">
                <span class="w-16">Pickup</span>
                <input type="number" name="harga_kendaraan[pickup]" placeholder="Harga"
                    class="p-2 border rounded-lg text-sm hidden">
            </div>

        </div>

        <!-- HARGA -->
        <div>
            <label class="text-sm font-medium">Harga Dasar</label>
            <input name= "harga_dasar" type="number"
                class="w-full p-2 border rounded-lg text-sm" required>
        </div>

        <!-- SUB LAYANAN -->
        <div>
            <div class="flex justify-between items-center mb-2">
                <label class="text-sm font-medium">Sub Layanan</label>
                <button type="button" onclick="tambahSub()"
                    class="text-xs bg-blue-400 text-white px-3 py-1 rounded-md">
                    + Tambah
                </button>
            </div>

            <div id="subContainer" class="space-y-2"></div>
        </div>

        <!-- LOKASI -->
        <div>
            <div class="flex justify-between items-center mb-2">
                <label class="text-sm font-medium">Lokasi</label>
                <button type="button" onclick="tambahLokasi()"
                    class="text-xs bg-green-500 text-white px-3 py-1 rounded-md">
                    + Tambah
                </button>
            </div>

            <div id="lokasiContainer" class="space-y-2">
                <input type="text" name="lokasi[]"
                    class="w-full p-2 border rounded-lg text-sm"
                    placeholder="Contoh: Surabaya">
            </div>
        </div>

        <!-- FOTO -->
        <div>
            <label class="text-sm font-medium">Upload Foto</label>
            <input type="file" name="foto" accept="image/*" class="w-full text-sm">
        </div>

        <!-- DESKRIPSI -->
        <div>
            <label class="text-sm font-medium">Deskripsi</label>
            <textarea name= "deskripsi" rows="3"
                class="w-full p-2 border rounded-lg text-sm" required></textarea>
        </div>

        <!-- BUTTON -->
        <button
            class="w-full bg-blue-400 text-white py-2 rounded-lg text-sm">
            Simpan Layanan
        </button>

</form>

</div>

<script>

// HANDLE JENIS
function handleJenis() {
    const jenis = document.getElementById("jenis").value;

    document.getElementById("staffBox").classList.add("hidden");
    document.getElementById("kendaraanBox").classList.add("hidden");

    if (jenis === "cleaning") {
        document.getElementById("staffBox").classList.remove("hidden");
    }

    if (jenis === "mobilitas") {
        document.getElementById("kendaraanBox").classList.remove("hidden");
    }

    document.getElementById("subContainer").innerHTML = "";
}

// TOGGLE INPUT HARGA KENDARAAN
function toggleHarga(cb){
    const input = cb.parentElement.querySelector("input[type=number]");
    if(cb.checked){
        input.classList.remove("hidden");
    }else{
        input.classList.add("hidden");
        input.value="";
    }
}

// TAMBAH SUB
function tambahSub(){

    const jenis = document.getElementById("jenis").value;

    if (!jenis) {
        alert("Pilih jenis dulu!");
        return;
    }

    let options = "";

    if (jenis === "cleaning") {
        options = `
            <option value="Bersih Kamar">Bersih Kamar</option>
            <option value="Kamar Mandi">Kamar Mandi</option>
            <option value="Deep Cleaning">Deep Cleaning</option>
            <option value="Cuci Setrika">Cuci & Setrika</option>
            <option value="other">Other</option>
        `;
    } else {
        options = `
            <option value="Pindah Kos">Pindah Kos</option>
            <option value="Pindah Rumah">Pindah Rumah</option>
            <option value="Angkut Barang">Angkut Barang</option>
            <option value="other">Other</option>
        `;
    }

    const div = document.createElement("div");
    div.className = "flex gap-2 items-center text-sm";

        div.innerHTML = `
            <select name="nama_sub[]" onchange="handleOther(this)" class="flex-1 p-2 border rounded-lg">
                ${options}
            </select>

            <input name="custom_sub[]" type="text" placeholder="Custom"
                class="p-2 border rounded-lg hidden w-32">

            <input name="harga_sub[]" type="number" placeholder="Harga"
                class="w-24 p-2 border rounded-lg">

            <select name="satuan[]" class="w-20 p-2 border rounded-lg">
                <option>/ Jam</option>
                <option>/ Kg</option>
                <option>/ Unit</option>
            </select>
        `;
    document.getElementById("subContainer").appendChild(div);
}

// HANDLE OTHER
function handleOther(select){
    const input = select.parentElement.querySelector("input[type=text]");
    if(select.value === "other"){
        input.classList.remove("hidden");
    } else {
        input.classList.add("hidden");
    }
}

// TAMBAH LOKASI
function tambahLokasi(){
    const input = document.createElement("input");
    input.name = "lokasi[]";
    input.className = "w-full p-2 border rounded-lg text-sm";
    input.placeholder = "Tambahkan lokasi...";
    document.getElementById("lokasiContainer").appendChild(input);
}


document.getElementById("layananForm").addEventListener("submit", function(e){
e.preventDefault();

// ambil data
const jenis = document.getElementById("jenis").value;
const staff = document.querySelector('[name="jumlah_staff"]');

// 🔥 VALIDASI STAFF (cleaning)
if(jenis === "cleaning" && (!staff.value || staff.value <= 0)){
    alert("Isi jumlah staff");
    return;
}

// 🔥 VALIDASI KENDARAAN (mobilitas)
if(jenis === "mobilitas"){
    let kendaraanChecked = document.querySelectorAll('input[name="kendaraan[]"]:checked');

    for(let k of kendaraanChecked){
        let jenisK = k.value;
        let harga = document.querySelector(`[name="harga_kendaraan[${jenisK}]"]`).value;

        if(!harga || harga <= 0){
            alert("Isi harga untuk kendaraan " + jenisK);
            return;
        }
    }
}

// 🔥 VALIDASI LOKASI
let lokasi = document.querySelectorAll('input[name="lokasi[]"]');
let validLokasi = false;

lokasi.forEach(l => {
    if(l.value.trim() !== "") validLokasi = true;
});

if(!validLokasi){
    alert("Isi minimal 1 lokasi");
    return;
}

// 🔥 VALIDASI FOTO (opsional tapi bagus)
const foto = document.querySelector('[name="foto"]');
if(foto.files.length === 0){
    alert("Upload foto dulu");
    return;
}

// 🔥 KIRIM KE BACKEND
fetch("../proses/proseslayanan.php", {
    method: "POST",
    body: new FormData(this)
})
.then(res => res.text())
.then(data => {
    console.log(data);

    if(data === "success"){
        alert("Layanan berhasil ditambahkan");
        window.location.href = "dashboardmitra.php";
    } else {
        alert("Gagal menyimpan");
    }
});
});
</script>

</body>
</html>