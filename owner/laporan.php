<?php
$pageTitle = 'Laporan Bisnis';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';

checkRole([ROLE_OWNER]);

$db = db();

$filterType = $_GET['type'] ?? 'bulanan';
$filterStart = $_GET['start'] ?? date('Y-m-01');
$filterEnd = $_GET['end'] ?? date('Y-m-d');

// Get penjualan summary (EXCLUDE MITRA - only gerobak sales)
$stmt = $db->prepare("
    SELECT 
        DATE(p.tanggal) as tanggal,
        COUNT(*) as total_transaksi,
        SUM(p.total_penjualan) as total_penjualan,
        SUM(p.total_setoran) as total_setoran
    FROM penjualan p
    WHERE p.tipe_penjual = 'gerobak' AND p.tanggal BETWEEN ? AND ?
    GROUP BY DATE(p.tanggal)
    ORDER BY tanggal DESC
");
$stmt->execute([$filterStart, $filterEnd]);
$penjualanSummary = $stmt->fetchAll();

$grandTotal = array_sum(array_column($penjualanSummary, 'total_penjualan'));
$grandTransaksi = array_sum(array_column($penjualanSummary, 'total_transaksi'));

require_once __DIR__ . '/../includes/header.php';
?>

<div class="flex flex-col md:flex-row md:items-center justify-between mb-6 gap-4">
    <div>
        <p class="text-gray-600">Laporan bisnis keseluruhan KopiBoy</p>
    </div>
</div>

<!-- Filter -->
<div class="bg-white rounded-xl shadow-sm p-4 mb-6 border border-gray-100">
    <form method="GET" class="flex flex-wrap items-end gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Periode</label>
            <select name="type" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500">
                <option value="harian" <?= $filterType === 'harian' ? 'selected' : '' ?>>Harian</option>
                <option value="mingguan" <?= $filterType === 'mingguan' ? 'selected' : '' ?>>Mingguan</option>
                <option value="bulanan" <?= $filterType === 'bulanan' ? 'selected' : '' ?>>Bulanan</option>
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Dari Tanggal</label>
            <input type="date" name="start" value="<?= $filterStart ?>" max="<?= date('Y-m-d') ?>"
                class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Sampai Tanggal</label>
            <input type="date" name="end" value="<?= $filterEnd ?>" max="<?= date('Y-m-d') ?>"
                class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500">
        </div>
        <button type="submit" class="bg-amber-600 hover:bg-amber-700 text-white px-6 py-2 rounded-lg font-medium">
            Filter
        </button>
        <div class="flex-grow"></div>
        <div class="flex gap-2">
            <a href="export-excel.php?type=<?= $filterType ?>&start=<?= $filterStart ?>&end=<?= $filterEnd ?>" 
               class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg font-medium flex items-center gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                Excel
            </a>
            <a href="print-laporan.php?type=<?= $filterType ?>&start=<?= $filterStart ?>&end=<?= $filterEnd ?>" 
               target="_blank"
               class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium flex items-center gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                </svg>
                PDF
            </a>
        </div>
    </form>
</div>

<!-- Summary -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
        <p class="text-sm text-gray-500 mb-1">Total Transaksi</p>
        <p class="text-3xl font-bold text-gray-900"><?= number_format($grandTransaksi) ?></p>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
        <p class="text-sm text-gray-500 mb-1">Total Penjualan</p>
        <p class="text-3xl font-bold text-green-600"><?= formatRupiah($grandTotal) ?></p>
    </div>
</div>

<!-- Table -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tanggal</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jumlah Transaksi</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total Penjualan</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total Setoran</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($penjualanSummary as $row): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 text-sm text-gray-900"><?= formatTanggal($row['tanggal']) ?></td>
                    <td class="px-6 py-4 text-sm text-gray-600"><?= number_format($row['total_transaksi']) ?></td>
                    <td class="px-6 py-4 text-sm font-medium text-gray-900"><?= formatRupiah($row['total_penjualan']) ?></td>
                    <td class="px-6 py-4 text-sm text-gray-900"><?= formatRupiah($row['total_setoran']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
