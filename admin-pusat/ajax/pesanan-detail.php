<?php
require_once __DIR__ . '/../../config/config.php';
checkRole([ROLE_ADMIN_PUSAT]);

$db = db();
$id = $_GET['id'] ?? 0;

$stmt = $db->prepare("
    SELECT ps.*, c.nama as cabang_nama, m.nama as mitra_nama, u.nama as user_nama
    FROM pesanan_stok ps
    LEFT JOIN cabang c ON ps.cabang_id = c.id
    LEFT JOIN mitra m ON ps.mitra_id = m.id
    LEFT JOIN users u ON ps.user_id = u.id
    WHERE ps.id = ?
");
$stmt->execute([$id]);
$pesanan = $stmt->fetch();

if (!$pesanan) {
    echo '<p class="text-red-600">Pesanan tidak ditemukan</p>';
    exit;
}

$stmt = $db->prepare("
    SELECT d.*, bb.nama as bahan_nama, bb.kode, s.nama as satuan
    FROM detail_pesanan_stok d
    JOIN bahan_baku bb ON d.bahan_baku_id = bb.id
    JOIN satuan s ON bb.satuan_id = s.id
    WHERE d.pesanan_stok_id = ?
");
$stmt->execute([$id]);
$details = $stmt->fetchAll();

$statusClass = match($pesanan['status']) {
    'menunggu' => 'bg-yellow-100 text-yellow-700',
    'disetujui', 'selesai' => 'bg-green-100 text-green-700',
    'ditolak' => 'bg-red-100 text-red-700',
    default => 'bg-gray-100 text-gray-700'
};
?>

<div class="space-y-4">
    <div class="grid grid-cols-2 gap-4">
        <div>
            <p class="text-xs text-gray-500">Kode Pesanan</p>
            <p class="font-medium"><?= htmlspecialchars($pesanan['kode_pesanan']) ?></p>
        </div>
        <div>
            <p class="text-xs text-gray-500">Status</p>
            <span class="px-2 py-1 rounded-full text-xs font-medium <?= $statusClass ?>">
                <?= ucfirst($pesanan['status']) ?>
            </span>
        </div>
        <div>
            <p class="text-xs text-gray-500">Pemesan</p>
            <p class="font-medium"><?= htmlspecialchars($pesanan['cabang_nama'] ?? $pesanan['mitra_nama']) ?></p>
        </div>
        <div>
            <p class="text-xs text-gray-500">Tanggal</p>
            <p class="font-medium"><?= formatTanggal($pesanan['tanggal_pesan'], 'd M Y H:i') ?></p>
        </div>
    </div>
    
    <?php if ($pesanan['catatan']): ?>
    <div>
        <p class="text-xs text-gray-500">Catatan</p>
        <p class="text-sm"><?= htmlspecialchars($pesanan['catatan']) ?></p>
    </div>
    <?php endif; ?>
    
    <div>
        <p class="text-xs text-gray-500 mb-2">Detail Bahan</p>
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-3 py-2 text-left">Bahan</th>
                    <th class="px-3 py-2 text-left">Jumlah</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                <?php foreach ($details as $d): ?>
                <tr>
                    <td class="px-3 py-2"><?= htmlspecialchars($d['bahan_nama']) ?></td>
                    <td class="px-3 py-2"><?= number_format($d['jumlah']) ?> <?= $d['satuan'] ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <?php if ($pesanan['status'] === 'menunggu'): ?>
    <div class="flex space-x-3 pt-4 border-t">
        <form method="POST" action="<?= APP_URL ?>/admin-pusat/pesanan-stok.php" class="flex-1">
            <input type="hidden" name="pesanan_id" value="<?= $pesanan['id'] ?>">
            <input type="hidden" name="action" value="tolak">
            <button type="submit" class="w-full bg-red-100 hover:bg-red-200 text-red-700 px-4 py-2 rounded-lg font-medium">
                Tolak
            </button>
        </form>
        <form method="POST" action="<?= APP_URL ?>/admin-pusat/pesanan-stok.php" class="flex-1">
            <input type="hidden" name="pesanan_id" value="<?= $pesanan['id'] ?>">
            <input type="hidden" name="action" value="setujui">
            <button type="submit" class="w-full bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg font-medium">
                Setujui
            </button>
        </form>
    </div>
    <?php endif; ?>
</div>
