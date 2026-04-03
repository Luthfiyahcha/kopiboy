<?php
$pageTitle = 'Data Penjualan Detail';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';

checkRole([ROLE_ADMIN_PUSAT]);

$db = db();

$filterStart = $_GET['start'] ?? date('Y-m-01');
$filterEnd = $_GET['end'] ?? date('Y-m-d');
$filterCabang = $_GET['cabang_id'] ?? '';

// Get cabang list for filter
$stmtCabang = $db->query("SELECT id, nama FROM cabang ORDER BY nama ASC");
$cabangList = $stmtCabang->fetchAll();

// Build query
$where = "WHERE p.tanggal BETWEEN ? AND ?";
$params = [$filterStart, $filterEnd];

if ($filterCabang) {
    $where .= " AND g.cabang_id = ?";
    $params[] = $filterCabang;
}

$stmt = $db->prepare("
    SELECT 
        p.tanggal,
        pr.nama as nama_produk,
        CASE 
            WHEN pr.kode IN ('Koboy001', 'Koboy002', 'Koboy003', 'Koboy006', 'Koboy013', 'Koboy014') THEN 'Coffee'
            ELSE 'Non Coffee'
        END AS kategori,
        SUM(dp.jumlah_terjual) as terjual,
        dp.harga_satuan,
        SUM(dp.subtotal) as subtotal,
        c.nama as nama_cabang
    FROM detail_penjualan dp
    JOIN penjualan p ON dp.penjualan_id = p.id
    JOIN produk pr ON dp.produk_id = pr.id
    JOIN gerobak g ON p.gerobak_id = g.id
    JOIN cabang c ON g.cabang_id = c.id
    $where
    GROUP BY p.tanggal, pr.id, g.cabang_id
    ORDER BY p.tanggal DESC, kategori ASC, nama_produk ASC
");
$stmt->execute($params);
$dataPenjualan = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="flex flex-col md:flex-row md:items-center justify-between mb-6 gap-4">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Data Penjualan Detail</h1>
        <p class="text-gray-600">Laporan transaksi harian mendetail</p>
    </div>
    <div class="flex gap-2">
        <a href="export-sales.php?<?= http_build_query($_GET) ?>" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg font-medium flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
            </svg>
            Export CSV
        </a>
        <a href="tambah-data.php" class="bg-amber-600 hover:bg-amber-700 text-white px-4 py-2 rounded-lg font-medium flex items-center gap-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
            </svg>
            Tambah Data
        </a>
    </div>
</div>

<!-- Filter -->
<div class="bg-white rounded-xl shadow-sm p-4 mb-6 border border-gray-100">
    <form method="GET" class="flex flex-wrap items-end gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Cabang</label>
            <select name="cabang_id" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 min-w-[200px]">
                <option value="">Semua Cabang</option>
                <?php foreach ($cabangList as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $filterCabang == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['nama']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Dari</label>
            <input type="date" name="start" value="<?= $filterStart ?>" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Sampai</label>
            <input type="date" name="end" value="<?= $filterEnd ?>" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500">
        </div>
        <button type="submit" class="bg-amber-600 hover:bg-amber-700 text-white px-6 py-2 rounded-lg font-medium">
            Filter
        </button>
    </form>
</div>

<!-- Table -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Tanggal</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Nama Produk</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Kategori</th>
                    <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Terjual</th>
                    <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Harga Satuan</th>
                    <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Subtotal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php 
                $currentDate = null;
                $dailyTotal = 0;
                
                foreach ($dataPenjualan as $index => $row): 
                    // If date changes and it's not the first row, show subtotal for previous date
                    if ($currentDate !== null && $currentDate !== $row['tanggal']):
                ?>
                    <tr class="bg-yellow-100 font-bold border-t-2 border-yellow-200">
                        <td colspan="5" class="px-6 py-3 text-right text-sm text-yellow-800">TOTAL <?= formatTanggal($currentDate) ?></td>
                        <td class="px-6 py-3 text-right text-sm text-yellow-900"><?= formatRupiah($dailyTotal) ?></td>
                    </tr>
                <?php 
                        $dailyTotal = 0;
                    endif;
                    
                    $currentDate = $row['tanggal'];
                    $dailyTotal += $row['subtotal'];
                ?>
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-6 py-4 text-sm text-gray-900 font-medium"><?= formatTanggal($row['tanggal']) ?></td>
                    <td class="px-6 py-4 text-sm text-gray-600"><?= htmlspecialchars($row['nama_produk']) ?></td>
                    <td class="px-6 py-4 text-sm">
                        <span class="px-2 py-1 rounded-full text-xs font-medium <?= $row['kategori'] === 'Coffee' ? 'bg-amber-100 text-amber-700' : 'bg-green-100 text-green-700' ?>">
                            <?= $row['kategori'] ?>
                        </span>
                    </td>
                    <td class="px-6 py-4 text-sm text-center text-gray-900 font-bold"><?= number_format($row['terjual']) ?></td>
                    <td class="px-6 py-4 text-sm text-right text-gray-600"><?= formatRupiah($row['harga_satuan']) ?></td>
                    <td class="px-6 py-4 text-sm text-right text-gray-900 font-bold"><?= formatRupiah($row['subtotal']) ?></td>
                </tr>
                <?php endforeach; ?>
                
                <?php if ($currentDate !== null): // Show subtotal for the last date ?>
                    <tr class="bg-yellow-100 font-bold border-t-2 border-yellow-200">
                        <td colspan="5" class="px-6 py-3 text-right text-sm text-yellow-800">TOTAL <?= formatTanggal($currentDate) ?></td>
                        <td class="px-6 py-3 text-right text-sm text-yellow-900"><?= formatRupiah($dailyTotal) ?></td>
                    </tr>
                <?php endif; ?>

                <?php if (empty($dataPenjualan)): ?>
                <tr>
                    <td colspan="6" class="px-6 py-12 text-center text-gray-500 bg-gray-50">
                        <div class="flex flex-col items-center gap-2">
                            <svg class="w-12 h-12 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                            <span class="text-lg">Tidak ada data penjualan ditemukan</span>
                            <p class="text-sm">Silakan ganti filter tanggal atau cabang.</p>
                        </div>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
