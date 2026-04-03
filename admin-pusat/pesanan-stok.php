<?php
$pageTitle = 'Pesanan Bahan Baku';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';

checkRole([ROLE_ADMIN_PUSAT]);

$db = db();
$auth = new Auth();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $pesananId = $_POST['pesanan_id'];
    
    if ($action === 'setujui' || $action === 'tolak') {
        $status = $action === 'setujui' ? 'disetujui' : 'ditolak';
        
        $stmt = $db->prepare("UPDATE pesanan_stok SET status = ?, tanggal_proses = NOW(), diproses_oleh = ? WHERE id = ?");
        $stmt->execute([$status, $_SESSION['user_id'], $pesananId]);
        
        // If approved, update stock
        if ($action === 'setujui') {
            $stmt = $db->prepare("SELECT * FROM pesanan_stok WHERE id = ?");
            $stmt->execute([$pesananId]);
            $pesanan = $stmt->fetch();
            
            $stmt = $db->prepare("SELECT * FROM detail_pesanan_stok WHERE pesanan_stok_id = ?");
            $stmt->execute([$pesananId]);
            $details = $stmt->fetchAll();
            
            foreach ($details as $detail) {
                // Reduce from pusat
                $stmt = $db->prepare("UPDATE stok_pusat SET jumlah = jumlah - ? WHERE bahan_baku_id = ?");
                $stmt->execute([$detail['jumlah'], $detail['bahan_baku_id']]);
                
                // Add to cabang/mitra
                if ($pesanan['tipe_pemesan'] === 'cabang') {
                    $stmt = $db->prepare("
                        INSERT INTO stok_cabang (cabang_id, bahan_baku_id, jumlah) 
                        VALUES (?, ?, ?) 
                        ON DUPLICATE KEY UPDATE jumlah = jumlah + ?
                    ");
                    $stmt->execute([$pesanan['cabang_id'], $detail['bahan_baku_id'], $detail['jumlah'], $detail['jumlah']]);
                } else {
                    $stmt = $db->prepare("
                        INSERT INTO stok_mitra (mitra_id, bahan_baku_id, jumlah) 
                        VALUES (?, ?, ?) 
                        ON DUPLICATE KEY UPDATE jumlah = jumlah + ?
                    ");
                    $stmt->execute([$pesanan['mitra_id'], $detail['bahan_baku_id'], $detail['jumlah'], $detail['jumlah']]);
                }
            }
            
            // Update to selesai
            $stmt = $db->prepare("UPDATE pesanan_stok SET status = 'selesai' WHERE id = ?");
            $stmt->execute([$pesananId]);
        }
        
        $auth->logActivity($_SESSION['user_id'], 'update', 'pesanan_stok', "Proses pesanan: {$status}");
        alert('Pesanan berhasil diproses');
    }
    
    redirect('admin-pusat/pesanan-stok.php');
}

// Get pesanan list
$filter = $_GET['status'] ?? '';
$whereClause = $filter ? "WHERE ps.status = ?" : "";
$params = $filter ? [$filter] : [];

$stmt = $db->prepare("
    SELECT ps.*, c.nama as cabang_nama, m.nama as mitra_nama, u.nama as user_nama
    FROM pesanan_stok ps
    LEFT JOIN cabang c ON ps.cabang_id = c.id
    LEFT JOIN mitra m ON ps.mitra_id = m.id
    LEFT JOIN users u ON ps.user_id = u.id
    {$whereClause}
    ORDER BY ps.tanggal_pesan DESC
");
$stmt->execute($params);
$pesananList = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="flex items-center justify-between mb-6">
    <div>
        <p class="text-gray-600">Kelola permintaan bahan baku dari cabang dan mitra</p>
    </div>
</div>

<!-- Filter -->
<div class="mb-6 flex flex-wrap gap-2">
    <a href="<?= APP_URL ?>/admin-pusat/pesanan-stok.php" 
       class="px-4 py-2 rounded-lg text-sm font-medium <?= !$filter ? 'bg-amber-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?>">
        Semua
    </a>
    <a href="<?= APP_URL ?>/admin-pusat/pesanan-stok.php?status=menunggu" 
       class="px-4 py-2 rounded-lg text-sm font-medium <?= $filter === 'menunggu' ? 'bg-amber-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?>">
        Menunggu
    </a>
    <a href="<?= APP_URL ?>/admin-pusat/pesanan-stok.php?status=selesai" 
       class="px-4 py-2 rounded-lg text-sm font-medium <?= $filter === 'selesai' ? 'bg-amber-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?>">
        Selesai
    </a>
    <a href="<?= APP_URL ?>/admin-pusat/pesanan-stok.php?status=ditolak" 
       class="px-4 py-2 rounded-lg text-sm font-medium <?= $filter === 'ditolak' ? 'bg-amber-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?>">
        Ditolak
    </a>
</div>

<!-- Pesanan Table -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kode</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Pemesan</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tipe</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tanggal</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($pesananList as $pesanan): 
                    $statusClass = match($pesanan['status']) {
                        'menunggu' => 'bg-yellow-100 text-yellow-700',
                        'disetujui', 'selesai' => 'bg-green-100 text-green-700',
                        'ditolak' => 'bg-red-100 text-red-700',
                        default => 'bg-gray-100 text-gray-700'
                    };
                ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 text-sm font-medium text-gray-900"><?= htmlspecialchars($pesanan['kode_pesanan']) ?></td>
                    <td class="px-6 py-4">
                        <p class="text-sm font-medium text-gray-900">
                            <?= htmlspecialchars($pesanan['cabang_nama'] ?? $pesanan['mitra_nama']) ?>
                        </p>
                        <p class="text-xs text-gray-500">oleh: <?= htmlspecialchars($pesanan['user_nama']) ?></p>
                    </td>
                    <td class="px-6 py-4">
                        <span class="px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-700">
                            <?= ucfirst($pesanan['tipe_pemesan']) ?>
                        </span>
                    </td>
                    <td class="px-6 py-4 text-sm text-gray-600"><?= formatTanggal($pesanan['tanggal_pesan']) ?></td>
                    <td class="px-6 py-4">
                        <span class="px-2 py-1 rounded-full text-xs font-medium <?= $statusClass ?>">
                            <?= ucfirst($pesanan['status']) ?>
                        </span>
                    </td>
                    <td class="px-6 py-4">
                        <button onclick='viewDetail(<?= $pesanan["id"] ?>)' 
                            class="text-amber-600 hover:text-amber-700 font-medium text-sm">
                            Detail
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <?php if (empty($pesananList)): ?>
    <div class="p-12 text-center">
        <p class="text-gray-500">Tidak ada pesanan</p>
    </div>
    <?php endif; ?>
</div>

<!-- Modal Detail -->
<div id="detailModal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-black opacity-50" onclick="closeDetailModal()"></div>
    <div class="absolute inset-0 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-lg relative max-h-[90vh] overflow-y-auto">
            <div class="p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Detail Pesanan</h3>
                <div id="detailContent">Loading...</div>
            </div>
        </div>
    </div>
</div>

<script>
function viewDetail(id) {
    document.getElementById('detailModal').classList.remove('hidden');
    
    fetch('<?= APP_URL ?>/admin-pusat/ajax/pesanan-detail.php?id=' + id)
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
