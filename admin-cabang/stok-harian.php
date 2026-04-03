<?php
$pageTitle = 'Stok Harian (Opname)';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../helpers/stock_helper.php';

checkRole(['admin_cabang']);

$db = db();
$auth = new Auth();
$entity_id = $_SESSION['cabang_id'];

// =====================
// AUTO-SYNC PESANAN STOK HARI INI → STOK MASUK HARIAN
// Jalankan setiap kali halaman dibuka untuk tanggal hari ini.
// Mengambil semua item pesanan hari ini dan mengisi stok_masuk jika belum tersync.
// =====================
$syncDate = date('Y-m-d');

// Ambil total jumlah per bahan dari semua pesanan hari ini untuk cabang ini
$stmtSync = $db->prepare("
    SELECT d.bahan_baku_id, SUM(d.jumlah) as total_masuk
    FROM detail_pesanan_stok d
    JOIN pesanan_stok ps ON d.pesanan_stok_id = ps.id
    WHERE ps.cabang_id = ?
    AND DATE(ps.tanggal_pesan) = ?
    AND ps.tipe_pemesan = 'cabang'
    GROUP BY d.bahan_baku_id
");
$stmtSync->execute([$entity_id, $syncDate]);
$pesananHariIni = $stmtSync->fetchAll(PDO::FETCH_KEY_PAIR); // [bahan_baku_id => total_masuk]

foreach ($pesananHariIni as $bahanId => $totalMasuk) {
    $stmtCek = $db->prepare("
        SELECT id, stok_masuk, stok_awal, stok_terpakai
        FROM stok_harian_cabang
        WHERE tanggal = ? AND cabang_id = ? AND bahan_baku_id = ?
    ");
    $stmtCek->execute([$syncDate, $entity_id, $bahanId]);
    $existing = $stmtCek->fetch();

    if ($existing) {
        // Hanya update jika stok_masuk di DB berbeda dengan total dari pesanan
        if ($existing['stok_masuk'] != $totalMasuk) {
            $newSisa = $existing['stok_awal'] + $totalMasuk - $existing['stok_terpakai'];
            $db->prepare("UPDATE stok_harian_cabang SET stok_masuk = ?, sisa_stok = ? WHERE id = ?")
               ->execute([$totalMasuk, max(0, $newSisa), $existing['id']]);
        }
    } else {
        // Belum ada record - buat baru dengan stok_awal dari stok cabang
        $rowStok = $db->prepare("SELECT COALESCE(jumlah, 0) as jumlah FROM stok_cabang WHERE cabang_id = ? AND bahan_baku_id = ?");
        $rowStok->execute([$entity_id, $bahanId]);
        $stokAwal = $rowStok->fetch()['jumlah'] ?? 0;
        $sisaStok = $stokAwal + $totalMasuk;

        $db->prepare("
            INSERT INTO stok_harian_cabang
            (tanggal, cabang_id, bahan_baku_id, stok_awal, stok_masuk, stok_terpakai, sisa_stok, keterangan, user_id)
            VALUES (?, ?, ?, ?, ?, 0, ?, 'Dari pesanan stok ke pusat', ?)
        ")->execute([$syncDate, $entity_id, $bahanId, $stokAwal, $totalMasuk, $sisaStok, $_SESSION['user_id']]);
    }
}


// =====================
// LOGIC STOK HARIAN
// =====================
if (isset($_POST['simpan_stok_harian'])) {
    try {
        $tanggal = $_POST['tanggal'];
        
        if (strtotime($tanggal) > strtotime(date('Y-m-d'))) {
            alert('Tanggal tidak boleh lebih dari hari ini!', 'error');
            redirect("admin-cabang/stok-harian.php?tanggal=" . date('Y-m-d'));
        }
        
        $bahanId = $_POST['bahan_baku_id'];
        
        $stmt = $db->prepare("SELECT isi_kemasan, satuan_dasar, nama_kemasan FROM bahan_baku WHERE id = ?");
        $stmt->execute([$bahanId]);
        $bahan = $stmt->fetch();
        
        if (!$bahan) {
            alert('Bahan baku tidak ditemukan!', 'error');
            redirect("admin-cabang/stok-harian.php?tanggal=$tanggal");
        }
        
        $isiKemasan = $bahan['isi_kemasan'];
        
        // Konversi
        $stokAwalKemasan = (int)($_POST['stok_awal_kemasan'] ?? 0);
        $stokAwalSisa = (int)($_POST['stok_awal_sisa'] ?? 0);
        $stokAwal = konversiKeStokDasar($stokAwalKemasan, $stokAwalSisa, $isiKemasan);
        
        $stokMasukKemasan = (int)($_POST['stok_masuk_kemasan'] ?? 0);
        $stokMasukSisa = (int)($_POST['stok_masuk_sisa'] ?? 0);
        $stokMasuk = konversiKeStokDasar($stokMasukKemasan, $stokMasukSisa, $isiKemasan);
        
        $stokTerpakaiKemasan = (int)($_POST['stok_terpakai_kemasan'] ?? 0);
        $stokTerpakaiSisa = (int)($_POST['stok_terpakai_sisa'] ?? 0);
        $stokTerpakai = konversiKeStokDasar($stokTerpakaiKemasan, $stokTerpakaiSisa, $isiKemasan);
        
        $validasiAwal = validasiInputStok($stokAwalKemasan, $stokAwalSisa, $isiKemasan, $bahan['satuan_dasar']);
        $validasiMasuk = validasiInputStok($stokMasukKemasan, $stokMasukSisa, $isiKemasan, $bahan['satuan_dasar']);
        $validasiTerpakai = validasiInputStok($stokTerpakaiKemasan, $stokTerpakaiSisa, $isiKemasan, $bahan['satuan_dasar']);
        
        if (!$validasiAwal['valid']) { alert('Stok Awal: ' . $validasiAwal['message'], 'error'); redirect("admin-cabang/stok-harian.php?tanggal=$tanggal"); }
        if (!$validasiMasuk['valid']) { alert('Stok Masuk: ' . $validasiMasuk['message'], 'error'); redirect("admin-cabang/stok-harian.php?tanggal=$tanggal"); }
        if (!$validasiTerpakai['valid']) { alert('Stok Terpakai: ' . $validasiTerpakai['message'], 'error'); redirect("admin-cabang/stok-harian.php?tanggal=$tanggal"); }
        
        $sisaStok = $stokAwal + $stokMasuk - $stokTerpakai;
        if ($sisaStok < 0) {
            alert('Sisa stok tidak boleh negatif!', 'error');
            redirect("admin-cabang/stok-harian.php?tanggal=$tanggal");
        }
        
        $keterangan = sanitize($_POST['keterangan'] ?? '');
        
        $stmt = $db->prepare("SELECT id FROM stok_harian_cabang WHERE tanggal = ? AND cabang_id = ? AND bahan_baku_id = ?");
        $stmt->execute([$tanggal, $entity_id, $bahanId]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            $stmt = $db->prepare("
                UPDATE stok_harian_cabang 
                SET stok_awal = ?, stok_masuk = ?, stok_terpakai = ?, sisa_stok = ?, keterangan = ?, user_id = ?
                WHERE id = ?
            ");
            $stmt->execute([$stokAwal, $stokMasuk, $stokTerpakai, $sisaStok, $keterangan, $_SESSION['user_id'], $existing['id']]);
            $auth->logActivity($_SESSION['user_id'], 'update', 'stok_harian_cabang', "Update stok harian {$tanggal}");
        } else {
            $stmt = $db->prepare("
                INSERT INTO stok_harian_cabang 
                (tanggal, cabang_id, bahan_baku_id, stok_awal, stok_masuk, stok_terpakai, sisa_stok, keterangan, user_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$tanggal, $entity_id, $bahanId, $stokAwal, $stokMasuk, $stokTerpakai, $sisaStok, $keterangan, $_SESSION['user_id']]);
            $auth->logActivity($_SESSION['user_id'], 'create', 'stok_harian_cabang', "Input stok harian {$tanggal}");
        }
        
        $stmt = $db->prepare("
            INSERT INTO stok_cabang (cabang_id, bahan_baku_id, jumlah)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE jumlah = VALUES(jumlah)
        ");
        $stmt->execute([$entity_id, $bahanId, $sisaStok]);
        
        alert('Data stok harian berhasil disimpan');
        redirect("admin-cabang/stok-harian.php?tanggal=$tanggal");
    } catch (Exception $e) {
        alert('Gagal menyimpan stok: ' . $e->getMessage(), 'error');
        redirect("admin-cabang/stok-harian.php?tanggal=$tanggal");
    }
}

// QUERY
$selectedDate = $_GET['tanggal'] ?? date('Y-m-d');
if (strtotime($selectedDate) > strtotime(date('Y-m-d'))) {
    $selectedDate = date('Y-m-d');
}

$stmt = $db->prepare("
    SELECT 
        bb.id, bb.kode, bb.nama, bb.harga, bb.stok_minimum, bb.jenis_bahan,
        bb.satuan_dasar, bb.isi_kemasan, bb.nama_kemasan, bb.harga_kemasan,
        s.nama AS satuan_nama,
        COALESCE(sc.jumlah, 0) AS stok_sistem,
        COALESCE(sh.stok_awal, 0) AS stok_awal,
        COALESCE(sh.stok_masuk, 0) AS stok_masuk,
        COALESCE(sh.stok_terpakai, 0) AS stok_terpakai,
        COALESCE(sh.sisa_stok, 0) AS sisa_stok,
        sh.keterangan, sh.id AS stok_harian_id
    FROM bahan_baku bb
    JOIN satuan s ON bb.satuan_id = s.id
    LEFT JOIN stok_cabang sc ON bb.id = sc.bahan_baku_id AND sc.cabang_id = ?
    LEFT JOIN stok_harian_cabang sh ON bb.id = sh.bahan_baku_id AND sh.tanggal = ? AND sh.cabang_id = ?
    WHERE bb.status = 'aktif'
    ORDER BY bb.kode ASC
");
$stmt->execute([$entity_id, $selectedDate, $entity_id]);
$bahanList = $stmt->fetchAll();

$totalItem = count($bahanList);
$totalNilaiAset = 0;
$belumInputCount = 0;

foreach ($bahanList as $bahan) {
    if ($bahan['stok_harian_id']) {
        $totalNilaiAset += ($bahan['sisa_stok'] * $bahan['harga']);
    } else {
        $belumInputCount++;
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <p class="text-gray-600">Catat dan sinkronkan sisa stok fisik harian (Opname)</p>
        </div>
        <div class="flex items-center gap-2">
            <input type="date" value="<?= $selectedDate ?>" max="<?= date('Y-m-d') ?>" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500" onchange="window.location.href='stok-harian.php?tanggal='+this.value">
            <button onclick="window.location.href='stok-harian.php?tanggal=<?= date('Y-m-d') ?>'" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg">Hari Ini</button>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex items-center">
        <div class="flex-shrink-0 bg-blue-100 rounded-lg p-3 text-blue-600 font-bold">∑</div>
        <div class="ml-4">
            <p class="text-sm text-gray-600">Total Item</p>
            <p class="text-2xl font-semibold text-gray-900"><?= $totalItem ?></p>
        </div>
    </div>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex items-center">
        <div class="flex-shrink-0 bg-yellow-100 rounded-lg p-3 text-yellow-600 font-bold">!!</div>
        <div class="ml-4">
            <p class="text-sm text-gray-600">Belum Input</p>
            <p class="text-2xl font-semibold text-yellow-600"><?= $belumInputCount ?></p>
        </div>
    </div>
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 flex items-center">
        <div class="flex-shrink-0 bg-green-100 rounded-lg p-3 text-green-600 font-bold">$</div>
        <div class="ml-4">
            <p class="text-sm text-gray-600">Total Nilai</p>
            <p class="text-xl font-semibold text-green-600"><?= formatRupiah($totalNilaiAset) ?></p>
        </div>
    </div>
</div>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs text-gray-500 uppercase">Nama Bahan</th>
                    <th class="px-6 py-3 text-left text-xs text-gray-500 uppercase">Status</th>
                    <th class="px-6 py-3 text-left text-xs text-gray-500 uppercase">Awal</th>
                    <th class="px-6 py-3 text-left text-xs text-gray-500 uppercase">Masuk</th>
                    <th class="px-6 py-3 text-left text-xs text-gray-500 uppercase">Terpakai</th>
                    <th class="px-6 py-3 text-left text-xs text-gray-500 uppercase">Sisa Stok</th>
                    <th class="px-6 py-3 text-left text-xs text-gray-500 uppercase">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($bahanList as $bahan): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4">
                        <div class="text-sm font-medium text-gray-900"><?= htmlspecialchars($bahan['nama']) ?></div>
                        <div class="text-xs text-gray-500"><?= htmlspecialchars($bahan['satuan_nama']) ?></div>
                    </td>
                    <td class="px-6 py-4">
                        <?php if (!$bahan['stok_harian_id']): ?>
                            <span class="px-2 py-1 text-xs font-medium bg-yellow-100 text-yellow-700 rounded">Belum Input</span>
                        <?php else: ?>
                            <span class="px-2 py-1 text-xs font-medium bg-green-100 text-green-700 rounded">Sudah Input</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-4 text-sm text-gray-600">
                        <?= $bahan['stok_harian_id'] ? formatStokDisplay($bahan['stok_awal'], $bahan) : '-' ?>
                    </td>
                    <td class="px-6 py-4 text-sm font-semibold text-green-600">
                        <?= $bahan['stok_harian_id'] ? formatStokDisplay($bahan['stok_masuk'], $bahan) : '-' ?>
                    </td>
                    <td class="px-6 py-4 text-sm font-semibold text-red-600">
                        <?= $bahan['stok_harian_id'] ? formatStokDisplay($bahan['stok_terpakai'], $bahan) : '-' ?>
                    </td>
                    <td class="px-6 py-4 text-sm font-bold text-amber-700">
                        <?= $bahan['stok_harian_id'] ? formatStokDisplay($bahan['sisa_stok'], $bahan) : '-' ?>
                    </td>
                    <td class="px-6 py-4">
                        <button onclick='openStokModal(<?= json_encode($bahan) ?>)' class="px-3 py-1 bg-amber-100 text-amber-700 hover:bg-amber-200 rounded text-sm font-medium">Input / Edit</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal -->
<div id="modalStokHarian" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-black opacity-50" onclick="closeStokModal()"></div>
    <div class="absolute inset-0 flex flex-col items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-2xl max-h-screen flex flex-col relative">
            <div class="p-6 border-b shrink-0 flex justify-between">
                <h3 class="text-xl font-semibold text-gray-900">Input Stok Opname</h3>
                <button onclick="closeStokModal()" class="text-gray-400">X</button>
            </div>
            
            <form method="POST" class="flex-1 overflow-y-auto p-6">
                <input type="hidden" name="tanggal" value="<?= $selectedDate ?>">
                <input type="hidden" name="bahan_baku_id" id="stok_bahan_id">
                
                <h4 id="stok_display_nama" class="font-bold text-2xl text-amber-900 mb-6 text-center"></h4>
                
                <div class="space-y-4 mb-4">
                    <div class="border rounded-lg p-4 bg-gray-50 flex items-center justify-between">
                        <div>
                            <p class="font-semibold text-gray-700 text-sm">Stok Terakhir di Sistem (Referensi)</p>
                            <p class="text-xs text-gray-500">Stok sisa dari hari sebelumnya</p>
                        </div>
                        <div class="text-xl font-mono text-gray-900 font-bold" id="stok_display_sistem">-</div>
                    </div>
                
                    <div class="border rounded-lg p-4 bg-blue-50">
                        <label class="block text-sm font-medium text-gray-700">Stok Awal Hari <span class="text-red-500">*</span></label>
                        <div class="grid grid-cols-2 gap-3 mt-2">
                            <div><label class="text-xs">Kemasan Utuh (<span id="label_kemasan_awal"></span>)</label><input type="number" name="stok_awal_kemasan" id="stok_awal_kemasan" min="0" value="0" class="w-full px-3 py-2 border rounded" oninput="hitungSisa()"></div>
                            <div><label class="text-xs">Sisa (<span id="label_satuan_awal"></span>)</label><input type="number" name="stok_awal_sisa" id="stok_awal_sisa" min="0" value="0" class="w-full px-3 py-2 border rounded" oninput="hitungSisa()"></div>
                        </div>
                    </div>
                    
                    <div class="border rounded-lg p-4 bg-green-50">
                        <label class="block text-sm font-medium text-gray-700">Stok Masuk Baru <span class="text-red-500">*</span></label>
                        <div class="grid grid-cols-2 gap-3 mt-2">
                            <div><label class="text-xs">Kemasan Utuh (<span id="label_kemasan_masuk"></span>)</label><input type="number" name="stok_masuk_kemasan" id="stok_masuk_kemasan" min="0" value="0" class="w-full px-3 py-2 border rounded" oninput="hitungSisa()"></div>
                            <div><label class="text-xs">Sisa (<span id="label_satuan_masuk"></span>)</label><input type="number" name="stok_masuk_sisa" id="stok_masuk_sisa" min="0" value="0" class="w-full px-3 py-2 border rounded" oninput="hitungSisa()"></div>
                        </div>
                    </div>
                    
                    <div class="border rounded-lg p-4 bg-red-50">
                        <label class="block text-sm font-medium text-gray-700">Stok Terpakai <span class="text-red-500">*</span></label>
                        <div class="grid grid-cols-2 gap-3 mt-2">
                            <div><label class="text-xs">Kemasan Utuh (<span id="label_kemasan_terpakai"></span>)</label><input type="number" name="stok_terpakai_kemasan" id="stok_terpakai_kemasan" min="0" value="0" class="w-full px-3 py-2 border rounded" oninput="hitungSisa()"></div>
                            <div><label class="text-xs">Sisa (<span id="label_satuan_terpakai"></span>)</label><input type="number" name="stok_terpakai_sisa" id="stok_terpakai_sisa" min="0" value="0" class="w-full px-3 py-2 border rounded" oninput="hitungSisa()"></div>
                        </div>
                    </div>
                    <div>
                        <textarea name="keterangan" id="stok_keterangan" class="w-full px-4 py-2 border rounded" rows="2" placeholder="Catatan tambahan (contoh: susu bocor/basi)"></textarea>
                    </div>
                </div>
                
                <div class="bg-amber-100 p-4 border border-amber-300 rounded-lg text-center mt-6">
                    <p class="text-amber-900 text-sm font-semibold uppercase mb-1">Maka Sisa Stok Aktual (Fisik) Adalah:</p>
                    <p class="font-bold text-3xl font-mono text-amber-700"><span id="result_kemasan">0</span> <span class="text-xl" id="result_nama_kemasan">-</span> + <span id="result_sisa">0</span> <span class="text-xl" id="result_satuan">-</span></p>
                </div>
                
                <div class="flex gap-3 mt-6">
                    <button type="button" onclick="closeStokModal()" class="flex-1 bg-gray-100 p-3 rounded-lg font-bold text-gray-700">BATAL</button>
                    <button type="submit" name="simpan_stok_harian" class="flex-1 bg-amber-600 p-3 rounded-lg font-bold text-white shadow-lg">SIMPAN OPNAME</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let currentBahan = null;
function formatStokDisplay(jumlahSatuanDasar, bahan) {
    const isiKemasan = bahan.isi_kemasan;
    const kemasanUtuh = Math.floor(jumlahSatuanDasar / isiKemasan);
    const sisaBahan = jumlahSatuanDasar % isiKemasan;
    
    if (kemasanUtuh > 0 && sisaBahan > 0) {
        return kemasanUtuh + ' ' + bahan.nama_kemasan + ' + ' + sisaBahan + ' ' + bahan.satuan_dasar;
    } else if (kemasanUtuh > 0) {
        return kemasanUtuh + ' ' + bahan.nama_kemasan;
    } else {
        return sisaBahan + ' ' + bahan.satuan_nama;
    }
}
function openStokModal(bahan) {
    currentBahan = bahan;
    document.getElementById('modalStokHarian').classList.remove('hidden');
    document.getElementById('stok_bahan_id').value = bahan.id;
    document.getElementById('stok_display_nama').textContent = bahan.nama;
    document.getElementById('stok_display_sistem').textContent = formatStokDisplay(bahan.stok_sistem, bahan);
    
    ['awal', 'masuk', 'terpakai'].forEach(prefix => {
        document.getElementById(`label_kemasan_${prefix}`).textContent = bahan.nama_kemasan;
        document.getElementById(`label_satuan_${prefix}`).textContent = bahan.satuan_dasar;
    });
    
    document.getElementById('result_nama_kemasan').textContent = bahan.nama_kemasan;
    document.getElementById('result_satuan').textContent = bahan.satuan_dasar;
    
    if(bahan.stok_harian_id) {
        setStokInputs('awal', bahan.stok_awal, bahan.isi_kemasan);
        setStokInputs('masuk', bahan.stok_masuk, bahan.isi_kemasan);
        setStokInputs('terpakai', bahan.stok_terpakai, bahan.isi_kemasan);
        document.getElementById('stok_keterangan').value = bahan.keterangan || '';
    } else {
        let defaultAwal = bahan.stok_sistem; // Pull directly from stock
        setStokInputs('awal', defaultAwal, bahan.isi_kemasan);
        setStokInputs('masuk', 0, bahan.isi_kemasan);
        setStokInputs('terpakai', 0, bahan.isi_kemasan);
        document.getElementById('stok_keterangan').value = '';
    }
    hitungSisa();
}
function setStokInputs(prefix, totalDasar, isiKemasan) {
    document.getElementById(`stok_${prefix}_kemasan`).value = Math.floor(totalDasar / isiKemasan);
    document.getElementById(`stok_${prefix}_sisa`).value = totalDasar % isiKemasan;
}
function closeStokModal() {
    document.getElementById('modalStokHarian').classList.add('hidden');
}
function hitungSisa() {
    if (!currentBahan) return;
    const isiKemasan = parseInt(currentBahan.isi_kemasan);
    const getStok = (prefix) => {
        const k = parseInt(document.getElementById(`stok_${prefix}_kemasan`).value) || 0;
        const s = parseInt(document.getElementById(`stok_${prefix}_sisa`).value) || 0;
        return (k * isiKemasan) + s;
    };
    const awal = getStok('awal');
    const masuk = getStok('masuk');
    const terpakai = getStok('terpakai');
    let sisa = awal + masuk - terpakai;
    if (sisa < 0) sisa = 0;
    document.getElementById('result_kemasan').textContent = Math.floor(sisa / isiKemasan);
    document.getElementById('result_sisa').textContent = sisa % isiKemasan;
}
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>