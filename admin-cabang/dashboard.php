<?php
$pageTitle = 'Dashboard Admin Cabang';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

checkRole([ROLE_ADMIN_CABANG]);
validateUserRelation(); // Ensure cabang_id exists

$cabangId = $_SESSION['cabang_id'];
$db = db();

// Get stats
$stats = getDashboardStatsCabang($cabangId);
$penjualan6Bulan = getPenjualan6Bulan(); // Already isolated by role in functions

// Get gerobak list for ranking
$stmt = $db->prepare("SELECT * FROM gerobak WHERE cabang_id = ? AND status = 'aktif' ORDER BY nama");
$stmt->execute([$cabangId]);
$gerobakList = $stmt->fetchAll();

// Get stok cabang rendah
$stmt = $db->prepare("
    SELECT bb.nama, sc.jumlah, bb.stok_minimum, s.nama as satuan
    FROM stok_cabang sc
    JOIN bahan_baku bb ON sc.bahan_baku_id = bb.id
    JOIN satuan s ON bb.satuan_id = s.id
    WHERE sc.cabang_id = ? AND sc.jumlah < bb.stok_minimum
    ORDER BY sc.jumlah ASC
    LIMIT 5
");
$stmt->execute([$cabangId]);
$stokRendah = $stmt->fetchAll();


require_once __DIR__ . '/../includes/header.php';

// Get current time for greeting
$hour = date('H');
$greetingText = $hour < 12 ? 'Selamat Pagi' : ($hour < 18 ? 'Selamat Siang' : 'Selamat Malam');
$currentDate = date('l, d F Y');
?>

<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/modern-dashboard.css">

<!-- Greeting Section -->
<div class="greeting-section animate-fade-in-up" style="padding: 1.25rem 1.5rem; margin-bottom: 1.25rem;">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="greeting-title" style="font-size: 1.5rem; margin-bottom: 0.25rem;"><?= $greetingText ?>, <?= htmlspecialchars($_SESSION['nama']) ?> 👋</h1>
            <p class="greeting-subtitle" style="margin: 0; font-size: 0.875rem;"><?= htmlspecialchars($_SESSION['cabang_nama']) ?> • <?= $currentDate ?></p>
        </div>
        <div class="hidden md:block">
            <div class="stat-icon" style="width: 50px; height: 50px;">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                </svg>
            </div>
        </div>
    </div>
</div>

<!-- Stats Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <!-- Penjualan Hari Ini -->
    <div class="stat-card animate-fade-in-up" style="animation-delay: 0.1s;">
        <div class="flex items-center justify-between">
            <div class="flex-1">
                <p class="stat-label">Penjualan Hari Ini</p>
                <p class="stat-value"><?= formatRupiah($stats['penjualan_hari_ini']) ?></p>
                <p class="text-sm text-gray-500 mt-2 font-medium">Semua gerobak cabang</p>
            </div>
            <div class="stat-icon">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
        </div>
    </div>

    <!-- Penjualan Bulan Ini -->
    <div class="stat-card animate-fade-in-up" style="animation-delay: 0.2s;">
        <div class="flex items-center justify-between">
            <div class="flex-1">
                <p class="stat-label">Penjualan Bulan Ini</p>
                <p class="stat-value"><?= formatRupiah($stats['penjualan_bulan_ini']) ?></p>
                <p class="stat-change <?= $stats['pertumbuhan'] >= 0 ? 'positive' : 'negative' ?>">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="<?= $stats['pertumbuhan'] >= 0 ? 'M13 7h8m0 0v8m0-8l-8 8-4-4-6 6' : 'M13 17h8m0 0V9m0 8l-8-8-4 4-6-6' ?>"></path>
                    </svg>
                    <?= $stats['pertumbuhan'] >= 0 ? '+' : '' ?><?= $stats['pertumbuhan'] ?>% vs bulan lalu
                </p>
            </div>
            <div class="stat-icon">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                </svg>
            </div>
        </div>
    </div>

    <!-- Total Gerobak -->
    <div class="stat-card animate-fade-in-up" style="animation-delay: 0.3s;">
        <div class="flex items-center justify-between">
            <div class="flex-1">
                <p class="stat-label">Total Gerobak</p>
                <p class="stat-value"><?= $stats['total_gerobak'] ?></p>
                <p class="text-sm text-gray-500 mt-2 font-medium">Gerobak aktif</p>
            </div>
            <div class="stat-icon">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                </svg>
            </div>
        </div>
    </div>

    <!-- Stok Rendah -->
    <div class="stat-card animate-fade-in-up" style="animation-delay: 0.4s;">
        <div class="flex items-center justify-between">
            <div class="flex-1">
                <p class="stat-label">Stok Rendah</p>
                <p class="stat-value" style="color: <?= $stats['stok_rendah'] > 0 ? 'var(--color-danger)' : 'var(--color-success)' ?>"><?= $stats['stok_rendah'] ?> Items</p>
                <p class="text-sm text-gray-500 mt-2 font-medium">Perlu perhatian</p>
            </div>
            <div class="stat-icon" style="background: <?= $stats['stok_rendah'] > 0 ? 'rgba(231, 111, 81, 0.1)' : 'rgba(127, 176, 105, 0.1)' ?>; border-color: <?= $stats['stok_rendah'] > 0 ? 'rgba(231, 111, 81, 0.2)' : 'rgba(127, 176, 105, 0.2)' ?>">
                <svg fill="none" stroke="<?= $stats['stok_rendah'] > 0 ? 'var(--color-danger)' : 'var(--color-success)' ?>" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
            </div>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    <!-- Grafik Penjualan 6 Bulan -->
    <div class="lg:col-span-2 chart-container animate-fade-in-up" style="animation-delay: 0.5s;">
        <h3 class="chart-title">Penjualan Cabang (6 Bulan)</h3>
        <canvas id="chartPenjualan" height="130"></canvas>
    </div>

    <!-- Warning Stok Rendah -->
    <div class="chart-container animate-fade-in-up" style="animation-delay: 0.6s;">
        <div class="flex items-center justify-between mb-4">
            <h3 class="chart-title mb-0">Peringatan Stok Rendah</h3>
            <a href="<?= APP_URL ?>/admin-cabang/stok-cabang.php" class="text-sm font-semibold hover:underline" style="color: var(--accent-gold-dark);">
                Lihat Semua Stok →
            </a>
        </div>
        
        <?php if (!empty($stokRendah)): ?>
        <div class="space-y-3">
            <?php foreach ($stokRendah as $stok): ?>
            <div class="flex items-center justify-between p-3 border border-red-100 rounded-xl" style="background: var(--color-danger-bg);">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-white flex items-center justify-center text-red-500 shadow-sm">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-gray-900"><?= htmlspecialchars($stok['nama']) ?></p>
                        <p class="text-[10px] text-gray-500">Min: <?= $stok['stok_minimum'] ?> <?= $stok['satuan'] ?></p>
                    </div>
                </div>
                <div class="text-right">
                    <span class="text-sm font-black text-red-600 block leading-tight"><?= $stok['jumlah'] ?> <?= $stok['satuan'] ?></span>
                    <span class="text-[9px] uppercase font-bold text-red-500">Restock</span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="text-center py-10">
            <div class="w-16 h-16 bg-green-100 text-green-600 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
            </div>
            <p class="text-gray-500 font-medium">Semua stok dalam kondisi aman</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
const modernColors = {
    gold: '#E8B44A',
    goldLight: '#F4D58D',
    success: '#7FB069',
    danger: '#E76F51',
    charcoal: '#2D2D2D'
};

// Chart Penjualan 6 Bulan
const ctxPenjualan = document.getElementById('chartPenjualan').getContext('2d');
new Chart(ctxPenjualan, {
    type: 'line',
    data: {
        labels: <?= json_encode(array_column($penjualan6Bulan, 'label')) ?>,
        datasets: [{
            label: 'Penjualan Cabang',
            data: <?= json_encode(array_column($penjualan6Bulan, 'total')) ?>,
            borderColor: modernColors.gold,
            backgroundColor: 'rgba(232, 180, 74, 0.1)',
            fill: true,
            tension: 0.4,
            borderWidth: 3,
            pointBackgroundColor: modernColors.gold,
            pointBorderColor: '#fff',
            pointBorderWidth: 2,
            pointRadius: 4,
            pointHoverRadius: 6
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: 'rgba(45, 45, 45, 0.95)',
                padding: 12,
                borderColor: modernColors.gold,
                borderWidth: 1,
                displayColors: false,
                callbacks: {
                    label: function(context) {
                        return 'Rp ' + context.parsed.y.toLocaleString('id-ID');
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                suggestedMax: 1000000,
                grid: { color: 'rgba(232, 180, 74, 0.05)' },
                ticks: {
                    precision: 0,
                    callback: function(value) {
                        if (value >= 1000000) return 'Rp ' + (value/1000000).toFixed(1) + 'jt';
                        return 'Rp ' + value.toLocaleString('id-ID');
                    }
                }
            },
            x: { grid: { display: false } }
        }
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
