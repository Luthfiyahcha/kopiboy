<?php
require_once '../config/config.php';
require_once '../includes/auth.php';

checkRole(['penjual']);
validateUserRelation(); // Ensure cabang_id exists

$user_id = $_SESSION['user_id'];
$db = db();

// Get user info
$user_query = $db->prepare("SELECT u.*, c.nama as nama_cabang FROM users u LEFT JOIN cabang c ON u.cabang_id = c.id WHERE u.id = ?");
$user_query->execute([$user_id]);
$user_info = $user_query->fetch();

// Get penjualan hari ini
$today = date('Y-m-d');
$penjualan_query = $db->prepare("
    SELECT p.*, p.total_penjualan as total_harga, p.tanggal as tanggal_penjualan
    FROM penjualan p
    WHERE p.user_id = ? AND DATE(p.tanggal) = ?
    ORDER BY p.created_at DESC
");
$penjualan_query->execute([$user_id, $today]);
$penjualan_list = $penjualan_query->fetchAll();

// Calculate total penjualan hari ini
$total_penjualan_hari_ini = array_sum(array_column($penjualan_list, 'total_harga'));

// Calculate total setoran
$total_setoran = array_sum(array_column($penjualan_list, 'setoran_cabang'));

// Get gerobak info - penjual gets gerobak through their cabang_id
$gerobak_query = $db->prepare("
    SELECT g.id as gerobak_id, g.nama as gerobak_nama
    FROM gerobak g
    WHERE g.cabang_id = ? AND g.status = 'aktif'
    LIMIT 1
");
$gerobak_query->execute([$user_info['cabang_id']]);
$gerobak_data = $gerobak_query->fetch();
$gerobak_id = $gerobak_data['gerobak_id'] ?? null;

// Get stok produk jadi dari distribusi botol gerobak
$stok_list = [];
if ($gerobak_id) {
    $stok = $db->prepare("
        SELECT 
            p.id,
            p.kode,
            p.nama as nama_item,
            s.nama as nama_satuan,
            COALESCE(SUM(db.jumlah_botol - db.jumlah_kembali), 0) as jumlah
        FROM produk p
        LEFT JOIN distribusi_botol db ON p.id = db.produk_id AND db.gerobak_id = ?
        LEFT JOIN satuan s ON p.satuan_id = s.id
        GROUP BY p.id, p.kode, p.nama, s.nama
        ORDER BY p.kode
    ");
    $stok->execute([$gerobak_id]);
    $stok_list = $stok->fetchAll();
}

// Get current time for greeting
$hour = date('H');
$greeting = $hour < 12 ? 'Selamat Pagi' : ($hour < 18 ? 'Selamat Siang' : 'Selamat Malam');
$currentDate = date('l, d F Y');

$page_title = "Dashboard Penjual";
include '../includes/header.php';
?>

<!-- Link Modern Dashboard CSS -->
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/modern-dashboard.css">

<!-- Greeting Section -->
<div class="greeting-section animate-fade-in-up">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="greeting-title"><?= $greeting ?>, <?= htmlspecialchars($user_info['nama'] ?? 'Penjual') ?></h1>
            <p class="greeting-subtitle">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display: inline-block; vertical-align: middle;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                </svg>
                Cabang: <?= htmlspecialchars($user_info['nama_cabang'] ?? '-') ?> • <?= $currentDate ?>
            </p>
        </div>
        <div class="hidden md:block">
            <div class="stat-icon" style="width: 80px; height: 80px;">
                <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                </svg>
            </div>
        </div>
    </div>
</div>

<!-- Stats Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
    <!-- Penjualan Hari Ini -->
    <div class="stat-card animate-fade-in-up" style="animation-delay: 0.1s;">
        <div class="flex items-center justify-between">
            <div class="flex-1">
                <p class="stat-label">Penjualan Hari Ini</p>
                <p class="stat-value"><?= formatRupiah($total_penjualan_hari_ini) ?></p>
                <p class="text-sm text-gray-500 mt-2 font-medium"><?= count($penjualan_list) ?> transaksi</p>
            </div>
            <div class="stat-icon">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
        </div>
    </div>

    <!-- Total Setoran -->
    <div class="stat-card animate-fade-in-up" style="animation-delay: 0.2s;">
        <div class="flex items-center justify-between">
            <div class="flex-1">
                <p class="stat-label">Total Setoran</p>
                <p class="stat-value"><?= formatRupiah($total_setoran) ?></p>
                <p class="text-sm text-gray-500 mt-2 font-medium">Hari ini</p>
            </div>
            <div class="stat-icon">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2z"></path>
                </svg>
            </div>
        </div>
    </div>

    <!-- Gerobak -->
    <div class="stat-card animate-fade-in-up" style="animation-delay: 0.3s;">
        <div class="flex items-center justify-between">
            <div class="flex-1">
                <p class="stat-label">Gerobak</p>
                <p class="stat-value"><?= htmlspecialchars($gerobak_data['gerobak_nama'] ?? '-') ?></p>
                <p class="text-sm text-gray-500 mt-2 font-medium"><?= count($stok_list) ?> produk tersedia</p>
            </div>
            <div class="stat-icon">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                </svg>
            </div>
        </div>
    </div>
</div>



<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    <!-- Penjualan Hari Ini -->
    <?php if (count($penjualan_list) > 0): ?>
    <div class="chart-container animate-fade-in-up" style="animation-delay: 0.5s;">
        <h3 class="chart-title">Penjualan Hari Ini</h3>
        <div class="table-responsive">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th>Jam</th>
                        <th>Kode</th>
                        <th>Total</th>
                        <th>Shift</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($penjualan_list as $p): ?>
                    <tr>
                        <td><?= date('H:i', strtotime($p['created_at'])) ?></td>
                        <td><strong><?= htmlspecialchars($p['kode_transaksi']) ?></strong></td>
                        <td><strong><?= formatRupiah($p['total_harga']) ?></strong></td>
                        <td>
                            <?php if ($p['shift']): ?>
                                <span class="modern-badge badge-gold"><?= htmlspecialchars($p['shift']) ?></span>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- Stok Gerobak -->
    <?php if (!empty($stok_list)): ?>
    <div class="chart-container animate-fade-in-up" style="animation-delay: 0.6s;">
        <h3 class="chart-title">Stok Gerobak</h3>
        <div class="table-responsive">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Produk</th>
                        <th>Stok</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($stok_list as $stok): ?>
                    <tr>
                        <td><span class="modern-badge badge-gold"><?= htmlspecialchars($stok['kode']) ?></span></td>
                        <td><strong><?= htmlspecialchars($stok['nama_item']) ?></strong></td>
                        <td>
                            <strong><?= $stok['jumlah'] ?></strong> <?= htmlspecialchars($stok['nama_satuan']) ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
