<?php
$pageTitle = 'Stok Cabang';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

checkRole([ROLE_ADMIN_CABANG]);

$cabangId = $_SESSION['cabang_id'];
$db = db();
$auth = new Auth();

// Handle update stok
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_stok') {
    $bahanId = $_POST['bahan_baku_id'];
    $jenisTransaksi = $_POST['jenis_transaksi'];
    $jumlah = (int)$_POST['jumlah'];
    
    // Get current stock
    $stmt = $db->prepare("SELECT jumlah FROM stok_cabang WHERE cabang_id = ? AND bahan_baku_id = ?");
    $stmt->execute([$cabangId, $bahanId]);
    $result = $stmt->fetch();
    $currentStok = $result['jumlah'] ?? 0;
    
    if ($jenisTransaksi === 'masuk') {
        $newStok = $currentStok + $jumlah;
        $jenis = 'masuk';
    } elseif ($jenisTransaksi === 'keluar') {
        if ($jumlah > $currentStok) {
            alert('Jumlah keluar melebihi stok yang tersedia', 'error');
            redirect('admin-cabang/stok-cabang.php');
        }
        $newStok = $currentStok - $jumlah;
        $jenis = 'keluar';
    } elseif ($jenisTransaksi === 'koreksi') {
        $newStok = $jumlah;
        $jenis = 'koreksi';
    }
    
    // Update stok
    $stmt = $db->prepare("
        INSERT INTO stok_cabang (cabang_id, bahan_baku_id, jumlah) 
        VALUES (?, ?, ?) 
        ON DUPLICATE KEY UPDATE jumlah = ?
    ");
    $stmt->execute([$cabangId, $bahanId, $newStok, $newStok]);
    
    // Log riwayat
    $stmt = $db->prepare("
        INSERT INTO riwayat_stok_cabang 
        (cabang_id, bahan_baku_id, jenis, jumlah, stok_sebelum, stok_sesudah, keterangan, user_id) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $cabangId,
        $bahanId,
        $jenis,
        $jumlah,
        $currentStok,
        $newStok,
        sanitize($_POST['keterangan'] ?? ''),
        $_SESSION['user_id']
    ]);
    
    $auth->logActivity($_SESSION['user_id'], 'update', 'stok_cabang', "Update stok {$jenis}: {$jumlah}");
    alert('Stok berhasil diperbarui');
    redirect('admin-cabang/stok-cabang.php');
}

// Handle pesanan stok
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'pesan') {
    $kodePesanan = generatePesananCode();
    $today = date('Y-m-d');
    
    $stmt = $db->prepare("
        INSERT INTO pesanan_stok (kode_pesanan, tipe_pemesan, cabang_id, user_id, catatan) 
        VALUES (?, 'cabang', ?, ?, ?)
    ");
    $stmt->execute([
        $kodePesanan,
        $cabangId,
        $_SESSION['user_id'],
        sanitize($_POST['catatan'] ?? '')
    ]);
    
    $pesananId = $db->lastInsertId();
    
    // Insert detail + auto-fill stok harian masuk hari ini
    foreach ($_POST['bahan'] as $bahanId => $jumlah) {
        $jumlah = (int)$jumlah;
        if ($jumlah > 0) {
            // Simpan detail pesanan
            $stmt = $db->prepare("INSERT INTO detail_pesanan_stok (pesanan_stok_id, bahan_baku_id, jumlah) VALUES (?, ?, ?)");
            $stmt->execute([$pesananId, $bahanId, $jumlah]);
            
            // === AUTO FILL STOK HARIAN MASUK ===
            // Cek apakah sudah ada record stok harian hari ini
            $stmtCek = $db->prepare("
                SELECT id, stok_masuk, stok_awal, stok_terpakai 
                FROM stok_harian_cabang 
                WHERE tanggal = ? AND cabang_id = ? AND bahan_baku_id = ?
            ");
            $stmtCek->execute([$today, $cabangId, $bahanId]);
            $existing = $stmtCek->fetch();
            
            if ($existing) {
                // Sudah ada — tambahkan ke stok_masuk yang sudah ada
                $newMasuk = $existing['stok_masuk'] + $jumlah;
                $newSisa = $existing['stok_awal'] + $newMasuk - $existing['stok_terpakai'];
                $stmtUpd = $db->prepare("
                    UPDATE stok_harian_cabang 
                    SET stok_masuk = ?, sisa_stok = ?, user_id = ?
                    WHERE id = ?
                ");
                $stmtUpd->execute([$newMasuk, $newSisa, $_SESSION['user_id'], $existing['id']]);
            } else {
                // Belum ada — buat record baru, stok_awal diisi dari stok cabang saat ini
                $stmtStok = $db->prepare("SELECT COALESCE(jumlah, 0) as jumlah FROM stok_cabang WHERE cabang_id = ? AND bahan_baku_id = ?");
                $stmtStok->execute([$cabangId, $bahanId]);
                $stokAwal = $stmtStok->fetch()['jumlah'] ?? 0;
                
                $sisaStok = $stokAwal + $jumlah; // belum terpakai
                $stmtIns = $db->prepare("
                    INSERT INTO stok_harian_cabang 
                    (tanggal, cabang_id, bahan_baku_id, stok_awal, stok_masuk, stok_terpakai, sisa_stok, keterangan, user_id)
                    VALUES (?, ?, ?, ?, ?, 0, ?, 'Dari pesanan stok ke pusat', ?)
                ");
                $stmtIns->execute([$today, $cabangId, $bahanId, $stokAwal, $jumlah, $sisaStok, $_SESSION['user_id']]);
            }
        }
    }
    
    $auth->logActivity($_SESSION['user_id'], 'create', 'pesanan_stok', "Membuat pesanan stok: {$kodePesanan}");
    alert('Pesanan stok berhasil dibuat dan stok masuk harian sudah diperbarui');
    redirect('admin-cabang/stok-cabang.php');
}

// Get stok bahan baku cabang
$stmt = $db->prepare("
    SELECT bb.*, s.nama as satuan_nama, COALESCE(sc.jumlah, 0) as stok_saat_ini
    FROM bahan_baku bb
    JOIN satuan s ON bb.satuan_id = s.id
    LEFT JOIN stok_cabang sc ON bb.id = sc.bahan_baku_id AND sc.cabang_id = ?
    WHERE bb.status = 'aktif'
    ORDER BY bb.kode
");
$stmt->execute([$cabangId]);
$stokList = $stmt->fetchAll();

// Get stok produk botolan
$stmt = $db->prepare("
    SELECT p.*, s.nama as satuan_nama, COALESCE(sc.jumlah, 0) as stok_saat_ini
    FROM produk p
    JOIN satuan s ON p.satuan_id = s.id
    LEFT JOIN stok_cabang sc ON p.id = sc.produk_id AND sc.cabang_id = ?
    WHERE p.status = 'aktif'
    ORDER BY p.kode
");
$stmt->execute([$cabangId]);
$stokProduk = $stmt->fetchAll();

// Get riwayat pesanan (with item details preloaded)
$stmt = $db->prepare("
    SELECT ps.*,
    (SELECT COUNT(*) FROM detail_pesanan_stok WHERE pesanan_stok_id = ps.id) as total_item,
    (
        SELECT GROUP_CONCAT(
            CONCAT(bb.nama, ' (', d.jumlah, ' ', s.nama, ')')
            ORDER BY bb.nama
            SEPARATOR '||'
        )
        FROM detail_pesanan_stok d
        JOIN bahan_baku bb ON d.bahan_baku_id = bb.id
        JOIN satuan s ON bb.satuan_id = s.id
        WHERE d.pesanan_stok_id = ps.id
    ) as detail_bahan
    FROM pesanan_stok ps
    WHERE ps.cabang_id = ?
    ORDER BY ps.tanggal_pesan DESC
    LIMIT 20
");
$stmt->execute([$cabangId]);
$riwayatPesanan = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Tabs -->
<div class="mb-6 border-b border-gray-200">
    <nav class="flex space-x-8">
        <button onclick="showTab('bahan')" id="tab-bahan" class="tab-btn py-4 px-1 border-b-2 border-amber-500 font-medium text-sm text-amber-600">
            Bahan Baku
        </button>
        <button onclick="showTab('produk')" id="tab-produk" class="tab-btn py-4 px-1 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700">
            Produk Botolan
        </button>
        <button onclick="showTab('pesanan')" id="tab-pesanan" class="tab-btn py-4 px-1 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700">
            Riwayat Pesanan
        </button>
    </nav>
</div>

<!-- Tab: Bahan Baku -->
<div id="content-bahan" class="tab-content">
    <div class="flex justify-between items-center mb-4">
        <p class="text-gray-600">Stok bahan baku di cabang Anda</p>
        <button onclick="openPesananModal()" class="bg-amber-600 hover:bg-amber-700 text-white px-4 py-2 rounded-lg font-medium text-sm">
            Pesan ke Pusat
        </button>
    </div>
    
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kode</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama Bahan</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Stok</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Min. Stok</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($stokList as $stok): 
                        $isLow = $stok['stok_saat_ini'] < $stok['stok_minimum'];
                    ?>
                    <tr class="hover:bg-gray-50 <?= $isLow ? 'bg-red-50' : '' ?>">
                        <td class="px-6 py-4 text-sm font-medium text-gray-900"><?= htmlspecialchars($stok['kode']) ?></td>
                        <td class="px-6 py-4 text-sm text-gray-900"><?= htmlspecialchars($stok['nama']) ?></td>
                        <td class="px-6 py-4 text-sm font-semibold <?= $isLow ? 'text-red-600' : 'text-gray-900' ?>">
                            <?= number_format($stok['stok_saat_ini']) ?> <?= $stok['satuan_nama'] ?>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600"><?= number_format($stok['stok_minimum']) ?></td>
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
</div>

<!-- Tab: Produk Botolan -->
<div id="content-produk" class="tab-content hidden">
    <p class="text-gray-600 mb-4">Stok produk botolan di cabang Anda</p>
    
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kode</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama Produk</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Stok Botol</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Estimasi Cup</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($stokProduk as $produk): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 text-sm font-medium text-gray-900"><?= htmlspecialchars($produk['kode']) ?></td>
                        <td class="px-6 py-4 text-sm text-gray-900"><?= htmlspecialchars($produk['nama']) ?></td>
                        <td class="px-6 py-4 text-sm font-semibold text-gray-900">
                            <?= number_format($produk['stok_saat_ini']) ?> botol
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <?= number_format($produk['stok_saat_ini'] * $produk['cup_per_botol']) ?> cup
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Tab: Riwayat Pesanan -->
<div id="content-pesanan" class="tab-content hidden">
    <p class="text-gray-600 mb-4">Riwayat pesanan stok ke pusat (20 pesanan terakhir)</p>
    
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase" style="width:36px;"></th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kode</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tanggal</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total Item</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($riwayatPesanan as $pesanan):
                        $statusClass = match($pesanan['status']) {
                            'menunggu'  => 'bg-yellow-100 text-yellow-700',
                            'disetujui' => 'bg-green-100 text-green-700',
                            'selesai'   => 'bg-green-100 text-green-700',
                            'ditolak'   => 'bg-red-100 text-red-700',
                            default     => 'bg-gray-100 text-gray-700'
                        };
                        $statusLabel = match($pesanan['status']) {
                            'menunggu'  => 'Menunggu',
                            'disetujui' => 'Disetujui',
                            'selesai'   => 'Selesai',
                            'ditolak'   => 'Ditolak',
                            default     => ucfirst($pesanan['status'])
                        };
                        $detailItems = $pesanan['detail_bahan'] ? explode('||', $pesanan['detail_bahan']) : [];
                        $detailRowId = 'prow-' . $pesanan['id'];
                    ?>
                    <!-- Row utama -->
                    <tr class="hover:bg-gray-50 cursor-pointer" onclick="togglePesananDetail('<?= $detailRowId ?>', <?= $pesanan['id'] ?>)">
                        <td class="px-4 py-4 text-center">
                            <span id="icon-ps-<?= $pesanan['id'] ?>" class="text-gray-400 text-sm">▶</span>
                        </td>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900"><?= htmlspecialchars($pesanan['kode_pesanan']) ?></td>
                        <td class="px-6 py-4 text-sm text-gray-600"><?= formatTanggal($pesanan['tanggal_pesan']) ?></td>
                        <td class="px-6 py-4 text-sm text-gray-600"><?= $pesanan['total_item'] ?> item</td>
                        <td class="px-6 py-4">
                            <span class="px-2 py-1 rounded-full text-xs font-medium <?= $statusClass ?>">
                                <?= $statusLabel ?>
                            </span>
                        </td>
                    </tr>
                    <!-- Row detail item (tersembunyi, expand saat diklik) -->
                    <tr id="<?= $detailRowId ?>" class="hidden bg-amber-50">
                        <td colspan="5" class="px-6 py-4">
                            <p class="text-xs font-semibold text-gray-500 uppercase mb-2">Daftar Bahan yang Dipesan:</p>
                            <?php if (!empty($detailItems)): ?>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                                <?php foreach ($detailItems as $item): ?>
                                <div class="flex items-center gap-2 bg-white border border-amber-200 rounded-lg px-3 py-2">
                                    <span class="w-2 h-2 rounded-full bg-amber-400 flex-shrink-0"></span>
                                    <span class="text-sm text-gray-800"><?= htmlspecialchars($item) ?></span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php else: ?>
                            <p class="text-sm text-gray-400">Tidak ada detail item ditemukan.</p>
                            <?php endif; ?>
                            <?php if ($pesanan['catatan']): ?>
                            <p class="text-xs text-gray-500 mt-3"><strong>Catatan:</strong> <?= htmlspecialchars($pesanan['catatan']) ?></p>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if (empty($riwayatPesanan)): ?>
        <div class="p-12 text-center">
            <p class="text-gray-500">Belum ada riwayat pesanan</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Pesanan -->
<div id="pesananModal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-black opacity-50" onclick="closePesananModal()"></div>
    <div class="absolute inset-0 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-2xl relative max-h-[90vh] overflow-y-auto">
            <div class="p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Pesan Bahan Baku ke Pusat</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="pesan">
                    
                    <div class="mb-4">
                        <p class="text-sm text-gray-600 mb-2">Pilih bahan dan masukkan jumlah yang dibutuhkan:</p>
                        <div class="max-h-60 overflow-y-auto border rounded-lg">
                            <table class="w-full text-sm">
                                <thead class="bg-gray-50 sticky top-0">
                                    <tr>
                                        <th class="px-4 py-2 text-left">Bahan</th>
                                        <th class="px-4 py-2 text-left">Satuan</th>
                                        <th class="px-4 py-2 text-left w-32">Jumlah</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y">
                                    <?php foreach ($stokList as $bahan): ?>
                                    <tr>
                                        <td class="px-4 py-2"><?= htmlspecialchars($bahan['nama']) ?></td>
                                        <td class="px-4 py-2 text-gray-500"><?= $bahan['satuan_nama'] ?></td>
                                        <td class="px-4 py-2">
                                            <input type="number" name="bahan[<?= $bahan['id'] ?>]" min="0" value="0"
                                                class="w-full px-2 py-1 border rounded focus:ring-2 focus:ring-amber-500">
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Catatan (opsional)</label>
                        <textarea name="catatan" rows="2"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500"></textarea>
                    </div>
                    
                    <div class="flex space-x-3">
                        <button type="button" onclick="closePesananModal()" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg font-medium">
                            Batal
                        </button>
                        <button type="submit" class="flex-1 bg-amber-600 hover:bg-amber-700 text-white px-4 py-2 rounded-lg font-medium">
                            Kirim Pesanan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function showTab(tab) {
    document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
    document.querySelectorAll('.tab-btn').forEach(el => {
        el.classList.remove('border-amber-500', 'text-amber-600');
        el.classList.add('border-transparent', 'text-gray-500');
    });
    document.getElementById('content-' + tab).classList.remove('hidden');
    document.getElementById('tab-' + tab).classList.remove('border-transparent', 'text-gray-500');
    document.getElementById('tab-' + tab).classList.add('border-amber-500', 'text-amber-600');
}

function togglePesananDetail(rowId, pesananId) {
    const row = document.getElementById(rowId);
    const icon = document.getElementById('icon-ps-' + pesananId);
    const isHidden = row.classList.contains('hidden');
    row.classList.toggle('hidden', !isHidden);
    icon.textContent = isHidden ? '▼' : '▶';
}

function openPesananModal() {
    document.getElementById('pesananModal').classList.remove('hidden');
}

function closePesananModal() {
    document.getElementById('pesananModal').classList.add('hidden');
}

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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
