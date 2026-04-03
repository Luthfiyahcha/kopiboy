<?php
require_once '../config/config.php';
require_once '../includes/auth.php';

checkRole(['owner']);

// Get all cabang with statistics
$cabang = $pdo->query("
    SELECT c.*, 
           (SELECT COUNT(*) FROM users WHERE cabang_id = c.id) as jumlah_user,
           (SELECT COALESCE(SUM(total_harga), 0) FROM penjualan WHERE cabang_id = c.id AND MONTH(tanggal_penjualan) = MONTH(CURRENT_DATE())) as penjualan_bulan_ini
    FROM cabang c 
    ORDER BY c.nama_cabang
");
$cabang_list = $cabang->fetchAll();

$page_title = "Daftar Cabang";
include '../includes/header.php';
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Daftar Cabang KopiBoy</h1>
</div>

<div class="row">
    <?php foreach ($cabang_list as $c): ?>
    <div class="col-md-4 mb-4">
        <div class="card h-100 <?= $c['status'] === 'aktif' ? '' : 'border-danger' ?>">
            <div class="card-header d-flex justify-content-between align-items-center">
                <strong><?= htmlspecialchars($c['nama_cabang']) ?></strong>
                <span class="badge <?= $c['status'] === 'aktif' ? 'bg-success' : 'bg-danger' ?>">
                    <?= ucfirst($c['status']) ?>
                </span>
            </div>
            <div class="card-body">
                <p class="card-text">
                    <i class="bi bi-geo-alt"></i> <?= htmlspecialchars($c['alamat']) ?><br>
                    <i class="bi bi-telephone"></i> <?= htmlspecialchars($c['telepon'] ?? '-') ?>
                </p>
                <hr>
                <div class="row text-center">
                    <div class="col-6">
                        <small class="text-muted">Karyawan</small>
                        <h5><?= $c['jumlah_user'] ?></h5>
                    </div>
                    <div class="col-6">
                        <small class="text-muted">Penjualan Bulan Ini</small>
                        <h5><?= formatRupiah($c['penjualan_bulan_ini']) ?></h5>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php include '../includes/footer.php'; ?>
