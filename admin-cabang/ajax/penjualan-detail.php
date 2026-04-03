<?php
require_once __DIR__ . '/../../config/config.php';
checkRole([ROLE_ADMIN_CABANG]);

$db = db();
$id = $_GET['id'] ?? 0;

$stmt = $db->prepare("
    SELECT p.*, g.nama as gerobak_nama, u.nama as user_nama
    FROM penjualan p
    LEFT JOIN gerobak g ON p.gerobak_id = g.id
    LEFT JOIN users u ON p.user_id = u.id
    WHERE p.id = ?
");
$stmt->execute([$id]);
$penjualan = $stmt->fetch();

if (!$penjualan) {
    echo '<p class="text-red-600">Data tidak ditemukan</p>';
    exit;
}

$stmt = $db->prepare("
    SELECT dp.*, pr.nama as produk_nama, pr.kode
    FROM detail_penjualan dp
    JOIN produk pr ON dp.produk_id = pr.id
    WHERE dp.penjualan_id = ?
");
$stmt->execute([$id]);
$details = $stmt->fetchAll();
?>

<div class="space-y-4">
    <div class="grid grid-cols-2 gap-4">
        <div>
            <p class="text-xs text-gray-500">Kode Transaksi</p>
            <p class="font-medium"><?= htmlspecialchars($penjualan['kode_transaksi']) ?></p>
        </div>
        <div>
            <p class="text-xs text-gray-500">Tanggal</p>
            <p class="font-medium"><?= formatTanggal($penjualan['tanggal']) ?></p>
        </div>
        <div>
            <p class="text-xs text-gray-500">Gerobak</p>
            <p class="font-medium"><?= htmlspecialchars($penjualan['gerobak_nama']) ?></p>
        </div>
        <div>
            <p class="text-xs text-gray-500">Penjual</p>
            <p class="font-medium"><?= htmlspecialchars($penjualan['user_nama']) ?></p>
        </div>
        <div>
            <p class="text-xs text-gray-500">Shift</p>
            <p class="font-medium">Shift <?= $penjualan['shift'] ?></p>
        </div>
        <div>
            <p class="text-xs text-gray-500">Lokasi</p>
            <p class="font-medium"><?= htmlspecialchars($penjualan['lokasi_jualan'] ?? '-') ?></p>
        </div>
    </div>
    
    <div class="border-t pt-4">
        <p class="text-sm font-medium text-gray-700 mb-2">Detail Produk</p>
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-3 py-2 text-left">Produk</th>
                    <th class="px-3 py-2 text-center">Terjual</th>
                    <th class="px-3 py-2 text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                <?php foreach ($details as $d): ?>
                <tr>
                    <td class="px-3 py-2"><?= htmlspecialchars($d['produk_nama']) ?></td>
                    <td class="px-3 py-2 text-center"><?= $d['jumlah_terjual'] ?> cup</td>
                    <td class="px-3 py-2 text-right"><?= formatRupiah($d['subtotal']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <div class="border-t pt-4 grid grid-cols-2 gap-4">
        <div>
            <p class="text-xs text-gray-500">Total Penjualan</p>
            <p class="font-bold text-green-600"><?= formatRupiah($penjualan['total_penjualan']) ?></p>
        </div>
        <div>
            <p class="text-xs text-gray-500">Total Setoran</p>
            <p class="font-bold text-blue-600"><?= formatRupiah($penjualan['total_setoran']) ?></p>
        </div>
        <div>
            <p class="text-xs text-gray-500">Setoran Tunai</p>
            <p class="font-medium"><?= formatRupiah($penjualan['setoran_tunai']) ?></p>
        </div>
        <div>
            <p class="text-xs text-gray-500">Setoran QRIS</p>
            <p class="font-medium"><?= formatRupiah($penjualan['setoran_qris']) ?></p>
        </div>
    </div>
    
    <?php if ($penjualan['catatan']): ?>
    <div class="border-t pt-4">
        <p class="text-xs text-gray-500">Catatan</p>
        <p class="text-sm"><?= htmlspecialchars($penjualan['catatan']) ?></p>
    </div>
    <?php endif; ?>
</div>
