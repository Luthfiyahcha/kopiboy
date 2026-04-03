<?php
require_once '../config/config.php';
require_once '../includes/auth.php';

checkRole(['penjual']);

$user_id = $_SESSION['user_id'];
$db = db();

// Get penjualan ID from URL
$penjualan_id = $_GET['id'] ?? null;

if (!$penjualan_id) {
    $_SESSION['error'] = "ID penjualan tidak valid!";
    header("Location: riwayat-penjualan.php");
    exit;
}

// Get penjualan data
$stmt = $db->prepare("
    SELECT p.* 
    FROM penjualan p
    WHERE p.id = ? AND p.user_id = ?
");
$stmt->execute([$penjualan_id, $user_id]);
$penjualan = $stmt->fetch();

if (!$penjualan) {
    $_SESSION['error'] = "Data penjualan tidak ditemukan atau bukan milik Anda!";
    header("Location: riwayat-penjualan.php");
    exit;
}

// Get detail penjualan
$detail_stmt = $db->prepare("
    SELECT dp.*, p.nama as nama_produk
    FROM detail_penjualan dp
    LEFT JOIN produk p ON dp.produk_id = p.id
    WHERE dp.penjualan_id = ?
");
$detail_stmt->execute([$penjualan_id]);
$detail_list = $detail_stmt->fetchAll();

// Get all produk for dropdown
$produk = $db->query("SELECT p.*, s.nama as nama_satuan FROM produk p 
                       JOIN satuan s ON p.satuan_id = s.id 
                       WHERE p.status = 'aktif' ORDER BY p.nama");
$produk_list = $produk->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tanggal = $_POST['tanggal'] ?? $penjualan['tanggal'];
    $lokasi_jualan = $_POST['lokasi_jualan'] ?? '';
    $shift = $_POST['shift'] ?? null;
    $uang_modal = floatval($_POST['uang_modal'] ?? 0);
    $pembelian_es_batu = floatval($_POST['pembelian_es_batu'] ?? 0);
    $lain_lain = floatval($_POST['lain_lain'] ?? 0);
    $setoran_tunai = floatval($_POST['setoran_tunai'] ?? 0);
    $setoran_qris = floatval($_POST['setoran_qris'] ?? 0);
    $catatan = $_POST['catatan'] ?? '';

    if (!$tanggal || !$lokasi_jualan) {
        $_SESSION['error'] = "Tanggal dan lokasi jualan harus diisi!";
        header("Location: edit-penjualan.php?id=$penjualan_id");
        exit;
    }

    try {
        $db->beginTransaction();

        $total_penjualan = 0;
        if (isset($_POST['produk_id']) && is_array($_POST['produk_id'])) {
            foreach ($_POST['produk_id'] as $idx => $produk_id) {
                $jumlah_terjual = intval($_POST['jumlah_terjual'][$idx] ?? 0);
                $harga_satuan = floatval($_POST['harga_satuan'][$idx] ?? 0);
                if ($jumlah_terjual > 0 && $harga_satuan > 0) {
                    $total_penjualan += $jumlah_terjual * $harga_satuan;
                }
            }
        }

        if ($total_penjualan <= 0) {
            $_SESSION['error'] = "Minimal ada 1 produk yang dijual!";
            header("Location: edit-penjualan.php?id=$penjualan_id");
            exit;
        }

        $total_setoran = $setoran_tunai + $setoran_qris;

        // Update penjualan
        $update_penjualan = $db->prepare("
            UPDATE penjualan SET
                tanggal = ?,
                shift = ?,
                lokasi_jualan = ?,
                uang_modal = ?,
                total_penjualan = ?,
                pembelian_es_batu = ?,
                lain_lain = ?,
                setoran_tunai = ?,
                setoran_qris = ?,
                total_setoran = ?,
                catatan = ?
            WHERE id = ? AND user_id = ?
        ");
        
        $update_penjualan->execute([
            $tanggal, $shift, $lokasi_jualan,
            $uang_modal, $total_penjualan, $pembelian_es_batu, $lain_lain, $setoran_tunai,
            $setoran_qris, $total_setoran, $catatan,
            $penjualan_id, $user_id
        ]);

        // Delete existing details
        $delete_details = $db->prepare("DELETE FROM detail_penjualan WHERE penjualan_id = ?");
        $delete_details->execute([$penjualan_id]);

        // Insert new details
        if (isset($_POST['produk_id']) && is_array($_POST['produk_id'])) {
            $insert_detail = $db->prepare("
                INSERT INTO detail_penjualan 
                (penjualan_id, produk_id, jumlah_terjual, jumlah_tambahan, jumlah_kembali, total_cup, harga_satuan, subtotal) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");

            foreach ($_POST['produk_id'] as $idx => $produk_id) {
                $jumlah_terjual = intval($_POST['jumlah_terjual'][$idx] ?? 0);
                $jumlah_tambahan = intval($_POST['jumlah_tambahan'][$idx] ?? 0);
                $jumlah_kembali = intval($_POST['jumlah_kembali'][$idx] ?? 0);
                $harga_satuan = floatval($_POST['harga_satuan'][$idx] ?? 0);

                if ($jumlah_terjual > 0 || $jumlah_tambahan > 0) {
                    $prod = $db->prepare("SELECT cup_per_botol FROM produk WHERE id = ?");
                    $prod->execute([$produk_id]);
                    $prod_info = $prod->fetch();
                    $total_cup = ($jumlah_terjual + $jumlah_tambahan) * ($prod_info['cup_per_botol'] ?? 12);
                    $subtotal = $jumlah_terjual * $harga_satuan;

                    $insert_detail->execute([
                        $penjualan_id, $produk_id, $jumlah_terjual, $jumlah_tambahan, 
                        $jumlah_kembali, $total_cup, $harga_satuan, $subtotal
                    ]);
                }
            }
        }

        $db->commit();
        $_SESSION['success'] = "Penjualan berhasil diperbarui! Kode: " . $penjualan['kode_transaksi'];
        header("Location: riwayat-penjualan.php");
        exit;

    } catch (Exception $e) {
        $db->rollBack();
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
}

$page_title = "Edit Penjualan";
include '../includes/header.php';
?>

<div class="mb-6">
    <div class="flex items-center gap-3">
        <a href="riwayat-penjualan.php" class="text-gray-600 hover:text-gray-900">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
            </svg>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Edit Penjualan</h1>
            <p class="text-gray-600 mt-1">Revisi laporan penjualan - <?= $penjualan['kode_transaksi'] ?></p>
        </div>
    </div>
</div>

<!-- Alert Info -->
<div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
    <div class="flex items-start">
        <svg class="w-5 h-5 text-blue-600 mr-2 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
        </svg>
        <div class="text-sm text-blue-800">
            <p class="font-medium">Anda sedang mengedit laporan penjualan:</p>
            <p class="mt-1">Tanggal: <strong><?= date('d F Y', strtotime($penjualan['tanggal'])) ?></strong> | Shift: <strong><?= $penjualan['shift'] ? "Shift " . $penjualan['shift'] : '-' ?></strong></p>
        </div>
    </div>
</div>

<form method="POST" class="space-y-6">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Informasi Penjualan -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-blue-50 to-white">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-blue-100 rounded-xl flex items-center justify-center">
                        <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                        </svg>
                    </div>
                    <h3 class="font-semibold text-gray-900">Informasi Penjualan</h3>
                </div>
            </div>
            <div class="p-6 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Tanggal</label>
                    <input type="date" name="tanggal" value="<?= $penjualan['tanggal'] ?>" max="<?= date('Y-m-d') ?>" required
                           class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-transparent transition">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Lokasi Jualan</label>
                    <input type="text" name="lokasi_jualan" value="<?= htmlspecialchars($penjualan['lokasi_jualan']) ?>" placeholder="Contoh: Pasar Baru, Toko Kelontong" required
                           class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-transparent transition">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Shift</label>
                    <select name="shift" class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-transparent transition">
                        <option value="">-- Pilih Shift --</option>
                        <option value="1" <?= $penjualan['shift'] == 1 ? 'selected' : '' ?>>Shift 1 (Pagi)</option>
                        <option value="2" <?= $penjualan['shift'] == 2 ? 'selected' : '' ?>>Shift 2 (Sore)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Uang Modal (Rp)</label>
                    <input type="number" name="uang_modal" step="1000" min="0" value="<?= $penjualan['uang_modal'] ?>"
                           class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-transparent transition">
                </div>
            </div>
        </div>

        <!-- Pengeluaran & Setoran -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-amber-50 to-white">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-amber-100 rounded-xl flex items-center justify-center">
                        <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        </svg>
                    </div>
                    <h3 class="font-semibold text-gray-900">Pengeluaran & Setoran</h3>
                </div>
            </div>
            <div class="p-6 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Pembelian Es Batu (Rp)</label>
                    <input type="number" name="pembelian_es_batu" step="1000" min="0" value="<?= $penjualan['pembelian_es_batu'] ?>"
                           class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-transparent transition">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Lain-lain (Rp)</label>
                    <input type="number" name="lain_lain" step="1000" min="0" value="<?= $penjualan['lain_lain'] ?>"
                           class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-transparent transition">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Setoran Tunai (Rp)</label>
                    <input type="number" name="setoran_tunai" step="1000" min="0" value="<?= $penjualan['setoran_tunai'] ?>"
                           class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-transparent transition">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Setoran QRIS (Rp)</label>
                    <input type="number" name="setoran_qris" step="1000" min="0" value="<?= $penjualan['setoran_qris'] ?>"
                           class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-transparent transition">
                </div>
            </div>
        </div>
    </div>

    <!-- Detail Penjualan Produk -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-green-50 to-white">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-green-100 rounded-xl flex items-center justify-center">
                        <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                        </svg>
                    </div>
                    <h3 class="font-semibold text-gray-900">Detail Penjualan Produk</h3>
                </div>
                <button type="button" onclick="tambahRow()" class="inline-flex items-center px-3 py-1.5 bg-green-600 text-white rounded-lg hover:bg-green-700 transition text-sm font-medium">
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                    </svg>
                    Tambah Produk
                </button>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full" id="tabelProduk">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Produk</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Harga</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">Terjual</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">Tambahan</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">Kembali</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Subtotal</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody id="produkBody" class="divide-y divide-gray-100">
                    <?php foreach ($detail_list as $detail): ?>
                    <tr class="produk-row hover:bg-gray-50">
                        <td class="px-4 py-3">
                            <select name="produk_id[]" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500 produk-select text-sm" required onchange="updateHarga(this)">
                                <option value="">-- Pilih Produk --</option>
                                <?php foreach ($produk_list as $p): ?>
                                <option value="<?= $p['id'] ?>" data-harga="<?= $p['harga_jual'] ?>" <?= $detail['produk_id'] == $p['id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['nama']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td class="px-4 py-3">
                            <input type="number" name="harga_satuan[]" value="<?= $detail['harga_satuan'] ?>" class="w-full px-3 py-2 bg-gray-100 border border-gray-200 rounded-lg text-right text-sm harga-input" readonly>
                        </td>
                        <td class="px-4 py-3">
                            <input type="number" name="jumlah_terjual[]" value="<?= $detail['jumlah_terjual'] ?>" class="w-20 mx-auto px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-center text-sm qty-input" step="1" min="0" onchange="hitungSubtotal(this)">
                        </td>
                        <td class="px-4 py-3">
                            <input type="number" name="jumlah_tambahan[]" value="<?= $detail['jumlah_tambahan'] ?>" class="w-20 mx-auto px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-center text-sm" step="1" min="0">
                        </td>
                        <td class="px-4 py-3">
                            <input type="number" name="jumlah_kembali[]" value="<?= $detail['jumlah_kembali'] ?>" class="w-20 mx-auto px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-center text-sm" step="1" min="0">
                        </td>
                        <td class="px-4 py-3">
                            <input type="number" class="w-full px-3 py-2 bg-gray-100 border border-gray-200 rounded-lg text-right text-sm font-semibold subtotal-input" readonly value="<?= $detail['subtotal'] ?>">
                        </td>
                        <td class="px-4 py-3 text-center">
                            <button type="button" onclick="hapusRow(this)" class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                </svg>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Catatan -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100">
            <h3 class="font-semibold text-gray-900">Catatan</h3>
        </div>
        <div class="p-6">
            <textarea name="catatan" rows="3" placeholder="Catatan tambahan (opsional)..."
                      class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500 focus:border-transparent transition resize-none"><?= htmlspecialchars($penjualan['catatan']) ?></textarea>
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="flex items-center gap-4">
        <a href="riwayat-penjualan.php" class="px-6 py-3 bg-gray-100 text-gray-700 rounded-xl hover:bg-gray-200 transition font-medium">
            Batal
        </a>
        <button type="submit" class="px-6 py-3 bg-amber-600 text-white rounded-xl hover:bg-amber-700 transition font-medium shadow-sm">
            <svg class="w-5 h-5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
            </svg>
            Update Penjualan
        </button>
    </div>
</form>

<script>
function updateHarga(select) {
    const row = select.closest('tr');
    const harga = select.selectedOptions[0]?.dataset.harga || 0;
    row.querySelector('.harga-input').value = harga;
    hitungSubtotal(row.querySelector('.qty-input'));
}

function hitungSubtotal(input) {
    const row = input.closest('tr');
    const jumlah = parseInt(row.querySelector('[name="jumlah_terjual[]"]')?.value || 0);
    const harga = parseFloat(row.querySelector('[name="harga_satuan[]"]')?.value || 0);
    const subtotal = jumlah * harga;
    row.querySelector('.subtotal-input').value = subtotal;
}

function tambahRow() {
    const tbody = document.getElementById('produkBody');
    const firstRow = tbody.querySelector('tr');
    if (!firstRow) return;
    
    const newRow = firstRow.cloneNode(true);
    newRow.querySelectorAll('input, select').forEach(el => {
        if (el.type === 'select-one') {
            el.selectedIndex = 0;
        } else {
            el.value = el.classList.contains('harga-input') || el.classList.contains('subtotal-input') ? 0 : '';
        }
    });
    tbody.appendChild(newRow);
}

function hapusRow(btn) {
    const tbody = document.getElementById('produkBody');
    if (tbody.querySelectorAll('tr').length > 1) {
        btn.closest('tr').remove();
    } else {
        alert('Minimal harus ada 1 produk');
    }
}
</script>

<?php include '../includes/footer.php'; ?>
