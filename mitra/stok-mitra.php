<?php
require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

checkRole(['mitra']);

$pdo = db();
$auth = new Auth();

$mitra_id = $_SESSION['mitra_id'] ?? null;

// Handle update stok
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_stok') {
    $bahanId = $_POST['bahan_baku_id'];
    $jenisTransaksi = $_POST['jenis_transaksi'];
    $jumlah = (int)$_POST['jumlah'];
    
    // Get current stock
    $stmt = $pdo->prepare("SELECT jumlah FROM stok_mitra WHERE mitra_id = ? AND bahan_baku_id = ?");
    $stmt->execute([$mitra_id, $bahanId]);
    $result = $stmt->fetch();
    $currentStok = $result['jumlah'] ?? 0;
    
    if ($jenisTransaksi === 'masuk') {
        $newStok = $currentStok + $jumlah;
        $jenis = 'masuk';
    } elseif ($jenisTransaksi === 'keluar') {
        if ($jumlah > $currentStok) {
            alert('Jumlah keluar melebihi stok yang tersedia', 'error');
            redirect('mitra/stok-mitra.php');
        }
        $newStok = $currentStok - $jumlah;
        $jenis = 'keluar';
    } elseif ($jenisTransaksi === 'koreksi') {
        $newStok = $jumlah;
        $jenis = 'koreksi';
    }
    
    // Update stok
    $stmt = $pdo->prepare("
        INSERT INTO stok_mitra (mitra_id, bahan_baku_id, jumlah) 
        VALUES (?, ?, ?) 
        ON DUPLICATE KEY UPDATE jumlah = ?
    ");
    $stmt->execute([$mitra_id, $bahanId, $newStok, $newStok]);
    
    // Log riwayat
    $stmt = $pdo->prepare("
        INSERT INTO riwayat_stok_mitra 
        (mitra_id, bahan_baku_id, jenis, jumlah, stok_sebelum, stok_sesudah, keterangan, user_id) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $mitra_id,
        $bahanId,
        $jenis,
        $jumlah,
        $currentStok,
        $newStok,
        sanitize($_POST['keterangan'] ?? ''),
        $_SESSION['user_id']
    ]);
    
    $auth->logActivity($_SESSION['user_id'], 'update', 'stok_mitra', "Update stok {$jenis}: {$jumlah}");
    alert('Stok berhasil diperbarui');
    redirect('mitra/stok-mitra.php');
}

$stok = $pdo->prepare("
    SELECT sm.*, bb.nama as nama_bahan, bb.kode, bb.stok_minimum, s.nama as satuan
    FROM stok_mitra sm 
    JOIN bahan_baku bb ON sm.bahan_baku_id = bb.id 
    JOIN satuan s ON bb.satuan_id = s.id
    WHERE sm.mitra_id = ?
    ORDER BY bb.nama
");
$stok->execute([$mitra_id]);
$stok_list = $stok->fetchAll();

// Count status
$total_bahan = count($stok_list);
$stok_rendah_count = 0;
$stok_aman_count = 0;
foreach ($stok_list as $s) {
    if ($s['jumlah'] <= $s['stok_minimum']) {
        $stok_rendah_count++;
    } else {
        $stok_aman_count++;
    }
}

$pageTitle = "Stok Bahan";
include '../includes/header.php';
?>

<div class="max-w-6xl mx-auto">
    <!-- Modern header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Stok Bahan Baku</h1>
            <p class="text-gray-500 text-sm">Pantau ketersediaan bahan baku Anda</p>
        </div>
        <a href="pesanan-stok.php" class="inline-flex items-center gap-2 bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-white font-semibold py-3 px-6 rounded-xl transition-all duration-200 shadow-lg shadow-amber-500/30 hover:scale-[1.02]">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
            </svg>
            Pesan Stok
        </a>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">Total Jenis Bahan</p>
                    <p class="text-3xl font-bold text-gray-800 mt-1"><?= $total_bahan ?></p>
                </div>
                <div class="w-14 h-14 bg-gradient-to-br from-blue-500 to-blue-600 rounded-2xl flex items-center justify-center shadow-lg shadow-blue-500/30">
                    <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">Stok Aman</p>
                    <p class="text-3xl font-bold text-emerald-600 mt-1"><?= $stok_aman_count ?></p>
                </div>
                <div class="w-14 h-14 bg-gradient-to-br from-emerald-500 to-green-600 rounded-2xl flex items-center justify-center shadow-lg shadow-emerald-500/30">
                    <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-gray-500 text-sm">Perlu Restock</p>
                    <p class="text-3xl font-bold text-red-600 mt-1"><?= $stok_rendah_count ?></p>
                </div>
                <div class="w-14 h-14 bg-gradient-to-br from-red-500 to-red-600 rounded-2xl flex items-center justify-center shadow-lg shadow-red-500/30">
                    <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="bg-gradient-to-r from-blue-500 to-cyan-500 px-6 py-4">
            <h2 class="text-lg font-semibold text-white flex items-center gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
                Daftar Stok Bahan Baku
            </h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">No</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Nama Bahan</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Stok Saat Ini</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Stok Minimum</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Status</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($stok_list as $index => $s): ?>
                    <?php 
                    $jumlah = $s['jumlah'];
                    $minimum = $s['stok_minimum'] ?? 10;
                    ?>
                    <tr class="hover:bg-gray-50 transition <?= $jumlah <= $minimum ? 'bg-red-50' : '' ?>">
                        <td class="px-6 py-4 text-sm text-gray-600"><?= $index + 1 ?></td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-gradient-to-br from-amber-100 to-orange-100 rounded-xl flex items-center justify-center">
                                    <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                                    </svg>
                                </div>
                                <span class="font-medium text-gray-800"><?= htmlspecialchars($s['nama_bahan']) ?></span>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-sm <?= $jumlah <= $minimum ? 'text-red-600 font-bold' : 'text-gray-600' ?>"><?= $jumlah ?> <?= $s['satuan'] ?></td>
                        <td class="px-6 py-4 text-sm text-gray-600"><?= $minimum ?> <?= $s['satuan'] ?></td>
                        <td class="px-6 py-4">
                            <?php if ($jumlah <= $minimum): ?>
                            <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-medium bg-red-100 text-red-700">
                                <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                </svg>
                                Stok Rendah
                            </span>
                            <?php elseif ($jumlah <= $minimum * 1.5): ?>
                            <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-700">
                                <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                </svg>
                                Perlu Perhatian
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
                        <td class="px-6 py-4">
                            <button onclick='openStokModal(<?= json_encode([
                                "id" => $s["bahan_baku_id"],
                                "nama" => $s["nama_bahan"],
                                "kode" => $s["kode"],
                                "satuan_nama" => $s["satuan"],
                                "stok_saat_ini" => $s["jumlah"]
                            ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)' 
                                class="text-amber-600 hover:text-amber-700 font-medium text-sm">
                                Update
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($stok_list)): ?>
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center text-gray-500">
                            <div class="flex flex-col items-center">
                                <svg class="w-16 h-16 text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                                </svg>
                                <p class="text-lg font-medium">Belum ada data stok</p>
                                <p class="text-sm">Hubungi Admin untuk menambahkan stok awal</p>
                            </div>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Legend -->
    <div class="mt-6 bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
        <h3 class="font-semibold text-gray-800 mb-4 flex items-center gap-2">
            <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            Keterangan Status
        </h3>
        <div class="flex flex-wrap gap-6">
            <div class="flex items-center gap-3">
                <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-medium bg-green-100 text-green-700">Aman</span>
                <span class="text-sm text-gray-600">Stok mencukupi untuk operasional</span>
            </div>
            <div class="flex items-center gap-3">
                <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-700">Perlu Perhatian</span>
                <span class="text-sm text-gray-600">Stok mendekati batas minimum</span>
            </div>
            <div class="flex items-center gap-3">
                <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-medium bg-red-100 text-red-700">Stok Rendah</span>
                <span class="text-sm text-gray-600">Segera lakukan pemesanan stok</span>
            </div>
        </div>
    </div>
</div>
</div>

<script>
function openStokModal(stok) {
    document.getElementById('stokModal').classList.remove('hidden');
    document.getElementById('modal_bahan_id').value = stok.id;
    document.getElementById('modal_bahan_nama').textContent = stok.nama;
    document.getElementById('modal_bahan_kode').textContent = stok.kode;
    document.getElementById('modal_satuan').textContent = stok.satuan_nama;
    document.getElementById('modal_stok_saat_ini').textContent = parseInt(stok.stok_saat_ini);
}

function closeStokModal() {
    document.getElementById('stokModal').classList.add('hidden');
    document.getElementById('stokForm').reset();
}
</script>

<!-- Modal Update Stok -->
<div id="stokModal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-black opacity-50" onclick="closeStokModal()"></div>
    <div class="absolute inset-0 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-md relative">
            <div class="p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">
                    Update Stok - <span id="modal_bahan_nama"></span>
                </h3>
                
                <div class="mb-4 p-3 bg-gray-50 rounded-lg">
                    <div class="grid grid-cols-2 gap-2 text-sm">
                        <div>
                            <span class="text-gray-500">Kode:</span>
                            <span class="font-medium ml-1" id="modal_bahan_kode"></span>
                        </div>
                        <div>
                            <span class="text-gray-500">Satuan:</span>
                            <span class="font-medium ml-1" id="modal_satuan"></span>
                        </div>
                        <div class="col-span-2">
                            <span class="text-gray-500">Stok Saat Ini:</span>
                            <span class="font-bold text-lg ml-1" id="modal_stok_saat_ini"></span>
                        </div>
                    </div>
                </div>
                
                <form method="POST" id="stokForm">
                    <input type="hidden" name="action" value="update_stok">
                    <input type="hidden" name="bahan_baku_id" id="modal_bahan_id">
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Jenis Transaksi</label>
                        <select name="jenis_transaksi" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500">
                            <option value="masuk">Barang Masuk</option>
                            <option value="keluar">Barang Keluar</option>
                            <option value="koreksi">Koreksi / Stok Opname</option>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Jumlah</label>
                        <input type="number" name="jumlah" min="0" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500"
                            placeholder="Masukkan jumlah">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Keterangan (opsional)</label>
                        <textarea name="keterangan" rows="2"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500"
                            placeholder="Catatan tambahan"></textarea>
                    </div>
                    
                    <div class="flex space-x-3">
                        <button type="button" onclick="closeStokModal()" 
                            class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg font-medium">
                            Batal
                        </button>
                        <button type="submit" 
                            class="flex-1 bg-amber-600 hover:bg-amber-700 text-white px-4 py-2 rounded-lg font-medium">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
