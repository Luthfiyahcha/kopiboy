<?php
$pageTitle = 'Kelola Stok Pusat';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';

checkRole([ROLE_ADMIN_PUSAT]);

$db = db();
$auth = new Auth();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $bahanId = $_POST['bahan_baku_id'];
    $jumlah = (int)$_POST['jumlah'];
    
    // Get current stock
    $stmt = $db->prepare("SELECT jumlah FROM stok_pusat WHERE bahan_baku_id = ?");
    $stmt->execute([$bahanId]);
    $currentStok = $stmt->fetch()['jumlah'] ?? 0;
    
    if ($action === 'masuk') {
        $newStok = $currentStok + $jumlah;
        $jenis = 'masuk';
    } elseif ($action === 'keluar') {
        if ($jumlah > $currentStok) {
            alert('Jumlah keluar melebihi stok yang tersedia', 'error');
            redirect('admin-pusat/stok-pusat.php');
        }
        $newStok = $currentStok - $jumlah;
        $jenis = 'keluar';
    } elseif ($action === 'koreksi') {
        $newStok = $jumlah;
        $jenis = 'koreksi';
    }
    
    // Update stok
    $stmt = $db->prepare("INSERT INTO stok_pusat (bahan_baku_id, jumlah) VALUES (?, ?) ON DUPLICATE KEY UPDATE jumlah = ?");
    $stmt->execute([$bahanId, $newStok, $newStok]);
    
    // Log riwayat
    $stmt = $db->prepare("INSERT INTO riwayat_stok_pusat (bahan_baku_id, jenis, jumlah, stok_sebelum, stok_sesudah, keterangan, user_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $bahanId,
        $jenis,
        $jumlah,
        $currentStok,
        $newStok,
        sanitize($_POST['keterangan'] ?? ''),
        $_SESSION['user_id']
    ]);
    
    $auth->logActivity($_SESSION['user_id'], 'update', 'stok_pusat', "Update stok {$jenis}: {$jumlah}");
    alert('Stok berhasil diperbarui');
    redirect('admin-pusat/stok-pusat.php');
}

// Get all stok
$stmt = $db->query("
    SELECT bb.*, s.nama as satuan_nama, COALESCE(sp.jumlah, 0) as stok_saat_ini
    FROM bahan_baku bb 
    JOIN satuan s ON bb.satuan_id = s.id 
    LEFT JOIN stok_pusat sp ON bb.id = sp.bahan_baku_id
    WHERE bb.status = 'aktif'
    ORDER BY bb.nama ASC
");
$stokList = $stmt->fetchAll();

// Get riwayat stok
$stmt = $db->query("
    SELECT r.*, bb.nama as bahan_nama, u.nama as user_nama
    FROM riwayat_stok_pusat r
    JOIN bahan_baku bb ON r.bahan_baku_id = bb.id
    JOIN users u ON r.user_id = u.id
    ORDER BY r.created_at DESC
    LIMIT 20
");
$riwayatList = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    <!-- Quick Stats -->
    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
        <div class="text-center">
            <p class="text-sm text-gray-500 mb-1">Total Item</p>
            <p class="text-3xl font-bold text-gray-900"><?= count($stokList) ?></p>
        </div>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
        <div class="text-center">
            <p class="text-sm text-gray-500 mb-1">Stok Rendah</p>
            <p class="text-3xl font-bold text-red-600">
                <?= count(array_filter($stokList, fn($s) => $s['stok_saat_ini'] < $s['stok_minimum'])) ?>
            </p>
        </div>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
        <div class="text-center">
            <p class="text-sm text-gray-500 mb-1">Stok Aman</p>
            <p class="text-3xl font-bold text-green-600">
                <?= count(array_filter($stokList, fn($s) => $s['stok_saat_ini'] >= $s['stok_minimum'])) ?>
            </p>
        </div>
    </div>
</div>

<div class="mb-6 flex justify-end">
    <button onclick="generateForecastBahan()" id="btn-forecast" class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg font-medium flex items-center shadow-sm transition-colors">
        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
        </svg>
        <span id="btn-forecast-text">Auto-Update Min Stok (Forecast)</span>
    </button>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Stok Table -->
    <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-6 border-b">
            <h3 class="text-lg font-semibold text-gray-900">Daftar Stok Bahan Baku</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Bahan</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Stok</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($stokList as $stok): 
                        $isLow = $stok['stok_saat_ini'] < $stok['stok_minimum'];
                    ?>
                    <tr class="hover:bg-gray-50 <?= $isLow ? 'bg-red-50' : '' ?>">
                        <td class="px-6 py-4">
                            <p class="text-sm font-medium text-gray-900"><?= htmlspecialchars($stok['nama']) ?></p>
                            <p class="text-xs text-gray-500"><?= htmlspecialchars($stok['kode']) ?></p>
                        </td>
                        <td class="px-6 py-4">
                            <p class="text-sm font-semibold <?= $isLow ? 'text-red-600' : 'text-gray-900' ?>">
                                <?= number_format($stok['stok_saat_ini']) ?> <?= $stok['satuan_nama'] ?>
                            </p>
                            <p class="text-xs text-gray-500">Min: <?= number_format($stok['stok_minimum']) ?></p>
                        </td>
                        <td class="px-6 py-4">
                            <span class="px-2 py-1 rounded-full text-xs font-medium <?= $isLow ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' ?>">
                                <?= $isLow ? 'Rendah' : 'Aman' ?>
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <button onclick='openStokModal(<?= json_encode($stok) ?>)' 
                                class="text-amber-600 hover:text-amber-700 font-medium text-sm">
                                Update
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Riwayat Stok -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100">
        <div class="p-6 border-b">
            <h3 class="text-lg font-semibold text-gray-900">Riwayat Stok</h3>
        </div>
        <div class="p-4 max-h-96 overflow-y-auto">
            <?php foreach ($riwayatList as $riwayat): 
                $iconClass = match($riwayat['jenis']) {
                    'masuk' => 'bg-green-100 text-green-600',
                    'keluar' => 'bg-red-100 text-red-600',
                    default => 'bg-yellow-100 text-yellow-600'
                };
            ?>
            <div class="flex items-start space-x-3 mb-4 pb-4 border-b border-gray-100 last:border-0">
                <div class="p-2 rounded-full <?= $iconClass ?>">
                    <?php if ($riwayat['jenis'] === 'masuk'): ?>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                    </svg>
                    <?php elseif ($riwayat['jenis'] === 'keluar'): ?>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"></path>
                    </svg>
                    <?php else: ?>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                    </svg>
                    <?php endif; ?>
                </div>
                <div class="flex-1">
                    <p class="text-sm font-medium text-gray-900"><?= htmlspecialchars($riwayat['bahan_nama']) ?></p>
                    <p class="text-xs text-gray-500">
                        <?= ucfirst($riwayat['jenis']) ?>: <?= number_format($riwayat['jumlah']) ?>
                        (<?= $riwayat['stok_sebelum'] ?> → <?= $riwayat['stok_sesudah'] ?>)
                    </p>
                    <p class="text-xs text-gray-400"><?= formatTanggal($riwayat['created_at'], 'd M Y H:i') ?></p>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (empty($riwayatList)): ?>
            <p class="text-sm text-gray-500 text-center py-4">Belum ada riwayat</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Update Stok -->
<div id="stokModal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-black opacity-50" onclick="closeStokModal()"></div>
    <div class="absolute inset-0 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-md relative">
            <div class="p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Update Stok</h3>
                <p id="modalBahanNama" class="text-gray-600 mb-4"></p>
                
                <form method="POST">
                    <input type="hidden" name="bahan_baku_id" id="formBahanId">
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Jenis Transaksi</label>
                        <select name="action" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                            <option value="masuk">Barang Masuk</option>
                            <option value="keluar">Barang Keluar</option>
                            <option value="koreksi">Koreksi / Stok Opname</option>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Jumlah</label>
                        <input type="number" name="jumlah" required min="0"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Keterangan</label>
                        <textarea name="keterangan" rows="2"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500"></textarea>
                    </div>
                    
                    <div class="flex space-x-3">
                        <button type="button" onclick="closeStokModal()" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg font-medium">
                            Batal
                        </button>
                        <button type="submit" class="flex-1 bg-amber-600 hover:bg-amber-700 text-white px-4 py-2 rounded-lg font-medium">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function openStokModal(data) {
    document.getElementById('formBahanId').value = data.id;
    document.getElementById('modalBahanNama').textContent = data.nama + ' (Stok saat ini: ' + data.stok_saat_ini + ' ' + data.satuan_nama + ')';
    document.getElementById('stokModal').classList.remove('hidden');
}

function closeStokModal() {
    document.getElementById('stokModal').classList.add('hidden');
}

function generateForecastBahan() {
    if (!confirm('Peringatan: Proses ini akan menjalankan algoritma forecasting pada data historis pemakaian (Barang Keluar/Stok Terpakai) dan mengupdate nilai Min Stok untuk semua bahan baku. Lanjutkan?')) return;
    
    const btn = document.getElementById('btn-forecast');
    const textInfo = document.getElementById('btn-forecast-text');
    btn.disabled = true;
    btn.classList.add('opacity-75');
    textInfo.innerText = 'Memproses...';
    
    fetch('ajax/generate-forecast-bahan.php')
        .then(r => r.json())
        .then(res => {
            if(res.status === 'success') {
                alert(res.message);
                window.location.reload();
            } else {
                alert(res.message);
            }
        })
        .catch(e => {
            alert('Gagal memproses forecast. Terjadi kesalahan pada server.');
            console.error(e);
        })
        .finally(() => {
            btn.disabled = false;
            btn.classList.remove('opacity-75');
            textInfo.innerText = 'Auto-Update Min Stok (Forecast)';
        });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
