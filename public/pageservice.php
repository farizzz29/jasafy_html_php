<?php
session_start();
if (!isset($_SESSION['id_user'])) {
    header('Location: daftarMasuk.php');
    exit;
}
$isMitra = isset($_SESSION['role']) && $_SESSION['role'] === 'mitra';
$userName = $_SESSION['nama'] ?? '';
include '../koneksi.php';

// Create user_favorites table if it doesn't exist
$create_table = "CREATE TABLE IF NOT EXISTS user_favorites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    layanan_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id_user),
    FOREIGN KEY (layanan_id) REFERENCES layanan(id_layanan),
    UNIQUE KEY unique_favorite (user_id, layanan_id)
)";
mysqli_query($conn, $create_table);

$query = mysqli_query($conn, "
SELECT * FROM layanan
");

$data = [];

while($row = mysqli_fetch_assoc($query)){
    $data[] = $row;
}

// Get service average ratings from reviews
$ratingQuery = mysqli_query($conn, "
SELECT b.id_layanan, AVG(r.rating) AS avg_rating, COUNT(r.id_review) AS review_count
FROM review r
JOIN booking b ON r.id_booking = b.id_booking
WHERE b.id_layanan IS NOT NULL
GROUP BY b.id_layanan
");
$ratingMap = [];
while ($row = mysqli_fetch_assoc($ratingQuery)) {
    $ratingMap[$row['id_layanan']] = [
        'avg_rating' => round((float)$row['avg_rating'], 1),
        'review_count' => (int)$row['review_count']
    ];
}

// Get user favorites
$user_id = $_SESSION['id_user'];
$fav_query = mysqli_query($conn, "SELECT layanan_id FROM user_favorites WHERE user_id = $user_id");
$favorites = [];
while($row = mysqli_fetch_assoc($fav_query)){
    $favorites[] = $row['layanan_id'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Services - Jasafy</title>

<link rel="stylesheet" href="<?= dirname($_SERVER['SCRIPT_NAME']) ?>/css/style.css">
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500;600&display=swap" rel="stylesheet">

<style>
body { font-family: 'Be Vietnam Pro', sans-serif; }
</style>
</head>

<body class="bg-slate-100">

<!-- NAVBAR -->
<header class="fixed w-full bg-white/90 backdrop-blur z-50 shadow-sm">
  <div class="max-w-6xl mx-auto flex justify-between items-center py-4 px-6">
    <a href="index.php">
      <h1 class="text-xl font-medium text-blue-400 hover:text-blue-500 transition">
        Jasafy
      </h1>
    </a>

    <nav class="hidden md:flex gap-6 text-sm text-slate-600">
      <a href="#">Home</a>
      <a href="#">Layanan</a>
      <a href="#">Mitra</a>
      <a href="#">News</a>
      <a href="#">FAQ</a>
    </nav>

    <div class="flex gap-4 items-center text-sm">

    <!-- CART ICON -->
    <div class="relative cursor-pointer" onclick="goToCart()">
    🛒
    <span id="cartCount"
    class="absolute -top-2 -right-2 bg-red-500 text-white text-[10px] px-1 rounded-full">
    0
    </span>
    </div>

      <a href="pageservice.php" class="bg-blue-400 text-white px-3 py-1.5 rounded-md">Order Now</a>
      <?php if ($isMitra): ?>
        <a href="dashboardmitra.php" class="bg-slate-100 text-slate-700 px-3 py-1.5 rounded-md hover:bg-slate-200">Toko Saya</a>
      <?php endif; ?>
      <a href="dashboardmitra.php" class="flex items-center gap-2 bg-white border border-slate-200 text-slate-600 px-3 py-1.5 rounded-full text-sm hover:bg-slate-50">
        <img src="https://i.pravatar.cc/40?u=<?= urlencode($_SESSION['id_user']) ?>" alt="Profile" class="w-8 h-8 rounded-full object-cover">
        <span class="hidden md:inline">Hai, <?= htmlspecialchars(explode(' ', $userName)[0] ?: 'User') ?></span>
      </a>
    </div>
  </div>
</header>

<div class="pt-24 pb-6 text-center">
  <h2 class="text-2xl font-medium text-slate-700">Services</h2>
</div>

<div class="max-w-7xl mx-auto grid grid-cols-12 gap-6 px-6 pb-24">

<!-- SIDEBAR -->
<div class="col-span-3 bg-white p-5 rounded-xl shadow-sm">

<div class="flex justify-between items-center mb-4">
<h3 class="font-medium flex items-center gap-2 text-sm">

<svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2">
<path d="M3 4h18l-7 8v6l-4 2v-8L3 4z"/>
</svg>

Filters
</h3>

<button onclick="resetFilter()" class="text-xs text-blue-400">Reset</button>
</div>

<input id="searchInput" type="text" placeholder="What are you looking for?"
class="w-full border rounded-lg px-3 py-2 text-sm mb-4">

<button id="searchBtn" class="w-full mb-4 bg-blue-400 text-white py-2 rounded text-sm">
Search
</button>

<h4 class="text-sm mb-2">Categories</h4>
<select id="category" onchange="filterData()" class="w-full border p-2 rounded mb-4 text-sm">
<option value="">All Categories</option>
<option value="cleaning">Cleaning</option>
<option value="mobilitas">Mobilitas</option>
</select>

<h4 class="text-sm mb-2">Sub Category</h4>
<select id="subCategory" onchange="filterData()" class="w-full border p-2 rounded mb-4 text-sm">
<option value="">All</option>
<option value="bersih kamar">Bersih Kamar</option>
<option value="kamar mandi">Kamar Mandi</option>
<option value="cuci setrika">Cuci & Setrika</option>
<option value="pindah kos">Pindah Kos</option>
<option value="pindah rumah">Pindah Rumah</option>
<option value="angkut barang">Angkut Barang</option>
</select>

<h4 class="text-sm mb-2">Location</h4>
<input id="location" oninput="filterData()" type="text"
class="w-full border p-2 rounded mb-4 text-sm">

<h4 class="text-sm mb-2">Price Range</h4>
<input id="price" type="range" min="0" max="200000" value="200000" class="w-full">
<p id="priceText" class="text-xs text-gray-500 mt-1"></p>

<h4 class="text-sm mb-2 mt-4">Ratings</h4>
<div id="ratingFilter" class="space-y-2 text-sm"></div>

</div>

<!-- CONTENT -->
<div class="col-span-9">

<div class="flex justify-between items-center mb-6 text-sm">

<p>Found <span id="count" class="text-blue-400"></span> Services</p>

<div class="flex items-center gap-2 text-xs text-gray-500">
<span>Sort</span>
<select id="sort" onchange="filterData()" class="border px-2 py-1 rounded text-xs">
<option value="low">Price Low to High</option>
<option value="high">Price High to Low</option>
</select>

<span onclick="setGrid()" class="bg-blue-400 text-white px-2 rounded cursor-pointer">▦</span>
<span onclick="setList()" class="bg-gray-200 px-2 rounded cursor-pointer">≡</span>
</div>

</div>

<div id="grid" class="grid md:grid-cols-3 gap-6"></div>

<div class="flex justify-center mt-10 mb-16 gap-2 text-sm flex-wrap">
<button onclick="prevPage()">← Prev</button>
<div id="pages" class="flex gap-2"></div>
<button onclick="nextPage()">Next →</button>
</div>

</div>
</div>

<!-- CART PANEL -->
<div id="cartPanel"
class="fixed top-0 right-0 w-80 h-full bg-white shadow-lg p-4 transform translate-x-full transition z-50">

<div class="flex items-center justify-between border-b mb-3">
  <div class="flex gap-2">
    <button onclick="showTab('favorites')" id="tabFavorites" class="flex-1 py-2 text-sm font-medium text-blue-500 border-b-2 border-blue-500">Favorit</button>
    <button onclick="showTab('history')" id="tabHistory" class="flex-1 py-2 text-sm font-medium text-gray-500">Riwayat</button>
  </div>
  <button onclick="goToCart()" class="text-sm text-slate-500 hover:text-slate-800">Tutup</button>
</div>

<div id="favoritesTab" class="space-y-3 text-sm">
<h3 class="font-semibold mb-3">Favorit Kamu</h3>
<div id="cartItems" class="space-y-3 text-sm"></div>
</div>

<div id="historyTab" class="space-y-3 text-sm hidden">
<h3 class="font-semibold mb-3">Riwayat Booking</h3>
<div id="historyItems" class="space-y-3 text-sm"></div>
</div>

</div>

<script>

// ================= DATA DARI DB =================
const rawData = <?= json_encode($data); ?>;
const userFavorites = <?= json_encode($favorites); ?>;
const ratingMap = <?= json_encode($ratingMap); ?>;

const services = rawData.map(s => ({
    id: s.id_layanan,
    name: s.judul,
    category: s.jenis,
    sub: s.sub_layanan,
    price: parseInt(s.harga_dasar),
    old: parseInt(s.harga_dasar) + 20000,
    rating: ratingMap[s.id_layanan]?.avg_rating || 0,
    reviewCount: ratingMap[s.id_layanan]?.review_count || 0,
    location: "Surabaya",
    img: "/coba2/uploads/" + s.foto,
    isFavorite: userFavorites.includes(s.id_layanan)
}));

let currentPage = 1;
const perPage = 6;
let currentData = services;

// ================= RATING =================
function generateRatingFilter(){
let el = document.getElementById("ratingFilter");
el.innerHTML="";
for(let i=5;i>=1;i--){
let count = services.filter(s=>Math.floor(s.rating)==i).length;
el.innerHTML += `
<label class="flex justify-between items-center">
<span class="flex items-center gap-1">
<input type="radio" name="rating" value="${i}" onchange="filterData()">
<span class="text-yellow-400">${"★".repeat(i)}${"☆".repeat(5-i)}</span>
</span>
<span class="text-gray-400 text-xs">(${count})</span>
</label>`;
}
}

// ================= RENDER =================
function render(data){
currentData = data;
const grid = document.getElementById("grid");
grid.innerHTML="";
document.getElementById("count").innerText = data.length;

let start=(currentPage-1)*perPage;
let items=data.slice(start,start+perPage);

items.forEach(item=>{
grid.innerHTML+=`
<div class="bg-white rounded-xl shadow-sm overflow-hidden hover:shadow-lg">

<div class="relative">
<img src="${item.img}" class="h-44 w-full object-cover">

<span class="absolute top-2 left-2 bg-white text-xs px-2 py-1 rounded">
${item.category}
</span>

<span onclick="toggleFavorite(${item.id}, this)"
class="absolute top-2 right-2 bg-white w-8 h-8 flex items-center justify-center rounded-full cursor-pointer ${item.isFavorite ? 'text-red-500' : ''}">
♥
</span>

</div>

<div class="p-4">

<h3 class="text-sm font-medium text-slate-700">${item.name}</h3>

<div class="flex justify-between text-xs text-gray-500 mt-1">
<span>${item.location}</span>
<span>${item.reviewCount > 0 ? `<span class="text-yellow-400">★</span> ${item.rating} (${item.reviewCount})` : 'Belum review'}</span>
</div>

<div class="flex justify-between items-center mt-3">
<div class="text-sm">
<span class="font-semibold">Rp ${item.price}</span>
</div>

<button onclick="goBooking('${item.category}', '${item.id}')"
class="bg-gray-100 text-xs px-3 py-1 rounded hover:bg-blue-400 hover:text-white">
Book Now
</button>

</div>
</div>
</div>`;
});

renderPages(data.length);
}

// ================= PAGINATION =================
function renderPages(total){
const pages=Math.ceil(total/perPage);
const el=document.getElementById("pages");
el.innerHTML="";
for(let i=1;i<=pages;i++){
el.innerHTML+=`<button onclick="goPage(${i})" class="px-2 py-1 ${i==currentPage?'bg-blue-400 text-white':'bg-gray-200'} rounded">${i}</button>`;
}
}

function goPage(i){currentPage=i;render(currentData);}
function prevPage(){if(currentPage>1){currentPage--;render(currentData);}}
function nextPage(){if(currentPage<Math.ceil(currentData.length/perPage)){currentPage++;render(currentData);}}

// ================= FILTER =================
function filterData(){
let keyword = document.getElementById("searchInput").value.toLowerCase();
let category = document.getElementById("category").value;
let sub = document.getElementById("subCategory").value;
let loc = document.getElementById("location").value.toLowerCase();
let price = document.getElementById("price").value;
let sort = document.getElementById("sort").value;
let ratingEl = document.querySelector('input[name="rating"]:checked');
let rating = ratingEl ? ratingEl.value : 0;

let result = services.filter(s =>
s.name.toLowerCase().includes(keyword) &&
(category==""||s.category==category) &&
(sub==""||s.sub==sub) &&
s.location.toLowerCase().includes(loc) &&
s.price<=price &&
Math.floor(s.rating)>=rating
);

if(sort=="low") result.sort((a,b)=>a.price-b.price);
if(sort=="high") result.sort((a,b)=>b.price-a.price);

currentPage=1;
render(result);
}

function resetFilter(){
document.getElementById("searchInput").value="";
document.getElementById("category").value="";
document.getElementById("subCategory").value="";
document.getElementById("location").value="";
document.getElementById("price").value=200000;
document.querySelectorAll('input[name="rating"]').forEach(r=>r.checked=false);

currentData = services;
currentPage = 1;
render(services);
}

function setGrid(){ document.getElementById("grid").className="grid md:grid-cols-3 gap-6"; }
function setList(){ document.getElementById("grid").className="grid md:grid-cols-1 gap-6"; }

document.getElementById("searchBtn").addEventListener("click", filterData);

const priceInput = document.getElementById("price");
const priceText = document.getElementById("priceText");

priceText.innerText = "Max Rp " + priceInput.value;

priceInput.addEventListener("input", ()=>{
priceText.innerText = "Max Rp " + priceInput.value;
filterData();
});

function goBooking(category, id){
    if(category === "cleaning"){
        window.location.href = "bookcleaning.php?id=" + id;
    } else {
        window.location.href = "bookmobilitas.php?id=" + id;
    }
}

function toggleFavorite(layananId, el) {
    const isFavorite = el.classList.contains('text-red-500');
    const action = isFavorite ? 'remove' : 'add';

    fetch('../proses/prosesfavorite.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `layanan_id=${layananId}&action=${action}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            el.classList.toggle('text-red-500');
            // Update services array
            const service = services.find(s => s.id == layananId);
            if (service) service.isFavorite = !isFavorite;
            loadFavorites();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => console.error('Error:', error));
}

function goToCart() {
    const panel = document.getElementById('cartPanel');
    panel.classList.toggle('translate-x-full');
    if (!panel.classList.contains('translate-x-full')) {
        loadFavorites();
        loadHistory();
    }
}

function showTab(tab) {
    document.getElementById('favoritesTab').classList.toggle('hidden', tab !== 'favorites');
    document.getElementById('historyTab').classList.toggle('hidden', tab !== 'history');
    document.getElementById('tabFavorites').classList.toggle('text-blue-500', tab === 'favorites');
    document.getElementById('tabFavorites').classList.toggle('border-blue-500', tab === 'favorites');
    document.getElementById('tabHistory').classList.toggle('text-blue-500', tab === 'history');
    document.getElementById('tabHistory').classList.toggle('border-blue-500', tab === 'history');
    document.getElementById('tabFavorites').classList.toggle('text-gray-500', tab !== 'favorites');
    document.getElementById('tabHistory').classList.toggle('text-gray-500', tab !== 'history');
}

function loadFavorites() {
    const favServices = services.filter(s => s.isFavorite);
    const el = document.getElementById('cartItems');
    el.innerHTML = '';
    if (favServices.length === 0) {
        el.innerHTML = '<p class="text-gray-500">Belum ada favorit</p>';
    } else {
        favServices.forEach(item => {
            el.innerHTML += `
            <div class="flex justify-between items-center">
                <div>
                    <p class="font-medium">${item.name}</p>
                    <p class="text-xs text-gray-500">Rp ${item.price}</p>
                </div>
                <button onclick="goBooking('${item.category}', '${item.id}')" class="bg-blue-500 text-white px-2 py-1 rounded text-xs">Book</button>
            </div>`;
        });
    }
    document.getElementById('cartCount').innerText = favServices.length;
}

function loadHistory() {
    fetch('../proses/prosesgethistory.php')
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.text();
    })
    .then(text => {
        console.log('Raw history response:', text);
        try {
            const data = JSON.parse(text);
            console.log('Parsed history data:', data);
            
            const el = document.getElementById('historyItems');
            el.innerHTML = '';
            
            if (data.error) {
                el.innerHTML = `<p class="text-red-500">Error: ${data.error}</p>`;
                return;
            }
            
            if (!Array.isArray(data) || data.length === 0) {
                el.innerHTML = '<p class="text-gray-500">Belum ada booking</p>';
                return;
            }
            
            data.forEach(booking => {
                const status = booking.status || booking.tipe || 'Unknown';
                const bookedDate = booking.tanggal_booking || booking.tanggal || booking.created_at || 'Unknown date';
                const bookingId = booking.id_booking;
                
                el.innerHTML += `
                <div class="border rounded p-2">
                    <p class="font-medium">Booking #${bookingId}</p>
                    <p class="text-xs text-gray-500">${bookedDate} - ${status}</p>
                    ${status === 'Selesai' ? `<button onclick="goReview(${bookingId})" class="bg-green-500 text-white px-2 py-1 rounded text-xs mt-1">Review</button>` : ''}
                </div>`;
            });
        } catch (e) {
            console.error('JSON parse error:', e);
            document.getElementById('historyItems').innerHTML = `<p class="text-red-500">Parse error: ${e.message}</p>`;
        }
    })
    .catch(error => {
        console.error('Fetch error:', error);
        document.getElementById('historyItems').innerHTML = `<p class="text-red-500">Error: ${error.message}</p>`;
    });
}

function goReview(bookingId) {
    window.location.href = 'review.php?booking_id=' + bookingId;
}

generateRatingFilter();
render(services);
loadFavorites();

// Check URL parameter for tab
const urlParams = new URLSearchParams(window.location.search);
const tab = urlParams.get('tab');
if (tab === 'history') {
    goToCart();
    showTab('history');
}


</script>

</body>
</html>