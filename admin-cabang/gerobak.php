<?php
$pageTitle = "Kelola Gerobak";
require_once '../config/config.php';
require_once '../includes/auth.php';

checkRole(['admin_cabang']);

$db = db();
$cabang_id = $_SESSION['cabang_id'];

/* =====================
   PROSES FORM
===================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['action'] === 'create') {
        $stmt = $db->prepare("
            INSERT INTO gerobak (kode, nama, lokasi, status, cabang_id)
            VALUES (?, ?, ?, 'aktif', ?)
        ");
        $stmt->execute([
            $_POST['kode'],
            $_POST['nama'],
            $_POST['lokasi'],
            $cabang_id
        ]);
    }

    if ($_POST['action'] === 'update') {
        $stmt = $db->prepare("
            UPDATE gerobak 
            SET kode=?, nama=?, lokasi=?, status=? 
            WHERE id=? AND cabang_id=?
        ");
        $stmt->execute([
            $_POST['kode'],
            $_POST['nama'],
            $_POST['lokasi'],
            $_POST['status'],
            $_POST['id'],
            $cabang_id
        ]);
    }

    if ($_POST['action'] === 'delete') {
        // Check if there are any sales records related to this gerobak
        $check = $db->prepare("SELECT COUNT(*) FROM penjualan WHERE gerobak_id = ?");
        $check->execute([$_POST['id']]);
        $count = $check->fetchColumn();
        
        if ($count > 0) {
            // Cannot delete - has related sales records
            $_SESSION['error'] = "Gerobak tidak dapat dihapus karena memiliki $count data penjualan terkait.";
        } else {
            // Safe to delete - no related records
            $stmt = $db->prepare("DELETE FROM gerobak WHERE id=? AND cabang_id=?");
            $stmt->execute([$_POST['id'], $cabang_id]);
            $_SESSION['success'] = "Gerobak berhasil dihapus.";
        }
    }

    header("Location: gerobak.php");
    exit;
}

/* =====================
   DATA
===================== */
$stmt = $db->prepare("
    SELECT * FROM gerobak 
    WHERE cabang_id=? 
    ORDER BY nama ASC
");
$stmt->execute([$cabang_id]);
$gerobak = $stmt->fetchAll();

include '../includes/header.php';
?>

<?php if (isset($_SESSION['success'])): ?>
<div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded mb-4">
    <?= $_SESSION['success']; unset($_SESSION['success']); ?>
</div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded mb-4">
    <?= $_SESSION['error']; unset($_SESSION['error']); ?>
</div>
<?php endif; ?>

<div class="flex justify-between mb-6">
    <p class="text-gray-600">Kelola data gerobak cabang</p>
    <button onclick="openModal('create')" class="bg-amber-600 text-white px-4 py-2 rounded">
        + Tambah Gerobak
    </button>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
<?php foreach ($gerobak as $g): ?>
<div class="bg-white p-6 rounded-xl shadow">
    <div class="flex justify-between mb-2">
        <h3 class="font-semibold"><?= htmlspecialchars($g['nama']) ?></h3>
        <span class="text-xs px-2 py-1 rounded 
            <?= $g['status']=='aktif'?'bg-green-100 text-green-700':'bg-red-100 text-red-700' ?>">
            <?= ucfirst($g['status']) ?>
        </span>
    </div>

    <div class="text-sm text-gray-500 mb-2">
        <strong>Kode:</strong> <?= htmlspecialchars($g['kode']) ?>
    </div>

    <p class="text-sm text-gray-500"><?= htmlspecialchars($g['lokasi'] ?: 'Lokasi belum ditentukan') ?></p>

    <div class="flex gap-2 mt-4">
        <button onclick='openModal("edit", <?= json_encode($g) ?>)'
            class="flex-1 bg-gray-100 py-2 rounded">Edit</button>
        <button onclick="confirmDelete(<?= $g['id'] ?>)"
            class="bg-red-100 text-red-700 px-3 rounded">Hapus</button>
    </div>
</div>
<?php endforeach; ?>
</div>

<!-- MODAL -->
<div id="modal" class="fixed inset-0 hidden bg-black bg-opacity-50 flex items-center justify-center">
<div class="bg-white p-6 rounded w-full max-w-md">
<form method="POST">
<input type="hidden" name="action" id="formAction">
<input type="hidden" name="id" id="formId">

<label>Kode Gerobak</label>
<input name="kode" id="formKode" class="w-full border p-2 mb-3" required>

<label>Nama Gerobak</label>
<input name="nama" id="formNama" class="w-full border p-2 mb-3" required>

<label>Lokasi</label>
<textarea name="lokasi" id="formLokasi" class="w-full border p-2 mb-3"></textarea>

<div id="statusWrap" class="mb-3 hidden">
<label>Status</label>
<select name="status" id="formStatus" class="w-full border p-2">
<option value="aktif">Aktif</option>
<option value="nonaktif">Nonaktif</option>
</select>
</div>

<div class="flex gap-2">
<button type="button" onclick="closeModal()" class="flex-1 bg-gray-200 py-2 rounded">Batal</button>
<button class="flex-1 bg-amber-600 text-white py-2 rounded">Simpan</button>
</div>
</form>
</div>
</div>

<form method="POST" id="deleteForm">
<input type="hidden" name="action" value="delete">
<input type="hidden" name="id" id="deleteId">
</form>

<script>
function openModal(mode,data=null){
    modal.classList.remove('hidden');
    if(mode==='create'){
        formAction.value='create';
        formId.value='';
        formKode.value='';
        formNama.value='';
        formLokasi.value='';
        statusWrap.classList.add('hidden');
    }else{
        formAction.value='update';
        formId.value=data.id;
        formKode.value=data.kode;
        formNama.value=data.nama;
        formLokasi.value=data.lokasi||'';
        formStatus.value=data.status;
        statusWrap.classList.remove('hidden');
    }
}
function closeModal(){ modal.classList.add('hidden'); }
function confirmDelete(id){ 
    if(confirm('Yakin ingin menghapus gerobak ini? Data tidak dapat dikembalikan.')) {
        deleteId.value=id; 
        deleteForm.submit(); 
    }
}
</script>

<?php include '../includes/footer.php'; ?>
