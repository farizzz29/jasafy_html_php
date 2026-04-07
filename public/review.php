<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Review Produk</title>
<link rel="stylesheet" href="css/style.css">
</head>

<body class="bg-gray-100 font-sans">

<?php
session_start();
include '../koneksi.php';

if (!isset($_SESSION['id_user'])) {
    header('Location: daftarMasuk.php');
    exit;
}

$booking_id = $_GET['booking_id'] ?? null;
$layanan = null;

if ($booking_id) {
    $booking_id = intval($booking_id);
    $user_id = intval($_SESSION['id_user']);
    
    // Get booking details
    $query = mysqli_query($conn, "
    SELECT * FROM booking
    WHERE id_booking = $booking_id AND id_user = $user_id
    ");
    
    if (!$query) {
        echo "<p>Database error: " . mysqli_error($conn) . "</p>";
        exit;
    }
    
    if ($booking = mysqli_fetch_assoc($query)) {
        // Check if booking is completed
        if ($booking['status'] !== 'Selesai') {
            echo "<p>Booking belum selesai, tidak bisa review.</p>";
            exit;
        }
        
        // Get layanan info
        if (isset($booking['id_layanan'])) {
            $layanan_query = mysqli_query($conn, "SELECT judul, foto FROM layanan WHERE id_layanan = {$booking['id_layanan']}");
            if ($layanan_row = mysqli_fetch_assoc($layanan_query)) {
                $layanan = $layanan_row;
            }
        }
        
        // If still no layanan, use booking nama
        if (!$layanan) {
            $layanan = ['judul' => $booking['nama'] ?? 'Booking', 'foto' => 'cleaning.jpg'];
        }
    } else {
        echo "<p>Booking tidak ditemukan atau tidak milik Anda.</p>";
        exit;
    }
} else {
    header('Location: pageservice.php');
    exit;
}
?>

<div class="max-w-3xl mx-auto mt-10 bg-white p-6 rounded-xl shadow-lg space-y-6">

    <!-- HEADER -->
    <div class="flex items-center gap-4">
        <div class="w-32 h-32 rounded-lg border overflow-hidden flex items-center justify-center bg-gray-50">
            <img src="fotofoto/<?= $layanan['foto'] ?>"
            class="max-w-full max-h-full">

        </div>

        <h2 class="text-xl font-bold text-gray-800">
            <?= $layanan['judul'] ?>
        </h2>
    </div>

    <!-- DIVIDER -->
    <div class="border-t border-gray-200"></div>

    <!-- RATING -->
    <div>
        <p class="mb-2 text-gray-700">Berikan Rating</p>
        <div id="stars" class="flex gap-3 text-4xl cursor-pointer select-none">
            <span data-value="1">☆</span>
            <span data-value="2">☆</span>
            <span data-value="3">☆</span>
            <span data-value="4">☆</span>
            <span data-value="5">☆</span>
        </div>
    </div>

    <!-- UPLOAD -->
    <div>
        <p class="mb-2 text-gray-700">Upload Foto / Video</p>

        <div class="flex items-center gap-3">

            <!-- PREVIEW -->
            <div id="previewContainer" class="flex gap-2"></div>

            <!-- UPLOAD BOX -->
            <label class="w-24 h-24 flex flex-col items-center justify-center border-2 border-dashed rounded-lg cursor-pointer hover:bg-gray-50">
                📷
                <span class="text-xs">Upload</span>
                <input type="file" id="mediaInput" accept="image/*,video/*" multiple hidden>
            </label>

        </div>

        <p class="text-xs text-gray-500 mt-1">Maks 2 foto & 1 video</p>
    </div>

    <!-- KOMENTAR CEPAT -->
    <div>
        <p class="mb-2 text-gray-700">Komentar Cepat</p>
        <div class="flex flex-wrap gap-2">
            <button type="button" class="qc border border-blue-400 text-blue-500 px-3 py-1 rounded-full">Pelayanan cepat</button>
            <button type="button" class="qc border border-blue-400 text-blue-500 px-3 py-1 rounded-full">Hasil bersih</button>
            <button type="button" class="qc border border-blue-400 text-blue-500 px-3 py-1 rounded-full">Ramah</button>
            <button type="button" class="qc border border-blue-400 text-blue-500 px-3 py-1 rounded-full">Murah</button>
        </div>
    </div>

    <!-- DESKRIPSI -->
    <div class="relative">
        <textarea id="deskripsi" maxlength="200"
            class="w-full border border-gray-300 rounded-lg p-3 h-32 focus:ring-2 focus:ring-blue-400"
            placeholder="Ceritakan pengalaman kamu..."></textarea>

        <span id="charCount"
            class="absolute bottom-2 right-3 text-xs text-gray-400">0/200</span>
    </div>

    <!-- CHECKBOX -->
    <div class="flex items-center gap-2">
        <input type="checkbox" id="sembunyikan" class="accent-blue-500">

        <label for="sembunyikan" class="text-sm text-gray-600">
            Sembunyikan username pada ulasan
        </label>
    </div>
    <!-- BUTTON -->
    <button onclick="submitReview()"
        class="w-full bg-blue-500 text-white py-3 rounded-lg hover:bg-blue-600 transition">
        KIRIM
    </button>

</div>

<!-- POPUP -->
<div id="popup"
    class="fixed inset-0 bg-black/50 items-center justify-center hidden">

    <div class="bg-white p-8 rounded-2xl shadow-xl text-center">

        <h2 class="text-2xl font-bold text-blue-600 mb-2">🎉 Terima Kasih!</h2>
        <p class="text-gray-600 mb-4">Ulasan kamu berhasil dikirim.</p>

        <button onclick="closePopup()"
            class="bg-blue-500 text-white px-5 py-2 rounded-lg hover:bg-blue-600">
            Tutup
        </button>

    </div>
</div>

<script>
let rating = 0;

// ⭐ STAR
document.querySelectorAll("#stars span").forEach(star => {
    star.addEventListener("click", function() {
        rating = this.dataset.value;

        document.querySelectorAll("#stars span").forEach(s => {
            s.textContent = "☆";
            s.classList.remove("text-yellow-400");
        });

        for (let i = 0; i < rating; i++) {
            let starEl = document.querySelectorAll("#stars span")[i];
            starEl.textContent = "★";
            starEl.classList.add("text-yellow-400");
        }
    });
});

// 💬 QUICK COMMENT
document.querySelectorAll(".qc").forEach(btn => {
    btn.addEventListener("click", function() {
        this.classList.toggle("bg-blue-500");
        this.classList.toggle("text-white");
    });
});

// 🔢 CHAR COUNT
document.getElementById("deskripsi").addEventListener("input", function() {
    document.getElementById("charCount").textContent =
        this.value.length + "/200";
});

// 📸 + 🎥 MEDIA UPLOAD
document.getElementById("mediaInput").addEventListener("change", function() {
    const container = document.getElementById("previewContainer");
    const files = Array.from(this.files);

    let imgCount = container.querySelectorAll("img").length;
    let videoCount = container.querySelectorAll("video").length;

    files.forEach(file => {

        if (file.type.startsWith("image/")) {
            if (imgCount >= 2) {
                alert("Maksimal 2 foto!");
                return;
            }
            imgCount++;

            const reader = new FileReader();
            reader.onload = function(e) {
                createPreview("img", e.target.result);
            };
            reader.readAsDataURL(file);

        } else if (file.type.startsWith("video/")) {
            if (videoCount >= 1) {
                alert("Maksimal 1 video!");
                return;
            }
            videoCount++;

            createPreview("video", URL.createObjectURL(file));
        }
    });
});

function createPreview(type, src) {
    const container = document.getElementById("previewContainer");

    const wrapper = document.createElement("div");
    wrapper.className = "relative w-24 h-24";

    let media;
    if (type === "img") {
        media = document.createElement("img");
    } else {
        media = document.createElement("video");
        media.controls = true;
    }

    media.src = src;
    media.className = "w-full h-full object-cover rounded-lg border";

    const btn = document.createElement("button");
    btn.innerHTML = "✖";
    btn.className = "absolute top-1 right-1 bg-black/60 text-white text-xs rounded-full px-1";
    btn.onclick = () => wrapper.remove();

    wrapper.appendChild(media);
    wrapper.appendChild(btn);
    container.appendChild(wrapper);
}

// 🚀 SUBMIT
function submitReview() {
    if (rating == 0) {
        alert("Silakan pilih rating terlebih dahulu!");
        return;
    }

    // Ambil komentar cepat yang dipilih
    const selectedQC = [];
    document.querySelectorAll(".qc.bg-blue-500").forEach(btn => {
        selectedQC.push(btn.textContent.trim());
    });

    // Ambil data form
    const komentar = document.getElementById("deskripsi").value;
    const sembunyikan = document.getElementById("sembunyikan").checked;

    // Siapkan FormData
    const formData = new FormData();
    const urlParams = new URLSearchParams(window.location.search);
    const bookingId = urlParams.get('booking_id');
    formData.append('id_booking', bookingId);
    formData.append('rating', rating);
    formData.append('komentar', komentar);
    formData.append('komentar_cepat', JSON.stringify(selectedQC));
    formData.append('sembunyikan_username', sembunyikan ? '1' : '0');

    // Tambahkan media files
    const mediaInput = document.getElementById("mediaInput");
    if(mediaInput.files.length > 0){
        for(let i = 0; i < mediaInput.files.length; i++){
            formData.append('media[]', mediaInput.files[i]);
        }
    }

    // Kirim ke backend
    fetch("../proses/prosesreview.php", {
        method: "POST",
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.text();
    })
    .then(text => {
        console.log('Review response:', text);
        try {
            const data = JSON.parse(text);
            if(data.success){
                const popup = document.getElementById("popup");
                popup.classList.remove("hidden");
                popup.classList.add("flex");
                // Clear form after 2 seconds
                setTimeout(() => {
                    window.location.href = 'pageservice.php?tab=history';
                }, 2000);
            } else {
                alert('Error: ' + data.message);
            }
        } catch (e) {
            console.error('JSON parse error:', e);
            alert("Error parsing response: " + e.message);
        }
    })
    .catch(error => {
        console.error('Fetch error:', error);
        alert("Terjadi kesalahan saat mengirim review: " + error.message);
    });
}

function closePopup() {
    const popup = document.getElementById("popup");
    popup.classList.remove("flex");
    popup.classList.add("hidden");
}
</script>

</body>
</html>