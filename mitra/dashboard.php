<?php
require_once '../config/config.php';
require_once '../includes/auth.php';

$pdo = db();

checkRole(['mitra']);
validateUserRelation(); // Ensure mitra_id exists

$user_id = $_SESSION['user_id'];
$mitra_id = $_SESSION['mitra_id'] ?? null;

// Get mitra info
$mitra = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$mitra->execute([$user_id]);
$mitra_info = $mitra->fetch();

// Get mitra detail info
$mitra_detail = null;
if ($mitra_id) {
    $mitra_q = $pdo->prepare("SELECT * FROM mitra WHERE id = ?");
    $mitra_q->execute([$mitra_id]);
    $mitra_detail = $mitra_q->fetch();
}

$today = date('Y-m-d');
$penjualan_hari_ini = $pdo->prepare("
    SELECT COALESCE(SUM(total_penjualan), 0) as total 
    FROM penjualan 
    WHERE mitra_id = ? AND tanggal = ?
");
$penjualan_hari_ini->execute([$mitra_id, $today]);
$total_penjualan_hari_ini = $penjualan_hari_ini->fetch()['total'];

$bulan_ini = date('Y-m');
$penjualan_bulan_ini = $pdo->prepare("
    SELECT COALESCE(SUM(total_penjualan), 0) as total 
    FROM penjualan 
    WHERE mitra_id = ? AND DATE_FORMAT(tanggal, '%Y-%m') = ?
");
$penjualan_bulan_ini->execute([$mitra_id, $bulan_ini]);
$total_penjualan_bulan_ini = $penjualan_bulan_ini->fetch()['total'];

$transaksi_hari_ini = $pdo->prepare("
    SELECT COUNT(*) as total 
    FROM penjualan 
    WHERE mitra_id = ? AND tanggal = ?
");
$transaksi_hari_ini->execute([$mitra_id, $today]);
$jumlah_transaksi = $transaksi_hari_ini->fetch()['total'];

$stok_rendah = $pdo->prepare("
    SELECT sm.*, bb.nama, bb.stok_minimum, s.nama as satuan_nama
    FROM stok_mitra sm 
    JOIN bahan_baku bb ON sm.bahan_baku_id = bb.id 
    JOIN satuan s ON bb.satuan_id = s.id
    WHERE sm.mitra_id = ? AND sm.jumlah <= bb.stok_minimum
    ORDER BY sm.jumlah ASC
    LIMIT 5
");
$stok_rendah->execute([$mitra_id]);
$stok_rendah_list = $stok_rendah->fetchAll();

$penjualan_terakhir = $pdo->prepare("
    SELECT p.*, p.tanggal as tanggal_penjualan, p.total_penjualan as total_harga
    FROM penjualan p 
    WHERE p.mitra_id = ?
    ORDER BY p.tanggal DESC, p.created_at DESC
    LIMIT 10
");
$penjualan_terakhir->execute([$mitra_id]);
$penjualan_list = $penjualan_terakhir->fetchAll();

$produk_terlaris = $pdo->prepare("
    SELECT pr.nama as nama_produk, SUM(dp.jumlah_terjual) as total_terjual, SUM(dp.subtotal) as total_pendapatan
    FROM penjualan p 
    JOIN detail_penjualan dp ON p.id = dp.penjualan_id
    JOIN produk pr ON dp.produk_id = pr.id 
    WHERE p.mitra_id = ? AND DATE_FORMAT(p.tanggal, '%Y-%m') = ?
    GROUP BY dp.produk_id, pr.nama
    ORDER BY total_terjual DESC 
    LIMIT 5
");
$produk_terlaris->execute([$mitra_id, $bulan_ini]);
$produk_terlaris_list = $produk_terlaris->fetchAll();

$pesanan_pending = $pdo->prepare("
    SELECT COUNT(*) as total 
    FROM pesanan_stok 
    WHERE mitra_id = ? AND status = 'menunggu'
");
$pesanan_pending->execute([$mitra_id]);
$jumlah_pesanan_pending = $pesanan_pending->fetch()['total'];

$penjualan_7_hari = $pdo->prepare("
    SELECT DATE(tanggal) as tgl, COALESCE(SUM(total_penjualan), 0) as total
    FROM penjualan
    WHERE mitra_id = ? AND tanggal >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(tanggal)
    ORDER BY tgl ASC
");
$penjualan_7_hari->execute([$mitra_id]);
$grafik_data = $penjualan_7_hari->fetchAll();

$pageTitle = "Dashboard Mitra";
include '../includes/header.php';
?>

<!-- Modern gradient header with mitra info -->
<div class="mb-8">
    <div class="bg-gradient-to-r from-amber-500 via-orange-500 to-red-500 rounded-3xl p-8 text-white shadow-xl">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <p class="text-amber-100 text-sm font-medium mb-1">Selamat Datang,</p>
                <h1 class="text-3xl font-bold mb-2"><?= htmlspecialchars($mitra_info['nama'] ?? 'Mitra') ?></h1>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-white/20 backdrop-blur">
                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <?= htmlspecialchars($mitra_detail['nama'] ?? 'Mitra') ?>
                    </span>
                </div>
            </div>
            <div class="text-right">
                <p class="text-amber-100 text-sm"><?= date('l, d F Y') ?></p>
                <p class="text-2xl font-bold"><?= date('H:i') ?> WIB</p>
            </div>
        </div>
    </div>
</div>

<!-- Modern stats cards with icons and gradients -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 hover:shadow-lg transition-all duration-300 group">
        <div class="flex items-center justify-between mb-4">
            <div class="w-14 h-14 bg-gradient-to-br from-blue-500 to-blue-600 rounded-2xl flex items-center justify-center shadow-lg shadow-blue-500/30 group-hover:scale-110 transition-transform">
                <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <span class="text-xs font-medium text-blue-600 bg-blue-50 px-2 py-1 rounded-lg">Hari Ini</span>
        </div>
        <p class="text-gray-500 text-sm mb-1">Penjualan Hari Ini</p>
        <p class="text-2xl font-bold text-gray-800"><?= formatRupiah($total_penjualan_hari_ini) ?></p>
    </div>

    <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 hover:shadow-lg transition-all duration-300 group">
        <div class="flex items-center justify-between mb-4">
            <div class="w-14 h-14 bg-gradient-to-br from-emerald-500 to-green-600 rounded-2xl flex items-center justify-center shadow-lg shadow-emerald-500/30 group-hover:scale-110 transition-transform">
                <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                </svg>
            </div>
            <span class="text-xs font-medium text-emerald-600 bg-emerald-50 px-2 py-1 rounded-lg">Bulan Ini</span>
        </div>
        <p class="text-gray-500 text-sm mb-1">Penjualan Bulan Ini</p>
        <p class="text-2xl font-bold text-gray-800"><?= formatRupiah($total_penjualan_bulan_ini) ?></p>
    </div>

    <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 hover:shadow-lg transition-all duration-300 group">
        <div class="flex items-center justify-between mb-4">
            <div class="w-14 h-14 bg-gradient-to-br from-cyan-500 to-blue-600 rounded-2xl flex items-center justify-center shadow-lg shadow-cyan-500/30 group-hover:scale-110 transition-transform">
                <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
            </div>
            <span class="text-xs font-medium text-cyan-600 bg-cyan-50 px-2 py-1 rounded-lg">Total</span>
        </div>
        <p class="text-gray-500 text-sm mb-1">Transaksi Hari Ini</p>
        <p class="text-2xl font-bold text-gray-800"><?= $jumlah_transaksi ?> <span class="text-base font-normal text-gray-500">transaksi</span></p>
    </div>

    <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 hover:shadow-lg transition-all duration-300 group">
        <div class="flex items-center justify-between mb-4">
            <div class="w-14 h-14 bg-gradient-to-br from-amber-500 to-orange-600 rounded-2xl flex items-center justify-center shadow-lg shadow-amber-500/30 group-hover:scale-110 transition-transform">
                <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <?php if ($jumlah_pesanan_pending > 0): ?>
            <span class="text-xs font-medium text-amber-600 bg-amber-50 px-2 py-1 rounded-lg"><?= $jumlah_pesanan_pending ?> Pending</span>
            <?php endif; ?>
        </div>
        <p class="text-gray-500 text-sm mb-1">Pesanan Stok</p>
        <p class="text-2xl font-bold text-gray-800"><?= $jumlah_pesanan_pending ?> <span class="text-base font-normal text-gray-500">menunggu</span></p>
    </div>
</div>


<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
    <!-- Grafik Penjualan 7 Hari -->
    <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100">
            <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                <svg class="w-5 h-5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"/>
                </svg>
                Penjualan 7 Hari Terakhir
            </h3>
        </div>
        <div class="p-6">
            <canvas id="chartPenjualan" height="200"></canvas>
        </div>
    </div>

    <!-- Stok Rendah Alert -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-red-50 to-orange-50">
            <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                Stok Rendah
            </h3>
        </div>
        <div class="p-4 max-h-[300px] overflow-y-auto">
            <?php if (count($stok_rendah_list) > 0): ?>
            <div class="space-y-3">
                <?php foreach ($stok_rendah_list as $stok): ?>
                <div class="flex items-center justify-between p-3 bg-red-50 rounded-xl border border-red-100">
                    <div>
                        <p class="font-medium text-gray-800 text-sm"><?= htmlspecialchars($stok['nama']) ?></p>
                        <p class="text-xs text-gray-500">Min: <?= $stok['stok_minimum'] ?> <?= $stok['satuan_nama'] ?></p>
                    </div>
                    <span class="text-red-600 font-bold text-sm"><?= $stok['jumlah'] ?> <?= $stok['satuan_nama'] ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <a href="pesanan-stok.php" class="mt-4 block text-center text-sm text-amber-600 hover:text-amber-700 font-medium">
                Pesan Stok Sekarang →
            </a>
            <?php else: ?>
            <div class="text-center py-8">
                <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-3">
                    <svg class="w-8 h-8 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
                <p class="text-green-600 font-medium">Semua stok aman!</p>
                <p class="text-gray-500 text-sm">Tidak ada bahan dengan stok rendah</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Produk Terlaris -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100">
            <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                <svg class="w-5 h-5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>
                </svg>
                Produk Terlaris Bulan Ini
            </h3>
        </div>
        <div class="p-4">
            <?php if (count($produk_terlaris_list) > 0): ?>
            <div class="space-y-3">
                <?php foreach ($produk_terlaris_list as $index => $produk): ?>
                <div class="flex items-center gap-4 p-3 rounded-xl hover:bg-gray-50 transition">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center font-bold text-white <?= $index === 0 ? 'bg-gradient-to-br from-amber-400 to-orange-500' : ($index === 1 ? 'bg-gradient-to-br from-gray-400 to-gray-500' : 'bg-gradient-to-br from-amber-600 to-amber-700') ?>">
                        <?= $index + 1 ?>
                    </div>
                    <div class="flex-1">
                        <p class="font-medium text-gray-800"><?= htmlspecialchars($produk['nama_produk']) ?></p>
                        <p class="text-sm text-gray-500"><?= $produk['total_terjual'] ?> terjual</p>
                    </div>
                    <p class="font-semibold text-amber-600"><?= formatRupiah($produk['total_pendapatan']) ?></p>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="text-center py-8 text-gray-500">
                <svg class="w-12 h-12 mx-auto text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
                <p>Belum ada data penjualan bulan ini</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Penjualan Terakhir -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
            <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                Penjualan Terakhir
            </h3>
            <a href="riwayat-penjualan.php" class="text-sm text-amber-600 hover:text-amber-700 font-medium">Lihat Semua →</a>
        </div>
        <div class="divide-y divide-gray-100 max-h-[350px] overflow-y-auto">
            <?php if (count($penjualan_list) > 0): ?>
            <?php foreach ($penjualan_list as $penjualan): ?>
            <div class="px-4 py-3 hover:bg-gray-50 transition">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="font-medium text-gray-800 text-sm"><?= htmlspecialchars($penjualan['kode_transaksi']) ?></p>
                        <p class="text-xs text-gray-500"><?= date('d M Y', strtotime($penjualan['tanggal_penjualan'])) ?></p>
                    </div>
                    <p class="font-semibold text-emerald-600"><?= formatRupiah($penjualan['total_harga']) ?></p>
                </div>
            </div>
            <?php endforeach; ?>
            <?php else: ?>
            <div class="text-center py-8 text-gray-500">
                <p>Belum ada data penjualan</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
const labels = <?= json_encode(array_map(function($d) { return date('d M', strtotime($d['tgl'])); }, $grafik_data)) ?>;
const data = <?= json_encode(array_map(function($d) { return floatval($d['total']); }, $grafik_data)) ?>;

new Chart(document.getElementById('chartPenjualan'), {
    type: 'bar',
    data: {
        labels: labels.length > 0 ? labels : ['Tidak ada data'],
        datasets: [{
            label: 'Penjualan',
            data: data.length > 0 ? data : [0],
            backgroundColor: 'rgba(245, 158, 11, 0.8)',
            borderColor: 'rgb(245, 158, 11)',
            borderWidth: 1,
            borderRadius: 8,
            borderSkipped: false,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false }
        },
        scales: {
            y: {
                beginAtZero: true,
                suggestedMax: 1000000,
                grid: { color: 'rgba(0,0,0,0.05)' },
                ticks: {
                    precision: 0,
                    callback: function(value) {
                        return 'Rp ' + value.toLocaleString('id-ID');
                    }
                }
            },
            x: {
                grid: { display: false }
            }
        }
    }
});
</script>

<?php include '../includes/footer.php'; ?>
