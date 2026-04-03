<?php
$pageTitle = 'Dashboard Admin Pusat';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

checkRole([ROLE_ADMIN_PUSAT]);

$stats = getDashboardStatsPusat();
$penjualan6Bulan = getPenjualan6Bulan();
$produkTerlaris = getProdukTerlaris(5);
$statusStok = getStatusStokBahanBaku();
$pesananPending = getPesananPending();
$penjualanCabang = getPenjualanPerCabang();

require_once __DIR__ . '/../includes/header.php';

// Get current time for greeting
$hour = date('H');
$greeting = $hour < 12 ? 'Selamat Pagi' : ($hour < 18 ? 'Selamat Siang' : 'Selamat Malam');
$currentDate = date('l, d F Y');
?>

<!-- Link Modern Dashboard CSS -->
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/modern-dashboard.css">

<!-- Greeting Section - Compact -->
<div class="greeting-section animate-fade-in-up" style="padding: 1.25rem 1.5rem; margin-bottom: 1.25rem;">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="greeting-title" style="font-size: 1.5rem; margin-bottom: 0.25rem;"><?= $greeting ?>, Admin Pusat 👋</h1>
            <p class="greeting-subtitle" style="margin: 0; font-size: 0.875rem;"><?= $currentDate ?></p>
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

<!-- Stats Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <!-- Total Penjualan Bulan Ini -->
    <div class="stat-card animate-fade-in-up" style="animation-delay: 0.1s;">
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
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
        </div>
    </div>

    <!-- Penjualan Hari Ini -->
    <div class="stat-card animate-fade-in-up" style="animation-delay: 0.2s;">
        <div class="flex items-center justify-between">
            <div class="flex-1">
                <p class="stat-label">Penjualan Hari Ini</p>
                <p class="stat-value"><?= formatRupiah($stats['penjualan_hari_ini']) ?></p>
                <p class="text-sm text-gray-500 mt-2 font-medium">Semua gerobak</p>
            </div>
            <div class="stat-icon">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2z"></path>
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
                <p class="text-sm text-gray-500 mt-2 font-medium">Lokasi aktif</p>
            </div>
            <div class="stat-icon">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                </svg>
            </div>
        </div>
    </div>

    <!-- Total Produk -->
    <div class="stat-card animate-fade-in-up" style="animation-delay: 0.4s;">
        <div class="flex items-center justify-between">
            <div class="flex-1">
                <p class="stat-label">Total Produk</p>
                <p class="stat-value"><?= $stats['total_produk'] ?></p>
                <p class="text-sm text-gray-500 mt-2 font-medium">Produk aktif</p>
            </div>
            <div class="stat-icon">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                </svg>
            </div>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
    <!-- Grafik Penjualan 6 Bulan -->
    <div class="lg:col-span-2 chart-container animate-fade-in-up" style="animation-delay: 0.5s;">
        <h3 class="chart-title">Penjualan 6 Bulan Terakhir</h3>
        <canvas id="chartPenjualan" height="120"></canvas>
    </div>

    <!-- Produk Terlaris -->
    <div class="chart-container animate-fade-in-up" style="animation-delay: 0.6s;">
        <h3 class="chart-title">Produk Terlaris</h3>
        <div class="space-y-4">
            <?php foreach ($produkTerlaris as $index => $produk): ?>
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="product-rank">
                        <?= $index + 1 ?>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-gray-900"><?= htmlspecialchars($produk['nama']) ?></p>
                        <p class="text-xs text-gray-500 font-medium"><?= htmlspecialchars($produk['kode']) ?></p>
                    </div>
                </div>
                <span class="text-sm font-bold" style="color: var(--accent-gold-dark);"><?= number_format($produk['total_terjual']) ?> cup</span>
            </div>
            <?php endforeach; ?>
            <?php if (empty($produkTerlaris)): ?>
            <p class="text-sm text-gray-500 text-center py-8">Belum ada data penjualan</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    <!-- Status Stok Bahan Baku -->
    <div class="chart-container animate-fade-in-up" style="animation-delay: 0.7s;">
        <h3 class="chart-title">Status Stok Bahan Baku</h3>
        <div class="overflow-x-auto">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th>Bahan</th>
                        <th>Stok</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $displayStok = array_slice($statusStok, 0, 8);
                    foreach ($displayStok as $stok): 
                        $badgeClass = match($stok['status_stok']) {
                            'habis' => 'badge-danger',
                            'rendah' => 'badge-warning',
                            'perlu_restok' => 'badge-warning',
                            default => 'badge-success'
                        };
                        $statusText = match($stok['status_stok']) {
                            'habis' => 'Habis',
                            'rendah' => 'Rendah',
                            'perlu_restok' => 'Perlu Restok',
                            default => 'Aman'
                        };
                    ?>
                    <tr>
                        <td class="font-medium"><?= htmlspecialchars($stok['nama']) ?></td>
                        <td><?= number_format($stok['stok_saat_ini']) ?> <?= htmlspecialchars($stok['satuan']) ?></td>
                        <td>
                            <span class="modern-badge <?= $badgeClass ?>">
                                <?= $statusText ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <a href="<?= APP_URL ?>/admin-pusat/stok-pusat.php" class="block text-center font-semibold text-sm mt-4 hover:underline" style="color: var(--accent-gold-dark);">
            Lihat Semua Stok →
        </a>
    </div>

    <!-- Penjualan Per Cabang -->
    <div class="chart-container animate-fade-in-up" style="animation-delay: 0.8s;">
        <h3 class="chart-title">Penjualan Per Cabang (Bulan Ini)</h3>
        <canvas id="chartCabang" height="200"></canvas>
    </div>
</div>

<!-- Pesanan Stok Pending -->
<?php if (!empty($pesananPending)): ?>
<div class="chart-container animate-fade-in-up" style="animation-delay: 0.9s;">
    <div class="flex items-center justify-between mb-4">
        <h3 class="chart-title mb-0">Pesanan Stok Menunggu Persetujuan</h3>
        <span class="modern-badge badge-gold">
            <?= count($pesananPending) ?> pesanan
        </span>
    </div>
    <div class="overflow-x-auto">
        <table class="modern-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Pemesan</th>
                    <th>Tanggal</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pesananPending as $pesanan): ?>
                <tr>
                    <td class="font-semibold"><?= htmlspecialchars($pesanan['kode_pesanan']) ?></td>
                    <td>
                        <?= $pesanan['tipe_pemesan'] === 'cabang' 
                            ? htmlspecialchars($pesanan['cabang_nama']) 
                            : htmlspecialchars($pesanan['mitra_nama']) ?>
                    </td>
                    <td><?= formatTanggal($pesanan['tanggal_pesan']) ?></td>
                    <td>
                        <a href="<?= APP_URL ?>/admin-pusat/pesanan-stok.php?id=<?= $pesanan['id'] ?>" 
                           class="font-semibold text-sm hover:underline" style="color: var(--accent-gold-dark);">
                            Proses →
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<script>
// Modern Chart Colors
const modernColors = {
    gold: '#E8B44A',
    goldLight: '#F4D58D',
    goldDark: '#D4A03A',
    success: '#7FB069',
    warning: '#F4A261',
    danger: '#E76F51',
    info: '#8AAAE5',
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
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: 'rgba(45, 45, 45, 0.95)',
                titleColor: '#fff',
                bodyColor: '#fff',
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
                grid: {
                    color: 'rgba(232, 180, 74, 0.1)',
                    drawBorder: false
                },
                ticks: {
                    precision: 0,
                    color: '#6B6B6B',
                    font: {
                        family: 'Inter',
                        size: 11
                    },
                    callback: function(value) {
                        if (value >= 1000000) return 'Rp ' + (value / 1000000).toFixed(1) + 'jt';
                        return 'Rp ' + value.toLocaleString('id-ID');
                    }
                }
            },
            x: {
                grid: {
                    display: false,
                    drawBorder: false
                },
                ticks: {
                    color: '#6B6B6B',
                    font: {
                        family: 'Inter',
                        size: 11
                    }
                }
            }
        }
    }
});

// Chart Penjualan Per Cabang
const ctxCabang = document.getElementById('chartCabang').getContext('2d');
new Chart(ctxCabang, {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($penjualanCabang, 'cabang')) ?>,
        datasets: [{
            label: 'Total Penjualan',
            data: <?= json_encode(array_column($penjualanCabang, 'total')) ?>,
            backgroundColor: [
                modernColors.gold,
                modernColors.success,
                modernColors.info,
                modernColors.warning
            ],
            borderRadius: 10,
            borderSkipped: false
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: 'rgba(45, 45, 45, 0.95)',
                titleColor: '#fff',
                bodyColor: '#fff',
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
                grid: {
                    color: 'rgba(232, 180, 74, 0.1)',
                    drawBorder: false
                },
                ticks: {
                    precision: 0,
                    color: '#6B6B6B',
                    font: {
                        family: 'Inter',
                        size: 11
                    },
                    callback: function(value) {
                        if (value >= 1000000) return 'Rp ' + (value / 1000000).toFixed(1) + 'jt';
                        return 'Rp ' + value.toLocaleString('id-ID');
                    }
                }
            },
            x: {
                grid: {
                    display: false,
                    drawBorder: false
                },
                ticks: {
                    color: '#6B6B6B',
                    font: {
                        family: 'Inter',
                        size: 11
                    }
                }
            }
        }
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
