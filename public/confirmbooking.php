<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Konfirmasi Booking</title>

<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500&display=swap" rel="stylesheet">

<style>
body {
    font-family: 'Be Vietnam Pro', sans-serif;
    background: #f1f5f9;
}

/* CONTAINER */
.container {
    max-width: 720px;
    margin: 40px auto;
    background: white;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 8px 25px rgba(0,0,0,0.04);
}

/* HEADER */
.header {
    background: linear-gradient(90deg, #3b82f6, #60a5fa);
    color: white;
    padding: 20px;
}

.header h1 {
    font-size: 16px;
    font-weight: 500;
}

.header p {
    font-size: 12px;
    opacity: 0.85;
    margin-top: 2px;
}

/* CONTENT */
.content {
    padding: 22px;
}

/* SECTION */
.section {
    margin-bottom: 20px;
}

.section-title {
    font-size: 11px;
    color: #94a3b8;
    margin-bottom: 8px;
    letter-spacing: .3px;
}

/* GRID */
.grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
}

/* ITEM */
.item {
    font-size: 13px;
    color: #334155;
}

.label {
    font-size: 11px;
    color: #94a3b8;
    margin-bottom: 2px;
}

/* FULL WIDTH */
.full {
    grid-column: span 2;
}

/* TOTAL */
.total-box {
    background: #f8fafc;
    padding: 12px 14px;
    border-radius: 10px;
    display: flex;
    justify-content: space-between;
}

.total-price {
    font-size: 15px;
    font-weight: 500;
    color: #2563eb;
}

/* PAYMENT */
.payment {
    border: 1px solid #e2e8f0;
    padding: 10px;
    border-radius: 8px;
    font-size: 13px;
}

/* BUTTON */
.btn {
    width: 100%;
    margin-top: 16px;
    padding: 10px;
    border-radius: 8px;
    background: #3b82f6;
    color: white;
    font-size: 13px;
    border: none;
    cursor: pointer;
}

.btn:hover {
    background: #2563eb;
}
.btn-back {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 14px;
    border-radius: 10px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #334155;
    cursor: pointer;
    margin-bottom: 16px;
}
.btn-back:hover {
    background: #f8fafc;
}
</style>
</head>

<body>

<div class="container">

<div class="header">
    <h1>Konfirmasi Booking</h1>
    <p>Cek kembali pesanan kamu</p>
</div>

<div class="content">
<button type="button" class="btn-back" onclick="history.back()">← Kembali</button>

<!-- CUSTOMER -->
<div class="section">
<div class="section-title">INFORMASI CUSTOMER</div>

<div class="grid">
    <div class="item">
        <div class="label">Nama</div>
        <div id="nama"></div>
    </div>

    <div class="item">
        <div class="label">Email</div>
        <div id="email"></div>
    </div>

    <div class="item">
        <div class="label">No HP</div>
        <div id="hp"></div>
    </div>
</div>
</div>

<!-- DETAIL -->
<div class="section">
<div class="section-title">DETAIL LAYANAN</div>

<div class="grid" id="detailBox"></div>
</div>

<!-- TOTAL -->
<div class="section">
<div class="total-box">
    <span>Total</span>
    <span class="total-price" id="total"></span>
</div>
</div>

<!-- PAYMENT -->
<div class="section">
<div class="section-title">METODE PEMBAYARAN</div>

<div class="payment">
<input type="radio" checked> Tunai (Bayar di tempat)
</div>
</div>

<button onclick="kirim()" class="btn">Konfirmasi Booking</button>

</div>
</div>

<script>

let data = JSON.parse(localStorage.getItem("bookingData")) || {};

// isi customer
document.getElementById("nama").innerText = data.nama || "-";
document.getElementById("email").innerText = data.email || "-";
document.getElementById("hp").innerText = data.hp || "-";

// function kirim
function kirim(){

let data = localStorage.getItem("bookingData");

fetch("../proses/prosesbooking.php", {
    method: "POST",
    headers: {
        "Content-Type": "application/x-www-form-urlencoded"
    },
    body: "data=" + encodeURIComponent(data)
})
.then(res => res.text())
.then(res => {
    console.log(res); // 🔥 LIAT RESPONSE ASLI
    const trimmed = res.trim();
    if (trimmed === 'success') {
        const providerPhone = (data.provider_hp || '').trim();
        const cleanedPhone = providerPhone.replace(/[^0-9]/g, '').replace(/^0/, '62');
        const waNumber = cleanedPhone ? (cleanedPhone.startsWith('62') ? cleanedPhone : '62' + cleanedPhone) : '6281234567890';
        const waText = encodeURIComponent('Halo, saya sudah melakukan booking jasa di Jasafy. Mohon konfirmasi pesanan saya.');
        window.open('https://wa.me/' + waNumber + '?text=' + waText, '_blank');
        alert('Booking berhasil! Kamu akan diarahkan ke WhatsApp penyedia jasa.');
        localStorage.removeItem("bookingData");
        window.location.href = "pageservice.php?tab=history";
    } else {
        alert('Gagal booking: ' + trimmed);
    }
})
.catch(err => {
    alert("Gagal booking");
    console.log(err);
});

}

// total
document.getElementById("total").innerText =
"Rp " + (data.total || 0).toLocaleString("id-ID");

// fallback detail
let detailText = "Tidak ada detail layanan";

if(data.addons && data.addons.length > 0){
    detailText = data.addons.map(a => 
        `${a.nama} (Rp ${parseInt(a.harga).toLocaleString("id-ID")})`
    ).join("<br>");
}

// render detail
let box = document.getElementById("detailBox");

if(data.type === "cleaning"){
    box.innerHTML = `
    <div class="item">
        <div class="label">Layanan</div>
        <div>Cleaning Service</div>
    </div>

    <div class="item">
        <div class="label">Staff</div>
        <div>${data.staff || 1}</div>
    </div>

    <div class="item full">
        <div class="label">Detail Layanan</div>
        <div>${detailText}</div>
    </div>

    <div class="item">
        <div class="label">Tanggal</div>
        <div>${data.tanggal || "-"}</div>
    </div>

    <div class="item">
        <div class="label">Jam</div>
        <div>${data.jam || "-"}</div>
    </div>

    <div class="item full">
        <div class="label">Lokasi</div>
        <div>${data.lokasi || (data.pickup_lokasi + " → " + data.tujuan_lokasi) || "-"}</div>
    </div>

    <div class="item full">
        <div class="label">Catatan</div>
        <div>${data.catatan || "-"}</div>
    </div>
    `;
    
}

if(data.type === "mobilitas"){
    box.innerHTML = `
    <div class="item">
        <div class="label">Layanan</div>
        <div>Mobilitas</div>
    </div>

    <div class="item">
        <div class="label">Kendaraan</div>
        <div>${data.kendaraan || "-"}</div>
    </div>

    <div class="item full">
        <div class="label">Detail Layanan</div>
        <div>${detailText}</div>
    </div>

    <div class="item">
        <div class="label">Tanggal</div>
        <div>${data.tanggal || "-"}</div>
    </div>

    <div class="item">
        <div class="label">Jam</div>
        <div>${data.jam || "-"}</div>
    </div>

    <div class="item full">
        <div class="label">Lokasi</div>
        <div>${data.lokasi || "-"}</div>
    </div>

    <div class="item full">
        <div class="label">Catatan</div>
        <div>${data.catatan || "-"}</div>
    </div>
    `;
}

</script>

</body>
</html>