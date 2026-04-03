<?php
require_once '../config/config.php';
require_once '../includes/auth.php';

checkRole(['penjual']);

$user_id = $_SESSION['user_id'];
$db = db();

$tanggal_awal = $_GET['tanggal_awal'] ?? date('Y-m-01');
$tanggal_akhir = $_GET['tanggal_akhir'] ?? date('Y-m-d');

$penjualan = $db->prepare("
    SELECT p.*, 
           COALESCE(g.nama, 'Tanpa Gerobak') as gerobak_nama
    FROM penjualan p
    LEFT JOIN gerobak g ON p.gerobak_id = g.id
    WHERE p.user_id = ? AND p.tanggal BETWEEN ? AND ? AND p.tipe_penjual = 'gerobak'
    ORDER BY p.tanggal DESC, p.created_at DESC
");
$penjualan->execute([$user_id, $tanggal_awal, $tanggal_akhir]);
$penjualan_list = $penjualan->fetchAll();

$total_penjualan = array_sum(array_column($penjualan_list, 'total_penjualan'));
$total_setoran = array_sum(array_column($penjualan_list, 'total_setoran'));
$total_modal = array_sum(array_column($penjualan_list, 'uang_modal'));

$page_title = "Riwayat Penjualan";
include '../includes/header.php';
?>

<!-- Modern riwayat page with Tailwind CSS -->
<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-900">Riwayat Penjualan</h1>
    <p class="text-gray-600 mt-1">Lihat semua riwayat transaksi penjualan Anda</p>
</div>

<!-- Filter -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
    <form method="GET" class="flex flex-wrap items-end gap-4">
        <div class="flex-1 min-w-[200px]">
            <label class="block text-sm font-medium text-gray-700 mb-2">Tanggal Awal</label>
            <input type="date" name="tanggal_awal" value="<?= $tanggal_awal ?>" max="<?= date('Y-m-d') ?>"
                   class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-transparent transition">
        </div>
        <div class="flex-1 min-w-[200px]">
            <label class="block text-sm font-medium text-gray-700 mb-2">Tanggal Akhir</label>
            <input type="date" name="tanggal_akhir" value="<?= $tanggal_akhir ?>" max="<?= date('Y-m-d') ?>"
                   class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-transparent transition">
        </div>
        <div class="flex gap-2">
            <button type="submit" class="px-5 py-2.5 bg-amber-600 text-white rounded-lg hover:bg-amber-700 transition font-medium">
                <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                </svg>
                Filter
            </button>
            <a href="riwayat.php" class="px-5 py-2.5 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition font-medium">
                Reset
            </a>
        </div>
    </form>
</div>

<!-- Summary Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-2xl p-5 text-white shadow-lg">
        <p class="text-blue-100 text-sm font-medium">Total Penjualan</p>
        <p class="text-2xl font-bold mt-1"><?= formatRupiah($total_penjualan) ?></p>
        <p class="text-blue-200 text-xs mt-1"><?= count($penjualan_list) ?> transaksi</p>
    </div>
    <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-2xl p-5 text-white shadow-lg">
        <p class="text-green-100 text-sm font-medium">Total Setoran</p>
        <p class="text-2xl font-bold mt-1"><?= formatRupiah($total_setoran) ?></p>
    </div>
    <div class="bg-gradient-to-br from-cyan-500 to-cyan-600 rounded-2xl p-5 text-white shadow-lg">
        <p class="text-cyan-100 text-sm font-medium">Total Modal</p>
        <p class="text-2xl font-bold mt-1"><?= formatRupiah($total_modal) ?></p>
    </div>
    <div class="bg-gradient-to-br from-amber-500 to-amber-600 rounded-2xl p-5 text-white shadow-lg">
        <p class="text-amber-100 text-sm font-medium">Rata-rata/Transaksi</p>
        <p class="text-2xl font-bold mt-1"><?= formatRupiah(count($penjualan_list) > 0 ? $total_penjualan / count($penjualan_list) : 0) ?></p>
    </div>
</div>

<!-- Table -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-100">
        <h3 class="font-semibold text-gray-900">Daftar Transaksi</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Tanggal</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Kode</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Lokasi</th>
                    <th class="px-6 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Penjualan</th>
                    <th class="px-6 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Setoran</th>
                    <th class="px-6 py-3 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">Shift</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($penjualan_list as $p): ?>
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-6 py-4 text-sm text-gray-600"><?= date('d/m/Y H:i', strtotime($p['created_at'])) ?></td>
                    <td class="px-6 py-4">
                        <span class="font-mono text-sm font-medium text-gray-900"><?= htmlspecialchars($p['kode_transaksi']) ?></span>
                    </td>
                    <td class="px-6 py-4 text-sm text-gray-600"><?= htmlspecialchars($p['lokasi_jualan']) ?></td>
                    <td class="px-6 py-4 text-right text-sm font-semibold text-gray-900"><?= formatRupiah($p['total_penjualan']) ?></td>
                    <td class="px-6 py-4 text-right text-sm text-green-600"><?= formatRupiah($p['total_setoran']) ?></td>
                    <td class="px-6 py-4 text-center">
                        <?php if ($p['shift']): ?>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800">
                                Shift <?= $p['shift'] ?>
                            </span>
                        <?php else: ?>
                            <span class="text-gray-400">-</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (count($penjualan_list) == 0): ?>
                <tr>
                    <td colspan="6" class="px-6 py-12 text-center">
                        <div class="flex flex-col items-center">
                            <svg class="w-12 h-12 text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                            </svg>
                            <p class="text-gray-500">Belum ada data penjualan</p>
                        </div>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
