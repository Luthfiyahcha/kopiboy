<?php
$pageTitle = 'Kelola Cabang';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

checkRole([ROLE_ADMIN_PUSAT]);

$db = db();

// Handle delete
if (isset($_POST['delete_id'])) {
    $id = $_POST['delete_id'];
    $stmt = $db->prepare("UPDATE cabang SET status = 'nonaktif' WHERE id = ?");
    $stmt->execute([$id]);
    alert('Cabang berhasil dinonaktifkan', 'success');
    header('Location: cabang.php');
    exit;
}

// Handle add/edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $nama = $_POST['nama'];
    $alamat = $_POST['alamat'];
    $kontak = $_POST['kontak'];
    
    if ($_POST['action'] === 'add') {
        $stmt = $db->prepare("INSERT INTO cabang (nama, alamat, kontak, status) VALUES (?, ?, ?, 'aktif')");
        $stmt->execute([$nama, $alamat, $kontak]);
        alert('Cabang berhasil ditambahkan', 'success');
    } else if ($_POST['action'] === 'edit') {
        $id = $_POST['id'];
        $stmt = $db->prepare("UPDATE cabang SET nama = ?, alamat = ?, kontak = ? WHERE id = ?");
        $stmt->execute([$nama, $alamat, $kontak, $id]);
        alert('Cabang berhasil diupdate', 'success');
    }
    
    header('Location: cabang.php');
    exit;
}

// Get all cabang
$stmt = $db->query("SELECT * FROM cabang WHERE status = 'aktif' ORDER BY nama");
$cabangList = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/modern-dashboard.css">

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1" style="font-weight: 700; color: var(--text-primary);">Kelola Cabang</h2>
        <p class="text-muted mb-0">Manajemen data cabang KopiBoy</p>
    </div>
    <button class="btn-modern btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
        <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display: inline-block; vertical-align: middle; margin-right: 8px;">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
        </svg>
        Tambah Cabang
    </button>
</div>

<div class="modern-card p-4">
    <div class="table-responsive">
        <table class="modern-table">
            <thead>
                <tr>
                    <th style="width: 50px;">#</th>
                    <th>Nama Cabang</th>
                    <th>Alamat</th>
                    <th>Kontak</th>
                    <th style="width: 150px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cabangList as $index => $cabang): ?>
                <tr>
                    <td><?= $index + 1 ?></td>
                    <td><strong><?= htmlspecialchars($cabang['nama']) ?></strong></td>
                    <td><?= htmlspecialchars($cabang['alamat']) ?></td>
                    <td><?= htmlspecialchars($cabang['kontak']) ?></td>
                    <td>
                        <button class="btn btn-sm btn-warning me-1" onclick="editCabang(<?= htmlspecialchars(json_encode($cabang)) ?>)">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                            </svg>
                        </button>
                        <button class="btn btn-sm btn-danger" onclick="deleteCabang(<?= $cabang['id'] ?>, '<?= htmlspecialchars($cabang['nama']) ?>')">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                            </svg>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($cabangList)): ?>
                <tr>
                    <td colspan="5" class="text-center py-4 text-muted">Belum ada data cabang</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Cabang</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    <div class="mb-3">
                        <label class="form-label">Nama Cabang</label>
                        <input type="text" class="form-control" name="nama" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Alamat</label>
                        <textarea class="form-control" name="alamat" rows="3" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kontak / Telepon</label>
                        <input type="text" class="form-control" name="kontak" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn-modern btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Cabang</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="editForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="mb-3">
                        <label class="form-label">Nama Cabang</label>
                        <input type="text" class="form-control" name="nama" id="edit_nama" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Alamat</label>
                        <textarea class="form-control" name="alamat" id="edit_alamat" rows="3" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kontak / Telepon</label>
                        <input type="text" class="form-control" name="kontak" id="edit_kontak" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn-modern btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editCabang(cabang) {
    document.getElementById('edit_id').value = cabang.id;
    document.getElementById('edit_nama').value = cabang.nama;
    document.getElementById('edit_alamat').value = cabang.alamat;
    document.getElementById('edit_kontak').value = cabang.kontak;
    new bootstrap.Modal(document.getElementById('editModal')).show();
}

function deleteCabang(id, nama) {
    if (confirm('Yakin ingin menonaktifkan cabang "' + nama + '"?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = '<input type="hidden" name="delete_id" value="' + id + '">';
        document.body.appendChild(form);
        form.submit();
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
