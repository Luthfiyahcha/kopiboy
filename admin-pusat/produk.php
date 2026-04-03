<?php
$pageTitle = 'Kelola Produk';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';

checkRole([ROLE_ADMIN_PUSAT]);

$db = db();
$auth = new Auth();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        // Generate kode
        $stmt = $db->query("SELECT kode FROM produk ORDER BY id DESC LIMIT 1");
        $last = $stmt->fetch();
        $lastNum = $last ? (int)substr($last['kode'], 4) : 0;
        $kode = 'PRD-' . str_pad($lastNum + 1, 3, '0', STR_PAD_LEFT);
        
        $stmt = $db->prepare("INSERT INTO produk (kode, nama, satuan_id, harga_jual, cup_per_botol, status) VALUES (?, ?, ?, ?, ?, 'aktif')");
        $stmt->execute([
            $kode,
            sanitize($_POST['nama']),
            $_POST['satuan_id'],
            $_POST['harga_jual'],
            $_POST['cup_per_botol']
        ]);
        $auth->logActivity($_SESSION['user_id'], 'create', 'produk', "Membuat produk baru: {$_POST['nama']}");
        alert('Produk berhasil ditambahkan');
    } elseif ($action === 'update') {
        $stmt = $db->prepare("UPDATE produk SET nama = ?, satuan_id = ?, harga_jual = ?, cup_per_botol = ?, status = ? WHERE id = ?");
        $stmt->execute([
            sanitize($_POST['nama']),
            $_POST['satuan_id'],
            $_POST['harga_jual'],
            $_POST['cup_per_botol'],
            $_POST['status'],
            $_POST['id']
        ]);
        $auth->logActivity($_SESSION['user_id'], 'update', 'produk', "Update produk ID: {$_POST['id']}");
        alert('Produk berhasil diperbarui');
    } elseif ($action === 'delete') {
        $stmt = $db->prepare("UPDATE produk SET status = 'nonaktif' WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        $auth->logActivity($_SESSION['user_id'], 'delete', 'produk', "Nonaktifkan produk ID: {$_POST['id']}");
        alert('Produk berhasil dinonaktifkan');
    }
    
    redirect('admin-pusat/produk.php');
}

// Get all produk
$stmt = $db->query("
    SELECT p.*, s.nama as satuan_nama 
    FROM produk p 
    JOIN satuan s ON p.satuan_id = s.id 
    ORDER BY p.kode ASC
");
$produkList = $stmt->fetchAll();

// Get satuan for dropdown
$stmt = $db->query("SELECT * FROM satuan ORDER BY nama");
$satuanList = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="flex items-center justify-between mb-6">
    <div>
        <p class="text-gray-600">Kelola data produk jadi (botolan)</p>
    </div>
    <button onclick="openModal('create')" class="bg-amber-600 hover:bg-amber-700 text-white px-4 py-2 rounded-lg font-medium flex items-center">
        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
        </svg>
        Tambah Produk
    </button>
</div>

<!-- Produk Table -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kode</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama Produk</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Satuan</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Harga</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cup/Botol</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($produkList as $produk): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 text-sm font-medium text-gray-900"><?= htmlspecialchars($produk['kode']) ?></td>
                    <td class="px-6 py-4 text-sm text-gray-900"><?= htmlspecialchars($produk['nama']) ?></td>
                    <td class="px-6 py-4 text-sm text-gray-600"><?= htmlspecialchars($produk['satuan_nama']) ?></td>
                    <td class="px-6 py-4 text-sm text-gray-900"><?= formatRupiah($produk['harga_jual']) ?></td>
                    <td class="px-6 py-4 text-sm text-gray-600"><?= $produk['cup_per_botol'] ?> cup</td>
                    <td class="px-6 py-4">
                        <span class="px-2 py-1 rounded-full text-xs font-medium <?= $produk['status'] === 'aktif' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                            <?= ucfirst($produk['status']) ?>
                        </span>
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex space-x-2">
                            <button onclick='openModal("edit", <?= json_encode($produk) ?>)' 
                                class="text-amber-600 hover:text-amber-700 font-medium text-sm">Edit</button>
                            <?php if ($produk['status'] === 'aktif'): ?>
                            <button onclick="confirmDelete(<?= $produk['id'] ?>, '<?= htmlspecialchars($produk['nama']) ?>')" 
                                class="text-red-600 hover:text-red-700 font-medium text-sm">Nonaktifkan</button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Form -->
<div id="modal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-black opacity-50" onclick="closeModal()"></div>
    <div class="absolute inset-0 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-md relative">
            <div class="p-6">
                <h3 id="modalTitle" class="text-lg font-semibold text-gray-900 mb-4">Tambah Produk</h3>
                <form method="POST">
                    <input type="hidden" name="action" id="formAction" value="create">
                    <input type="hidden" name="id" id="formId">
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Nama Produk</label>
                        <input type="text" name="nama" id="formNama" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Satuan</label>
                        <select name="satuan_id" id="formSatuan" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                            <?php foreach ($satuanList as $satuan): ?>
                            <option value="<?= $satuan['id'] ?>"><?= htmlspecialchars($satuan['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Harga Jual (per cup)</label>
                        <input type="number" name="harga_jual" id="formHarga" required min="0"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Cup per Botol</label>
                        <input type="number" name="cup_per_botol" id="formCup" required min="1" value="12"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                    </div>
                    
                    <div id="statusField" class="mb-4 hidden">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                        <select name="status" id="formStatus"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                    
                    <div class="flex space-x-3">
                        <button type="button" onclick="closeModal()" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg font-medium">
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

<!-- Delete Confirmation -->
<div id="deleteModal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-black opacity-50" onclick="closeDeleteModal()"></div>
    <div class="absolute inset-0 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-sm relative p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Nonaktifkan Produk</h3>
            <p class="text-gray-600 mb-4">Apakah Anda yakin ingin menonaktifkan produk <strong id="deleteName"></strong>?</p>
            <form method="POST">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="deleteId">
                <div class="flex space-x-3">
                    <button type="button" onclick="closeDeleteModal()" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg font-medium">
                        Batal
                    </button>
                    <button type="submit" class="flex-1 bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg font-medium">
                        Nonaktifkan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openModal(mode, data = null) {
    document.getElementById('modal').classList.remove('hidden');
    
    if (mode === 'create') {
        document.getElementById('modalTitle').textContent = 'Tambah Produk';
        document.getElementById('formAction').value = 'create';
        document.getElementById('formId').value = '';
        document.getElementById('formNama').value = '';
        document.getElementById('formHarga').value = '';
        document.getElementById('formCup').value = '12';
        document.getElementById('statusField').classList.add('hidden');
    } else {
        document.getElementById('modalTitle').textContent = 'Edit Produk';
        document.getElementById('formAction').value = 'update';
        document.getElementById('formId').value = data.id;
        document.getElementById('formNama').value = data.nama;
        document.getElementById('formSatuan').value = data.satuan_id;
        document.getElementById('formHarga').value = data.harga_jual;
        document.getElementById('formCup').value = data.cup_per_botol;
        document.getElementById('formStatus').value = data.status;
        document.getElementById('statusField').classList.remove('hidden');
    }
}

function closeModal() {
    document.getElementById('modal').classList.add('hidden');
}

function confirmDelete(id, nama) {
    document.getElementById('deleteId').value = id;
    document.getElementById('deleteName').textContent = nama;
    document.getElementById('deleteModal').classList.remove('hidden');
}

function closeDeleteModal() {
    document.getElementById('deleteModal').classList.add('hidden');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
