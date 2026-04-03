<?php
$pageTitle = 'INPUT DATA';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';

checkRole([ROLE_ADMIN_PUSAT, ROLE_OWNER]);

$db = db();
$user_id = $_SESSION['user_id'];

// Get Cabang List
$cabang = $db->query("SELECT id, nama FROM cabang WHERE status = 'aktif' ORDER BY nama ASC");
$cabang_list = $cabang->fetchAll();

// Get Product List
$produk = $db->query("SELECT p.*, s.nama as nama_satuan FROM produk p 
                       JOIN satuan s ON p.satuan_id = s.id 
                       WHERE p.status = 'aktif' ORDER BY p.nama");
$produk_list = $produk->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
    $gerobak_id = $_POST['gerobak_id'] ?? '';
    $shift = $_POST['shift'] ?? '1';
    $catatan = ($_POST['catatan'] ?? '') . ' [Input Manual]';

    if (!$tanggal || !$gerobak_id) {
        alert("Tanggal dan Gerobak harus diisi!", "error");
    } else {
        try {
            $db->beginTransaction();

            $kode_transaksi = 'TRX-ASLI-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);

            $total_penjualan = 0;
            $details = [];

            if (isset($_POST['produk_id']) && is_array($_POST['produk_id'])) {
                foreach ($_POST['produk_id'] as $idx => $produk_id) {
                    $jumlah_terjual = intval($_POST['jumlah_terjual'][$idx] ?? 0);
                    $harga_satuan = floatval($_POST['harga_satuan'][$idx] ?? 0);
                    
                    if ($jumlah_terjual > 0) {
                        $subtotal = $jumlah_terjual * $harga_satuan;
                        $total_penjualan += $subtotal;
                        
                        // Get produk info for cup calculation
                        $prod = $db->prepare("SELECT cup_per_botol FROM produk WHERE id = ?");
                        $prod->execute([$produk_id]);
                        $prod_info = $prod->fetch();
                        $total_cup = $jumlah_terjual * ($prod_info['cup_per_botol'] ?? 12);

                        $details[] = [
                            'produk_id' => $produk_id,
                            'jumlah_terjual' => $jumlah_terjual,
                            'harga_satuan' => $harga_satuan,
                            'subtotal' => $subtotal,
                            'total_cup' => $total_cup
                        ];
                    }
                }
            }

            if (empty($details)) {
                throw new Exception("Minimal ada 1 produk yang terjual!");
            }

            // Insert Main Penjualan (using total_penjualan as total_setoran too by default for Manual Input)
            $insert_penjualan = $db->prepare("
                INSERT INTO penjualan 
                (kode_transaksi, tanggal, tipe_penjual, gerobak_id, user_id, shift, lokasi_jualan, 
                 total_penjualan, total_setoran, setoran_tunai, catatan) 
                VALUES (?, ?, 'gerobak', ?, ?, ?, 'Input Manual', ?, ?, ?, ?)
            ");
            
            $insert_penjualan->execute([
                $kode_transaksi, $tanggal, $gerobak_id, $user_id, $shift, 
                $total_penjualan, $total_penjualan, $total_penjualan, $catatan
            ]);

            $penjualan_id = $db->lastInsertId();

            // Insert Details
            $insert_detail = $db->prepare("
                INSERT INTO detail_penjualan 
                (penjualan_id, produk_id, jumlah_terjual, total_cup, harga_satuan, subtotal) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            foreach ($details as $d) {
                $insert_detail->execute([
                    $penjualan_id, $d['produk_id'], $d['jumlah_terjual'], 
                    $d['total_cup'], $d['harga_satuan'], $d['subtotal']
                ]);
            }

            $db->commit();
            alert("Data berhasil disimpan! Kode: $kode_transaksi", "success");
            redirect('admin-pusat/data-penjualan.php');
        } catch (Exception $e) {
            $db->rollBack();
            alert("Error: " . $e->getMessage(), "error");
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-900">INPUT DATA</h1>
    <p class="text-gray-600">MASUKKAN DATA PENJUALAN</p>
</div>

<form method="POST" class="space-y-6">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-amber-50 to-white">
            <h3 class="font-semibold text-gray-900">Informasi Penjualan</h3>
        </div>
        <div class="p-6 grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Tanggal</label>
                <input type="date" name="tanggal" value="<?= date('Y-m-d') ?>" required
                       class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-amber-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Cabang</label>
                <select id="cabang_selector" onchange="loadGerobak(this.value)" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-amber-500" required>
                    <option value="">-- Pilih Cabang --</option>
                    <?php foreach ($cabang_list as $c): ?>
                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Gerobak</label>
                <select name="gerobak_id" id="gerobak_selector" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-amber-500" required disabled>
                    <option value="">-- Pilih Gerobak --</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Shift</label>
                <select name="shift" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-amber-500">
                    <option value="1">Shift 1</option>
                    <option value="2">Shift 2</option>
                </select>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-green-50 to-white">
            <div class="flex items-center justify-between">
                <h3 class="font-semibold text-gray-900">Rincian Produk</h3>
                <button type="button" onclick="tambahRow()" class="px-3 py-1 bg-green-600 text-white rounded text-sm hover:bg-green-700">
                    + Tambah Produk
                </button>
            </div>
        </div>
        <div class="p-6 overflow-x-auto">
            <table class="w-full border-collapse" id="tabelProduk">
                <thead>
                    <tr class="text-left text-xs font-semibold text-gray-500 uppercase">
                        <th class="pb-3 pr-4">Produk</th>
                        <th class="pb-3 pr-4 text-right">Harga</th>
                        <th class="pb-3 pr-4 text-center">Terjual</th>
                        <th class="pb-3 text-right">Subtotal</th>
                        <th class="pb-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody id="produkBody">
                    <tr class="produk-row border-t border-gray-50">
                        <td class="py-3 pr-4">
                            <select name="produk_id[]" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm produk-select" required onchange="updateHarga(this)">
                                <option value="">-- Pilih Produk --</option>
                                <?php foreach ($produk_list as $p): ?>
                                <option value="<?= $p['id'] ?>" data-harga="<?= $p['harga_jual'] ?>"><?= htmlspecialchars($p['nama']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td class="py-3 pr-4 text-right">
                            <input type="number" name="harga_satuan[]" class="w-32 px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-right text-sm harga-input" readonly>
                        </td>
                        <td class="py-3 pr-4 text-center">
                            <input type="number" name="jumlah_terjual[]" class="w-20 px-3 py-2 border border-gray-200 rounded-lg text-center text-sm qty-input" min="0" value="0" onchange="hitungSubtotal(this)">
                        </td>
                        <td class="py-3 text-right">
                            <input type="number" class="w-32 px-3 py-2 bg-gray-50 border border-gray-200 rounded-lg text-right text-sm font-bold subtotal-input" readonly value="0">
                        </td>
                        <td class="py-3 text-center">
                            <button type="button" onclick="hapusRow(this)" class="text-red-500 hover:text-red-700">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            </button>
                        </td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr class="border-t-2 border-gray-100">
                        <td colspan="3" class="pt-4 text-right font-bold text-gray-700 uppercase text-xs">Grand Total</td>
                        <td class="pt-4 text-right font-bold text-xl text-green-600" id="grandTotalLabel">Rp 0</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
        <label class="block text-sm font-medium text-gray-700 mb-2">KETERANGAN</label>
        <textarea name="catatan" class="w-full px-4 py-2 border border-gray-200 rounded-lg focus:ring-2 focus:ring-amber-500" placeholder="KETERANGAN"></textarea>
    </div>

    <div class="flex items-center gap-4">
        <a href="data-penjualan.php" class="px-6 py-3 bg-gray-100 text-gray-700 rounded-xl hover:bg-gray-200 transition font-medium">Batal</a>
        <button type="submit" class="px-8 py-3 bg-amber-600 text-white rounded-xl hover:bg-amber-700 transition font-bold shadow-lg">SIMPAN</button>
    </div>
</form>

<script>
function loadGerobak(cabangId) {
    const gerobakSelector = document.getElementById('gerobak_selector');
    if (!cabangId) {
        gerobakSelector.innerHTML = '<option value="">-- Pilih Gerobak --</option>';
        gerobakSelector.disabled = true;
        return;
    }
    
    fetch('ajax/get-gerobak.php?cabang_id=' + cabangId)
        .then(res => res.text())
        .then(html => {
            gerobakSelector.innerHTML = html;
            gerobakSelector.disabled = false;
        });
}

function updateHarga(select) {
    const row = select.closest('tr');
    const price = select.selectedOptions[0]?.dataset.harga || 0;
    row.querySelector('.harga-input').value = price;
    hitungSubtotal(row.querySelector('.qty-input'));
}

function hitungSubtotal(input) {
    const row = input.closest('tr');
    const qty = parseInt(row.querySelector('.qty-input').value || 0);
    const price = parseFloat(row.querySelector('.harga-input').value || 0);
    const subtotal = qty * price;
    row.querySelector('.subtotal-input').value = subtotal;
    
    updateGrandTotal();
}

function updateGrandTotal() {
    let grand = 0;
    document.querySelectorAll('.subtotal-input').forEach(input => {
        grand += parseFloat(input.value || 0);
    });
    
    document.getElementById('grandTotalLabel').textContent = 'Rp ' + grand.toLocaleString('id-ID');
}

function tambahRow() {
    const tbody = document.getElementById('produkBody');
    const firstRow = tbody.querySelector('tr');
    const newRow = firstRow.cloneNode(true);
    
    newRow.querySelectorAll('input').forEach(i => i.value = 0);
    newRow.querySelector('select').value = "";
    
    tbody.appendChild(newRow);
}

function hapusRow(btn) {
    const tbody = document.getElementById('produkBody');
    if (tbody.querySelectorAll('tr').length > 1) {
        btn.closest('tr').remove();
        updateGrandTotal();
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
