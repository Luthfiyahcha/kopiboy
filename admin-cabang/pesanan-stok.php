<?php
require_once '../config/config.php';
require_once '../includes/auth.php';

checkRole(['admin_cabang']);

$cabang_id = $_SESSION['cabang_id'];
$user_id = $_SESSION['user_id'];

// Get bahan baku
$bahan = $pdo->query("SELECT * FROM bahan_baku WHERE status = 'aktif' ORDER BY nama_bahan");
$bahan_list = $bahan->fetchAll();

// Get stok pusat
$stok_pusat = $pdo->query("SELECT sp.*, bb.nama_bahan, bb.satuan FROM stok_pusat sp JOIN bahan_baku bb ON sp.bahan_id = bb.id");
$stok_pusat_list = [];
foreach ($stok_pusat->fetchAll() as $sp) {
    $stok_pusat_list[$sp['bahan_id']] = $sp;
}

// Get stok cabang
$stok_cabang = $pdo->prepare("SELECT sc.*, bb.nama_bahan FROM stok_cabang sc JOIN bahan_baku bb ON sc.bahan_id = bb.id WHERE sc.cabang_id = ?");
$stok_cabang->execute([$cabang_id]);
$stok_cabang_list = [];
foreach ($stok_cabang->fetchAll() as $sc) {
    $stok_cabang_list[$sc['bahan_id']] = $sc;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $items = [];
        foreach ($_POST['bahan_id'] as $index => $bahan_id) {
            $jumlah = intval($_POST['jumlah'][$index]);
            if ($jumlah > 0) {
                $items[] = ['bahan_id' => $bahan_id, 'jumlah' => $jumlah];
            }
        }
        
        if (count($items) > 0) {
            try {
                $pdo->beginTransaction();
                
                $insert = $pdo->prepare("INSERT INTO pesanan_stok (cabang_id, user_id, tanggal_pesanan, status) VALUES (?, ?, NOW(), 'pending')");
                $insert->execute([$cabang_id, $user_id]);
                $pesanan_id = $pdo->lastInsertId();
                
                foreach ($items as $item) {
                    $insert_item = $pdo->prepare("INSERT INTO pesanan_stok_detail (pesanan_id, bahan_id, jumlah_diminta) VALUES (?, ?, ?)");
                    $insert_item->execute([$pesanan_id, $item['bahan_id'], $item['jumlah']]);
                }
                
                $pdo->commit();
                $_SESSION['success'] = "Pesanan stok #$pesanan_id berhasil dibuat";
            } catch (Exception $e) {
                $pdo->rollBack();
                $_SESSION['error'] = "Gagal membuat pesanan: " . $e->getMessage();
            }
        } else {
            $_SESSION['error'] = "Pilih minimal satu bahan";
        }
    } elseif ($action === 'terima') {
        $pesanan_id = $_POST['pesanan_id'];
        
        // Update status
        $update = $pdo->prepare("UPDATE pesanan_stok SET status = 'diterima' WHERE id = ? AND cabang_id = ?");
        $update->execute([$pesanan_id, $cabang_id]);
        
        // Add to stok cabang
        $detail = $pdo->prepare("SELECT * FROM pesanan_stok_detail WHERE pesanan_id = ?");
        $detail->execute([$pesanan_id]);
        
        foreach ($detail->fetchAll() as $d) {
            $jumlah = $d['jumlah_disetujui'] ?? $d['jumlah_diminta'];
            
            // Check if exists
            $check = $pdo->prepare("SELECT * FROM stok_cabang WHERE cabang_id = ? AND bahan_id = ?");
            $check->execute([$cabang_id, $d['bahan_id']]);
            
            if ($check->fetch()) {
                $upd = $pdo->prepare("UPDATE stok_cabang SET jumlah_stok = jumlah_stok + ? WHERE cabang_id = ? AND bahan_id = ?");
                $upd->execute([$jumlah, $cabang_id, $d['bahan_id']]);
            } else {
                $ins = $pdo->prepare("INSERT INTO stok_cabang (cabang_id, bahan_id, jumlah_stok, stok_minimum) VALUES (?, ?, ?, 10)");
                $ins->execute([$cabang_id, $d['bahan_id'], $jumlah]);
            }
        }
        
        $_SESSION['success'] = "Pesanan berhasil diterima dan stok diperbarui";
    }
    
    header("Location: pesanan-stok.php");
    exit;
}

// Get riwayat pesanan — include item detail per pesanan
$pesanan = db()->prepare("
    SELECT ps.*,
           u.nama as user_nama,
           (
               SELECT GROUP_CONCAT(bb.nama ORDER BY bb.nama SEPARATOR '||')
               FROM detail_pesanan_stok d
               JOIN bahan_baku bb ON d.bahan_baku_id = bb.id
               WHERE d.pesanan_stok_id = ps.id
           ) as nama_bahan_list,
           (
               SELECT COUNT(*) FROM detail_pesanan_stok WHERE pesanan_stok_id = ps.id
           ) as jumlah_item
    FROM pesanan_stok ps
    LEFT JOIN users u ON ps.user_id = u.id
    WHERE ps.cabang_id = ?
    ORDER BY ps.tanggal_pesan DESC
");
$pesanan->execute([$cabang_id]);
$pesanan_list = $pesanan->fetchAll();

$page_title = "Pesanan Stok";
include '../includes/header.php';
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Pesanan Stok ke Pusat</h1>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalPesanan">
        <i class="bi bi-plus-circle"></i> Buat Pesanan Baru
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

<!-- Stok Cabang -->
<div class="card mb-4">
    <div class="card-header">
        <i class="bi bi-box-seam"></i> Stok Cabang Saat Ini
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Bahan</th>
                        <th>Stok</th>
                        <th>Minimum</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bahan_list as $b): ?>
                    <?php 
                    $stok = $stok_cabang_list[$b['id']] ?? null;
                    $jumlah = $stok ? $stok['jumlah_stok'] : 0;
                    $minimum = $stok ? $stok['stok_minimum'] : 0;
                    ?>
                    <tr class="<?= $jumlah <= $minimum ? 'table-danger' : '' ?>">
                        <td><?= htmlspecialchars($b['nama_bahan']) ?></td>
                        <td><?= $jumlah ?> <?= $b['satuan'] ?></td>
                        <td><?= $minimum ?> <?= $b['satuan'] ?></td>
                        <td>
                            <?= $jumlah <= $minimum ? '<span class="badge bg-danger">Perlu Restock</span>' : '<span class="badge bg-success">Aman</span>' ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Riwayat Pesanan -->
<div class="card">
    <div class="card-header">
        <i class="bi bi-clock-history"></i> Riwayat Pesanan
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped mb-0" id="tabelRiwayat">
                <thead class="table-dark">
                    <tr>
                        <th style="width:40px;"></th>
                        <th>ID</th>
                        <th>Tanggal</th>
                        <th>Dibuat Oleh</th>
                        <th>Item Dipesan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pesanan_list as $p): ?>
                    <?php
                    $badge = match($p['status']) {
                        'menunggu'  => 'bg-warning text-dark',
                        'diproses'  => 'bg-info text-white',
                        'dikirim'   => 'bg-primary text-white',
                        'disetujui' => 'bg-success text-white',
                        'selesai'   => 'bg-success text-white',
                        'ditolak'   => 'bg-danger text-white',
                        default     => 'bg-secondary text-white'
                    };
                    $badgeLabel = match($p['status']) {
                        'menunggu'  => 'Menunggu',
                        'diproses'  => 'Diproses',
                        'dikirim'   => 'Dikirim',
                        'disetujui' => 'Disetujui',
                        'selesai'   => 'Selesai',
                        'ditolak'   => 'Ditolak',
                        default     => ucfirst($p['status'])
                    };
                    $bahanList = $p['nama_bahan_list'] ? explode('||', $p['nama_bahan_list']) : [];
                    $rowId = 'detail-row-' . $p['id'];
                    ?>
                    <tr>
                        <td class="text-center align-middle">
                            <button class="btn btn-sm btn-outline-secondary py-0 px-1" 
                                    onclick="toggleDetail('<?= $rowId ?>', <?= $p['id'] ?>)"
                                    id="btn-toggle-<?= $p['id'] ?>"
                                    title="Lihat item yang dipesan">
                                <i class="bi bi-chevron-down" id="icon-<?= $p['id'] ?>"></i>
                            </button>
                        </td>
                        <td class="align-middle">#<?= $p['id'] ?></td>
                        <td class="align-middle"><?= date('d/m/Y H:i', strtotime($p['tanggal_pesan'])) ?></td>
                        <td class="align-middle"><?= htmlspecialchars($p['user_nama'] ?? '-') ?></td>
                        <td class="align-middle">
                            <span class="text-muted small"><?= $p['jumlah_item'] ?> item</span>
                            <?php if (!empty($bahanList)): ?>
                            <div class="mt-1">
                                <?php foreach (array_slice($bahanList, 0, 3) as $b): ?>
                                <span class="badge bg-light text-dark border me-1 mb-1" style="font-size:.7rem;"><?= htmlspecialchars($b) ?></span>
                                <?php endforeach; ?>
                                <?php if (count($bahanList) > 3): ?>
                                <span class="text-muted small">+<?= count($bahanList) - 3 ?> lainnya</span>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                        </td>
                        <td class="align-middle">
                            <span class="badge <?= $badge ?>"><?= $badgeLabel ?></span>
                        </td>
                        <td class="align-middle">
                            <button class="btn btn-sm btn-info" onclick="lihatDetail(<?= $p['id'] ?>)" title="Detail lengkap">
                                <i class="bi bi-eye"></i>
                            </button>
                            <?php if ($p['status'] === 'dikirim'): ?>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="action" value="terima">
                                <input type="hidden" name="pesanan_id" value="<?= $p['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('Konfirmasi penerimaan stok?')">
                                    <i class="bi bi-check"></i> Terima
                                </button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <!-- Baris expandable detail item -->
                    <tr id="<?= $rowId ?>" class="d-none bg-light">
                        <td colspan="7" class="p-0">
                            <div class="p-3" id="content-<?= $p['id'] ?>">
                                <div class="d-flex align-items-center gap-2 text-muted small">
                                    <div class="spinner-border spinner-border-sm" role="status"></div>
                                    Memuat detail...
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($pesanan_list)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Belum ada riwayat pesanan</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Buat Pesanan -->
<div class="modal fade" id="modalPesanan" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="create">
                <div class="modal-header">
                    <h5 class="modal-title">Buat Pesanan Stok Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Bahan</th>
                                    <th>Stok Cabang</th>
                                    <th>Stok Pusat</th>
                                    <th>Jumlah Pesan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($bahan_list as $b): ?>
                                <?php 
                                $stok_c = $stok_cabang_list[$b['id']] ?? null;
                                $stok_p = $stok_pusat_list[$b['id']] ?? null;
                                ?>
                                <tr>
                                    <td>
                                        <?= htmlspecialchars($b['nama_bahan']) ?>
                                        <input type="hidden" name="bahan_id[]" value="<?= $b['id'] ?>">
                                    </td>
                                    <td><?= $stok_c ? $stok_c['jumlah_stok'] : 0 ?> <?= $b['satuan'] ?></td>
                                    <td><?= $stok_p ? $stok_p['jumlah_stok'] : 0 ?> <?= $b['satuan'] ?></td>
                                    <td>
                                        <input type="number" name="jumlah[]" class="form-control form-control-sm" min="0" value="0" style="width: 100px;">
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Kirim Pesanan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Detail -->
<div class="modal fade" id="modalDetail" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detail Pesanan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailContent">Loading...</div>
        </div>
    </div>
</div>

<script>
const loadedDetails = {};

function toggleDetail(rowId, pesananId) {
    const row = document.getElementById(rowId);
    const icon = document.getElementById('icon-' + pesananId);
    const isHidden = row.classList.contains('d-none');

    row.classList.toggle('d-none', !isHidden);
    icon.classList.toggle('bi-chevron-down', !isHidden);
    icon.classList.toggle('bi-chevron-up', isHidden);

    // Lazy-load detail content
    if (isHidden && !loadedDetails[pesananId]) {
        fetch('ajax/pesanan-detail.php?id=' + pesananId)
            .then(r => r.text())
            .then(html => {
                document.getElementById('content-' + pesananId).innerHTML = html;
                loadedDetails[pesananId] = true;
            });
    }
}

function lihatDetail(id) {
    fetch('ajax/pesanan-detail.php?id=' + id)
        .then(r => r.text())
        .then(html => {
            document.getElementById('detailContent').innerHTML = html;
            new bootstrap.Modal(document.getElementById('modalDetail')).show();
        });
}
</script>

<?php include '../includes/footer.php'; ?>
