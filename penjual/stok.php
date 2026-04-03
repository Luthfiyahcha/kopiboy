<?php
require_once '../config/config.php';
require_once '../includes/auth.php';

checkRole(['penjual']);

$user_id = $_SESSION['user_id'];
$db = db();

// Get gerobak_id from penjualan records for this user
$gerobak_query = $db->prepare("
    SELECT DISTINCT gerobak_id 
    FROM penjualan 
    WHERE user_id = ? AND gerobak_id IS NOT NULL 
    LIMIT 1
");
$gerobak_query->execute([$user_id]);
$gerobak_data = $gerobak_query->fetch();
$gerobak_id = $gerobak_data['gerobak_id'] ?? null;

// Get stok produk jadi dari distribusi botol gerobak
// Hitung: jumlah_botol yang didistribusikan - jumlah_kembali - yang sudah terjual
$stok_produk_list = [];

if ($gerobak_id) {
    $stok_produk = $db->prepare("
        SELECT 
            p.id,
            p.kode,
            p.nama,
            s.nama as satuan,
            COALESCE(SUM(db.jumlah_botol - db.jumlah_kembali), 0) as jumlah
        FROM produk p
        JOIN satuan s ON p.satuan_id = s.id
        LEFT JOIN distribusi_botol db ON p.id = db.produk_id AND db.gerobak_id = ?
        WHERE p.status = 'aktif'
        GROUP BY p.id, p.kode, p.nama, s.nama
        ORDER BY p.kode
    ");
    $stok_produk->execute([$gerobak_id]);
    $stok_produk_list = $stok_produk->fetchAll();
}

$page_title = "Stok Gerobak";
include '../includes/header.php';
?>

<!-- Modern stok page with Tailwind CSS -->
<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-900">Stok Gerobak</h1>
    <p class="text-gray-600 mt-1">Lihat stok produk jadi di gerobak Anda</p>
</div>

<!-- Stok Produk Jadi -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-green-50 to-white">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-green-100 rounded-xl flex items-center justify-center">
                <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                </svg>
            </div>
            <div>
                <h3 class="font-semibold text-gray-900">Produk Jadi</h3>
                <p class="text-sm text-gray-500"><?= count($stok_produk_list) ?> item</p>
            </div>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Kode</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Nama Produk</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">Stok (Botol/Cup)</th>
                    <th class="px-4 py-3 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">Status</th>
                    <th class="px-4 py-3 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($stok_produk_list as $s): 
                    $status = $s['jumlah'] > 0 ? 'Masih' : 'Habis';
                    $badgeClass = $s['jumlah'] > 0 ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700';
                    $rowClass = $s['jumlah'] == 0 ? 'bg-red-50' : '';
                ?>
                <tr class="hover:bg-gray-50 transition <?= $rowClass ?>" data-produk-id="<?= $s['id'] ?>">
                    <td class="px-4 py-3">
                        <span class="font-mono text-xs bg-gray-100 px-2 py-1 rounded"><?= htmlspecialchars($s['kode']) ?></span>
                    </td>
                    <td class="px-4 py-3">
                        <span class="text-sm font-medium text-gray-900"><?= htmlspecialchars($s['nama']) ?></span>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <span class="text-sm font-bold text-gray-900 stok-value"><?= intval($s['jumlah']) ?></span>
                        <span class="text-xs text-gray-500 ml-1"><?= htmlspecialchars($s['satuan']) ?></span>
                    </td>
                    <td class="px-4 py-3 text-center">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium <?= $badgeClass ?> status-badge">
                            <?= $status ?>
                        </span>
                    </td>
                    <td class="px-4 py-3 text-center">
                        <button onclick="openEditModal(<?= $s['id'] ?>, '<?= htmlspecialchars($s['nama']) ?>', <?= intval($s['jumlah']) ?>, '<?= htmlspecialchars($s['satuan']) ?>', '<?= htmlspecialchars($s['kode']) ?>')" 
                                class="inline-flex items-center px-3 py-1.5 bg-amber-600 text-white text-xs font-medium rounded-lg hover:bg-amber-700 transition">
                            <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                            </svg>
                            Tambah Stok
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (count($stok_produk_list) == 0): ?>
                <tr>
                    <td colspan="5" class="px-4 py-8 text-center text-gray-500">Belum ada data stok produk jadi</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah Stok -->
<div id="modalTambahStok" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-black opacity-50" onclick="closeTambahStokModal()"></div>
    <div class="absolute inset-0 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-lg relative max-h-[90vh] overflow-y-auto">
            <div class="sticky top-0 bg-white flex items-center justify-between p-6 border-b">
                <div>
                    <h3 class="text-xl font-semibold text-gray-900">Tambah Stok Produk</h3>
                    <p class="text-sm text-gray-600 mt-1">Distribusi dari dapur cabang ke gerobak</p>
                </div>
                <button onclick="closeTambahStokModal()" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            <form id="formTambahStok" class="p-6">
                <input type="hidden" id="tambah_produk_id" name="produk_id">
                
                <!-- Product Info Card -->
                <div class="bg-gray-50 rounded-lg p-4 mb-6">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Nama Produk</p>
                            <p class="font-semibold text-gray-900" id="tambah_nama_produk">-</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Kode</p>
                            <p class="font-semibold text-gray-900" id="tambah_kode_produk">-</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Stok Saat Ini</p>
                            <p class="font-semibold text-gray-900">
                                <span id="tambah_stok_saat_ini">0</span> 
                                <span class="text-gray-500 text-sm" id="tambah_satuan_display">-</span>
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Input Jumlah -->
                <div class="mb-6">
                    <label for="jumlah_tambah" class="block text-sm font-medium text-gray-700 mb-3">
                        Jumlah Tambah <span class="text-red-500">*</span>
                    </label>
                    <div class="flex gap-3">
                        <input type="number" 
                               class="flex-1 px-4 py-3 text-lg font-bold border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500" 
                               id="jumlah_tambah" 
                               name="jumlah_tambah" 
                               min="0" 
                               step="1" 
                               placeholder="0" 
                               required 
                               autofocus>
                        <span class="px-4 py-3 bg-gray-100 border border-gray-300 rounded-lg text-sm text-gray-600 font-medium" id="tambah_satuan">-</span>
                    </div>
                    <p class="text-xs text-gray-500 mt-2">
                        💡 Masukkan jumlah stok yang diterima dari dapur cabang
                    </p>
                </div>
                
                <!-- Info Alert -->
                <div class="bg-amber-50 border border-amber-200 rounded-lg p-4 mb-6">
                    <div class="flex items-start">
                        <svg class="w-5 h-5 text-amber-600 mr-2 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                        <div>
                            <strong class="text-amber-800 block mb-1">Perhatian!</strong>
                            <small class="text-amber-700">Stok cabang akan otomatis berkurang sesuai jumlah yang ditambahkan ke gerobak Anda.</small>
                        </div>
                    </div>
                </div>
                
                <div class="flex gap-3">
                    <button type="button" onclick="closeTambahStokModal()" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-3 rounded-lg font-medium">
                        Batal
                    </button>
                    <button type="button" onclick="submitTambahStok()" class="flex-1 bg-amber-600 hover:bg-amber-700 text-white px-4 py-3 rounded-lg font-medium">
                        Simpan Stok
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let currentSatuan = '';

function openEditModal(produkId, namaProduk, stokSaatIni, satuan, kodeProduk) {
    document.getElementById('tambah_produk_id').value = produkId;
    document.getElementById('tambah_nama_produk').textContent = namaProduk;
    document.getElementById('tambah_kode_produk').textContent = kodeProduk;
    document.getElementById('tambah_stok_saat_ini').textContent = stokSaatIni;
    document.getElementById('tambah_satuan_display').textContent = satuan;
    document.getElementById('tambah_satuan').textContent = satuan;
    document.getElementById('jumlah_tambah').value = '';
    currentSatuan = satuan;
    
    document.getElementById('modalTambahStok').classList.remove('hidden');
}

function closeTambahStokModal() {
    document.getElementById('modalTambahStok').classList.add('hidden');
}

function submitTambahStok() {
    const form = document.getElementById('formTambahStok');
    const formData = new FormData(form);
    const jumlahTambah = parseInt(formData.get('jumlah_tambah'));
    
    // Validasi
    if (!jumlahTambah || jumlahTambah < 0) {
        alert('Jumlah harus berupa angka positif');
        return;
    }
    
    // Disable button
    const submitBtn = event.target;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm mr-1"></span> Menyimpan...';
    
    fetch('ajax/update-stok.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Close modal
            closeTambahStokModal();
            
            // Show success message
            alert(data.message);
            
            // Reload page to refresh data
            location.reload();
        } else {
            alert('Error: ' + data.message);
            submitBtn.disabled = false;
            submitBtn.innerHTML = 'Simpan Stok';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Terjadi kesalahan saat menyimpan data');
        submitBtn.disabled = false;
        submitBtn.innerHTML = 'Simpan Stok';
    });
}
</script>

<?php include '../includes/footer.php'; ?>
