<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
checkRole([ROLE_ADMIN_CABANG]);

$db = db();
$cabang_id = $_SESSION['cabang_id'];
$id = intval($_GET['id'] ?? 0);

// Pastikan pesanan ini milik cabang ini
$stmt = $db->prepare("
    SELECT ps.*, u.nama as user_nama, c.nama as cabang_nama
    FROM pesanan_stok ps
    JOIN cabang c ON ps.cabang_id = c.id
    LEFT JOIN users u ON ps.user_id = u.id
    WHERE ps.id = ? AND ps.cabang_id = ?
");
$stmt->execute([$id, $cabang_id]);
$pesanan = $stmt->fetch();

if (!$pesanan) {
    echo '<p class="text-danger">Pesanan tidak ditemukan.</p>';
    exit;
}

// Ambil detail item pesanan
$stmt = $db->prepare("
    SELECT d.*, bb.nama as bahan_nama, s.nama as satuan
    FROM detail_pesanan_stok d
    JOIN bahan_baku bb ON d.bahan_baku_id = bb.id
    JOIN satuan s ON bb.satuan_id = s.id
    WHERE d.pesanan_stok_id = ?
    ORDER BY bb.nama ASC
");
$stmt->execute([$id]);
$details = $stmt->fetchAll();

$statusMap = [
    'menunggu'  => ['label' => 'Menunggu',  'class' => 'bg-warning text-dark'],
    'disetujui' => ['label' => 'Disetujui', 'class' => 'bg-success text-white'],
    'ditolak'   => ['label' => 'Ditolak',   'class' => 'bg-danger text-white'],
    'selesai'   => ['label' => 'Selesai',   'class' => 'bg-primary text-white'],
];
$statusInfo = $statusMap[$pesanan['status']] ?? ['label' => ucfirst($pesanan['status']), 'class' => 'bg-secondary text-white'];
?>

<div class="mb-3 d-flex align-items-center gap-2">
    <strong>Kode:</strong> <?= htmlspecialchars($pesanan['kode_pesanan'] ?? '#' . $pesanan['id']) ?>
    <span class="badge <?= $statusInfo['class'] ?> ms-2"><?= $statusInfo['label'] ?></span>
</div>
<div class="mb-3 text-muted small">
    Dipesan oleh: <strong><?= htmlspecialchars($pesanan['user_nama'] ?? '-') ?></strong>
    &nbsp;|&nbsp;
    Tanggal: <strong><?= date('d M Y, H:i', strtotime($pesanan['tanggal_pesan'])) ?></strong>
</div>
<?php if (!empty($pesanan['catatan'])): ?>
<div class="alert alert-secondary py-2 px-3 small mb-3">
    <strong>Catatan:</strong> <?= htmlspecialchars($pesanan['catatan']) ?>
</div>
<?php endif; ?>

<table class="table table-sm table-bordered mb-0">
    <thead class="table-light">
        <tr>
            <th>Bahan Baku</th>
            <th class="text-center">Jumlah Diminta</th>
            <th class="text-center">Jumlah Disetujui</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($details as $d): ?>
        <tr>
            <td><?= htmlspecialchars($d['bahan_nama']) ?></td>
            <td class="text-center"><?= number_format($d['jumlah_diminta']) ?> <?= htmlspecialchars($d['satuan']) ?></td>
            <td class="text-center">
                <?php if ($d['jumlah_disetujui'] !== null): ?>
                    <span class="fw-bold text-success"><?= number_format($d['jumlah_disetujui']) ?> <?= htmlspecialchars($d['satuan']) ?></span>
                <?php else: ?>
                    <span class="text-muted">—</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($details)): ?>
        <tr><td colspan="3" class="text-center text-muted py-3">Tidak ada detail item</td></tr>
        <?php endif; ?>
    </tbody>
</table>
