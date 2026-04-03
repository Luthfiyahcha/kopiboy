<?php
require_once '../config/config.php';
require_once '../includes/auth.php';

checkRole(['mitra']);

$pdo = db();

$user_id = $_SESSION['user_id'];
$mitra_id = $_SESSION['mitra_id'] ?? null;

$bulan = $_GET['bulan'] ?? date('Y-m');

$penjualan = $pdo->prepare("
    SELECT p.*, dp.produk_id, dp.jumlah_terjual, dp.harga_satuan, dp.subtotal, pr.nama as nama_produk
    FROM penjualan p 
    JOIN detail_penjualan dp ON p.id = dp.penjualan_id
    JOIN produk pr ON dp.produk_id = pr.id 
    WHERE p.mitra_id = ? AND DATE_FORMAT(p.tanggal, '%Y-%m') = ?
    ORDER BY p.tanggal DESC
");
$penjualan->execute([$mitra_id, $bulan]);
$penjualan_list = $penjualan->fetchAll();

$summary = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT p.id) as jumlah_transaksi,
        COALESCE(SUM(p.total_penjualan), 0) as total_penjualan,
        COALESCE(SUM(dp.jumlah_terjual), 0) as total_produk
    FROM penjualan p
    LEFT JOIN detail_penjualan dp ON p.id = dp.penjualan_id
    WHERE p.mitra_id = ? AND DATE_FORMAT(p.tanggal, '%Y-%m') = ?
");
$summary->execute([$mitra_id, $bulan]);
$summary_data = $summary->fetch();

$per_produk = $pdo->prepare("
    SELECT pr.nama as nama_produk, SUM(dp.jumlah_terjual) as qty, SUM(dp.subtotal) as total
    FROM penjualan p 
    JOIN detail_penjualan dp ON p.id = dp.penjualan_id
    JOIN produk pr ON dp.produk_id = pr.id 
    WHERE p.mitra_id = ? AND DATE_FORMAT(p.tanggal, '%Y-%m') = ?
    GROUP BY dp.produk_id, pr.nama
    ORDER BY total DESC
");
$per_produk->execute([$mitra_id, $bulan]);
$produk_data = $per_produk->fetchAll();

$harian = $pdo->prepare("
    SELECT DATE(tanggal) as tgl, COALESCE(SUM(total_penjualan), 0) as total
    FROM penjualan
    WHERE mitra_id = ? AND DATE_FORMAT(tanggal, '%Y-%m') = ?
    GROUP BY DATE(tanggal)
    ORDER BY tgl ASC
");
$harian->execute([$mitra_id, $bulan]);
$harian_data = $harian->fetchAll();

$pageTitle = "Laporan Penjualan";
include '../includes/header.php';
?>

<div class="max-w-7xl mx-auto">
    <!-- Modern header -->
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-800">Laporan Penjualan</h1>
        <p class="text-gray-500 text-sm">Analisis performa penjualan bulanan Anda</p>
    </div>

    <!-- Filter -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
        <form method="GET" class="flex flex-wrap items-end gap-4">
            <div class="flex-1 min-w-[200px]">
                <label class="block text-sm font-medium text-gray-700 mb-2">Pilih Bulan</label>
                <input type="month" name="bulan" class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-amber-500 focus:border-transparent transition" value="<?= $bulan ?>">
            </div>
            <button type="submit" class="bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-white font-semibold py-3 px-6 rounded-xl transition-all duration-200 flex items-center gap-2 shadow-lg shadow-amber-500/30">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                Tampilkan
            </button>
        </form>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
        <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-2xl p-6 text-white shadow-xl shadow-blue-500/30">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-blue-100 text-sm font-medium">Total Penjualan</p>
                    <p class="text-3xl font-bold mt-1"><?= formatRupiah($summary_data['total_penjualan']) ?></p>
                    <p class="text-blue-200 text-xs mt-2"><?= date('F Y', strtotime($bulan . '-01')) ?></p>
                </div>
                <div class="bg-white/20 rounded-2xl p-4">
                    <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
        </div>
        <div class="bg-gradient-to-br from-emerald-500 to-green-600 rounded-2xl p-6 text-white shadow-xl shadow-emerald-500/30">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-emerald-100 text-sm font-medium">Jumlah Transaksi</p>
                    <p class="text-3xl font-bold mt-1"><?= $summary_data['jumlah_transaksi'] ?></p>
                    <p class="text-emerald-200 text-xs mt-2">Total transaksi</p>
                </div>
                <div class="bg-white/20 rounded-2xl p-4">
                    <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                </div>
            </div>
        </div>
        <div class="bg-gradient-to-br from-cyan-500 to-blue-600 rounded-2xl p-6 text-white shadow-xl shadow-cyan-500/30">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-cyan-100 text-sm font-medium">Produk Terjual</p>
                    <p class="text-3xl font-bold mt-1"><?= $summary_data['total_produk'] ?></p>
                    <p class="text-cyan-200 text-xs mt-2">Total unit</p>
                </div>
                <div class="bg-white/20 rounded-2xl p-4">
                    <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <!-- Chart Harian -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100">
                <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                    <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"/>
                    </svg>
                    Penjualan Harian
                </h3>
            </div>
            <div class="p-6">
                <canvas id="chartHarian" height="250"></canvas>
            </div>
        </div>
        
        <!-- Chart per Produk -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100">
                <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                    <svg class="w-5 h-5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/>
                    </svg>
                    Penjualan per Produk
                </h3>
            </div>
            <div class="p-6">
                <canvas id="chartProduk" height="250"></canvas>
            </div>
        </div>
    </div>

    <!-- Detail per Produk -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6">
        <div class="px-6 py-4 border-b border-gray-100">
            <h3 class="font-semibold text-gray-800">Rincian per Produk</h3>
        </div>
        <div class="p-6">
            <?php if (count($produk_data) > 0): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <?php foreach ($produk_data as $index => $p): ?>
                <div class="flex items-center gap-4 p-4 bg-gray-50 rounded-xl hover:bg-gray-100 transition">
                    <div class="w-12 h-12 rounded-xl flex items-center justify-center font-bold text-white <?= $index === 0 ? 'bg-gradient-to-br from-amber-400 to-orange-500' : ($index === 1 ? 'bg-gradient-to-br from-gray-400 to-gray-500' : 'bg-gradient-to-br from-amber-600 to-amber-700') ?>">
                        <?= $index + 1 ?>
                    </div>
                    <div class="flex-1">
                        <p class="font-medium text-gray-800"><?= htmlspecialchars($p['nama_produk']) ?></p>
                        <p class="text-sm text-gray-500"><?= $p['qty'] ?> terjual</p>
                    </div>
                    <p class="font-bold text-amber-600"><?= formatRupiah($p['total']) ?></p>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="text-center py-12 text-gray-500">
                <svg class="w-16 h-16 mx-auto text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <p class="text-lg font-medium">Belum ada data penjualan</p>
                <p class="text-sm">Data akan muncul setelah ada transaksi</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Detail Transaksi -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100">
            <h3 class="font-semibold text-gray-800">Detail Transaksi</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">No</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Tanggal</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Produk</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Jumlah</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Harga</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($penjualan_list as $i => $p): ?>
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-6 py-4 text-sm text-gray-600"><?= $i + 1 ?></td>
                        <td class="px-6 py-4 text-sm text-gray-600"><?= date('d/m/Y', strtotime($p['tanggal'])) ?></td>
                        <td class="px-6 py-4 text-sm font-medium text-gray-800"><?= htmlspecialchars($p['nama_produk']) ?></td>
                        <td class="px-6 py-4 text-sm text-gray-600"><?= $p['jumlah_terjual'] ?></td>
                        <td class="px-6 py-4 text-sm text-gray-600"><?= formatRupiah($p['harga_satuan']) ?></td>
                        <td class="px-6 py-4 text-sm font-semibold text-amber-600"><?= formatRupiah($p['subtotal']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($penjualan_list)): ?>
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-gray-500">Belum ada data transaksi</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Chart Harian
new Chart(document.getElementById('chartHarian'), {
    type: 'line',
    data: {
        labels: <?= json_encode(array_map(function($d) { return date('d M', strtotime($d['tgl'])); }, $harian_data)) ?>,
        datasets: [{
            label: 'Penjualan',
            data: <?= json_encode(array_map('floatval', array_column($harian_data, 'total'))) ?>,
            borderColor: 'rgb(59, 130, 246)',
            backgroundColor: 'rgba(59, 130, 246, 0.1)',
            fill: true,
            tension: 0.4,
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            y: {
                beginAtZero: true,
                grid: { color: 'rgba(0,0,0,0.05)' },
                ticks: {
                    callback: function(value) {
                        return 'Rp ' + (value/1000) + 'k';
                    }
                }
            },
            x: { grid: { display: false } }
        }
    }
});

// Chart Produk
new Chart(document.getElementById('chartProduk'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(array_column($produk_data, 'nama_produk')) ?>,
        datasets: [{
            data: <?= json_encode(array_map('floatval', array_column($produk_data, 'total'))) ?>,
            backgroundColor: [
                'rgb(245, 158, 11)',
                'rgb(16, 185, 129)',
                'rgb(59, 130, 246)',
                'rgb(239, 68, 68)',
                'rgb(139, 92, 246)',
                'rgb(236, 72, 153)',
                'rgb(20, 184, 166)'
            ],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'bottom' }
        }
    }
});
</script>

<?php include '../includes/footer.php'; ?>
