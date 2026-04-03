<?php
$pageTitle = 'Penjualan Cabang';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';

checkRole([ROLE_ADMIN_CABANG]);

$cabangId = $_SESSION['cabang_id'];
$db = db();

// Get filter
$filterDate = $_GET['date'] ?? date('Y-m-d');

// Get penjualan — tampilkan semua transaksi gerobak dari cabang ini,
// termasuk yang diinput penjual tanpa gerobak_id (via cabang_id user)
$stmt = $db->prepare("
    SELECT p.*, 
           COALESCE(g.nama, '(Tanpa Gerobak)') as gerobak_nama, 
           g.kode as gerobak_kode, 
           u.nama as user_nama,
           u.cabang_id as user_cabang_id
    FROM penjualan p
    JOIN users u ON p.user_id = u.id
    LEFT JOIN gerobak g ON p.gerobak_id = g.id
    WHERE p.tipe_penjual = 'gerobak'
    AND DATE(p.tanggal) = ?
    AND (
        g.cabang_id = ?
        OR (p.gerobak_id IS NULL AND u.cabang_id = ?)
    )
    ORDER BY p.created_at DESC
");
$stmt->execute([$filterDate, $cabangId, $cabangId]);
$penjualanList = $stmt->fetchAll();

// Calculate totals
$totalPenjualan = array_sum(array_column($penjualanList, 'total_penjualan'));
$totalSetoran = array_sum(array_column($penjualanList, 'total_setoran'));

require_once __DIR__ . '/../includes/header.php';
?>

<div class="flex flex-col md:flex-row md:items-center justify-between mb-6 gap-4">
    <div>
        <p class="text-gray-600">Rekap penjualan gerobak cabang Anda</p>
    </div>
</div>

<!-- Filter -->
<div class="bg-white rounded-xl shadow-sm p-4 mb-6 border border-gray-100">
    <form method="GET" class="flex items-end gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal</label>
            <input type="date" name="date" value="<?= $filterDate ?>" max="<?= date('Y-m-d') ?>"
                class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500">
        </div>
        <button type="submit" class="bg-amber-600 hover:bg-amber-700 text-white px-6 py-2 rounded-lg font-medium">
            Filter
        </button>
    </form>
</div>

<!-- Summary -->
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
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kode</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Gerobak</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Penjual</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Shift</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Penjualan</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Setoran</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($penjualanList as $p): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 text-sm font-medium text-gray-900"><?= htmlspecialchars($p['kode_transaksi']) ?></td>
                    <td class="px-6 py-4 text-sm text-gray-900"><?= htmlspecialchars($p['gerobak_nama']) ?></td>
                    <td class="px-6 py-4 text-sm text-gray-600"><?= htmlspecialchars($p['user_nama']) ?></td>
                    <td class="px-6 py-4 text-sm text-gray-600">Shift <?= $p['shift'] ?></td>
                    <td class="px-6 py-4 text-sm font-medium text-gray-900"><?= formatRupiah($p['total_penjualan']) ?></td>
                    <td class="px-6 py-4 text-sm text-gray-900"><?= formatRupiah($p['total_setoran']) ?></td>
                    <td class="px-6 py-4">
                        <button onclick='viewDetail(<?= $p["id"] ?>)' class="text-amber-600 hover:text-amber-700 font-medium text-sm">
                            Detail
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if (empty($penjualanList)): ?>
    <div class="p-12 text-center">
        <p class="text-gray-500">Tidak ada data penjualan pada tanggal ini</p>
    </div>
    <?php endif; ?>
</div>

<!-- Modal Detail -->
<div id="detailModal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-black opacity-50" onclick="closeDetailModal()"></div>
    <div class="absolute inset-0 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-lg relative max-h-[90vh] overflow-y-auto">
            <div class="p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Detail Penjualan</h3>
                <div id="detailContent">Loading...</div>
                <button onclick="closeDetailModal()" class="mt-4 w-full bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg font-medium">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function viewDetail(id) {
    document.getElementById('detailModal').classList.remove('hidden');
    
    fetch('<?= APP_URL ?>/admin-cabang/ajax/penjualan-detail.php?id=' + id)
        .then(response => response.text())
        .then(html => {
            document.getElementById('detailContent').innerHTML = html;
        });
}

function closeDetailModal() {
    document.getElementById('detailModal').classList.add('hidden');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
