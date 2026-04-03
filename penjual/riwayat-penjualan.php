<?php
require_once '../config/config.php';
require_once '../includes/auth.php';

checkRole(['penjual']);
validateUserRelation(); // Ensure cabang_id exists

$db = db();
$user_id = $_SESSION['user_id'];
$cabang_id = $_SESSION['cabang_id'] ?? null;

// Filter tanggal
$filter_date = $_GET['tanggal'] ?? date('Y-m-d');
$filter_bulan = $_GET['bulan'] ?? date('Y-m');
$urutan = $_GET['urutan'] ?? 'DESC';

// Query untuk mendapatkan data penjualan utama (tanpa detail produk)
$query = "SELECT p.* 
          FROM penjualan p
          WHERE p.user_id = ?";

$params = [$user_id];

// Apply filter berdasarkan pilihan
if (!empty($_GET['filter_tipe'])) {
    if ($_GET['filter_tipe'] === 'hari' && !empty($_GET['tanggal'])) {
        $query .= " AND DATE(p.tanggal) = ?";
        $params[] = $filter_date;
    } elseif ($_GET['filter_tipe'] === 'bulan' && !empty($_GET['bulan'])) {
        $query .= " AND DATE_FORMAT(p.tanggal, '%Y-%m') = ?";
        $params[] = $filter_bulan;
    }
}

// Dynamic order direction
$order_direction = ($urutan === 'ASC') ? 'ASC' : 'DESC';
$query .= " ORDER BY p.tanggal $order_direction, p.id $order_direction";

$stmt = $db->prepare($query);
$stmt->execute($params);
$penjualan_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Untuk setiap penjualan, ambil detail produknya
$penjualan_group = [];
foreach ($penjualan_list as $penjualan) {
    $detail_query = $db->prepare("
        SELECT dp.*, pr.nama 
        FROM detail_penjualan dp
        LEFT JOIN produk pr ON dp.produk_id = pr.id
        WHERE dp.penjualan_id = ?
    ");
    $detail_query->execute([$penjualan['id']]);
    $details = $detail_query->fetchAll(PDO::FETCH_ASSOC);
    
    // Gabungkan data penjualan dengan detail
    foreach ($details as $detail) {
        $penjualan_group[$penjualan['id']][] = array_merge($penjualan, $detail);
    }
}

// Hitung jumlah hari masuk kerja (berdasarkan jumlah laporan penjualan)
$jumlah_hari_masuk = count($penjualan_list);

// Hitung total penjualan
$total_penjualan = 0;
foreach ($penjualan_list as $p) {
    $total_penjualan += $p['total_penjualan'] ?? 0;
}

$page_title = "Riwayat Penjualan";
include '../includes/header.php';
?>

<!-- Modern page content using Tailwind CSS consistent with the header/footer layout -->
<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-900">Riwayat Penjualan</h1>
    <p class="text-gray-600 mt-1">Lihat semua riwayat penjualan Anda</p>
</div>

<!-- Filter Card -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-6">
    <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Tipe Filter</label>
            <select name="filter_tipe" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-transparent transition">
                <option value="">-- Semua Data --</option>
                <option value="hari" <?php echo ($_GET['filter_tipe'] ?? '') === 'hari' ? 'selected' : ''; ?>>Per Hari</option>
                <option value="bulan" <?php echo ($_GET['filter_tipe'] ?? '') === 'bulan' ? 'selected' : ''; ?>>Per Bulan</option>
            </select>
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Tanggal</label>
            <input type="date" name="tanggal" value="<?php echo $filter_date; ?>" max="<?= date('Y-m-d') ?>"
                   class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-transparent transition">
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Bulan</label>
            <input type="month" name="bulan" value="<?php echo $filter_bulan; ?>" max="<?= date('Y-m') ?>"
                   class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-transparent transition">
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Urutan</label>
            <select name="urutan" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-transparent transition">
                <option value="DESC" <?php echo ($urutan === 'DESC') ? 'selected' : ''; ?>>Terbaru di Atas</option>
                <option value="ASC" <?php echo ($urutan === 'ASC') ? 'selected' : ''; ?>>Terbaru di Bawah</option>
            </select>
        </div>
        
        <div class="flex items-end gap-2">
            <button type="submit" class="flex-1 bg-amber-600 text-white px-4 py-2.5 rounded-lg hover:bg-amber-700 transition font-medium">
                <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                </svg>
                Filter
            </button>
            <a href="riwayat-penjualan.php" class="px-4 py-2.5 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                </svg>
            </a>
        </div>
    </form>
</div>

<!-- Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                </svg>
            </div>
            <div>
                <p class="text-sm font-medium text-gray-500">Jumlah Hari Masuk</p>
                <p class="text-xl font-bold text-gray-900"><?php echo $jumlah_hari_masuk; ?> Hari</p>
                <p class="text-xs text-gray-400 mt-1">Berdasarkan laporan penjualan</p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
            <div>
                <p class="text-sm font-medium text-gray-500">Total Penjualan</p>
                <p class="text-xl font-bold text-green-600">Rp <?php echo number_format($total_penjualan, 0, ',', '.'); ?></p>
                <p class="text-xs text-gray-400 mt-1">Dari semua laporan</p>
            </div>
        </div>
    </div>
</div>

<!-- Table -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-100">
        <h3 class="font-semibold text-gray-900">Daftar Transaksi</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Tanggal</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Shift</th>
                    <th class="px-6 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Penjualan</th>
                    <th class="px-6 py-3 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($penjualan_group)): ?>
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center">
                                <svg class="w-12 h-12 text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                                </svg>
                                <p class="text-gray-500">Tidak ada data penjualan</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($penjualan_group as $id => $items): ?>
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4">
                                <span class="font-medium text-gray-900"><?php echo date('d/m/Y', strtotime($items[0]['tanggal'])); ?></span>
                            </td>
                            <td class="px-6 py-4">
                                <?php if ($items[0]['shift']): ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800">
                                        Shift <?php echo $items[0]['shift']; ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-gray-400">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <span class="font-semibold text-gray-900">Rp <?php echo number_format($items[0]['total_penjualan'] ?? 0, 0, ',', '.'); ?></span>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <a href="edit-penjualan.php?id=<?php echo $id; ?>" class="inline-flex items-center px-3 py-1.5 bg-amber-100 text-amber-700 rounded-lg hover:bg-amber-200 transition text-sm font-medium">
                                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                        </svg>
                                        Edit
                                    </a>
                                    <button onclick="toggleDetail(<?php echo $id; ?>)" class="inline-flex items-center px-3 py-1.5 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition text-sm font-medium">
                                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                        Detail
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <!-- Detail Row -->
                        <tr id="detail-<?php echo $id; ?>" class="hidden">
                            <td colspan="6" class="px-6 py-4 bg-gray-50">
                                <div class="rounded-lg border border-gray-200 bg-white overflow-hidden">
                                    <div class="px-4 py-3 bg-gray-100 border-b border-gray-200">
                                        <h4 class="font-semibold text-gray-900">Detail Produk Terjual</h4>
                                    </div>
                                    <table class="w-full text-sm">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th class="px-4 py-2 text-left text-xs font-medium text-gray-600">Produk</th>
                                                <th class="px-4 py-2 text-right text-xs font-medium text-gray-600">Qty</th>
                                                <th class="px-4 py-2 text-right text-xs font-medium text-gray-600">Harga</th>
                                                <th class="px-4 py-2 text-right text-xs font-medium text-gray-600">Subtotal</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-100">
                                            <?php foreach ($items as $item): 
                                                $subtotal = ($item['jumlah_terjual'] ?? 0) * ($item['harga_satuan'] ?? 0);
                                            ?>
                                                <tr>
                                                    <td class="px-4 py-2 text-gray-900"><?php echo $item['nama'] ?? 'N/A'; ?></td>
                                                    <td class="px-4 py-2 text-right text-gray-600"><?php echo $item['jumlah_terjual'] ?? 0; ?></td>
                                                    <td class="px-4 py-2 text-right text-gray-600">Rp <?php echo number_format($item['harga_satuan'] ?? 0, 0, ',', '.'); ?></td>
                                                    <td class="px-4 py-2 text-right font-semibold text-gray-900">Rp <?php echo number_format($subtotal, 0, ',', '.'); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function toggleDetail(id) {
    const detail = document.getElementById('detail-' + id);
    if (detail) {
        detail.classList.toggle('hidden');
    }
}
</script>

<?php include '../includes/footer.php'; ?>
