<?php
require_once '../config/config.php';
require_once '../includes/auth.php';

checkRole(['mitra']);

$pdo = db();

$user_id = $_SESSION['user_id'];
$mitra_id = $_SESSION['mitra_id'] ?? null;

// Filter
$tanggal_dari = $_GET['dari'] ?? date('Y-m-01');
$tanggal_sampai = $_GET['sampai'] ?? date('Y-m-d');

$penjualan = $pdo->prepare("
    SELECT p.*, dp.produk_id, dp.jumlah_terjual, dp.harga_satuan, dp.subtotal, pr.nama as nama_produk
    FROM penjualan p 
    JOIN detail_penjualan dp ON p.id = dp.penjualan_id
    JOIN produk pr ON dp.produk_id = pr.id 
    WHERE p.mitra_id = ? 
    AND DATE(p.tanggal) BETWEEN ? AND ?
    ORDER BY p.tanggal DESC, p.id DESC
");
$penjualan->execute([$mitra_id, $tanggal_dari, $tanggal_sampai]);
$penjualan_list = $penjualan->fetchAll();

$total = array_sum(array_column($penjualan_list, 'subtotal'));
$jumlah_transaksi = count(array_unique(array_column($penjualan_list, 'id')));

$pageTitle = "Riwayat Penjualan";
include '../includes/header.php';
?>

<div class="max-w-7xl mx-auto">
    <!-- Modern header -->
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-800">Riwayat Penjualan</h1>
        <p class="text-gray-500 text-sm">Lihat semua transaksi penjualan Anda</p>
    </div>

    <!-- Filter -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
        <form method="GET" class="flex flex-wrap items-end gap-4">
            <div class="flex-1 min-w-[150px]">
                <label class="block text-sm font-medium text-gray-700 mb-2">Dari Tanggal</label>
                <input type="date" name="dari" class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-amber-500 focus:border-transparent transition" value="<?= $tanggal_dari ?>" max="<?= date('Y-m-d') ?>">
            </div>
            <div class="flex-1 min-w-[150px]">
                <label class="block text-sm font-medium text-gray-700 mb-2">Sampai Tanggal</label>
                <input type="date" name="sampai" class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-amber-500 focus:border-transparent transition" value="<?= $tanggal_sampai ?>" max="<?= date('Y-m-d') ?>">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-white font-semibold py-3 px-6 rounded-xl transition-all duration-200 flex items-center gap-2 shadow-lg shadow-amber-500/30">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    Filter
                </button>
                <a href="riwayat-penjualan.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 font-semibold py-3 px-6 rounded-xl transition flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
        <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-2xl p-6 text-white shadow-xl shadow-blue-500/30">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-blue-100 text-sm font-medium">Total Penjualan</p>
                    <p class="text-3xl font-bold mt-1"><?= formatRupiah($total) ?></p>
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
                    <p class="text-3xl font-bold mt-1"><?= $jumlah_transaksi ?></p>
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
                    <p class="text-cyan-100 text-sm font-medium">Rata-rata/Transaksi</p>
                    <p class="text-3xl font-bold mt-1"><?= $jumlah_transaksi > 0 ? formatRupiah($total / $jumlah_transaksi) : 'Rp 0' ?></p>
                </div>
                <div class="bg-white/20 rounded-2xl p-4">
                    <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
            <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
                Detail Transaksi
            </h3>
            <span class="text-sm text-gray-500"><?= count($penjualan_list) ?> data</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">No</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Tanggal</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Kode Transaksi</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Produk</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Jumlah</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Harga</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($penjualan_list as $index => $p): ?>
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-6 py-4 text-sm text-gray-600"><?= $index + 1 ?></td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 bg-emerald-500 rounded-full"></span>
                                <?= date('d/m/Y', strtotime($p['tanggal'])) ?>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-sm font-medium text-gray-800"><?= htmlspecialchars($p['kode_transaksi']) ?></td>
                        <td class="px-6 py-4 text-sm text-gray-800"><?= htmlspecialchars($p['nama_produk']) ?></td>
                        <td class="px-6 py-4 text-sm text-gray-600"><?= $p['jumlah_terjual'] ?></td>
                        <td class="px-6 py-4 text-sm text-gray-600"><?= formatRupiah($p['harga_satuan']) ?></td>
                        <td class="px-6 py-4 text-sm font-bold text-amber-600"><?= formatRupiah($p['subtotal']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($penjualan_list)): ?>
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                            <div class="flex flex-col items-center">
                                <svg class="w-16 h-16 text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                </svg>
                                <p class="text-lg font-medium">Belum ada data transaksi</p>
                                <p class="text-sm">Data akan muncul setelah Anda mencatat penjualan</p>
                                <a href="input-penjualan.php" class="mt-4 inline-flex items-center gap-2 text-amber-600 hover:text-amber-700 font-medium">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                                    </svg>
                                    Input Penjualan Sekarang
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
