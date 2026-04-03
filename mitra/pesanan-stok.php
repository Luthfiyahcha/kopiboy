<?php
require_once '../config/config.php';
require_once '../includes/auth.php';

checkRole(['mitra']);

$pdo = db();

$user_id = $_SESSION['user_id'];
$mitra_id = $_SESSION['mitra_id'] ?? null;

$bahan = $pdo->query("SELECT bb.*, s.nama as satuan FROM bahan_baku bb JOIN satuan s ON bb.satuan_id = s.id WHERE bb.status = 'aktif' ORDER BY bb.nama");
$bahan_list = $bahan->fetchAll();



$stok_mitra = $pdo->prepare("SELECT sm.*, bb.nama, bb.stok_minimum, s.nama as satuan FROM stok_mitra sm JOIN bahan_baku bb ON sm.bahan_baku_id = bb.id JOIN satuan s ON bb.satuan_id = s.id WHERE sm.mitra_id = ?");
$stok_mitra->execute([$mitra_id]);
$stok_mitra_list = [];
foreach ($stok_mitra->fetchAll() as $sm) {
    $stok_mitra_list[$sm['bahan_baku_id']] = $sm;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $items = [];
    
    foreach ($_POST['bahan_id'] as $index => $bahan_id) {
        $jumlah = intval($_POST['jumlah'][$index]);
        if ($jumlah > 0) {
            $items[] = [
                'bahan_id' => $bahan_id,
                'jumlah' => $jumlah
            ];
        }
    }
    
    $catatan = $_POST['catatan'] ?? '';
    
    if (count($items) > 0 && $mitra_id) {
        try {
            $pdo->beginTransaction();
            
            $prefix = 'PSN';
            $date = date('Ym');
            $stmt = $pdo->prepare("SELECT kode_pesanan FROM pesanan_stok WHERE kode_pesanan LIKE ? ORDER BY id DESC LIMIT 1");
            $stmt->execute([$prefix . '-' . $date . '-%']);
            $last = $stmt->fetch();
            $lastNumber = $last ? (int) substr($last['kode_pesanan'], -4) : 0;
            $kode_pesanan = $prefix . '-' . $date . '-' . str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
            
            $insert = $pdo->prepare("
                INSERT INTO pesanan_stok (kode_pesanan, tipe_pemesan, mitra_id, user_id, status, catatan, tanggal_pesan) 
                VALUES (?, 'mitra', ?, ?, 'menunggu', ?, NOW())
            ");
            $insert->execute([$kode_pesanan, $mitra_id, $user_id, $catatan]);
            $pesanan_id = $pdo->lastInsertId();
            
            foreach ($items as $item) {
                $insert_item = $pdo->prepare("INSERT INTO detail_pesanan_stok (pesanan_stok_id, bahan_baku_id, jumlah) VALUES (?, ?, ?)");
                $insert_item->execute([$pesanan_id, $item['bahan_id'], $item['jumlah']]);
            }
            
            $pdo->commit();
            $_SESSION['success'] = "Pesanan stok berhasil dibuat dengan kode: $kode_pesanan";
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error'] = "Gagal membuat pesanan: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = "Pilih minimal satu bahan dengan jumlah > 0";
    }
    
    header("Location: pesanan-stok.php");
    exit;
}

$pesanan = $pdo->prepare("
    SELECT ps.*, 
           (SELECT COUNT(*) FROM detail_pesanan_stok WHERE pesanan_stok_id = ps.id) as jumlah_item,
           u.nama as diproses_nama
    FROM pesanan_stok ps 
    LEFT JOIN users u ON ps.diproses_oleh = u.id
    WHERE ps.mitra_id = ? 
    ORDER BY ps.tanggal_pesan DESC 
    LIMIT 20
");
$pesanan->execute([$mitra_id]);
$pesanan_list = $pesanan->fetchAll();

$pageTitle = "Pesanan Stok";
include '../includes/header.php';
?>

<div class="max-w-7xl mx-auto">
    <!-- Modern header with action button -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Pesanan Stok Bahan Baku</h1>
            <p class="text-gray-500 text-sm">Kelola permintaan stok bahan baku ke Pusat</p>
        </div>
        <button onclick="document.getElementById('modalPesanan').classList.remove('hidden')" class="bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-white font-semibold py-3 px-6 rounded-xl transition-all duration-200 flex items-center gap-2 shadow-lg shadow-amber-500/30 hover:scale-[1.02]">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
            </svg>
            Buat Pesanan Baru
        </button>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
    <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-5 py-4 rounded-2xl mb-6 flex items-center justify-between animate-fade-in">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-emerald-100 rounded-full flex items-center justify-center">
                <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
            <span class="font-medium"><?= $_SESSION['success']; unset($_SESSION['success']); ?></span>
        </div>
        <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 p-1">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
    <div class="bg-red-50 border border-red-200 text-red-700 px-5 py-4 rounded-2xl mb-6 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center">
                <svg class="w-5 h-5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </div>
            <span class="font-medium"><?= $_SESSION['error']; unset($_SESSION['error']); ?></span>
        </div>
        <button onclick="this.parentElement.remove()" class="text-red-500 hover:text-red-700 p-1">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>
    <?php endif; ?>

    <!-- Stok Saat Ini -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6">
        <div class="bg-gradient-to-r from-blue-500 to-cyan-500 px-6 py-4">
            <h2 class="text-lg font-semibold text-white flex items-center gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
                Stok Bahan Saat Ini
            </h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Bahan</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Stok Anda</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Stok Minimum</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($bahan_list as $b): ?>
                    <?php 
                    $stok = $stok_mitra_list[$b['id']] ?? null;
                    $jumlah = $stok ? $stok['jumlah'] : 0;
                    $minimum = $b['stok_minimum'] ?? 10;
                    ?>
                    <tr class="hover:bg-gray-50 transition <?= $jumlah <= $minimum ? 'bg-red-50' : '' ?>">
                        <td class="px-6 py-4 text-sm font-medium text-gray-800"><?= htmlspecialchars($b['nama']) ?></td>
                        <td class="px-6 py-4 text-sm <?= $jumlah <= $minimum ? 'text-red-600 font-semibold' : 'text-gray-600' ?>"><?= $jumlah ?> <?= $b['satuan'] ?></td>
                        <td class="px-6 py-4 text-sm text-gray-600"><?= $minimum ?> <?= $b['satuan'] ?></td>
                        <td class="px-6 py-4">
                            <?php if ($jumlah <= $minimum): ?>
                            <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-medium bg-red-100 text-red-700">
                                <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                </svg>
                                Perlu Restock
                            </span>
                            <?php else: ?>
                            <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-medium bg-green-100 text-green-700">
                                <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                </svg>
                                Aman
                            </span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Riwayat Pesanan -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100">
            <h3 class="font-semibold text-gray-800 flex items-center gap-2">
                <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                Riwayat Pesanan
            </h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Kode Pesanan</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Tanggal</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Jumlah Item</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Status</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($pesanan_list as $p): ?>
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-6 py-4 text-sm font-medium text-gray-800"><?= htmlspecialchars($p['kode_pesanan']) ?></td>
                        <td class="px-6 py-4 text-sm text-gray-600"><?= date('d/m/Y H:i', strtotime($p['tanggal_pesan'])) ?></td>
                        <td class="px-6 py-4 text-sm text-gray-600"><?= $p['jumlah_item'] ?> item</td>
                        <td class="px-6 py-4">
                            <?php
                            $badge = match($p['status']) {
                                'menunggu' => 'bg-yellow-100 text-yellow-700',
                                'disetujui' => 'bg-blue-100 text-blue-700',
                                'ditolak' => 'bg-red-100 text-red-700',
                                'selesai' => 'bg-green-100 text-green-700',
                                default => 'bg-gray-100 text-gray-700'
                            };
                            $statusText = match($p['status']) {
                                'menunggu' => 'Menunggu',
                                'disetujui' => 'Disetujui',
                                'ditolak' => 'Ditolak',
                                'selesai' => 'Selesai',
                                default => ucfirst($p['status'])
                            };
                            ?>
                            <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-medium <?= $badge ?>"><?= $statusText ?></span>
                        </td>
                        <td class="px-6 py-4">
                            <button onclick="lihatDetail(<?= $p['id'] ?>)" class="text-blue-600 hover:text-blue-800 text-sm font-medium flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                                Detail
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($pesanan_list)): ?>
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center text-gray-500">
                            <svg class="w-12 h-12 mx-auto text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                            </svg>
                            <p>Belum ada riwayat pesanan</p>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Buat Pesanan -->
<div id="modalPesanan" class="hidden fixed inset-0 z-50 overflow-y-auto">
    <div class="flex items-center justify-center min-h-screen px-4 py-8">
        <div class="fixed inset-0 bg-black/50 transition-opacity" onclick="document.getElementById('modalPesanan').classList.add('hidden')"></div>
        <div class="relative bg-white rounded-2xl shadow-2xl max-w-3xl w-full max-h-[90vh] overflow-hidden">
            <form method="POST">
                <div class="bg-gradient-to-r from-amber-500 to-orange-500 px-6 py-4 flex justify-between items-center">
                    <h3 class="text-lg font-semibold text-white flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                        </svg>
                        Buat Pesanan Stok Baru
                    </h3>
                    <button type="button" onclick="document.getElementById('modalPesanan').classList.add('hidden')" class="text-white/80 hover:text-white transition">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
                <div class="p-6 max-h-[50vh] overflow-y-auto">
                    <div class="mb-4 p-4 bg-blue-50 rounded-xl border border-blue-100">
                        <p class="text-sm text-blue-700">
                            <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            Pilih bahan baku yang ingin dipesan dan masukkan jumlah yang dibutuhkan.
                        </p>
                    </div>
                    <table class="w-full">
                        <thead>
                            <tr class="text-left text-xs font-semibold text-gray-500 uppercase border-b border-gray-200">
                                <th class="pb-3">Bahan</th>
                                <th class="pb-3">Stok Anda</th>
                                <th class="pb-3 text-right">Jumlah Pesan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php foreach ($bahan_list as $b): ?>
                            <?php 
                            $stok_m = $stok_mitra_list[$b['id']] ?? null;
                            $jumlah_m = $stok_m ? $stok_m['jumlah'] : 0;
                            ?>
                            <tr class="<?= $jumlah_m <= ($b['stok_minimum'] ?? 10) ? 'bg-red-50' : '' ?>">
                                <td class="py-3">
                                    <span class="text-sm font-medium text-gray-800"><?= htmlspecialchars($b['nama']) ?></span>
                                    <input type="hidden" name="bahan_id[]" value="<?= $b['id'] ?>">
                                </td>
                                <td class="py-3 text-sm <?= $jumlah_m <= ($b['stok_minimum'] ?? 10) ? 'text-red-600 font-semibold' : 'text-gray-600' ?>"><?= $jumlah_m ?> <?= $b['satuan'] ?></td>
                                <td class="py-3 text-right">
                                    <input type="number" name="jumlah[]" class="w-24 px-3 py-2 border border-gray-200 rounded-xl text-sm text-center focus:ring-2 focus:ring-amber-500 focus:border-transparent" min="0" value="0">
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <div class="mt-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Catatan (Opsional)</label>
                        <textarea name="catatan" rows="2" class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-amber-500 focus:border-transparent" placeholder="Tambahkan catatan untuk admin pusat..."></textarea>
                    </div>
                </div>
                <div class="px-6 py-4 bg-gray-50 flex justify-end gap-3 border-t border-gray-100">
                    <button type="button" onclick="document.getElementById('modalPesanan').classList.add('hidden')" class="px-5 py-2.5 text-gray-700 bg-gray-200 hover:bg-gray-300 rounded-xl font-medium transition">Batal</button>
                    <button type="submit" class="px-6 py-2.5 bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-white rounded-xl font-medium transition shadow-lg shadow-amber-500/30">Kirim Pesanan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Detail -->
<div id="modalDetail" class="hidden fixed inset-0 z-50 overflow-y-auto">
    <div class="flex items-center justify-center min-h-screen px-4">
        <div class="fixed inset-0 bg-black/50 transition-opacity" onclick="document.getElementById('modalDetail').classList.add('hidden')"></div>
        <div class="relative bg-white rounded-2xl shadow-2xl max-w-md w-full">
            <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center">
                <h3 class="text-lg font-semibold text-gray-800">Detail Pesanan</h3>
                <button onclick="document.getElementById('modalDetail').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 transition">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            <div class="p-6" id="detailContent">
                <div class="flex justify-center py-8">
                    <svg class="animate-spin h-8 w-8 text-amber-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function lihatDetail(id) {
    document.getElementById('detailContent').innerHTML = `
        <div class="flex justify-center py-8">
            <svg class="animate-spin h-8 w-8 text-amber-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
        </div>
    `;
    document.getElementById('modalDetail').classList.remove('hidden');
    
    fetch('../admin-pusat/ajax/pesanan-detail.php?id=' + id)
        .then(response => response.text())
        .then(html => {
            document.getElementById('detailContent').innerHTML = html;
        })
        .catch(error => {
            document.getElementById('detailContent').innerHTML = '<p class="text-red-500 text-center py-8">Gagal memuat detail pesanan</p>';
        });
}
</script>

<?php include '../includes/footer.php'; ?>
