<?php
require_once '../config/config.php';
require_once '../includes/auth.php';

checkRole(['admin_pusat']);

// Get produk list
$produk = $pdo->query("SELECT * FROM produk ORDER BY nama_produk");
$produk_list = $produk->fetchAll();

// Get bahan baku list
$bahan = $pdo->query("SELECT * FROM bahan_baku WHERE status = 'aktif' ORDER BY nama_bahan");
$bahan_list = $bahan->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $produk_id = $_POST['produk_id'];
        $bahan_id = $_POST['bahan_id'];
        $jumlah = floatval($_POST['jumlah_bahan']);
        
        // Check if already exists
        $check = $pdo->prepare("SELECT * FROM resep WHERE produk_id = ? AND bahan_id = ?");
        $check->execute([$produk_id, $bahan_id]);
        
        if ($check->fetch()) {
            $_SESSION['error'] = "Resep untuk kombinasi ini sudah ada";
        } else {
            $insert = $pdo->prepare("INSERT INTO resep (produk_id, bahan_id, jumlah_bahan) VALUES (?, ?, ?)");
            $insert->execute([$produk_id, $bahan_id, $jumlah]);
            $_SESSION['success'] = "Resep berhasil ditambahkan";
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'];
        $delete = $pdo->prepare("DELETE FROM resep WHERE id = ?");
        $delete->execute([$id]);
        $_SESSION['success'] = "Resep berhasil dihapus";
    } elseif ($action === 'update') {
        $id = $_POST['id'];
        $jumlah = floatval($_POST['jumlah_bahan']);
        $update = $pdo->prepare("UPDATE resep SET jumlah_bahan = ? WHERE id = ?");
        $update->execute([$jumlah, $id]);
        $_SESSION['success'] = "Resep berhasil diupdate";
    }
    
    header("Location: resep.php");
    exit;
}

// Get all resep grouped by produk
$resep_sql = "SELECT r.*, p.nama_produk, b.nama_bahan, b.satuan 
              FROM resep r 
              JOIN produk p ON r.produk_id = p.id 
              JOIN bahan_baku b ON r.bahan_id = b.id 
              ORDER BY p.nama_produk, b.nama_bahan";
$resep = $pdo->query($resep_sql);
$resep_list = $resep->fetchAll();

// Group by produk
$grouped_resep = [];
foreach ($resep_list as $r) {
    $grouped_resep[$r['produk_id']]['nama'] = $r['nama_produk'];
    $grouped_resep[$r['produk_id']]['items'][] = $r;
}

$page_title = "Kelola Resep";
include '../includes/header.php';
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Kelola Resep Produk</h1>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
        <i class="bi bi-plus-circle"></i> Tambah Resep
    </button>
</div>

<?php if (isset($_SESSION['success'])): ?>
<div class="alert alert-success alert-dismissible fade show">
    <?= $_SESSION['success']; unset($_SESSION['success']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <?= $_SESSION['error']; unset($_SESSION['error']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Resep per Produk -->
<div class="row">
    <?php foreach ($grouped_resep as $produk_id => $data): ?>
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-cup-hot"></i> <?= htmlspecialchars($data['nama']) ?>
            </div>
            <div class="card-body">
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Bahan</th>
                            <th>Jumlah</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($data['items'] as $item): ?>
                        <tr>
                            <td><?= htmlspecialchars($item['nama_bahan']) ?></td>
                            <td><?= $item['jumlah_bahan'] ?> <?= $item['satuan'] ?></td>
                            <td>
                                <button class="btn btn-sm btn-warning" onclick="editResep(<?= $item['id'] ?>, <?= $item['jumlah_bahan'] ?>)">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Hapus resep ini?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $item['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php if (count($grouped_resep) == 0): ?>
<div class="alert alert-info">
    Belum ada resep. Klik tombol "Tambah Resep" untuk menambahkan.
</div>
<?php endif; ?>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Resep</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Produk</label>
                        <select name="produk_id" class="form-select" required>
                            <option value="">-- Pilih Produk --</option>
                            <?php foreach ($produk_list as $p): ?>
                            <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['nama_produk']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Bahan Baku</label>
                        <select name="bahan_id" class="form-select" required>
                            <option value="">-- Pilih Bahan --</option>
                            <?php foreach ($bahan_list as $b): ?>
                            <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['nama_bahan']) ?> (<?= $b['satuan'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jumlah Bahan (per 1 produk)</label>
                        <input type="number" name="jumlah_bahan" class="form-control" step="0.01" min="0.01" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit -->
<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Jumlah Bahan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Jumlah Bahan</label>
                        <input type="number" name="jumlah_bahan" id="edit_jumlah" class="form-control" step="0.01" min="0.01" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editResep(id, jumlah) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_jumlah').value = jumlah;
    new bootstrap.Modal(document.getElementById('modalEdit')).show();
}
</script>

<?php include '../includes/footer.php'; ?>
