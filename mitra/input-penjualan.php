<?php
require_once '../config/config.php';
require_once '../includes/auth.php';

checkRole(['mitra']);

$pdo = db();

$user_id = $_SESSION['user_id'];
$mitra_id = $_SESSION['mitra_id'] ?? null;

// Get produk list
$produk = $pdo->query("SELECT * FROM produk WHERE status = 'aktif' ORDER BY nama");
$produk_list = $produk->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
    $shift = $_POST['shift'] ?? '1';
    $uang_modal = floatval($_POST['uang_modal'] ?? 0);
    $pembelian_es_batu = floatval($_POST['pembelian_es_batu'] ?? 0);
    $lain_lain = floatval($_POST['lain_lain'] ?? 0);
    $setoran_tunai = floatval($_POST['setoran_tunai'] ?? 0);
    $setoran_qris = floatval($_POST['setoran_qris'] ?? 0);
    $catatan = $_POST['catatan'] ?? '';
    
    // Get products data
    $produk_ids = $_POST['produk_id'] ?? [];
    $jumlah_terjuals = $_POST['jumlah_terjual'] ?? [];
    
    if ($mitra_id && count($produk_ids) > 0) {
        try {
            $pdo->beginTransaction();
            
            $prefix = 'TRX';
            $date = date('Ym');
            $stmt = $pdo->prepare("SELECT kode_transaksi FROM penjualan WHERE kode_transaksi LIKE ? ORDER BY id DESC LIMIT 1");
            $stmt->execute([$prefix . '-' . $date . '-%']);
            $last = $stmt->fetch();
            $lastNumber = $last ? (int) substr($last['kode_transaksi'], -4) : 0;
            $kode_transaksi = $prefix . '-' . $date . '-' . str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
            
            // Calculate totals
            $total_penjualan = 0;
            $details = [];
            
            foreach ($produk_ids as $index => $pid) {
                $jumlah = intval($jumlah_terjuals[$index] ?? 0);
                if ($jumlah > 0) {
                    $prod = $pdo->prepare("SELECT * FROM produk WHERE id = ?");
                    $prod->execute([$pid]);
                    $produk_info = $prod->fetch();
                    if ($produk_info) {
                        $subtotal = $produk_info['harga_jual'] * $jumlah;
                        $total_penjualan += $subtotal;
                        $details[] = [
                            'produk_id' => $pid,
                            'jumlah_terjual' => $jumlah,
                            'harga_satuan' => $produk_info['harga_jual'],
                            'subtotal' => $subtotal
                        ];
                    }
                }
            }
            
            $total_setoran = $setoran_tunai + $setoran_qris;
            
            // Insert penjualan
            $insert = $pdo->prepare("
                INSERT INTO penjualan (kode_transaksi, tanggal, tipe_penjual, mitra_id, user_id, shift, 
                    uang_modal, total_penjualan, pembelian_es_batu, lain_lain, setoran_tunai, setoran_qris, total_setoran, catatan) 
                VALUES (?, ?, 'mitra', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $insert->execute([
                $kode_transaksi, $tanggal, $mitra_id, $user_id, $shift,
                $uang_modal, $total_penjualan, $pembelian_es_batu, $lain_lain, 
                $setoran_tunai, $setoran_qris, $total_setoran, $catatan
            ]);
            $penjualan_id = $pdo->lastInsertId();
            
            // Insert detail penjualan
            foreach ($details as $detail) {
                $insert_detail = $pdo->prepare("
                    INSERT INTO detail_penjualan (penjualan_id, produk_id, jumlah_terjual, harga_satuan, subtotal) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $insert_detail->execute([
                    $penjualan_id, 
                    $detail['produk_id'], 
                    $detail['jumlah_terjual'], 
                    $detail['harga_satuan'], 
                    $detail['subtotal']
                ]);
            }
            
            $pdo->commit();
            $_SESSION['success'] = "Penjualan berhasil dicatat! Kode: $kode_transaksi, Total: " . formatRupiah($total_penjualan);
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error'] = "Gagal mencatat penjualan: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = "Pilih minimal satu produk dengan jumlah > 0";
    }
    
    header("Location: input-penjualan.php");
    exit;
}

$pageTitle = "Input Penjualan";
include '../includes/header.php';
?>

<div class="max-w-7xl mx-auto">
    <!-- Modern header -->
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Input Penjualan Harian</h1>
            <p class="text-gray-500 text-sm">Catat semua penjualan produk Anda hari ini</p>
        </div>
        <a href="riwayat-penjualan.php" class="inline-flex items-center gap-2 text-amber-600 hover:text-amber-700 font-medium">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            Lihat Riwayat
        </a>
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

    <form method="POST" id="formPenjualan">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Form Input -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Info Transaksi -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="bg-gradient-to-r from-amber-500 to-orange-500 px-6 py-4">
                        <h2 class="text-lg font-semibold text-white flex items-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                            </svg>
                            Informasi Transaksi
                        </h2>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Tanggal</label>
                                <input type="date" name="tanggal" class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-amber-500 focus:border-transparent transition" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Shift</label>
                                <select name="shift" class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-amber-500 focus:border-transparent transition">
                                    <option value="1">Shift 1 (Pagi)</option>
                                    <option value="2">Shift 2 (Sore)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Uang Modal</label>
                                <input type="number" name="uang_modal" class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-amber-500 focus:border-transparent transition" value="200000" min="0">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Produk Terjual -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="bg-gradient-to-r from-blue-500 to-cyan-500 px-6 py-4">
                        <h2 class="text-lg font-semibold text-white flex items-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                            </svg>
                            Produk Terjual
                        </h2>
                    </div>
                    <div class="p-6">
                        <div class="space-y-4" id="produk-container">
                            <?php foreach ($produk_list as $index => $p): ?>
                            <div class="flex items-center gap-4 p-4 bg-gray-50 rounded-xl hover:bg-gray-100 transition">
                                <input type="hidden" name="produk_id[]" value="<?= $p['id'] ?>">
                                <div class="flex-1">
                                    <p class="font-medium text-gray-800"><?= htmlspecialchars($p['nama']) ?></p>
                                    <p class="text-sm text-amber-600 font-semibold"><?= formatRupiah($p['harga_jual']) ?>/cup</p>
                                </div>
                                <div class="flex items-center gap-3">
                                    <button type="button" onclick="decreaseQty(this)" class="w-10 h-10 bg-gray-200 hover:bg-gray-300 rounded-xl flex items-center justify-center transition">
                                        <svg class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"/>
                                        </svg>
                                    </button>
                                    <input type="number" name="jumlah_terjual[]" class="w-20 px-3 py-2 border border-gray-200 rounded-xl text-center font-semibold focus:ring-2 focus:ring-amber-500 focus:border-transparent qty-input" value="0" min="0" data-harga="<?= $p['harga_jual'] ?>" onchange="hitungTotal()">
                                    <button type="button" onclick="increaseQty(this)" class="w-10 h-10 bg-amber-500 hover:bg-amber-600 rounded-xl flex items-center justify-center transition">
                                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                                        </svg>
                                    </button>
                                </div>
                                <div class="w-32 text-right">
                                    <p class="text-sm text-gray-500">Subtotal</p>
                                    <p class="font-semibold text-gray-800 subtotal" data-index="<?= $index ?>">Rp 0</p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="space-y-6 sticky top-6">
                <!-- Pengeluaran & Setoran -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="bg-gradient-to-r from-emerald-500 to-green-500 px-6 py-4">
                        <h2 class="text-lg font-semibold text-white flex items-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                            Pengeluaran & Setoran
                        </h2>
                    </div>
                    <div class="p-6 space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Pembelian Es Batu</label>
                            <input type="number" name="pembelian_es_batu" class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-amber-500 focus:border-transparent transition" value="0" min="0">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Pengeluaran Lain-lain</label>
                            <input type="number" name="lain_lain" class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-amber-500 focus:border-transparent transition" value="0" min="0">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Setoran Tunai</label>
                            <input type="number" name="setoran_tunai" id="setoran_tunai" class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-amber-500 focus:border-transparent transition" value="0" min="0" onchange="hitungSetoran()">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Setoran QRIS</label>
                            <input type="number" name="setoran_qris" id="setoran_qris" class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-amber-500 focus:border-transparent transition" value="0" min="0" onchange="hitungSetoran()">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Catatan (Opsional)</label>
                            <textarea name="catatan" rows="2" class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-amber-500 focus:border-transparent transition" placeholder="Tambahkan catatan jika diperlukan..."></textarea>
                        </div>
                    </div>
                </div>

                <!-- Summary -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="bg-gradient-to-r from-gray-800 to-gray-900 px-6 py-4">
                        <h2 class="text-lg font-semibold text-white flex items-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                            </svg>
                            Ringkasan
                        </h2>
                    </div>
                    <div class="p-6 space-y-4">
                        <div class="flex justify-between items-center pb-4 border-b border-gray-100">
                            <span class="text-gray-600">Total Penjualan</span>
                            <span class="text-xl font-bold text-gray-800" id="total_penjualan">Rp 0</span>
                        </div>
                        <div class="flex justify-between items-center pb-4 border-b border-gray-100">
                            <span class="text-gray-600">Total Setoran</span>
                            <span class="text-xl font-bold text-emerald-600" id="total_setoran">Rp 0</span>
                        </div>
                        
                        <button type="submit" class="w-full bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-white font-semibold py-4 px-6 rounded-xl transition-all duration-200 transform hover:scale-[1.02] flex items-center justify-center gap-2 shadow-lg shadow-amber-500/30">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                            Simpan Penjualan
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
function increaseQty(btn) {
    const input = btn.parentElement.querySelector('input[type="number"]');
    input.value = parseInt(input.value || 0) + 1;
    hitungTotal();
}

function decreaseQty(btn) {
    const input = btn.parentElement.querySelector('input[type="number"]');
    const val = parseInt(input.value || 0);
    if (val > 0) {
        input.value = val - 1;
        hitungTotal();
    }
}

function hitungTotal() {
    const inputs = document.querySelectorAll('.qty-input');
    let total = 0;
    
    inputs.forEach((input, index) => {
        const qty = parseInt(input.value || 0);
        const harga = parseFloat(input.dataset.harga || 0);
        const subtotal = qty * harga;
        total += subtotal;
        
        // Update subtotal display
        const subtotalEl = document.querySelector(`.subtotal[data-index="${index}"]`);
        if (subtotalEl) {
            subtotalEl.textContent = 'Rp ' + subtotal.toLocaleString('id-ID');
        }
    });
    
    document.getElementById('total_penjualan').textContent = 'Rp ' + total.toLocaleString('id-ID');
}

function hitungSetoran() {
    const tunai = parseInt(document.getElementById('setoran_tunai').value || 0);
    const qris = parseInt(document.getElementById('setoran_qris').value || 0);
    const total = tunai + qris;
    document.getElementById('total_setoran').textContent = 'Rp ' + total.toLocaleString('id-ID');
}

// Initialize
hitungTotal();
hitungSetoran();
</script>

<?php include '../includes/footer.php'; ?>
