<?php
ob_start();
session_start();
include '../koneksi.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Cek apakah user sudah login dan punya role mitra atau customer_mitra
$isMitra = isset($_SESSION['role']) &&
           ($_SESSION['role'] === 'mitra' || $_SESSION['role'] === 'customer_mitra');

if (!isset($_SESSION['id_user']) || !$isMitra) {
    header("Location: daftarMasuk.php");
    exit;
}

$id_user = $_SESSION['id_user'];

// Ambil data mitra dan user yang login
$queryMitra = mysqli_query($conn, "SELECT m.*, u.nama AS nama_user, u.email AS email_user FROM mitra m JOIN users u ON u.id_user = m.id_user WHERE m.id_user = '$id_user'");
$mitra = mysqli_fetch_assoc($queryMitra);
$id_mitra = $mitra['id_mitra'] ?? null;

if (!$id_mitra) {
    die("Data mitra tidak ditemukan. Silakan lengkapi profil Anda.");
}

$nama_usaha = $mitra['nama_usaha'] ?? 'Mitra Jasafy';
$no_hp = $mitra['no_hp'] ?? '-';
$deskripsi_mitra = $mitra['deskripsi'] ?? 'Lengkapi profil mitra untuk membuat profil toko lebih menarik.';
$status_mitra = $mitra['status'] ?? 'pending';
$profile_name = $mitra['nama_usaha'] ?: ($mitra['nama_user'] ?? 'Mitra Jasafy');
$profile_subtitle = $mitra['nama_user'] ? 'Mitra terdaftar atas nama ' . $mitra['nama_user'] : 'Mitra Jasafy';
$profile_badge = $status_mitra === 'diterima' ? 'Verified Partner' : 'Mitra Pending';

// ===== QUERY BOOKING =====
$statusColumnExists = mysqli_num_rows(mysqli_query($conn, "SHOW COLUMNS FROM booking LIKE 'status'")) > 0;
if (!$statusColumnExists) {
    mysqli_query($conn, "ALTER TABLE booking ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'Menunggu'");
    $statusColumnExists = mysqli_num_rows(mysqli_query($conn, "SHOW COLUMNS FROM booking LIKE 'status'")) > 0;
}

$createdAtColumnExists = mysqli_num_rows(mysqli_query($conn, "SHOW COLUMNS FROM booking LIKE 'created_at'")) > 0;
if (!$createdAtColumnExists) {
    mysqli_query($conn, "ALTER TABLE booking ADD COLUMN created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP");
    $createdAtColumnExists = mysqli_num_rows(mysqli_query($conn, "SHOW COLUMNS FROM booking LIKE 'created_at'")) > 0;
}

$cleaningStaffColumnExists = mysqli_num_rows(mysqli_query($conn, "SHOW COLUMNS FROM booking_cleaning LIKE 'jumlah_staff'")) > 0;
if (!$cleaningStaffColumnExists) {
    mysqli_query($conn, "ALTER TABLE booking_cleaning ADD COLUMN jumlah_staff INT NOT NULL DEFAULT 0");
    $cleaningStaffColumnExists = mysqli_num_rows(mysqli_query($conn, "SHOW COLUMNS FROM booking_cleaning LIKE 'jumlah_staff'")) > 0;
}

$statusSelect = $statusColumnExists ? 'b.status' : "'Menunggu'";
$createdAtSelect = $createdAtColumnExists ? 'b.created_at' : "'0000-00-00 00:00:00'";

$queryBooking = "
SELECT
    b.id_booking,
    $statusSelect AS status,
    $createdAtSelect AS order_at,
    b.nama,
    b.tipe,
    b.tanggal,
    b.jam,
    b.total,
    COALESCE(
        (SELECT l2.judul FROM layanan l2
         JOIN booking_detail bd2 ON bd2.nama_layanan = l2.judul
         WHERE bd2.id_booking = b.id_booking
         LIMIT 1),
        (SELECT bd3.nama_layanan FROM booking_detail bd3 WHERE bd3.id_booking = b.id_booking AND bd3.harga > 0 ORDER BY bd3.harga DESC, bd3.id_detail ASC LIMIT 1),
        (SELECT bd4.nama_layanan FROM booking_detail bd4 WHERE bd4.id_booking = b.id_booking LIMIT 1)
    ) AS nama_layanan,
    (SELECT GROUP_CONCAT(DISTINCT bd_extra.nama_layanan SEPARATOR ', ') 
     FROM booking_detail bd_extra 
     WHERE bd_extra.id_booking = b.id_booking 
       AND bd_extra.harga > 0
       AND bd_extra.nama_layanan NOT IN (
           SELECT l3.judul FROM layanan l3 
           JOIN booking_detail bd5 ON bd5.nama_layanan = l3.judul 
           WHERE l3.id_mitra = '$id_mitra' AND l3.status = 'aktif' AND bd5.id_booking = b.id_booking
       )
    ) AS extras,
    (COALESCE(
        (SELECT bc2.catatan FROM booking_cleaning bc2 WHERE bc2.id_booking = b.id_booking LIMIT 1),
        (SELECT bm2.catatan FROM booking_mobilitas bm2 WHERE bm2.id_booking = b.id_booking LIMIT 1)
    )) AS catatan,
    (SELECT bc3.lokasi FROM booking_cleaning bc3 WHERE bc3.id_booking = b.id_booking LIMIT 1) AS lokasi,
    (SELECT bc4.jumlah_staff FROM booking_cleaning bc4 WHERE bc4.id_booking = b.id_booking LIMIT 1) AS jumlah_staff,
    (SELECT bm2.pickup FROM booking_mobilitas bm2 WHERE bm2.id_booking = b.id_booking LIMIT 1) AS pickup,
    (SELECT bm3.tujuan FROM booking_mobilitas bm3 WHERE bm3.id_booking = b.id_booking LIMIT 1) AS tujuan
FROM booking b
WHERE b.id_layanan IN (SELECT id_layanan FROM layanan WHERE id_mitra = '$id_mitra' AND status = 'aktif')
ORDER BY b.created_at DESC
LIMIT 50
";

$resultBooking = mysqli_query($conn, $queryBooking);
$bookings = [];

while ($row = mysqli_fetch_assoc($resultBooking)) {
    $orderAt = $row['order_at'] ? date('d M Y H:i', strtotime($row['order_at'])) : '-';
    $bookingAddress = $row['lokasi'] ?? ($row['pickup'] ? $row['pickup'] . ' → ' . $row['tujuan'] : 'Alamat belum tersedia');
    $bookingNote = !empty($row['catatan']) ? trim($row['catatan']) : 'Tidak ada catatan';
    $bookingExtras = !empty($row['extras']) ? trim($row['extras']) : '-';

    $bookings[] = [
        "id" => $row['id_booking'],
        "customer" => $row['nama'],
        "type" => $row['tipe'] == 'cleaning' ? 'Cleaning Service' : 'Mobilitas',
        "service" => $row['nama_layanan'] ?? ($row['tipe'] == 'cleaning' ? 'Cleaning' : 'Mobilitas'),
        "extra" => $bookingExtras,
        "address" => $bookingAddress,
        "note" => $bookingNote,
        "date" => $row['tanggal'],
        "time" => $row['jam'],
        "orderAt" => $orderAt,
        "resource" => (int)($row['jumlah_staff'] ?? 0),
        "staff" => (int)($row['jumlah_staff'] ?? 0),
        "price" => $row['total'],
        "status" => $row['status'] ?? 'Menunggu'
    ];
}

$totalBookings = count($bookings);

$orderMonthStart = date('Y-m-01 00:00:00');
$orderMonthEnd = date('Y-m-t 23:59:59');
$compositionQuery = "
SELECT b.id_booking,
       b.tipe,
       b.nama,
       MAX(CASE WHEN bd.harga > 0 THEN 1 ELSE 0 END) AS has_extra,
       COUNT(DISTINCT bd.id_detail) AS detail_count
FROM booking b
LEFT JOIN booking_detail bd ON bd.id_booking = b.id_booking
WHERE b.id_layanan IN (SELECT id_layanan FROM layanan WHERE id_mitra = '$id_mitra' AND status = 'aktif')
  AND b.created_at BETWEEN '$orderMonthStart' AND '$orderMonthEnd'
GROUP BY b.id_booking, b.tipe, b.nama
";
$resultComposition = mysqli_query($conn, $compositionQuery);
$compositionCounts = [
    'cleaning' => 0,
    'mobilitas' => 0,
    'extra' => 0,
    'repeat' => 0,
    'orders' => 0,
];
$repeatCustomers = [];
while ($row = mysqli_fetch_assoc($resultComposition)) {
    if ($row['tipe'] == 'cleaning') {
        $compositionCounts['cleaning']++;
    } else {
        $compositionCounts['mobilitas']++;
    }
    $compositionCounts['orders']++;
    if ((int)$row['has_extra'] === 1) {
        $compositionCounts['extra']++;
    }
    $repeatCustomers[$row['nama']][] = $row['id_booking'];
}
foreach ($repeatCustomers as $customerBookings) {
    if (count($customerBookings) > 1) {
        $compositionCounts['repeat'] += count($customerBookings) - 1;
    }
}
$composition = $compositionCounts;

// ===== QUERY LAYANAN =====
$queryLayanan = "
SELECT 
    l.id_layanan,
    l.judul,
    l.jenis,
    l.harga_dasar,
    l.deskripsi,
    l.foto,
    GROUP_CONCAT(DISTINCT sl.nama_sub SEPARATOR ', ') AS subs,
    GROUP_CONCAT(DISTINCT ll.lokasi SEPARATOR ', ') AS locations
FROM layanan l
LEFT JOIN sub_layanan sl ON l.id_layanan = sl.id_layanan
LEFT JOIN layanan_lokasi ll ON l.id_layanan = ll.id_layanan
WHERE l.id_mitra = '$id_mitra'
GROUP BY l.id_layanan
ORDER BY l.id_layanan DESC
";

$resultLayanan = mysqli_query($conn, $queryLayanan);
$services = [];
$serviceLocations = [];
$serviceTypes = [];

while ($row = mysqli_fetch_assoc($resultLayanan)) {
    if (!empty($row['locations'])) {
        $serviceLocations[] = $row['locations'];
    }
    $serviceTypes[] = $row['jenis'] == 'cleaning' ? 'Cleaning Service' : 'Mobilitas';
    $services[] = [
        "id" => $row['id_layanan'],
        "title" => $row['judul'],
        "type" => $row['jenis'] == 'cleaning' ? 'Cleaning Service' : 'Mobilitas',
        "price" => (int)$row['harga_dasar'],
        "subs" => $row['subs'] ?: '-',
        "location" => $row['locations'] ?: '-',
        "photo" => $row['foto'] ? '../uploads/' . $row['foto'] : 'https://images.unsplash.com/photo-1581578731548-c64695cc6952?q=80&w=400',
        "desc" => $row['deskripsi'] ?: '-',
        "status" => 'Aktif'
    ];
}

$serviceLocationSummary = !empty($serviceLocations) ? implode(', ', array_unique($serviceLocations)) : 'Belum ada lokasi layanan';
$serviceTypeSummary = !empty($serviceTypes) ? implode(' & ', array_unique($serviceTypes)) : 'Belum ada layanan aktif';

// ===== QUERY METRICS =====
$queryMetrics = "
SELECT
    SUM(CASE WHEN b.status = 'Selesai' THEN b.total ELSE 0 END) AS total_income,
    COUNT(b.id_booking) AS total_booking,
    SUM(CASE WHEN b.status = 'Selesai' THEN 1 ELSE 0 END) AS completed_booking,
    SUM(CASE WHEN b.status != 'Selesai' AND b.status != 'Dibatalkan' THEN 1 ELSE 0 END) AS active_booking
FROM booking b
WHERE b.id_booking IN (
    SELECT bd2.id_booking FROM booking_detail bd2
    JOIN layanan l2 ON bd2.nama_layanan = l2.judul
    WHERE l2.id_mitra = '$id_mitra'
    UNION
    SELECT b2.id_booking FROM booking b2
    WHERE b2.id_layanan IN (SELECT id_layanan FROM layanan WHERE id_mitra = '$id_mitra')
)
";

$resultMetrics = mysqli_query($conn, $queryMetrics);
$metrics = mysqli_fetch_assoc($resultMetrics);

$totalIncome = $metrics['total_income'] ?? 0;
$activeBooking = $metrics['active_booking'] ?? 0;
$completedBooking = $metrics['completed_booking'] ?? 0;

// ===== QUERY EARNINGS SUMMARY =====
$queryEarningsSummary = "
SELECT
    SUM(CASE WHEN b.status = 'Selesai' AND b.tanggal >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN b.total ELSE 0 END) as weekly_income,
    SUM(CASE WHEN b.status != 'Selesai' AND b.status != 'Dibatalkan' THEN b.total ELSE 0 END) as pending_payout,
    COUNT(CASE WHEN b.status = 'Selesai' THEN 1 END) as completed_orders,
    AVG(CASE WHEN b.status = 'Selesai' THEN b.total END) as avg_order_value
FROM booking b
WHERE b.id_booking IN (
    SELECT bd2.id_booking FROM booking_detail bd2
    JOIN layanan l2 ON bd2.nama_layanan = l2.judul
    WHERE l2.id_mitra = '$id_mitra'
    UNION
    SELECT b2.id_booking FROM booking b2
    WHERE b2.id_layanan IN (SELECT id_layanan FROM layanan WHERE id_mitra = '$id_mitra')
)
";

$resultEarningsSummary = mysqli_query($conn, $queryEarningsSummary);
$earningsSummary = mysqli_fetch_assoc($resultEarningsSummary);

// ===== QUERY WEEKLY DATA =====
$queryWeekly = "
SELECT
    DAYNAME(b.tanggal) as day_name,
    COUNT(b.id_booking) as booking_count,
    SUM(b.total) as income
FROM booking b
WHERE b.id_booking IN (
    SELECT bd2.id_booking FROM booking_detail bd2
    JOIN layanan l2 ON bd2.nama_layanan = l2.judul
    WHERE l2.id_mitra = '$id_mitra'
    UNION
    SELECT b2.id_booking FROM booking b2
    WHERE b2.id_layanan IN (SELECT id_layanan FROM layanan WHERE id_mitra = '$id_mitra')
)
    AND b.status = 'Selesai'
    AND b.tanggal >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
GROUP BY DAYOFWEEK(b.tanggal), DAYNAME(b.tanggal)
ORDER BY DAYOFWEEK(b.tanggal)
";

$resultWeekly = mysqli_query($conn, $queryWeekly);
$weeklyData = [];
$dayMap = ['Monday'=>'Sen','Tuesday'=>'Sel','Wednesday'=>'Rab','Thursday'=>'Kam','Friday'=>'Jum','Saturday'=>'Sab','Sunday'=>'Min'];
while ($row = mysqli_fetch_assoc($resultWeekly)) {
    $weeklyData[] = [
        'day' => $dayMap[$row['day_name']] ?? $row['day_name'],
        'booking' => (int)$row['booking_count'],
        'income' => (float)$row['income']
    ];
}
$allDays = ['Sen','Sel','Rab','Kam','Jum','Sab','Min'];
$existingDays = array_column($weeklyData, 'day');
foreach ($allDays as $day) {
    if (!in_array($day, $existingDays, true)) {
        $weeklyData[] = ['day' => $day, 'booking' => 0, 'income' => 0];
    }
}
usort($weeklyData, function($a,$b) use ($allDays){return array_search($a['day'],$allDays) - array_search($b['day'],$allDays);});

// ===== QUERY TRANSAKSI TERBARU =====
$queryTransactions = "
SELECT
    b.id_booking,
    b.nama,
    b.tipe,
    b.total,
    b.tanggal
FROM booking b
WHERE b.id_booking IN (
    SELECT bd2.id_booking FROM booking_detail bd2
    JOIN layanan l2 ON bd2.nama_layanan = l2.judul
    WHERE l2.id_mitra = '$id_mitra'
    UNION
    SELECT b2.id_booking FROM booking b2
    WHERE b2.id_layanan IN (SELECT id_layanan FROM layanan WHERE id_mitra = '$id_mitra')
)
    AND b.status = 'Selesai'
ORDER BY b.tanggal DESC
LIMIT 4
";

$resultTransactions = mysqli_query($conn, $queryTransactions);
$transactions = [];

while ($row = mysqli_fetch_assoc($resultTransactions)) {
    $transactions[] = [
        "title" => "Pembayaran Tunai " . ($row['tipe'] == 'cleaning' ? 'Cleaning' : 'Mobilitas'),
        "subtitle" => "Order #" . $row['id_booking'] . " • " . date('d M Y', strtotime($row['tanggal'])),
        "amount" => $row['total']
    ];
}


$queryReviews = "
SELECT
    r.id_review,
    r.rating,
    r.komentar,
    r.komentar_cepat,
    r.tanggal,
    r.sembunyikan_username,
    rr.balasan,
    rr.tanggal AS balasan_tanggal,
    u.nama AS customer_name,
    l.judul AS service_name,
    b.id_booking
FROM review r
LEFT JOIN review_replies rr ON r.id_review = rr.id_review
LEFT JOIN users u ON r.id_user = u.id_user
LEFT JOIN booking b ON r.id_booking = b.id_booking
LEFT JOIN layanan l ON b.id_layanan = l.id_layanan
WHERE l.id_mitra = '$id_mitra'
ORDER BY r.tanggal DESC
LIMIT 5
";

$resultReviews = mysqli_query($conn, $queryReviews);
$reviews = [];

while ($row = mysqli_fetch_assoc($resultReviews)) {
    $customer_name = $row['sembunyikan_username'] ? 'Anonymous' : ($row['customer_name'] ?? 'Customer');
    $reviews[] = [
        "id" => $row['id_review'],
        "name" => $customer_name,
        "service" => $row['service_name'] ?? 'Layanan',
        "rating" => (int)$row['rating'],
        "replied" => !empty($row['balasan']),
        "date" => date('d M Y', strtotime($row['tanggal'])),
        "text" => $row['komentar'] ?? 'Belum ada komentar',
        "reply" => $row['balasan'] ?? ''
    ];
}


// Jika layanan kosong, tambahkan data sample
if (empty($services)) {
    $services = [
        [
            "id" => 1,
            "title" => "Deep Cleaning Sample",
            "type" => "Cleaning Service",
            "price" => 100000,
            "subs" => "Deep Cleaning, Vacuum",
            "location" => "Jakarta, Surabaya",
            "photo" => "https://images.unsplash.com/photo-1581578731548-c64695cc6952?q=80&w=400",
            "desc" => "Layanan deep cleaning lengkap",
            "status" => "Aktif"
        ],
        [
            "id" => 2,
            "title" => "Pindah Kos Sample",
            "type" => "Mobilitas",
            "price" => 150000,
            "subs" => "Pindah Kos, Packing",
            "location" => "Jakarta",
            "photo" => "https://images.unsplash.com/photo-1600518464441-9154a4dea21b?q=80&w=400",
            "desc" => "Layanan pindahan kos",
            "status" => "Aktif"
        ]
    ];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Mitra Jasafy</title>
  <link rel="stylesheet" href="css/style.css">
  <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root{
      --primary:#93c5fd;
      --primary-strong:#60a5fa;
      --primary-dark:#3b82f6;
      --primary-soft:#f0f7ff;
      --line:#e2e8f0;
      --text:#0f172a;
      --muted:#64748b;
      --bg:#f8fbff;
      --card:#ffffff;
      --yellow:#facc15;
      --green:#16a34a;
      --orange:#f59e0b;
      --red:#ef4444;
      --shadow:0 12px 28px rgba(15,23,42,.06);
      --radius:18px;
      --radius-sm:14px;
    }
    *{box-sizing:border-box}
    body{font-family:'Be Vietnam Pro',sans-serif;background:linear-gradient(180deg,#fbfdff 0%,#f5f8fc 100%);color:#334155;margin:0;font-size:13px}
    .page-panel{display:none}
    .page-panel.active{display:block}
    .sidebar-link{transition:.2s ease;border-left:3px solid transparent;color:#475569}
    .sidebar-link:hover{background:#f8fbff}
    .sidebar-link.active{background:linear-gradient(90deg,rgba(96,165,250,.16),rgba(96,165,250,0));border-left-color:var(--primary-dark);color:var(--primary-dark)}
    .card{background:var(--card);border:1px solid #edf2f7;border-radius:16px;box-shadow:0 10px 22px rgba(15,23,42,.05)}
    .card-soft{background:linear-gradient(180deg,#ffffff 0%,#fbfdff 100%)}
    .metric-card{background:#fff;border:1px solid #e8eff7;border-radius:14px;padding:16px;min-height:112px;position:relative;overflow:hidden}
    .metric-card.primary{background:linear-gradient(135deg,#7dd3fc 0%,#60a5fa 40%,#2563eb 100%);border:none;color:#fff}
    .metric-card.primary:before{content:"";position:absolute;width:160px;height:160px;border-radius:999px;background:rgba(255,255,255,.1);right:-42px;top:-58px}
    .metric-card h3{margin:6px 0 0;font-size:24px;line-height:1.05;font-weight:700;color:#0f172a}
    .metric-card.primary h3{color:#fff}
    .small-note{font-size:11px;color:#94a3b8}
    .metric-card.primary .small-note{color:#dbeafe}
    .input,.select,.textarea{width:100%;border:1px solid var(--line);border-radius:11px;background:#f8fafc;padding:9px 12px;font-size:13px;outline:none}
    .input:focus,.select:focus,.textarea:focus{background:#fff;border-color:#93c5fd}
    .btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border:none;border-radius:999px;padding:8px 14px;font-size:12px;font-weight:600;cursor:pointer;transition:.2s ease;white-space:nowrap}
    .btn-primary{background:var(--primary-strong);color:#fff}
    .btn-primary:hover{background:var(--primary-dark)}
    .btn-soft{background:var(--primary-soft);color:var(--primary-dark);border:1px solid #bfdbfe}
    .btn-ghost{background:#fff;color:#475569;border:1px solid var(--line)}
    .icon-btn{width:34px;height:34px;border-radius:10px;border:1px solid var(--line);background:#fff;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:.2s ease}
    .icon-btn:hover{background:#f8fbff;border-color:#cbd5e1}
    .toolbar{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap}
    .search-wrap{display:flex;gap:10px;align-items:center;position:relative}
    .search-wrap .input{padding-left:40px;min-width:280px;height:42px}
    .search-wrap svg.search{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#94a3b8}
    .filter-panel{display:none;margin-top:14px;padding:16px;border:1px solid var(--line);border-radius:16px;background:#f8fbff}
    .filter-panel.active{display:block}
    .filter-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px}
    .status{display:inline-flex;align-items:center;padding:5px 10px;border-radius:999px;font-size:12px;font-weight:600;line-height:1.25}
    .status.pending{background:#fff7ed;color:#b45309}
    .status.progress{background:#eff6ff;color:#1d4ed8}
    .status.done{background:#ecfdf5;color:#15803d}
    .status.neutral{background:#f8fafc;color:#475569}
    .status.danger{background:#fff1f2;color:#e11d48}
    .chip{display:inline-flex;align-items:center;gap:8px;padding:8px 12px;border-radius:999px;font-size:12px;background:#fff;border:1px solid var(--line);color:#475569}
    .chip.blue{background:#eff6ff;color:#1d4ed8;border-color:#bfdbfe}
    .chip.yellow{background:#fefce8;color:#a16207;border-color:#fde68a}
    .table-wrap{overflow-x:auto;overflow-y:hidden;border:1px solid #edf2f7;border-radius:14px;background:#fff}
    table{width:100%;min-width:1380px;border-collapse:separate;border-spacing:0;table-layout:fixed}
    .sortable{cursor:pointer;user-select:none}.sortable:after{content:' ↕';font-size:11px;color:#94a3b8}.sortable.asc:after{content:' ↑'}.sortable.desc:after{content:' ↓'} thead th{font-size:11px;font-weight:600;color:#64748b;text-align:left;padding:11px 10px;background:#f8fbff;border-bottom:1px solid var(--line);vertical-align:middle;white-space:normal;word-break:normal}
    .truncate-2{display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;word-break:break-word}
    tbody td{padding:10px 10px;border-bottom:1px solid #edf2f7;font-size:12px;vertical-align:top;line-height:1.42;word-break:normal;overflow-wrap:break-word}
    tbody tr:hover{background:#fbfdff}
    .action-group{display:flex;gap:6px;flex-wrap:nowrap;justify-content:flex-end}
    .action-group .icon-btn{width:32px;height:32px;border-radius:10px;flex:0 0 auto}
    .chart-bars{display:grid;grid-template-columns:repeat(7,1fr);gap:10px;align-items:end;height:220px;padding-top:12px}
    .bar-col{display:flex;flex-direction:column;align-items:center;gap:10px;height:100%}
    .bar-rail{height:100%;display:flex;align-items:end;gap:8px}
    .bar{width:12px;border-radius:999px 999px 6px 6px;background:linear-gradient(180deg,#bfdbfe,#60a5fa);position:relative}
    .bar.light{background:linear-gradient(180deg,#dbeafe,#93c5fd)}
    .chart-legend{display:flex;gap:12px;flex-wrap:wrap}
    .legend-dot{width:10px;height:10px;border-radius:999px;display:inline-block}
    .donut-wrap{display:grid;grid-template-columns:170px 1fr;gap:14px;align-items:start}
    .donut{width:150px;height:150px;border-radius:999px;background:conic-gradient(#60a5fa 0 46%, #93c5fd 46% 74%, #3b82f6 74% 88%, #dbeafe 88% 100%);position:relative;margin:auto}
    .donut:after{content:"";position:absolute;inset:24px;background:#fff;border-radius:999px;box-shadow:inset 0 0 0 1px #eff6ff}
    .donut-center{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;flex-direction:column;z-index:2;text-align:center}
    .donut-center strong{font-size:18px;color:#0f172a;line-height:1}
    .legend-list{display:flex;flex-direction:column;gap:8px}
    .legend-item{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px;background:#f8fbff;border:1px solid #edf2f7;border-radius:12px}
    .txn-item{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px;border:1px solid #edf2f7;border-radius:12px;background:#fff}
    .txn-icon{width:36px;height:36px;border-radius:12px;display:flex;align-items:center;justify-content:center;background:#eff6ff;color:#2563eb;flex:0 0 auto}
    .mini-top{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:14px}
    .mini-grid{display:grid;grid-template-columns:repeat(7,1fr);gap:6px}
    .mini-head{font-size:11px;color:#94a3b8;text-align:center;padding-bottom:4px}
    .mini-day{height:40px;border:1px solid #edf2f7;border-radius:12px;background:#fff;display:flex;align-items:center;justify-content:center;flex-direction:column;font-size:13px;cursor:pointer;transition:.2s ease;position:relative}
    .mini-day:hover{background:#f8fbff;border-color:#bfdbfe}
    .mini-day.muted{color:#cbd5e1;background:#fcfdff}
    .mini-day.today{background:#eff6ff;color:#1d4ed8;border-color:#93c5fd}
    .mini-day.selected{outline:2px solid #60a5fa}
    .mini-day .dot{width:5px;height:5px;border-radius:999px;background:#3b82f6;margin-top:4px}
    .calendar-grid{display:grid;grid-template-columns:repeat(7,1fr);gap:8px}
    .day-head{font-size:12px;color:#94a3b8;text-align:center;padding-bottom:4px}
    .day-cell{min-height:92px;border:1px solid var(--line);border-radius:16px;background:#fff;padding:10px;text-align:left;cursor:pointer;transition:.2s ease}
    .day-cell:hover{background:#f8fbff;border-color:#bfdbfe}
    .day-cell.today{background:#eff6ff;border-color:#93c5fd}
    .day-cell.selected{outline:2px solid #60a5fa}
    .day-num{font-size:13px;font-weight:600;color:#334155}
    .event-pill{margin-top:8px;padding:6px 8px;border-radius:999px;background:#dbeafe;color:#1d4ed8;font-size:11px;display:inline-flex;max-width:100%}
    .timeline{display:flex;flex-direction:column;gap:12px}
    .slot-card{padding:12px;border-radius:16px;background:#fff;border:1px solid var(--line);display:flex;align-items:flex-start;justify-content:space-between;gap:12px}
    .slot-card.busy{background:#eff6ff;border-color:#bfdbfe}
    .slot-card.conflict{background:#fff1f2;border-color:#fecdd3}
    .star-group,.star-row{display:flex;align-items:center;gap:3px}
    .star-group svg,.star-row svg,.star-pill svg{width:16px;height:16px;fill:var(--yellow);stroke:#eab308;stroke-width:.5}
    .rating-row{display:grid;grid-template-columns:88px 1fr 40px;gap:12px;align-items:center}
    .progress{height:10px;border-radius:999px;background:#e2e8f0;overflow:hidden}
    .progress>span{display:block;height:100%;background:linear-gradient(90deg,#fde68a,#facc15)}
    .review-card{border:1px solid var(--line);border-radius:14px;padding:14px;background:#fff}
    .reply-box{margin-top:14px;padding-top:14px;border-top:1px dashed #dbeafe}
    .star-pill{display:inline-flex;align-items:center;gap:6px;padding:8px 12px;border:1px solid #fde68a;border-radius:999px;background:#fffbeb;font-size:12px;color:#a16207;cursor:pointer}
    .profile-cover{position:relative;overflow:hidden;background:linear-gradient(135deg,#eff6ff 0%,#dbeafe 40%,#93c5fd 100%);min-height:180px;border-radius:18px;padding:20px}
    .profile-cover:before{content:"";position:absolute;right:-40px;top:-48px;width:220px;height:220px;border-radius:999px;background:rgba(255,255,255,.16)}
    .profile-grid{display:grid;grid-template-columns:1fr;gap:18px}
    .profile-grid .info-card{padding:16px;min-height:110px;display:flex;flex-direction:column;justify-content:center;gap:10px}
    .profile-grid .info-card p{margin:0}
    .profile-grid .info-card .text-sm{margin-bottom:0.35rem}
    .info-card{padding:11px 12px;border-radius:13px;border:1px solid #edf2f7;background:#fff}
    .badge{display:inline-flex;align-items:center;padding:7px 10px;border-radius:999px;background:#eff6ff;color:#1d4ed8;font-size:12px;font-weight:600}
    .drawer{position:fixed;inset:0;background:rgba(15,23,42,.42);display:none;align-items:flex-end;justify-content:flex-end;z-index:60}
    .drawer.active{display:flex}
    .drawer-panel{width:min(480px,100%);height:100%;background:#fff;padding:20px;overflow:auto;box-shadow:-12px 0 30px rgba(15,23,42,.12)}
    
    .booking-table td:nth-child(1){font-weight:600}
    .booking-table td:nth-child(2){word-break:normal}
    .booking-table td:nth-child(3),.booking-table td:nth-child(4),.booking-table td:nth-child(5){word-break:break-word}
    .booking-table td:nth-child(8){font-weight:700}
    .booking-table td:nth-child(10){padding-right:10px}
    .booking-table .status.service-chip{justify-content:center;text-align:center;min-width:100px;max-width:110px;padding:8px 10px}
    .booking-table .status.pending,.booking-table .status.progress,.booking-table .status.done,.booking-table .status.danger,.booking-table .status.neutral{justify-content:center;text-align:center;min-width:72px}
    .booking-table .small-note{display:block;margin-top:2px;line-height:1.35}
    .booking-table .action-group{display:flex;gap:8px;justify-content:flex-end;align-items:center}
    .booking-table .action-group .icon-btn{width:36px;height:36px}
    .booking-table th:nth-child(9),.booking-table td:nth-child(9){text-align:right;white-space:nowrap}
    .booking-table th:nth-child(10),.booking-table td:nth-child(10){white-space:nowrap}
    .compact-card-title{margin-bottom:2px}
    .rating-inline{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
    .rating-inline .stars{display:inline-flex;align-items:center;gap:2px}
    .rating-inline .stars svg{width:14px;height:14px;fill:#facc15;stroke:#eab308;stroke-width:.5}
    .profile-cover .relative{align-items:flex-start}
    .profile-cover .relative > div{min-width:0}
    .profile-cover .chip{max-width:100%;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .profile-cover .info-card{min-width:0}

    @media (max-width:1280px){.donut-wrap,.profile-grid{grid-template-columns:1fr}.search-wrap .input{min-width:240px}}
    @media (max-width:980px){aside{width:100%!important;position:relative!important;height:auto!important}main{margin-left:0!important}.layout-stack{display:block!important}.calendar-grid,.mini-grid{gap:4px}.search-wrap{width:100%}.search-wrap .input{min-width:0;width:100%}table{min-width:0}.donut-wrap{grid-template-columns:1fr}.legend-item{align-items:flex-start}}
    .bar[data-tip]:hover:before{content:attr(data-tip);position:absolute;bottom:calc(100% + 8px);left:50%;transform:translateX(-50%);background:#0f172a;color:#fff;font-size:11px;padding:6px 8px;border-radius:8px;white-space:nowrap;z-index:5}
    .top-pop{position:absolute;right:0;top:44px;width:290px;background:#fff;border:1px solid #e2e8f0;border-radius:14px;box-shadow:0 18px 36px rgba(15,23,42,.1);padding:10px;display:none}
    .top-pop.active{display:block}
    .notif-item{padding:10px;border-radius:11px;background:#f8fbff;border:1px solid #edf2f7;margin-bottom:8px}
    .quick-icons{display:grid;grid-template-columns:repeat(4,1fr);gap:8px}
    .quick-icon{border:1px solid #e2e8f0;background:#fff;border-radius:12px;padding:10px 6px;text-align:center;display:flex;flex-direction:column;gap:6px;align-items:center;cursor:pointer}
    .quick-icon svg{width:18px;height:18px;color:#3b82f6}
    .quick-icon span{font-size:11px;color:#475569}
    .photo-thumb{width:44px;height:44px;border-radius:10px;object-fit:cover;border:1px solid #dbeafe}
  
    .toolbar-tight{gap:10px}
    .table-wrap{overflow-x:auto;overflow-y:hidden;width:100%}
    
    
.booking-table,.service-table{min-width:100%;table-layout:fixed}
.booking-table td:nth-child(7),
.booking-table td:nth-child(8),
.booking-table td:nth-child(9),
.booking-table td:nth-child(10),
.booking-table td:nth-child(11){white-space:nowrap}
.booking-table .action-group{display:flex;gap:8px}
.booking-table .icon-btn{width:34px;height:34px}

    .booking-table th,.booking-table td{overflow-wrap:break-word;word-break:normal}
    .service-table th,.service-table td{overflow-wrap:anywhere;word-break:break-word}
    .booking-table th:nth-child(1),.booking-table td:nth-child(1){width:13%}
    .booking-table th:nth-child(2),.booking-table td:nth-child(2){width:11%}
    .booking-table th:nth-child(3),.booking-table td:nth-child(3){width:13%}
    .booking-table th:nth-child(4),.booking-table td:nth-child(4){width:10%}
    .booking-table th:nth-child(5),.booking-table td:nth-child(5){width:17%}
    .booking-table th:nth-child(6),.booking-table td:nth-child(6){width:12%}
    .booking-table th:nth-child(7),.booking-table td:nth-child(7){width:8%}
    .booking-table th:nth-child(8),.booking-table td:nth-child(8){width:8%}
    .booking-table th:nth-child(9),.booking-table td:nth-child(9){width:8%}
    .booking-table th:nth-child(10),.booking-table td:nth-child(10){width:12%}
    .booking-table td:nth-child(6),
    .booking-table td:nth-child(7),
    .booking-table td:nth-child(8),
    .booking-table td:nth-child(9),
    .booking-table td:nth-child(10){white-space:normal}
    .booking-table td:nth-child(8){font-weight:700;color:#2563eb}
    .booking-table td:nth-child(10){padding-right:14px}
    .booking-table .small-note{display:block;margin-top:4px;line-height:1.35;color:#94a3b8}
    .booking-table .booking-type-pill{
      display:inline-flex;align-items:center;justify-content:center;text-align:center;
      min-width:96px;max-width:100%;padding:8px 12px;border-radius:999px;
      font-size:11px;font-weight:600;line-height:1.25;white-space:normal
    }
    .booking-table .status.pending,.booking-table .status.progress,.booking-table .status.done,.booking-table .status.danger,.booking-table .status.neutral{
      min-width:74px;justify-content:center;text-align:center;padding:7px 10px
    }
    .booking-table .action-group{
      display:flex;gap:8px;justify-content:flex-start;align-items:center;flex-wrap:nowrap
    }
    .booking-table .action-group .icon-btn{
      width:34px;height:34px;min-width:34px;border-radius:10px;flex:0 0 34px
    }
    .service-table th:nth-child(1),.service-table td:nth-child(1){width:15%}
    .service-table th:nth-child(2),.service-table td:nth-child(2){width:12%}
    .service-table th:nth-child(3),.service-table td:nth-child(3){width:10%}
    .service-table th:nth-child(4),.service-table td:nth-child(4){width:16%}
    .service-table th:nth-child(5),.service-table td:nth-child(5){width:12%}
    .service-table th:nth-child(6),.service-table td:nth-child(6){width:10%}
    .service-table th:nth-child(7),.service-table td:nth-child(7){width:15%}
    .service-table th:nth-child(8),.service-table td:nth-child(8){width:10%}
    
    .booking-type-pill{display:inline-flex;align-items:center;padding:6px 10px;border-radius:999px;font-size:11px;font-weight:600;white-space:normal;line-height:1.25}
    .booking-type-pill.cleaning{background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe}
    .booking-type-pill.mobility{background:#f8fafc;color:#475569;border:1px solid #e2e8f0}
    .txn-compact .txn-item{padding:10px 12px}
    .txn-compact .txn-icon{width:38px;height:38px;border-radius:12px}
    .btn-pill{padding:8px 12px;border-radius:999px}
    .top-desc{max-width:520px}
    .dashboard-compact-grid{display:grid;grid-template-columns:1.08fr .92fr;gap:18px}
    .dashboard-compact-grid > .card{padding:20px}
    @media (max-width:1100px){.dashboard-compact-grid{grid-template-columns:1fr}}

  </style>
</head>
<body class="bg-[#F5F7FB] text-slate-700">
  <div class="layout-stack flex min-h-screen">
    <aside class="w-[250px] bg-white border-r border-slate-200 fixed left-0 top-0 h-screen z-40 flex flex-col">
      <div class="px-6 py-6 border-b border-slate-100">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-2xl bg-blue-500 flex items-center justify-center text-white">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="M7 10h10M7 14h7"/></svg>
          </div>
          <div>
            <p class="text-lg font-bold text-slate-800">Jasafy</p>
            <p class="text-xs text-slate-400">Main Dashboard</p>
          </div>
        </div>
        <div class="mt-4">
          <a href="index.php" class="btn btn-soft w-full justify-center text-xs">Switch Mode</a>
        </div>
      </div>
      <nav class="flex-1 px-4 py-5 space-y-1 text-sm">
        <button type="button" data-page="dashboard" class="sidebar-link active w-full flex items-center gap-3 px-4 py-3 rounded-xl text-left">
          <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 10.5 12 4l8 6.5V20H4V10.5Z"/><path d="M9 20v-6h6v6"/></svg>
          Dashboard
        </button>
        <button type="button" data-page="bookings" class="sidebar-link w-full flex items-center gap-3 px-4 py-3 rounded-xl text-left">
          <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 10h18"/></svg>
          Booking
          <span class="ml-auto bg-blue-500 text-white text-[10px] px-2 py-0.5 rounded-full"><?php echo $totalBookings; ?></span>
        </button>
        <button type="button" data-page="services" class="sidebar-link w-full flex items-center gap-3 px-4 py-3 rounded-xl text-left">
          <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 7h14M5 12h14M5 17h10"/></svg>
          Services
        </button>
        <button type="button" data-page="calendar" class="sidebar-link w-full flex items-center gap-3 px-4 py-3 rounded-xl text-left">
          <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 10h18"/></svg>
          Schedule
        </button>
        <button type="button" data-page="reviews" class="sidebar-link w-full flex items-center gap-3 px-4 py-3 rounded-xl text-left">
          <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor"><path d="m12 17.27 5.18 3.05-1.39-5.91L20.5 10l-6.09-.52L12 4 9.59 9.48 3.5 10l4.71 4.41-1.39 5.91L12 17.27Z"/></svg>
          Reviews
        </button>
        <button type="button" data-page="earnings" class="sidebar-link w-full flex items-center gap-3 px-4 py-3 rounded-xl text-left">
          <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 19V9M12 19V5M19 19v-8"/></svg>
          Earnings
        </button>
        <button type="button" data-page="profile" class="sidebar-link w-full flex items-center gap-3 px-4 py-3 rounded-xl text-left">
          <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z"/><path d="M4 20a8 8 0 0 1 16 0"/></svg>
          Profil Mitra
        </button>
      </nav>
      <div class="p-4 border-t border-slate-100">
        <div class="card p-3 shadow-none">
          <div class="flex items-center gap-3 mb-3">
            <img src="https://i.pravatar.cc/100?u=<?php echo $id_user ?>" class="w-11 h-11 rounded-full object-cover">
            <div class="min-w-0">
              <p class="text-sm font-semibold truncate"><?= htmlspecialchars($profile_name) ?></p>
              <p class="text-xs text-slate-400"><?= htmlspecialchars($profile_badge) ?></p>
              <p class="text-[11px] text-slate-500 mt-1"><?= $status_mitra === 'diterima' ? 'Akun sudah diverifikasi.' : 'Akun belum terverifikasi. Lengkapi profil untuk aktivasi.' ?></p>
            </div>
          </div>
          <button class="btn btn-soft w-full justify-center" type="button">Switch Mode</button>
        </div>
      </div>
    </aside>

    <main class="ml-[250px] flex-1 min-h-screen">
      <header class="sticky top-0 z-30 bg-white/90 backdrop-blur border-b border-slate-200">
        <div class="px-8 py-5 flex items-center justify-between gap-4">
          <div>
            <h1 id="pageTitle" class="text-[24px] font-semibold text-slate-800">Overview</h1>
            <p class="text-sm text-slate-400">Pantau order aktif, performa layanan, dan pembayaran tunai harian dalam satu tampilan</p>
          </div>
          <div class="flex items-center gap-4">
            <div class="search-wrap hidden md:flex">
              <svg class="search w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-3.5-3.5"></path></svg>
              <input type="text" id="topGlobalSearch" placeholder="Cari order, layanan, atau customer..." class="input rounded-full w-80">
            </div>
            <div class="relative"><button class="icon-btn" id="notifToggle" title="Notifikasi"><svg class="w-5 h-5 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2a2 2 0 0 1-.6 1.4L4 17h5"/><path d="M10 21a2 2 0 0 0 4 0"/></svg></button><div class="top-pop" id="notifPanel"><div class="notif-item"><p class="text-sm font-semibold text-slate-800" id="notifBookingText">0 booking butuh konfirmasi</p><p class="small-note mt-1" id="notifBookingDetail">Cek halaman booking untuk ACC atau reschedule.</p></div><div class="notif-item"><p class="text-sm font-semibold text-slate-800" id="notifReviewText">0 review belum dibalas</p><p class="small-note mt-1" id="notifReviewDetail">Balas review terbaru agar profil tetap aktif.</p></div></div></div>
            <img src="fotofoto/mitra.jpg" onerror="this.src='https://i.pravatar.cc/100?img=12'" class="w-11 h-11 rounded-full object-cover">
          </div>
        </div>
      </header>

      <div class="p-8 space-y-8">
        <section id="dashboard" class="page-panel active">
          <div class="grid grid-cols-12 gap-6">
            <div class="col-span-12 xl:col-span-8 space-y-6">
              <div class="grid md:grid-cols-4 gap-4">
                <div class="metric-card primary">
                  <p class="text-xs opacity-90">Total Income</p>
                  <h3 id="metricIncome">Rp <?= number_format($totalIncome, 0, ',', '.') ?></h3>
                  <p class="small-note mt-4">Dari booking yang selesai</p>
                </div>
                <div class="metric-card">
                  <p class="text-xs text-slate-400">Booking Aktif</p>
                  <h3 id="metricBooking"><?= $activeBooking ?></h3>
                  <p class="small-note mt-4">Status pending/progress</p>
                </div>
                <div class="metric-card">
                  <p class="text-xs text-slate-400">Completed</p>
                  <h3 id="metricCompleted"><?= $completedBooking ?></h3>
                  <p class="small-note mt-4">Booking yang sudah selesai</p>
                </div>
                <div class="metric-card">
                  <p class="text-xs text-slate-400">Total Layanan</p>
                  <h3 id="metricResource"><?= count($services) ?></h3>
                  <p class="small-note mt-4">Layanan aktif Anda</p>
                </div>
              </div>

              <div class="card card-soft p-6">
                <div class="toolbar mb-5">
                  <div>
                    <h3 class="font-semibold text-slate-800">Aktivitas Mingguan</h3>
                    <p class="text-sm text-slate-400">Booking masuk dan income realtime per hari</p>
                  </div>
                  <div class="chart-legend text-xs text-slate-500">
                    <span class="chip blue"><span class="legend-dot bg-blue-500"></span>Booking</span>
                    <span class="chip"><span class="legend-dot bg-sky-400"></span>Income</span>
                  </div>
                </div>
                <div id="weeklyBars" class="chart-bars"></div>
              </div>

              <div class="dashboard-compact-grid section-tight">
                <div class="card p-4">
                  <div class="toolbar mb-4">
                    <div>
                      <h3 class="font-semibold text-slate-800 compact-card-title">Komposisi Order Jasafy</h3>
                      <p class="text-sm text-slate-400">Distribusi order aktif bulan ini</p>
                    </div>
                    <span class="chip blue">Realtime Summary</span>
                  </div>
                  <div class="donut-wrap">
                    <div class="donut">
                      <div class="donut-center">
                        <strong id="donutTotal">124</strong>
                        <span class="small-note">order bulan ini</span>
                      </div>
                    </div>
                    <div class="legend-list">
                      <div class="legend-item">
                        <div class="flex items-center gap-3"><span class="legend-dot bg-blue-400"></span><div><p class="text-sm font-semibold text-slate-800">Cleaning Service</p><p class="small-note">Cuci & Setrika, Bersih Kamar, Kamar Mandi, Deep Cleaning</p></div></div>
                        <strong id="compositionCleaning" class="text-slate-800">0%</strong>
                      </div>
                      <div class="legend-item">
                        <div class="flex items-center gap-3"><span class="legend-dot bg-sky-400"></span><div><p class="text-sm font-semibold text-slate-800">Mobilitas</p><p class="small-note">Pindah Kos, Pindah Rumah, Angkut Barang</p></div></div>
                        <strong id="compositionMobility" class="text-slate-800">0%</strong>
                      </div>
                      <div class="legend-item">
                        <div class="flex items-center gap-3"><span class="legend-dot bg-blue-700"></span><div><p class="text-sm font-semibold text-slate-800">Tambahan Layanan</p><p class="small-note">Packing, sanitasi, extra helper, angkut tambahan</p></div></div>
                        <strong id="compositionExtra" class="text-slate-800">0%</strong>
                      </div>
                      <div class="legend-item">
                        <div class="flex items-center gap-3"><span class="legend-dot bg-blue-100"></span><div><p class="text-sm font-semibold text-slate-800">Repeat Order</p><p class="small-note">Customer yang pesan kembali dalam 30 hari</p></div></div>
                        <strong id="compositionRepeat" class="text-slate-800">0%</strong>
                      </div>
                    </div>
                  </div>
                </div>

                <div class="card p-6 txn-compact">
                  <div class="toolbar toolbar-tight mb-4">
                    <div>
                      <h3 class="font-semibold text-slate-800 compact-card-title">Recent Transaction</h3>
                      <p class="text-sm text-slate-400">Riwayat pembayaran tunai terbaru</p>
                    </div>
                    <button class="btn btn-soft text-xs" onclick="openDrawer()">See All</button>
                  </div>
                  <div id="latestTransactions" class="space-y-4">
                    <?php foreach ($transactions as $t): ?>
                    <div class="txn-item">
                      <div class="flex items-center gap-3">
                        <div class="txn-icon">
                          <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 1v22M17 5H9a3 3 0 0 0 0 6h6a3 3 0 1 1 0 6H6"/>
                          </svg>
                        </div>
                        <div>
                          <p class="text-sm font-semibold text-slate-800"><?= htmlspecialchars($t['title']) ?></p>
                          <p class="text-xs text-slate-400 mt-1"><?= htmlspecialchars($t['subtitle']) ?></p>
                        </div>
                      </div>
                      <strong class="text-sm text-emerald-500">+ Rp <?= number_format($t['amount'], 0, ',', '.') ?></strong>
                    </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              </div>
            </div>

            <div class="col-span-12 xl:col-span-4 space-y-6">
              <div class="card p-4">
                <div class="toolbar mb-3">
                  <div>
                    <h3 class="font-semibold text-slate-800">Mini Calendar</h3>
                    <p class="text-sm text-slate-400">Gaya minimalis seperti Google Calendar</p>
                  </div>
                  <div class="flex items-center gap-2">
                    <button class="icon-btn" id="miniPrev"><svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m15 18-6-6 6-6"/></svg></button>
                    <button class="icon-btn" id="miniNext"><svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg></button>
                  </div>
                </div>
                <div class="mini-top">
                  <strong id="miniMonthLabel" class="text-slate-800">April 2026</strong>
                  <button class="btn btn-ghost text-xs" id="miniTodayBtn">Hari Ini</button>
                </div>
                <div class="mini-grid mb-2">
                  <div class="mini-head">Min</div><div class="mini-head">Sen</div><div class="mini-head">Sel</div><div class="mini-head">Rab</div><div class="mini-head">Kam</div><div class="mini-head">Jum</div><div class="mini-head">Sab</div>
                </div>
                <div id="miniCalendar" class="mini-grid"></div>
              </div>

              <div class="card p-4">
                <div class="toolbar mb-4">
                  <div>
                    <h3 class="font-semibold text-slate-800">Agenda Hari Dipilih</h3>
                    <p class="text-sm text-slate-400">Jam fleksibel sesuai booking customer</p>
                  </div>
                  <span class="chip">No fixed hour</span>
                </div>
                <div id="selectedDayAgenda" class="timeline"></div>
              </div>
            
            
        </section>

        <section id="bookings" class="page-panel">
          <div class="card p-4">
            <div class="toolbar mb-3">
              <div>
                <h3 class="text-lg font-semibold text-slate-800">Daftar Booking</h3>
                <p class="text-sm text-slate-400">Satu tampilan untuk cleaning service dan mobilitas</p>
              </div>
              <div class="search-wrap">
                <svg class="search w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-3.5-3.5"></path></svg>
                <input type="text" id="bookingSearch" placeholder="Cari customer, sub layanan, catatan..." class="input">
                <button class="icon-btn toggle-filter" data-target="bookingFilters" title="Filter">
                  <svg class="w-4 h-4 text-slate-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 5h18M6 12h12M10 19h4"/></svg>
                </button>
              </div>
            </div>
            <div id="bookingFilters" class="filter-panel">
              <div class="filter-grid">
                <select id="bookingTypeFilter" class="select"><option value="">Semua Jenis Layanan</option><option>Cleaning Service</option><option>Mobilitas</option></select>
                <select id="bookingStatusFilter" class="select"><option value="">Semua Status</option><option>Menunggu</option><option>Diproses</option><option>Selesai</option><option>Dibatalkan</option></select>
                <input id="bookingDateFilter" class="input" type="date">
              </div>
            </div>
            <div class="table-wrap mt-5 booking-table">
              <table class="booking-table">
                <thead>
                  <tr>
<th style="width:13%">Customer</th>
<th style="width:11%">Jenis Layanan</th>
<th style="width:12%">Judul Layanan</th>
<th style="width:10%">Tambahan</th>
<th style="width:14%">Alamat</th>
<th style="width:13%">Catatan</th>
<th style="width:11%">Tanggal & Jam</th>
<th style="width:8%">Resource</th>
<th style="width:8%">Biaya</th>
<th style="width:10%">Status</th>
<th style="width:10%">Aksi</th>
</tr>
                </thead>
                <tbody id="bookingTableBody"></tbody>
              </table>
            
            
        </section>

        <section id="services" class="page-panel">
          <div class="card p-4">
            <div class="toolbar mb-3">
              <div>
                <h3 class="text-lg font-semibold text-slate-800">Layanan Saya</h3>
                <p class="text-sm text-slate-400">Kelola layanan aktif dan update ke form layanan</p>
              </div>
              <div class="search-wrap">
                <svg class="search w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-3.5-3.5"></path></svg>
                <input type="text" id="serviceSearch" placeholder="Cari judul layanan..." class="input">
                <button class="icon-btn toggle-filter" data-target="serviceFilters" title="Filter">
                  <svg class="w-4 h-4 text-slate-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 5h18M6 12h12M10 19h4"/></svg>
                </button>
              <a href="uploadlayanan.php" class="btn btn-primary btn-sm btn-pill"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>Upload Layanan</a>
              </div>
            </div>
            <div id="serviceFilters" class="filter-panel">
              <div class="filter-grid">
                <select id="serviceTypeFilter" class="select"><option value="">Semua Jenis Layanan</option><option>Cleaning Service</option><option>Mobilitas</option></select>
                <select id="serviceStatusFilter" class="select"><option value="">Semua Status</option><option>Aktif</option><option>Nonaktif</option></select>
              </div>
            </div>
            <div class="table-wrap mt-5">
              <table class="service-table">
                <thead>
                  <tr>
                    <th class="sortable" data-table="services" data-key="title">Judul Layanan</th>
                    <th class="sortable" data-table="services" data-key="type">Jenis Layanan</th>
                    <th class="sortable" data-table="services" data-key="price">Harga Dasar</th>
                    <th>Sub Layanan</th>
                    <th>Lokasi</th>
                    <th>Upload Foto</th>
                    <th>Deskripsi</th>
                    <th>Aksi</th>
                  </tr>
                </thead>
                <tbody id="serviceTableBody">
                  <tr>
                    <td colspan="8" class="text-center text-slate-400 py-8">Memuat layanan...</td>
                  </tr>
                </tbody>      
              </table>
            
            
        </section>

        <section id="calendar" class="page-panel">
          <div class="grid grid-cols-12 gap-6">
            <div class="col-span-12 xl:col-span-8 card p-6">
              <div class="toolbar mb-5">
                <div>
                  <h3 class="text-lg font-semibold text-slate-800">Schedule</h3>
                  <p class="text-sm text-slate-400">Tampilan minimalis seperti Google Calendar dan jam tetap fleksibel</p>
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                  <button class="icon-btn" id="calendarPrev"><svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m15 18-6-6 6-6"/></svg></button>
                  <p class="font-semibold text-slate-700 min-w-[140px] text-center" id="calendarMonthLabel">April 2026</p>
                  <button class="icon-btn" id="calendarNext"><svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg></button>
                  <button class="btn btn-soft text-xs" id="calendarTodayBtn">Today</button>
                </div>
              </div>
              <div class="calendar-grid mb-2">
                <div class="day-head">Min</div><div class="day-head">Sen</div><div class="day-head">Sel</div><div class="day-head">Rab</div><div class="day-head">Kam</div><div class="day-head">Jum</div><div class="day-head">Sab</div>
              </div>
              <div id="mainCalendar" class="calendar-grid"></div>
            </div>
            <div class="col-span-12 xl:col-span-4 space-y-6">
              <div class="card p-4">
                <h3 class="text-lg font-semibold text-slate-800 mb-1">Jadwal Detail</h3>
                <p class="text-sm text-slate-400 mb-4">Contoh booking menit fleksibel: 09:30, 13:15, 16:45</p>
                <div id="detailAgenda" class="timeline"></div>
              </div>
              <div class="card p-4">
                <h3 class="text-lg font-semibold text-slate-800 mb-4">Ketersediaan Hari Ini</h3>
                <div class="space-y-3">
                  <div class="info-card"><div class="flex items-center justify-between"><span class="text-sm text-slate-500">Tim cleaning tersedia</span><strong id="readyCleaning">5 staff</strong></div></div>
                  <div class="info-card"><div class="flex items-center justify-between"><span class="text-sm text-slate-500">Armada mobilitas</span><strong id="readyMobility">1 resource</strong></div></div>
                  <div class="info-card"><div class="flex items-center justify-between"><span class="text-sm text-slate-500">Potensi bentrok</span><strong id="conflictCount" class="text-rose-500">1 jadwal</strong></div></div>
                </div>
              </div>
            
            
        </section>

        <section id="reviews" class="page-panel">
          <div class="grid grid-cols-12 gap-6">
            <div class="col-span-12 xl:col-span-4 card p-6">
              <h3 class="text-lg font-semibold text-slate-800 mb-4">Ringkasan Review</h3>
              <div class="space-y-4">
                <div class="flex items-end justify-between">
                  <div>
                    <p id="reviewAverageRating" class="text-3xl font-bold text-slate-800">0.0</p>
                    <p class="text-sm text-slate-400">Rata-rata rating semua layanan</p>
                  </div>
                  <span class="status done" id="reviewTotalCount">0 ulasan</span>
                </div>
                <div class="star-group">
                  <svg viewBox="0 0 24 24"><path d="m12 17.27 5.18 3.05-1.39-5.91L20.5 10l-6.09-.52L12 4 9.59 9.48 3.5 10l4.71 4.41-1.39 5.91L12 17.27Z"/></svg>
                  <svg viewBox="0 0 24 24"><path d="m12 17.27 5.18 3.05-1.39-5.91L20.5 10l-6.09-.52L12 4 9.59 9.48 3.5 10l4.71 4.41-1.39 5.91L12 17.27Z"/></svg>
                  <svg viewBox="0 0 24 24"><path d="m12 17.27 5.18 3.05-1.39-5.91L20.5 10l-6.09-.52L12 4 9.59 9.48 3.5 10l4.71 4.41-1.39 5.91L12 17.27Z"/></svg>
                  <svg viewBox="0 0 24 24"><path d="m12 17.27 5.18 3.05-1.39-5.91L20.5 10l-6.09-.52L12 4 9.59 9.48 3.5 10l4.71 4.41-1.39 5.91L12 17.27Z"/></svg>
                  <svg viewBox="0 0 24 24"><path d="m12 17.27 5.18 3.05-1.39-5.91L20.5 10l-6.09-.52L12 4 9.59 9.48 3.5 10l4.71 4.41-1.39 5.91L12 17.27Z"/></svg>
                </div>
                <div class="rating-row"><span class="flex items-center gap-2">5 <span class="star-row"><svg viewBox="0 0 24 24"><path d="m12 17.27 5.18 3.05-1.39-5.91L20.5 10l-6.09-.52L12 4 9.59 9.48 3.5 10l4.71 4.41-1.39 5.91L12 17.27Z"/></svg></span></span><div class="progress"><span id="reviewBar5" style="width:0%"></span></div><span id="reviewCount5">0</span></div>
                <div class="rating-row"><span class="flex items-center gap-2">4 <span class="star-row"><svg viewBox="0 0 24 24"><path d="m12 17.27 5.18 3.05-1.39-5.91L20.5 10l-6.09-.52L12 4 9.59 9.48 3.5 10l4.71 4.41-1.39 5.91L12 17.27Z"/></svg></span></span><div class="progress"><span id="reviewBar4" style="width:0%"></span></div><span id="reviewCount4">0</span></div>
                <div class="rating-row"><span class="flex items-center gap-2">3 <span class="star-row"><svg viewBox="0 0 24 24"><path d="m12 17.27 5.18 3.05-1.39-5.91L20.5 10l-6.09-.52L12 4 9.59 9.48 3.5 10l4.71 4.41-1.39 5.91L12 17.27Z"/></svg></span></span><div class="progress"><span id="reviewBar3" style="width:0%"></span></div><span id="reviewCount3">0</span></div>
                <div class="rating-row"><span class="flex items-center gap-2">2 <span class="star-row"><svg viewBox="0 0 24 24"><path d="m12 17.27 5.18 3.05-1.39-5.91L20.5 10l-6.09-.52L12 4 9.59 9.48 3.5 10l4.71 4.41-1.39 5.91L12 17.27Z"/></svg></span></span><div class="progress"><span id="reviewBar2" style="width:0%"></span></div><span id="reviewCount2">0</span></div>
                <div class="rating-row"><span class="flex items-center gap-2">1 <span class="star-row"><svg viewBox="0 0 24 24"><path d="m12 17.27 5.18 3.05-1.39-5.91L20.5 10l-6.09-.52L12 4 9.59 9.48 3.5 10l4.71 4.41-1.39 5.91L12 17.27Z"/></svg></span></span><div class="progress"><span id="reviewBar1" style="width:0%"></span></div><span id="reviewCount1">0</span></div>
                <div class="grid grid-cols-2 gap-3 pt-2">
                  <div class="info-card bg-blue-50 border-blue-100"><p class="text-sm text-slate-500">Sudah dibalas</p><p id="reviewAnsweredCount" class="text-xl font-bold text-slate-800">0</p></div>
                  <div class="info-card"><p class="text-sm text-slate-500">Belum dibalas</p><p id="reviewPendingCount" class="text-xl font-bold text-slate-800">0</p></div>
                </div>
              </div>
            </div>
            <div class="col-span-12 xl:col-span-8 card p-6">
              <div class="toolbar mb-3">
                <div>
                  <h3 class="text-lg font-semibold text-slate-800">Review per Layanan</h3>
                  <p class="text-sm text-slate-400">Search cukup satu kolom, filter muncul saat klik ikon</p>
                </div>
                <div class="search-wrap">
                  <svg class="search w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-3.5-3.5"></path></svg>
                  <input type="text" id="reviewSearch" placeholder="Cari customer atau layanan..." class="input">
                  <button class="icon-btn toggle-filter" data-target="reviewFilters" title="Filter">
                    <svg class="w-4 h-4 text-slate-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 5h18M6 12h12M10 19h4"/></svg>
                  </button>
                </div>
              </div>
              <div id="reviewFilters" class="filter-panel">
                <div class="filter-grid mb-3">
                  <select id="reviewServiceFilter" class="select"><option value="">Semua Layanan</option><option>Deep Cleaning</option><option>Cuci & Setrika</option><option>Pindah Kos</option></select>
                  <select id="reviewReplyFilter" class="select"><option value="">Semua Balasan</option><option>Sudah dibalas</option><option>Belum dibalas</option></select>
                </div>
                <div class="flex flex-wrap gap-2">
                  <button class="star-pill" data-rating=""><svg viewBox="0 0 24 24"><path d="m12 17.27 5.18 3.05-1.39-5.91L20.5 10l-6.09-.52L12 4 9.59 9.48 3.5 10l4.71 4.41-1.39 5.91L12 17.27Z"/></svg> Semua Rating</button>
                  <button class="star-pill" data-rating="5"><svg viewBox="0 0 24 24"><path d="m12 17.27 5.18 3.05-1.39-5.91L20.5 10l-6.09-.52L12 4 9.59 9.48 3.5 10l4.71 4.41-1.39 5.91L12 17.27Z"/></svg> 5 Bintang</button>
                  <button class="star-pill" data-rating="4"><svg viewBox="0 0 24 24"><path d="m12 17.27 5.18 3.05-1.39-5.91L20.5 10l-6.09-.52L12 4 9.59 9.48 3.5 10l4.71 4.41-1.39 5.91L12 17.27Z"/></svg> 4 Bintang</button>
                  <button class="star-pill" data-rating="1-3"><svg viewBox="0 0 24 24"><path d="m12 17.27 5.18 3.05-1.39-5.91L20.5 10l-6.09-.52L12 4 9.59 9.48 3.5 10l4.71 4.41-1.39 5.91L12 17.27Z"/></svg> 1-3 Bintang</button>
                </div>
              </div>
              <div id="reviewList" class="space-y-4 mt-5"></div>
            
            
        </section>

        <section id="earnings" class="page-panel">
          <div class="grid grid-cols-12 gap-6">
            <div class="col-span-12 xl:col-span-8 card p-6">
              <div class="toolbar mb-5">
                <div>
                  <h3 class="text-lg font-semibold text-slate-800">Pendapatan Mingguan</h3>
                  <p class="text-sm text-slate-400">Statistik realtime pendapatan dan order selesai</p>
                </div>
                <button class="btn btn-soft" onclick="openDrawer()">See All Transaction</button>
              </div>
              <div id="earningBars" class="chart-bars"></div>
            </div>
            <div class="col-span-12 xl:col-span-4 space-y-6">
              <div class="card p-4">
                <h3 class="text-lg font-semibold text-slate-800 mb-4">Summary</h3>
                <div class="space-y-4">
                  <div class="flex justify-between text-sm"><span class="text-slate-500">Income minggu ini</span><strong id="summaryWeeklyIncome">Rp 0</strong></div>
                  <div class="flex justify-between text-sm"><span class="text-slate-500">Payout pending</span><strong id="summaryPendingPayout">Rp 0</strong></div>
                  <div class="flex justify-between text-sm"><span class="text-slate-500">Order selesai</span><strong id="summaryCompletedOrders">0 order</strong></div>
                  <div class="flex justify-between text-sm"><span class="text-slate-500">Average order value</span><strong id="summaryAvgOrderValue">Rp 0</strong></div>
                </div>
              </div>
              <div class="card p-4">
                <h3 class="text-lg font-semibold text-slate-800 mb-4">Detail Transaksi Terbaru</h3>
                <div id="earningTransactions" class="space-y-4"></div>
              </div>
            
            
        </section>

         <section id="profile" class="page-panel">
          <div class="space-y-5">

            <!-- HEADER / COVER -->
            <div class="profile-cover card shadow-none border-0 overflow-hidden p-5 pb-5">
              <div class="relative z-10 flex flex-wrap items-end justify-between gap-6">

                <!-- KIRI -->
                <div class="flex items-end gap-4">
                  <img src="fotofoto/mitra.jpg" onerror="this.src='https://i.pravatar.cc/140?img=12'" class="w-24 h-24 rounded-3xl object-cover border-4 border-white shadow-md">
                  
                  <div>
                    <div class="flex items-center gap-2 flex-wrap mb-2">
                      <h3 class="text-2xl font-semibold text-slate-900"><?= htmlspecialchars($profile_name) ?></h3>
                      <span class="badge"><?= htmlspecialchars($profile_badge) ?></span>
                    </div>

                    <p class="text-sm text-slate-700 max-w-2xl"><?= htmlspecialchars($deskripsi_mitra) ?></p>

                    <div class="flex flex-wrap gap-2 mt-3">
                      <span class="chip bg-white/80"><?= htmlspecialchars($no_hp) ?></span>
                      <span class="chip bg-white/80"><?= htmlspecialchars($serviceTypeSummary) ?></span>
                      <span class="chip bg-white/80"><?= htmlspecialchars($serviceLocationSummary) ?></span>
                    </div>
                  </div>
                </div>

                <!-- KANAN (STATISTIK) -->
                <div class="grid grid-cols-3 gap-4 w-full md:w-auto mt-4">
                  <div class="info-card bg-white/90">
                    <p class="small-note">Total Order</p>
                    <strong id="profileTotalOrder" class="text-xl text-slate-900">124</strong>
                  </div>

                  <div class="info-card bg-white/90">
                    <p class="small-note">Rating</p>
                    <div class="rating-inline mt-1">
                      <strong id="profileRating" class="text-xl text-slate-900">4.8</strong>
                      <span class="stars">
                        <svg viewBox="0 0 24 24"><path d="m12 17.27 5.18 3.05-1.39-5.91L20.5 10l-6.09-.52L12 4 9.59 9.48 3.5 10l4.71 4.41-1.39 5.91L12 17.27Z"/></svg>
                        <svg viewBox="0 0 24 24"><path d="m12 17.27 5.18 3.05-1.39-5.91L20.5 10l-6.09-.52L12 4 9.59 9.48 3.5 10l4.71 4.41-1.39 5.91L12 17.27Z"/></svg>
                        <svg viewBox="0 0 24 24"><path d="m12 17.27 5.18 3.05-1.39-5.91L20.5 10l-6.09-.52L12 4 9.59 9.48 3.5 10l4.71 4.41-1.39 5.91L12 17.27Z"/></svg>
                        <svg viewBox="0 0 24 24"><path d="m12 17.27 5.18 3.05-1.39-5.91L20.5 10l-6.09-.52L12 4 9.59 9.48 3.5 10l4.71 4.41-1.39 5.91L12 17.27Z"/></svg>
                        <svg viewBox="0 0 24 24"><path d="m12 17.27 5.18 3.05-1.39-5.91L20.5 10l-6.09-.52L12 4 9.59 9.48 3.5 10l4.71 4.41-1.39 5.91L12 17.27Z"/></svg>
                      </span>
                    </div>
                    <p class="small-note">Dari rating customer realtime</p>
                  </div>

                  <div class="info-card bg-white/90">
                    <p class="small-note">Repeat</p>
                    <strong id="profileRepeat" class="text-xl text-slate-900">36%</strong>
                  </div>
                </div>

              </div>
            </div>

            <!-- CONTENT GRID -->
            <div class="profile-grid mt-4">
              <div class="space-y-6">

                <!-- INFORMASI TOKO -->
                <div class="card p-4">
                  <h3 class="text-lg font-semibold text-slate-800 mb-4">Informasi Toko</h3>
                  
                  <div class="grid md:grid-cols-2 gap-4">
                    <div>
                      <label class="text-sm font-medium text-slate-700">Nama Toko</label>
                      <input class="input mt-2" value="<?= htmlspecialchars($nama_usaha) ?>" readonly>
                    </div>

                    <div>
                      <label class="text-sm font-medium text-slate-700">Nomor HP</label>
                      <input class="input mt-2" value="<?= htmlspecialchars($no_hp) ?>" readonly>
                    </div>

                    <div class="md:col-span-2">
                      <label class="text-sm font-medium text-slate-700">Deskripsi Toko</label>
                      <textarea rows="5" class="textarea mt-2" readonly><?= htmlspecialchars($deskripsi_mitra) ?></textarea>
                    </div>
                  </div>
                </div>

                <!-- AREA & LAYANAN -->
                <div class="card p-4">
                  <h3 class="text-lg font-semibold text-slate-800 mb-4">Area & Layanan</h3>

                  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="info-card">
                      <p class="text-sm text-slate-500">Area layanan utama</p>
                      <p class="font-semibold text-slate-800 mt-1"><?= htmlspecialchars($serviceLocationSummary) ?></p>
                    </div>

                    <div class="info-card">
                      <p class="text-sm text-slate-500">Sub layanan cleaning</p>
                      <p class="font-semibold text-slate-800 mt-1"><?= htmlspecialchars($services[0]['subs'] ?? '-') ?></p>
                    </div>

                    <div class="info-card">
                      <p class="text-sm text-slate-500">Jenis layanan aktif</p>
                      <p class="font-semibold text-slate-800 mt-1"><?= htmlspecialchars($serviceTypeSummary) ?></p>
                    </div>

                    <div class="info-card">
                      <p class="text-sm text-slate-500">Lokasi layanan tersimpan</p>
                      <p class="font-semibold text-slate-800 mt-1"><?= htmlspecialchars($serviceLocationSummary) ?></p>
                    </div>
                  </div>
                </div>

              </div>
            </div>

            <!-- AKSI CEPAT -->
            <div class="card p-5 mt-2">
              <div class="toolbar mb-4">
                <div>
                  <h3 class="text-lg font-semibold text-slate-800">Aksi Cepat</h3>
                  <p class="text-sm text-slate-400">Akses cepat untuk kelola profil mitra</p>
                </div>
              </div>

              <div class="quick-icons">
                <button class="quick-icon" title="Edit Profil">
                  <svg viewBox="0 0 24 24"><path d="m16.862 4.487 2.651 2.651M7 20h4l9.5-9.5a1.874 1.874 0 0 0-4-4L7 16v4Z"/></svg>
                  <span>Edit Profil</span>
                </button>

                <button class="quick-icon" title="Update Layanan">
                  <svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
                  <span>Layanan</span>
                </button>

                <button class="quick-icon" title="Atur Jadwal">
                  <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M8 2v4M16 2v4M3 10h18"/></svg>
                  <span>Jadwal</span>
                </button>

                <button class="quick-icon" title="Simpan">
                  <svg viewBox="0 0 24 24"><path d="M5 3h11l3 3v15H5z"/><path d="M9 3v6h6"/></svg>
                  <span>Simpan</span>
                </button>
              </div>
            </div>

          </div>
        </section>
      </div>
    </main>
  </div>

  <div class="drawer" id="transactionDrawer">
    <div class="drawer-panel">
      <div class="toolbar mb-6">
        <div>
          <h3 class="text-xl font-semibold text-slate-800">Detail Transaksi Tunai</h3>
          <p class="text-sm text-slate-400">Ringkasan transaksi tunai, siap disambungkan ke data realtime</p>
        </div>
        <button class="icon-btn" onclick="closeDrawer()"><svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg></button>
      </div>
      <div id="drawerTransactions" class="space-y-4"></div>
    </div>
  </div>

  <script>
    const pageButtons = document.querySelectorAll('aside button[data-page]');
    console.log('Found buttons:', pageButtons.length);
    const pagePanels = document.querySelectorAll('.page-panel');
    const pageTitle = document.getElementById('pageTitle');
    const pageTitleMap = {dashboard:'Overview',bookings:'Kelola Booking',services:'Layanan Saya',calendar:'Jadwal Booking',reviews:'Reviews',earnings:'Pendapatan',profile:'Profil Mitra'};
    pageButtons.forEach(btn => btn.addEventListener('click', () => {
      console.log('Button clicked:', btn.dataset.page);
      const page = btn.dataset.page;
      pageButtons.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      pagePanels.forEach(panel => panel.classList.remove('active'));
      document.getElementById(page).classList.add('active');
      pageTitle.textContent = pageTitleMap[page] || 'Overview';
    }));
    document.querySelectorAll('.toggle-filter').forEach(btn => btn.addEventListener('click', () => document.getElementById(btn.dataset.target).classList.toggle('active')));
    const bookings = <?php echo json_encode($bookings, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE); ?>;
    const services = <?php echo json_encode($services, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE); ?>;
    const reviews = <?php echo json_encode($reviews, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE); ?>;
    const transactions = <?php echo json_encode($transactions, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE); ?>;
    const earningsSummary = <?php echo json_encode($earningsSummary ?? []); ?>;
    const composition = <?php echo json_encode($composition ?? ['cleaning'=>0,'mobilitas'=>0,'extra'=>0,'repeat'=>0]); ?>;
    const weeklyData = <?php echo json_encode($weeklyData ?? []); ?>;
    const earningData = weeklyData;
    const state={bookingSearch:'',bookingType:'',bookingStatus:'',bookingDate:'',bookingSort:{key:'date',dir:'asc'},serviceSearch:'',serviceType:'',serviceStatus:'',serviceSort:{key:'title',dir:'asc'},reviewSearch:'',reviewService:'',reviewReply:'',reviewRating:''};
    const rupiah=n=>'Rp '+Math.abs(n).toLocaleString('id-ID');
    const statusClass=s=>({Menunggu:'pending',Diproses:'progress',Selesai:'done',Dibatalkan:'danger',Aktif:'done',Nonaktif:'neutral'})[s]||'neutral';
    const now=new Date();
    function parseBookingRange(time){
      if(!time) return null;
      const parts = time.split('-').map(p=>p.trim());
      const parseTime = str => {
        const match = str.match(/(\d{1,2}):(\d{2})/);
        if(!match) return null;
        return parseInt(match[1],10)*60 + parseInt(match[2],10);
      };
      if(parts.length===2){
        const start = parseTime(parts[0]);
        const end = parseTime(parts[1]);
        if(start===null || end===null) return null;
        return {start, end: end > start ? end : start + 60};
      }
      const start = parseTime(parts[0]);
      return start===null ? null : {start, end: start + 60};
    }
    function intervalsOverlap(a,b){
      return a && b && a.start < b.end && b.start < a.end;
    }
    function buildEvents(bookings){
      const events={};
      bookings.forEach(b=>{
        if(!b.date) return;
        const dateKey=b.date;
        const status=b.status==='Selesai'?'done':(new Date(b.date) < now?'done':'busy');
        const time=b.time|| (status==='done'?'Selesai':'09:00 - 11:00');
        const title=`${b.service} • ${b.customer}`;
        events[dateKey]=events[dateKey]||[];
        events[dateKey].push({time,title,type:status});
      });
      return events;
    }
    const events=buildEvents(bookings);
    function updateNotifications(){
      const pendingCount = bookings.filter(b=>b.status==='Menunggu' || b.status==='Diproses').length;
      const reviewCount = reviews.length;
      document.getElementById('notifBookingText').textContent = `${pendingCount} booking butuh konfirmasi`;
      document.getElementById('notifBookingDetail').textContent = `Periksa halaman booking untuk terima, ubah jadwal, atau konfirmasi status.`;
      document.getElementById('notifReviewText').textContent = `${reviewCount} review tersedia untuk ditangani`;
      document.getElementById('notifReviewDetail').textContent = `Buka tab Reviews untuk membalas dan menjaga reputasi.`;
    }
    const starRow=n=>'<div class="star-row">'+Array.from({length:n}).map(()=>'<svg viewBox="0 0 24 24"><path d="m12 17.27 5.18 3.05-1.39-5.91L20.5 10l-6.09-.52L12 4 9.59 9.48 3.5 10l4.71 4.41-1.39 5.91L12 17.27Z"/></svg>').join('')+'</div>';
    function sortRows(rows,sort){return [...rows].sort((a,b)=>{let av=a[sort.key],bv=b[sort.key];if(sort.key==='date'){av=(a.date+' '+a.time);bv=(b.date+' '+b.time);}if(typeof av==='string') av=av.toLowerCase();if(typeof bv==='string') bv=bv.toLowerCase();const cmp=av>bv?1:av<bv?-1:0;return sort.dir==='asc'?cmp:-cmp;});}
    function updateSortUI(table,key,dir){document.querySelectorAll(`.sortable[data-table="${table}"]`).forEach(th=>{th.classList.remove('asc','desc');if(th.dataset.key===key) th.classList.add(dir);});}
    function renderBars(targetId,data){
      const root=document.getElementById(targetId);
      const maxBooking=Math.max(...data.map(item=>item.booking),1);
      const maxIncome=Math.max(...data.map(item=>item.income),1);
      root.innerHTML=data.map(item=>{
        const bookingHeight=Math.round((item.booking/maxBooking)*100);
        const incomeHeight=Math.round((item.income/maxIncome)*100);
        const bookingTip=`${item.day}: ${item.booking} booking`;
        const incomeTip=`${item.day}: ${rupiah(item.income)}`;
        return `<div class="bar-col"><div class="bar-rail"><div class="bar" data-tip="${bookingTip}" style="height:${bookingHeight}%"></div><div class="bar light" data-tip="${incomeTip}" style="height:${incomeHeight}%"></div></div><span class="text-xs text-slate-400">${item.day}</span></div>`;
      }).join('');
    }
    function renderTxnCard(t){const positive=t.amount>=0;return `<div class="txn-item"><div class="flex items-center gap-3"><div class="txn-icon"><svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 1v22M17 5H9a3 3 0 0 0 0 6h6a3 3 0 1 1 0 6H6"/></svg></div><div><p class="text-sm font-semibold text-slate-800">${t.title}</p><p class="text-xs text-slate-400 mt-1">${t.subtitle}</p></div></div><strong class="text-sm ${positive?'text-emerald-500':'text-rose-500'}">${positive?'+':'-'}${rupiah(t.amount)}</strong></div>`;}
    
    function renderBookings(){
    let rows = bookings;

    // SORT
    rows = sortRows(rows, state.bookingSort);

    // RENDER
    document.getElementById('bookingTableBody').innerHTML =
        rows.map(r => {
            let actionButtons = '<button class="icon-btn" data-action="detail-booking" title="Detail">👁</button>';
            
            if (r.status === 'Menunggu') {
                actionButtons += `<button class="icon-btn" data-action="accept-booking" title="Terima" data-id="${r.id}">✔</button>`;
                actionButtons += `<button class="icon-btn" data-action="cancel-booking" title="Batal" data-id="${r.id}">✖</button>`;
            } else if (r.status === 'Diproses') {
                actionButtons += `<button class="icon-btn" data-action="complete-booking" title="Selesai" data-id="${r.id}">✓</button>`;
                actionButtons += `<button class="icon-btn" data-action="cancel-booking" title="Batal" data-id="${r.id}">✖</button>`;
            }
            
            return `
        <tr>
            <td><strong>${r.customer}</strong></td>
            <td>${r.type}</td>
            <td>${r.service}</td>
            <td>${r.extra || '-'}</td>
            <td><div class="truncate-2">${r.address || '-'}</div></td>
            <td><div class="truncate-2">${r.note || '-'}</div></td>
            <td>${new Date(r.date).toLocaleDateString('id-ID')}<div class="small-note">${r.time}</div><div class="small-note">Dipesan: ${r.orderAt}</div></td>
            <td>${r.resource || '-'}</td>
            <td>${rupiah(r.price)}</td>
            <td><span class="status ${statusClass(r.status)}">${r.status}</span></td>
            <td>
                <div class="action-group">
                    ${actionButtons}
                </div>
            </td>
        </tr>
    `;
        }).join('');

    updateSortUI('bookings', state.bookingSort.key, state.bookingSort.dir);
    }
    function renderServices(){let rows=services.filter(r=>{const q=(r.title+' '+r.subs+' '+r.location+' '+r.desc).toLowerCase();return (!state.serviceSearch||q.includes(state.serviceSearch))&&(!state.serviceType||r.type===state.serviceType)&&(!state.serviceStatus||r.status===state.serviceStatus);});rows=sortRows(rows,state.serviceSort);document.getElementById('serviceTableBody').innerHTML=rows.map(r=>`<tr><td><strong>${r.title}</strong></td><td>${r.type}</td><td class="text-blue-500 font-semibold">${rupiah(r.price)}</td><td><div class="truncate-2">${r.subs}</div></td><td>${r.location}</td><td><img class="photo-thumb" src="${r.photo}" alt="${r.title}"></td><td><div class="truncate-2">${r.desc}</div></td><td><div class="action-group"><button class="icon-btn" data-action="preview-service" title="Preview"><svg class="w-4 h-4 text-sky-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg></button><button class="icon-btn" data-action="update-service" title="Update"><svg class="w-4 h-4 text-blue-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m16.862 4.487 2.651 2.651M7 20h4l9.5-9.5a1.874 1.874 0 0 0-4-4L7 16v4Z"/></svg></button><button class="icon-btn" data-action="toggle-service" title="Nonaktifkan"><svg class="w-4 h-4 text-slate-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14"/></svg></button></div></td></tr>`).join('')||`<tr><td colspan="8" class="text-center text-slate-400">Data layanan tidak ditemukan.</td></tr>`;updateSortUI('services',state.serviceSort.key,state.serviceSort.dir);}
    function renderReviews(){let rows=reviews.filter(r=>{const q=(r.name+' '+r.service+' '+r.text).toLowerCase();const ratingOk=!state.reviewRating||(state.reviewRating==='1-3'?r.rating<=3:r.rating===Number(state.reviewRating));const replyLabel=r.replied?'Sudah dibalas':'Belum dibalas';return (!state.reviewSearch||q.includes(state.reviewSearch))&&(!state.reviewService||r.service===state.reviewService)&&(!state.reviewReply||replyLabel===state.reviewReply)&&ratingOk;});document.getElementById('reviewList').innerHTML=rows.map(r=>`<div class="review-card"><div class="flex items-start justify-between gap-3"><div class="flex gap-3"><img src="https://i.pravatar.cc/60?u=${encodeURIComponent(r.name)}" class="w-11 h-11 rounded-full object-cover"><div><div class="flex items-center gap-2 flex-wrap"><p class="font-semibold text-slate-800">${r.name}</p><span class="chip">${r.service}</span></div>${starRow(r.rating)}<p class="text-sm text-slate-500 mt-2">${r.text}</p></div></div><span class="small-note">${r.date}</span></div><div class="reply-box">${r.replied?`<p class="text-xs text-slate-400 mb-2">Balasan penyedia jasa</p><div class="p-3 rounded-xl bg-blue-50 text-sm text-slate-600">${r.reply}</div>`:`<textarea rows="3" class="textarea" placeholder="Tulis balasan untuk customer..."></textarea><div class="mt-3 flex justify-end"><button 
    class="btn btn-primary" 
    data-action="reply-review"
    data-id="${r.id}">
    Kirim Balasan
    </button></div>`}</div></div>`).join('')||`<div class="text-center text-slate-400 py-8">Review tidak ditemukan.</div>`;}
    function renderMetrics(){
        const totalIncome = <?php echo $totalIncome; ?>;
        const activeBookings = <?php echo $activeBooking; ?>;
        const completed = <?php echo $completedBooking; ?>;
        const totalServices = <?php echo count($services); ?>;
        const totalReviews = reviews.length;
        const avgRating = totalReviews > 0 ? (reviews.reduce((a,b)=>a+b.rating,0)/totalReviews).toFixed(1) : '0.0';
        const repliedCount = reviews.filter(r => r.replied).length;
        const notRepliedCount = totalReviews - repliedCount;
        const ratings = [5,4,3,2,1].map(star => reviews.filter(r => r.rating === star).length);

        document.getElementById('metricIncome').textContent = rupiah(totalIncome);
        document.getElementById('metricBooking').textContent = activeBookings;
        document.getElementById('metricCompleted').textContent = completed;
        document.getElementById('metricResource').textContent = totalServices + ' layanan';
        document.getElementById('profileTotalOrder').textContent = activeBookings + completed;
        document.getElementById('profileRating').textContent = avgRating;
        document.getElementById('donutTotal').textContent = activeBookings + completed;

        document.getElementById('summaryWeeklyIncome').textContent = rupiah(earningsSummary?.weekly_income || 0);
        document.getElementById('summaryPendingPayout').textContent = rupiah(earningsSummary?.pending_payout || 0);
        document.getElementById('summaryCompletedOrders').textContent = `${earningsSummary?.completed_orders || 0} order`;
        document.getElementById('summaryAvgOrderValue').textContent = rupiah(earningsSummary?.avg_order_value || 0);

        const orderCount = composition.orders || 0;
        document.getElementById('donutTotal').textContent = orderCount;
        const cleaningPercent = orderCount ? Math.round((composition.cleaning / orderCount) * 100) : 0;
        const mobilityPercent = orderCount ? Math.round((composition.mobilitas / orderCount) * 100) : 0;
        const extraPercent = orderCount ? Math.round((composition.extra / orderCount) * 100) : 0;
        const repeatPercent = orderCount ? Math.round((composition.repeat / orderCount) * 100) : 0;
        document.getElementById('compositionCleaning').textContent = `${cleaningPercent}%`;
        document.getElementById('compositionMobility').textContent = `${mobilityPercent}%`;
        document.getElementById('compositionExtra').textContent = `${extraPercent}%`;
        document.getElementById('compositionRepeat').textContent = `${repeatPercent}%`;

        const donut = document.querySelector('.donut');
        if (donut) {
            const start1 = 0;
            const end1 = cleaningPercent;
            const start2 = end1;
            const end2 = end1 + mobilityPercent;
            const start3 = end2;
            const end3 = end2 + extraPercent;
            const start4 = end3;
            const end4 = 100;
            donut.style.background = orderCount ?
                `conic-gradient(#60a5fa ${start1}% ${end1}%, #93c5fd ${start2}% ${end2}%, #3b82f6 ${start3}% ${end3}%, #dbeafe ${start4}% ${end4}%)`
                : '#dbeafe';
        }

        const todayKey = keyDate(now);
        const todayBookings = bookings.filter(b => b.date === todayKey);
        const todayCleaningStaff = todayBookings
            .filter(b => b.type === 'Cleaning Service')
            .reduce((sum, b) => sum + (parseInt(b.staff, 10) || 0), 0);
        const todayMobility = todayBookings.filter(b => b.type === 'Mobilitas').length;
        const conflictBookingIds = new Set();
        for (let i = 0; i < todayBookings.length; i++) {
            const aRange = parseBookingRange(todayBookings[i].time);
            for (let j = i + 1; j < todayBookings.length; j++) {
                const bRange = parseBookingRange(todayBookings[j].time);
                if (intervalsOverlap(aRange, bRange)) {
                    conflictBookingIds.add(todayBookings[i].id);
                    conflictBookingIds.add(todayBookings[j].id);
                }
            }
        }
        const conflictCount = conflictBookingIds.size;

        document.getElementById('readyCleaning').textContent = `${todayCleaningStaff} staff`;
        document.getElementById('readyMobility').textContent = `${todayMobility} resource`;
        document.getElementById('conflictCount').textContent = `${conflictCount} jadwal`;

        document.getElementById('reviewAverageRating').textContent = avgRating;
        document.getElementById('reviewTotalCount').textContent = `${totalReviews} ulasan`;
        document.getElementById('reviewAnsweredCount').textContent = repliedCount;
        document.getElementById('reviewPendingCount').textContent = notRepliedCount;

        ratings.forEach((count, index) => {
            const star = 5 - index;
            const width = totalReviews > 0 ? Math.max(4, Math.round((count / totalReviews) * 100)) : 0;
            const label = document.getElementById(`reviewBar${star}`);
            const totalLabel = document.getElementById(`reviewCount${star}`);
            if (label) label.style.width = `${width}%`;
            if (totalLabel) totalLabel.textContent = count;
        });
    }
    renderBars('weeklyBars',weeklyData);renderBars('earningBars',earningData);document.getElementById('latestTransactions').innerHTML=transactions.slice(0,2).map(renderTxnCard).join('');document.getElementById('earningTransactions').innerHTML=transactions.slice(0,3).map(renderTxnCard).join('');document.getElementById('drawerTransactions').innerHTML=transactions.map(renderTxnCard).join('');renderMetrics();updateNotifications();renderBookings();renderServices();renderReviews();
    function updateBookingStatus(id, action, btn) {
        if (!btn) return;
        btn.disabled = true;
        const originalContent = btn.innerHTML;
        btn.innerHTML = '...';
        
        fetch('../proses/prosesupdatestatus.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=${action}&id_booking=${id}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update status in the row
                const row = btn.closest('tr');
                const statusCell = row.querySelector('.status');
                const newStatus = action === 'accept' ? 'Diproses' : action === 'complete' ? 'Selesai' : 'Dibatalkan';
                statusCell.textContent = newStatus;
                statusCell.className = `status ${statusClass(newStatus)}`;
                
                // Disable buttons based on new status
                const actionGroup = row.querySelector('.action-group');
                const buttons = actionGroup.querySelectorAll('.icon-btn');
                buttons.forEach(b => {
                    if (b !== btn) b.disabled = true;
                    b.style.opacity = '0.5';
                });
                
                alert(data.message);
                
                // Refresh metrics (simple reload for now)
                location.reload();
            } else {
                alert(data.message || 'Terjadi kesalahan');
                btn.disabled = false;
                btn.innerHTML = originalContent;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Terjadi kesalahan saat mengupdate status');
            btn.disabled = false;
            btn.innerHTML = originalContent;
        });
    }
    function openDrawer(){document.getElementById('transactionDrawer').classList.add('active');} function closeDrawer(){document.getElementById('transactionDrawer').classList.remove('active');} window.openDrawer=openDrawer;window.closeDrawer=closeDrawer;document.getElementById('transactionDrawer').addEventListener('click',e=>{if(e.target.id==='transactionDrawer') closeDrawer();});
    const notifToggle=document.getElementById('notifToggle');const notifPanel=document.getElementById('notifPanel');notifToggle.addEventListener('click',()=>notifPanel.classList.toggle('active'));document.addEventListener('click',e=>{if(!notifPanel.contains(e.target)&&!notifToggle.contains(e.target)) notifPanel.classList.remove('active');});
    document.getElementById('bookingSearch').addEventListener('input',e=>{state.bookingSearch=e.target.value.toLowerCase();renderBookings();});document.getElementById('bookingTypeFilter').addEventListener('change',e=>{state.bookingType=e.target.value;renderBookings();});document.getElementById('bookingStatusFilter').addEventListener('change',e=>{state.bookingStatus=e.target.value;renderBookings();});document.getElementById('bookingDateFilter').addEventListener('change',e=>{state.bookingDate=e.target.value;renderBookings();});
    document.getElementById('serviceSearch').addEventListener('input',e=>{state.serviceSearch=e.target.value.toLowerCase();renderServices();});document.getElementById('serviceTypeFilter').addEventListener('change',e=>{state.serviceType=e.target.value;renderServices();});document.getElementById('serviceStatusFilter').addEventListener('change',e=>{state.serviceStatus=e.target.value;renderServices();});
    document.getElementById('reviewSearch').addEventListener('input',e=>{state.reviewSearch=e.target.value.toLowerCase();renderReviews();});document.getElementById('reviewServiceFilter').addEventListener('change',e=>{state.reviewService=e.target.value;renderReviews();});document.getElementById('reviewReplyFilter').addEventListener('change',e=>{state.reviewReply=e.target.value;renderReviews();});document.querySelectorAll('.star-pill').forEach(btn=>btn.addEventListener('click',()=>{state.reviewRating=btn.dataset.rating;document.querySelectorAll('.star-pill').forEach(b=>b.style.background='');btn.style.background='#fef3c7';renderReviews();}));
    document.getElementById('topGlobalSearch').addEventListener('input',e=>{const q=e.target.value.toLowerCase();state.bookingSearch=q;state.serviceSearch=q;state.reviewSearch=q;const active=document.querySelector('.page-panel.active')?.id;if(active==='bookings') renderBookings(); else if(active==='services') renderServices(); else if(active==='reviews') renderReviews();});
    document.querySelectorAll('.sortable').forEach(th=>th.addEventListener('click',()=>{const table=th.dataset.table,key=th.dataset.key;const current=table==='bookings'?state.bookingSort:state.serviceSort;current.dir=current.key===key&&current.dir==='asc'?'desc':'asc';current.key=key;table==='bookings'?renderBookings():renderServices();}));
    document.addEventListener('click',e=>{const btn=e.target.closest('[data-action]');if(!btn) return;const action=btn.dataset.action;const row=btn.closest('tr');const customer=row?.querySelector('strong')?.textContent;const service=row?.querySelector('td:nth-child(3)')?.textContent;const id=btn.dataset.id;if(action==='accept-booking' || action==='complete-booking' || action==='cancel-booking'){const actionMap={'accept-booking':'accept','complete-booking':'complete','cancel-booking':'cancel'};const actionType=actionMap[action];updateBookingStatus(id,actionType,btn);}else if(action==='detail-booking'){alert(`Detail booking untuk ${customer}:\nLayanan: ${service}\n\nFitur detail booking akan segera diimplementasikan.`);}else if(action==='preview-service'){alert(`Preview layanan: ${row?.querySelector('strong')?.textContent}\n\nModal preview foto layanan akan segera diimplementasikan.`);}else if(action==='update-service'){alert(`Update layanan: ${row?.querySelector('strong')?.textContent}\n\nRedirect ke form edit layanan akan segera diimplementasikan.`);}else if(action==='toggle-service'){alert(`Status layanan ${row?.querySelector('strong')?.textContent} telah diubah.\n\nToggle aktif/nonaktif akan segera diimplementasikan.`);}else if(action==='reply-review'){
    const reviewCard = btn.closest('.review-card');
    const textarea = reviewCard.querySelector('textarea');
    const balasan = textarea.value.trim();
    if(!balasan){
        alert('Silakan tulis balasan terlebih dahulu.');
        return;
    }
    // Submit reply
    fetch("../proses/prosesreplyreview.php", {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: new URLSearchParams({id_review: id, balasan: balasan})
    })
      .then(response => response.text())
      .then(text => {
          console.log("RAW RESPONSE:", text); // 🔥 ini penting

          const data = JSON.parse(text);
          console.log("PARSED:", data);

          if(data.success){
              alert("Berhasil");
          } else {
              alert("Gagal: " + data.message);
          }
      })
    .catch(err => {
        console.error('Error:', err);
        alert('Terjadi kesalahan saat mengirim balasan.');
    });
}else{alert(`Action: ${action} - Fitur ini akan segera diimplementasikan.`);}});
    const monthNames=['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];let miniDate=new Date(now.getFullYear(),now.getMonth(),1);let mainDate=new Date(now.getFullYear(),now.getMonth(),1);let selectedDate=new Date(now);
    function keyDate(date){const y=date.getFullYear(),m=String(date.getMonth()+1).padStart(2,'0'),d=String(date.getDate()).padStart(2,'0');return `${y}-${m}-${d}`}function sameDay(a,b){return keyDate(a)===keyDate(b)}function renderMiniCalendar(){const grid=document.getElementById('miniCalendar');document.getElementById('miniMonthLabel').textContent=`${monthNames[miniDate.getMonth()]} ${miniDate.getFullYear()}`;const first=new Date(miniDate.getFullYear(),miniDate.getMonth(),1);const start=new Date(first);start.setDate(first.getDate()-first.getDay());grid.innerHTML='';for(let i=0;i<42;i++){const current=new Date(start);current.setDate(start.getDate()+i);const dateKey=keyDate(current);const inMonth=current.getMonth()===miniDate.getMonth();const cls=['mini-day'];if(!inMonth) cls.push('muted');if(sameDay(current,now)) cls.push('today');if(sameDay(current,selectedDate)) cls.push('selected');const hasEvent=events[dateKey]?.length;grid.innerHTML+=`<button class="${cls.join(' ')}" onclick="pickDate('${dateKey}')"><span>${current.getDate()}</span>${hasEvent?'<span class="dot"></span>':'<span style="height:9px"></span>'}</button>`;} }function renderMainCalendar(){const root=document.getElementById('mainCalendar');document.getElementById('calendarMonthLabel').textContent=`${monthNames[mainDate.getMonth()]} ${mainDate.getFullYear()}`;const first=new Date(mainDate.getFullYear(),mainDate.getMonth(),1);const start=new Date(first);start.setDate(first.getDate()-first.getDay());root.innerHTML='';for(let i=0;i<42;i++){const current=new Date(start);current.setDate(start.getDate()+i);const dateKey=keyDate(current);const event=events[dateKey]?.[0];const classes=['day-cell'];if(current.getMonth()!==mainDate.getMonth()) classes.push('opacity-45');if(sameDay(current,now)) classes.push('today');if(sameDay(current,selectedDate)) classes.push('selected');root.innerHTML+=`<button class="${classes.join(' ')}" onclick="pickDate('${dateKey}')"><div class="day-num">${current.getDate()}</div>${event?`<div class="event-pill">${event.title}</div>`:`<div class="text-[11px] text-slate-300 mt-6">Kosong</div>`}</button>`;} }function renderAgenda(){const list=events[keyDate(selectedDate)]||[];const html=(list.length?list:[{time:'Belum ada booking',title:'Tanggal ini masih kosong',type:'free'}]).map(item=>`<div class="slot-card ${item.type==='busy'?'busy':item.type==='conflict'?'conflict':''}"><div><div class="font-semibold text-slate-800">${item.time}</div><div class="text-sm text-slate-500 mt-1">${item.title}</div></div><span class="status ${item.type==='busy'?'progress':item.type==='conflict'?'danger':'neutral'}">${item.type==='busy'?'Terisi':item.type==='conflict'?'Bentrok':'Tersedia'}</span></div>`).join('');document.getElementById('selectedDayAgenda').innerHTML=html;document.getElementById('detailAgenda').innerHTML=html;}function pickDate(dateKey){selectedDate=new Date(dateKey+'T00:00:00');miniDate=new Date(selectedDate.getFullYear(),selectedDate.getMonth(),1);mainDate=new Date(selectedDate.getFullYear(),selectedDate.getMonth(),1);renderMiniCalendar();renderMainCalendar();renderAgenda();}window.pickDate=pickDate;document.getElementById('miniPrev').onclick=()=>{miniDate.setMonth(miniDate.getMonth()-1);renderMiniCalendar();};document.getElementById('miniNext').onclick=()=>{miniDate.setMonth(miniDate.getMonth()+1);renderMiniCalendar();};document.getElementById('miniTodayBtn').onclick=()=>pickDate(keyDate(now));document.getElementById('calendarPrev').onclick=()=>{mainDate.setMonth(mainDate.getMonth()-1);renderMainCalendar();};document.getElementById('calendarNext').onclick=()=>{mainDate.setMonth(mainDate.getMonth()+1);renderMainCalendar();};document.getElementById('calendarTodayBtn').onclick=()=>pickDate(keyDate(now));renderMiniCalendar();renderMainCalendar();renderAgenda();
  </script>

</body>
</html>
<?php ob_end_flush(); ?>
