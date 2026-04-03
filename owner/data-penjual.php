<?php
$pageTitle = 'Data Penjual';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';

checkRole([ROLE_OWNER]);

$db = db();

// Get filter parameters
$filterCabang = $_GET['cabang'] ?? '';
$filterBulan = $_GET['bulan'] ?? date('Y-m');

// Get list of cabang for filter
$cabangList = $db->query("SELECT * FROM cabang WHERE status = 'aktif' ORDER BY nama")->fetchAll();

// Query to get penjual data with their sales statistics
$query = "
    SELECT 
        u.id,
        u.nama,
        u.email,
        c.nama as nama_cabang,
        
        -- Jumlah hari masuk kerja (berdasarkan jumlah laporan penjualan)
        COUNT(DISTINCT p.id) as jumlah_hari_masuk,
        
        -- Total penjualan
        COALESCE(SUM(p.total_penjualan), 0) as total_penjualan,
        
        -- Total setoran
        COALESCE(SUM(p.total_setoran), 0) as total_setoran,
        
        -- Tanggal laporan terakhir
        MAX(p.tanggal) as tanggal_terakhir
        
    FROM users u
    LEFT JOIN cabang c ON u.cabang_id = c.id
    LEFT JOIN penjualan p ON u.id = p.user_id 
        AND p.tipe_penjual = 'gerobak'
        AND DATE_FORMAT(p.tanggal, '%Y-%m') = ?
    WHERE u.role = 'penjual'
";

$params = [$filterBulan];

if (!empty($filterCabang)) {
    $query .= " AND u.cabang_id = ?";
    $params[] = $filterCabang;
}

$query .= " GROUP BY u.id, u.nama, u.email, c.nama ORDER BY c.nama, u.nama";

$stmt = $db->prepare($query);
$stmt->execute($params);
$penjualList = $stmt->fetchAll();

// Calculate totals
$totalPenjual = count($penjualList);
$totalHariMasuk = array_sum(array_column($penjualList, 'jumlah_hari_masuk'));
$totalPenjualan = array_sum(array_column($penjualList, 'total_penjualan'));

require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Data Penjual</h1>
            <p class="text-gray-600">Lihat performa dan aktivitas semua penjual</p>
        </div>
    </div>
</div>

<!-- Filter -->
<div class="bg-white rounded-xl shadow-sm p-4 mb-6 border border-gray-100">
    <form method="GET" class="flex flex-wrap items-end gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Cabang</label>
            <select name="cabang" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500">
                <option value="">-- Semua Cabang --</option>
                <?php foreach ($cabangList as $cabang): ?>
                <option value="<?= $cabang['id'] ?>" <?= $filterCabang == $cabang['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cabang['nama']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Bulan</label>
            <input type="month" name="bulan" value="<?= $filterBulan ?>" max="<?= date('Y-m') ?>"
                class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500">
        </div>
        <button type="submit" class="bg-amber-600 hover:bg-amber-700 text-white px-6 py-2 rounded-lg font-medium">
            Filter
        </button>
        <a href="data-penjual.php" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-6 py-2 rounded-lg font-medium">
            Reset
        </a>
    </form>
</div>

<!-- Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
        <div class="flex items-center">
            <div class="flex-shrink-0 bg-blue-100 rounded-lg p-3">
                <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                </svg>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-600">Total Penjual</p>
                <p class="text-2xl font-semibold text-gray-900"><?= $totalPenjual ?></p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
        <div class="flex items-center">
            <div class="flex-shrink-0 bg-green-100 rounded-lg p-3">
                <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                </svg>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-600">Total Hari Masuk</p>
                <p class="text-2xl font-semibold text-gray-900"><?= $totalHariMasuk ?></p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
        <div class="flex items-center">
            <div class="flex-shrink-0 bg-amber-100 rounded-lg p-3">
                <svg class="w-6 h-6 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-600">Total Penjualan</p>
                <p class="text-xl font-semibold text-amber-600"><?= formatRupiah($totalPenjualan) ?></p>
            </div>
        </div>
    </div>
</div>

<!-- Period Display -->
<div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">
    <div class="flex items-center">
        <svg class="w-5 h-5 text-blue-600 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
        </svg>
        <span class="text-blue-900 font-medium">
            Menampilkan data untuk periode: 
            <span class="font-semibold"><?= date('F Y', strtotime($filterBulan . '-01')) ?></span>
        </span>
    </div>
</div>

<!-- Table -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">No</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama Penjual</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cabang</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Hari Masuk</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total Penjualan</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total Setoran</th>
                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Laporan Terakhir</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($penjualList)): ?>
                <tr>
                    <td colspan="7" class="px-6 py-12 text-center">
                        <div class="flex flex-col items-center justify-center">
                            <svg class="w-16 h-16 text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                            </svg>
                            <p class="text-gray-500 text-lg font-medium mb-2">Belum ada data penjual</p>
                            <p class="text-gray-400 text-sm">Data akan muncul setelah ada penjual yang terdaftar</p>
                        </div>
                    </td>
                </tr>
                <?php else: ?>
                <?php 
                $no = 1;
                foreach ($penjualList as $penjual): 
                    // Determine status badge
                    if ($penjual['jumlah_hari_masuk'] == 0) {
                        $statusBadge = '<span class="px-2 py-1 text-xs font-medium bg-red-100 text-red-700 rounded">Tidak Aktif</span>';
                    } elseif ($penjual['jumlah_hari_masuk'] >= 20) {
                        $statusBadge = '<span class="px-2 py-1 text-xs font-medium bg-green-100 text-green-700 rounded">Sangat Aktif</span>';
                    } elseif ($penjual['jumlah_hari_masuk'] >= 10) {
                        $statusBadge = '<span class="px-2 py-1 text-xs font-medium bg-blue-100 text-blue-700 rounded">Aktif</span>';
                    } else {
                        $statusBadge = '<span class="px-2 py-1 text-xs font-medium bg-yellow-100 text-yellow-700 rounded">Kurang Aktif</span>';
                    }
                ?>
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-6 py-4 text-sm text-gray-900"><?= $no++ ?></td>
                    <td class="px-6 py-4">
                        <div>
                            <div class="text-sm font-medium text-gray-900"><?= htmlspecialchars($penjual['nama']) ?></div>
                            <div class="text-xs text-gray-500"><?= htmlspecialchars($penjual['email']) ?></div>
                        </div>
                    </td>
                    <td class="px-6 py-4 text-sm text-gray-600"><?= htmlspecialchars($penjual['nama_cabang'] ?? '-') ?></td>
                    <td class="px-6 py-4 text-center">
                        <div class="flex flex-col items-center">
                            <span class="text-lg font-bold text-gray-900"><?= $penjual['jumlah_hari_masuk'] ?></span>
                            <span class="text-xs text-gray-500">hari</span>
                            <?= $statusBadge ?>
                        </div>
                    </td>
                    <td class="px-6 py-4 text-right text-sm font-semibold text-gray-900">
                        <?= formatRupiah($penjual['total_penjualan']) ?>
                    </td>
                    <td class="px-6 py-4 text-right text-sm text-green-600">
                        <?= formatRupiah($penjual['total_setoran']) ?>
                    </td>
                    <td class="px-6 py-4 text-center text-sm text-gray-600">
                        <?php if ($penjual['tanggal_terakhir']): ?>
                            <?= date('d/m/Y', strtotime($penjual['tanggal_terakhir'])) ?>
                        <?php else: ?>
                            <span class="text-gray-400">-</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
