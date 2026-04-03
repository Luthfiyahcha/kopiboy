<?php
$pageTitle = 'Dashboard Owner';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

checkRole([ROLE_OWNER]);

$db = db();

// Get overall stats
$stats = getDashboardStatsPusat();
$penjualan6Bulan = getPenjualan6Bulan();
$penjualanCabang = getPenjualanPerCabang();

// Get stok pusat total
$stmt = $db->query("SELECT SUM(jumlah) as total FROM stok_pusat");
$totalStokPusat = $stmt->fetch()['total'] ?? 0;

require_once __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/modern-dashboard.css">

<!-- Greeting Section - Compact -->
<div class="greeting-section animate-fade-in-up" style="padding: 1.25rem 1.5rem; margin-bottom: 1.25rem;">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="greeting-title" style="font-size: 1.5rem; margin-bottom: 0.25rem;">Selamat Datang, Owner! 👋</h1>
            <p class="greeting-subtitle" style="margin: 0; font-size: 0.875rem;"><?= date('l, d F Y') ?></p>
        </div>
        <div class="hidden md:block">
            <div class="stat-icon" style="width: 50px; height: 50px;">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                </svg>
            </div>
        </div>
    </div>
</div>

<!-- Stats Cards - Compact -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="stat-card animate-fade-in-up" style="animation-delay: 0.1s; padding: 1rem;">
        <div class="flex items-center justify-between">
            <div class="flex-1">
                <p class="stat-label" style="font-size: 0.7rem;">Omzet Bulan Ini</p>
                <p class="stat-value" style="font-size: 1.15rem; margin: 0.2rem 0;"><?= formatRupiah($stats['penjualan_bulan_ini']) ?></p>
                <p class="stat-change <?= $stats['pertumbuhan'] >= 0 ? 'positive' : 'negative' ?>" style="font-size: 0.75rem;">
                    <?= $stats['pertumbuhan'] >= 0 ? '+' : '' ?><?= $stats['pertumbuhan'] ?>%
                </p>
            </div>
            <div class="stat-icon" style="width: 44px; height: 44px;">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
        </div>
    </div>
    
    <div class="stat-card animate-fade-in-up" style="animation-delay: 0.2s; padding: 1rem;">
        <div class="flex items-center justify-between">
            <div class="flex-1">
                <p class="stat-label" style="font-size: 0.7rem;">Omzet Hari Ini</p>
                <p class="stat-value" style="font-size: 1.15rem; margin: 0.2rem 0;"><?= formatRupiah($stats['penjualan_hari_ini']) ?></p>
                <p class="text-[0.7rem] text-gray-500 font-medium">Semua gerobak</p>
            </div>
            <div class="stat-icon" style="width: 44px; height: 44px;">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2z"></path>
                </svg>
            </div>
        </div>
    </div>
    
    <div class="stat-card animate-fade-in-up" style="animation-delay: 0.3s; padding: 1rem;">
        <div class="flex items-center justify-between">
            <div class="flex-1">
                <p class="stat-label" style="font-size: 0.7rem;">Stok Pusat</p>
                <p class="stat-value" style="font-size: 1.15rem; margin: 0.2rem 0;"><?= number_format($totalStokPusat) ?></p>
                <p class="text-[0.7rem] text-gray-500 font-medium">Unit bahan</p>
            </div>
            <div class="stat-icon" style="width: 44px; height: 44px;">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                </svg>
            </div>
        </div>
    </div>
    
    <div class="stat-card animate-fade-in-up" style="animation-delay: 0.4s; padding: 1rem;">
        <div class="flex items-center justify-between">
            <div class="flex-1">
                <p class="stat-label" style="font-size: 0.7rem;">Total Gerobak</p>
                <p class="stat-value" style="font-size: 1.15rem; margin: 0.2rem 0;"><?= $stats['total_gerobak'] ?></p>
                <p class="text-[0.7rem] text-gray-500 font-medium">Lokasi aktif</p>
            </div>
            <div class="stat-icon" style="width: 44px; height: 44px;">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                </svg>
            </div>
        </div>
    </div>
</div>

<!-- Main Content Grid 2:1 -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
    <!-- Penjualan - Takes 2/3 -->
    <div class="lg:col-span-2 chart-container animate-fade-in-up" style="animation-delay: 0.5s; padding: 1.5rem;">
        <h3 class="chart-title" style="margin-bottom: 1.5rem;">Penjualan 6 Bulan (Seluruh Cabang)</h3>
        <div style="position: relative; height: 300px;">
            <canvas id="chartPenjualan"></canvas>
        </div>
    </div>

    <!-- Ranking Cabang - Takes 1/3 -->
    <div class="chart-container animate-fade-in-up" style="animation-delay: 0.6s; padding: 1.5rem;">
        <h3 class="chart-title mb-4">Rekap Penjualan Cabang</h3>
        <div class="space-y-3">
            <?php foreach (array_slice($penjualanCabang, 0, 5) as $index => $cabang): ?>
            <div class="flex items-center justify-between p-3 rounded-xl hover:bg-amber-50/50 transition-all border border-transparent hover:border-amber-100">
                <div class="flex items-center gap-3">
                    <div class="product-rank" style="width: 30px; height: 30px; font-size: 0.8rem;">
                        <?= $index + 1 ?>
                    </div>
                    <div>
                        <p class="text-sm font-bold text-gray-900"><?= htmlspecialchars($cabang['cabang']) ?></p>
                        <p class="text-[10px] text-gray-500 font-medium uppercase tracking-wider">Bulan Ini</p>
                    </div>
                </div>
                <span class="text-sm font-black" style="color: var(--accent-gold-dark);"><?= formatRupiah($cabang['total']) ?></span>
            </div>
            <?php endforeach; ?>
            
            <?php if (empty($penjualanCabang)): ?>
            <p class="text-sm text-gray-500 text-center py-8">Belum ada data penjualan</p>
            <?php endif; ?>
        </div>
        
        <div class="mt-6 pt-4 border-t border-gray-100">
            <a href="<?= APP_URL ?>/owner/laporan.php" class="w-full btn-modern btn-primary text-center block text-sm py-2">
                Lihat Laporan Lengkap
            </a>
        </div>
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
            label: 'Total Penjualan',
            data: <?= json_encode(array_column($penjualan6Bulan, 'total')) ?>,
            borderColor: modernColors.gold,
            backgroundColor: 'rgba(232, 180, 74, 0.1)',
            fill: true,
            tension: 0.4,
            borderWidth: 3,
            pointBackgroundColor: modernColors.gold,
            pointBorderColor: '#fff',
            pointBorderWidth: 2,
            pointRadius: 5,
            pointHoverRadius: 7
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false, // Let the container handle height
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: 'rgba(45, 45, 45, 0.95)',
                padding: 12,
                titleColor: modernColors.goldLight,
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
                    font: { size: 10 },
                    callback: function(value) {
                        if (value >= 1000000) return 'Rp ' + (value/1000000).toFixed(1) + 'jt';
                        return 'Rp ' + value.toLocaleString('id-ID');
                    }
                }
            },
            x: { 
                grid: { display: false },
                ticks: { font: { size: 10 } }
            }
        }
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
