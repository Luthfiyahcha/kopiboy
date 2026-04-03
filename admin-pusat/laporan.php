<?php
$pageTitle = 'Laporan';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';

checkRole([ROLE_ADMIN_PUSAT]);

$db = db();

// Get filter params
$filterType = $_GET['type'] ?? 'harian';
$filterStart = $_GET['start'] ?? date('Y-m-01');
$filterEnd = $_GET['end'] ?? date('Y-m-d');

// Build query based on filter — exclude mitra sales (only admin pusat role here)
$stmt = $db->prepare("
    SELECT p.*, g.nama as gerobak_nama, g.kode as gerobak_kode, c.nama as cabang_nama, 
           u.nama as user_nama
    FROM penjualan p
    LEFT JOIN gerobak g ON p.gerobak_id = g.id
    LEFT JOIN cabang c ON g.cabang_id = c.id
    LEFT JOIN users u ON p.user_id = u.id
    WHERE p.tipe_penjual = 'gerobak'
    AND p.tanggal BETWEEN ? AND ?
    ORDER BY p.tanggal DESC
");
$stmt->execute([$filterStart, $filterEnd]);
$penjualanList = $stmt->fetchAll();

// Calculate totals
$totalPenjualan = array_sum(array_column($penjualanList, 'total_penjualan'));
$totalSetoran = array_sum(array_column($penjualanList, 'total_setoran'));

require_once __DIR__ . '/../includes/header.php';
?>

<div class="flex flex-col md:flex-row md:items-center justify-between mb-6 gap-4">
    <div>
        <p class="text-gray-600">Laporan penjualan dan transaksi</p>
    </div>
    <div class="flex gap-2">
        <a href="<?= APP_URL ?>/admin-pusat/export-laporan.php?type=csv&start=<?= $filterStart ?>&end=<?= $filterEnd ?>" 
           class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg font-medium text-sm">
            Export CSV
        </a>
        <a href="<?= APP_URL ?>/admin-pusat/export-laporan.php?type=pdf&start=<?= $filterStart ?>&end=<?= $filterEnd ?>" 
           class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg font-medium text-sm">
            Export PDF
        </a>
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
    </form>
</div>

<!-- Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
        <p class="text-sm text-gray-500 mb-1">Total Transaksi</p>
        <p class="text-2xl font-bold text-gray-900"><?= count($penjualanList) ?></p>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
        <p class="text-sm text-gray-500 mb-1">Total Penjualan</p>
        <p class="text-2xl font-bold text-green-600"><?= formatRupiah($totalPenjualan) ?></p>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
        <p class="text-sm text-gray-500 mb-1">Total Setoran</p>
        <p class="text-2xl font-bold text-blue-600"><?= formatRupiah($totalSetoran) ?></p>
    </div>
</div>

<!-- Penjualan Table -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tanggal</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kode</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Gerobak</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cabang</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Penjualan</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Setoran</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($penjualanList as $p): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 text-sm text-gray-900"><?= formatTanggal($p['tanggal']) ?></td>
                    <td class="px-6 py-4 text-sm font-medium text-gray-900"><?= htmlspecialchars($p['kode_transaksi']) ?></td>
                    <td class="px-6 py-4 text-sm text-gray-600">
                        <?= htmlspecialchars($p['gerobak_nama'] ?? '-') ?>
                    </td>
                    <td class="px-6 py-4 text-sm text-gray-600"><?= htmlspecialchars($p['cabang_nama'] ?? '-') ?></td>
                    <td class="px-6 py-4 text-sm font-medium text-gray-900"><?= formatRupiah($p['total_penjualan']) ?></td>
                    <td class="px-6 py-4 text-sm text-gray-900"><?= formatRupiah($p['total_setoran']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <?php if (empty($penjualanList)): ?>
    <div class="p-12 text-center">
        <p class="text-gray-500">Tidak ada data penjualan pada periode ini</p>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
