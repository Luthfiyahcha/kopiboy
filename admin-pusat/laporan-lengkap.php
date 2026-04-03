<?php
require_once '../config/config.php';
require_once '../includes/auth.php';

checkRole(['admin_pusat']);

// Filter
$bulan = $_GET['bulan'] ?? date('Y-m');
$cabang_id = $_GET['cabang_id'] ?? '';

// Get cabang list
$cabang = $pdo->query("SELECT * FROM cabang WHERE status = 'aktif' ORDER BY nama_cabang");
$cabang_list = $cabang->fetchAll();

// Build query
$where = "WHERE DATE_FORMAT(p.tanggal_penjualan, '%Y-%m') = ?";
$params = [$bulan];

if ($cabang_id) {
    $where .= " AND p.cabang_id = ?";
    $params[] = $cabang_id;
}

// Total penjualan
$total_sql = "SELECT COALESCE(SUM(total_harga), 0) as total, COUNT(*) as jumlah FROM penjualan p $where";
$total_stmt = $pdo->prepare($total_sql);
$total_stmt->execute($params);
$total_data = $total_stmt->fetch();

// Penjualan per produk
$produk_sql = "SELECT pr.nama_produk, pr.kategori, SUM(p.jumlah) as total_qty, SUM(p.total_harga) as total_pendapatan 
               FROM penjualan p 
               JOIN produk pr ON p.produk_id = pr.id 
               $where 
               GROUP BY p.produk_id 
               ORDER BY total_pendapatan DESC";
$produk_stmt = $pdo->prepare($produk_sql);
$produk_stmt->execute($params);
$penjualan_per_produk = $produk_stmt->fetchAll();

// Penjualan per cabang
$cabang_sql = "SELECT c.nama_cabang, c.alamat, SUM(p.total_harga) as total_pendapatan, COUNT(*) as jumlah_transaksi 
               FROM penjualan p 
               JOIN cabang c ON p.cabang_id = c.id 
               WHERE DATE_FORMAT(p.tanggal_penjualan, '%Y-%m') = ? 
               GROUP BY p.cabang_id 
               ORDER BY total_pendapatan DESC";
$cabang_stmt = $pdo->prepare($cabang_sql);
$cabang_stmt->execute([$bulan]);
$penjualan_per_cabang = $cabang_stmt->fetchAll();

// Penjualan harian
$harian_sql = "SELECT DATE(p.tanggal_penjualan) as tanggal, SUM(p.total_harga) as total 
               FROM penjualan p 
               $where 
               GROUP BY DATE(p.tanggal_penjualan) 
               ORDER BY tanggal";
$harian_stmt = $pdo->prepare($harian_sql);
$harian_stmt->execute($params);
$penjualan_harian = $harian_stmt->fetchAll();

// Penjualan per kategori
$kategori_sql = "SELECT pr.kategori, SUM(p.jumlah) as total_qty, SUM(p.total_harga) as total 
                 FROM penjualan p 
                 JOIN produk pr ON p.produk_id = pr.id 
                 $where 
                 GROUP BY pr.kategori";
$kategori_stmt = $pdo->prepare($kategori_sql);
$kategori_stmt->execute($params);
$penjualan_per_kategori = $kategori_stmt->fetchAll();

// Top penjual
$penjual_sql = "SELECT u.nama, c.nama_cabang, SUM(p.total_harga) as total, COUNT(*) as transaksi 
                FROM penjualan p 
                JOIN users u ON p.user_id = u.id 
                JOIN cabang c ON p.cabang_id = c.id 
                $where 
                GROUP BY p.user_id 
                ORDER BY total DESC 
                LIMIT 10";
$penjual_stmt = $pdo->prepare($penjual_sql);
$penjual_stmt->execute($params);
$top_penjual = $penjual_stmt->fetchAll();

$page_title = "Laporan Lengkap";
include '../includes/header.php';
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Laporan Penjualan Lengkap</h1>
    <div class="btn-toolbar">
        <a href="export-laporan.php?bulan=<?= $bulan ?>&cabang_id=<?= $cabang_id ?>" class="btn btn-success">
            <i class="bi bi-file-earmark-excel"></i> Export Excel
        </a>
    </div>
</div>

<!-- Filter -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Bulan</label>
                <input type="month" name="bulan" class="form-control" value="<?= $bulan ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Cabang</label>
                <select name="cabang_id" class="form-select">
                    <option value="">Semua Cabang</option>
                    <?php foreach ($cabang_list as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $cabang_id == $c['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['nama_cabang']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search"></i> Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Summary Cards -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="card bg-primary text-white">
            <div class="card-body text-center">
                <h6>Total Pendapatan</h6>
                <h2><?= formatRupiah($total_data['total']) ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card bg-success text-white">
            <div class="card-body text-center">
                <h6>Jumlah Transaksi</h6>
                <h2><?= number_format($total_data['jumlah']) ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card bg-info text-white">
            <div class="card-body text-center">
                <h6>Rata-rata per Transaksi</h6>
                <h2><?= $total_data['jumlah'] > 0 ? formatRupiah($total_data['total'] / $total_data['jumlah']) : 'Rp 0' ?></h2>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row mb-4">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">Trend Penjualan Harian</div>
            <div class="card-body">
                <canvas id="chartHarian" height="100"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">Penjualan per Kategori</div>
            <div class="card-body">
                <canvas id="chartKategori"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Tables Row -->
<div class="row">
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header">Penjualan per Produk</div>
            <div class="card-body">
                <div class="table-responsive" style="max-height: 400px;">
                    <table class="table table-sm table-striped">
                        <thead class="sticky-top bg-white">
                            <tr>
                                <th>Produk</th>
                                <th>Qty</th>
                                <th>Pendapatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($penjualan_per_produk as $p): ?>
                            <tr>
                                <td><?= htmlspecialchars($p['nama_produk']) ?></td>
                                <td><?= number_format($p['total_qty']) ?></td>
                                <td><?= formatRupiah($p['total_pendapatan']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header">Penjualan per Cabang</div>
            <div class="card-body">
                <div class="table-responsive" style="max-height: 400px;">
                    <table class="table table-sm table-striped">
                        <thead class="sticky-top bg-white">
                            <tr>
                                <th>Cabang</th>
                                <th>Transaksi</th>
                                <th>Pendapatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($penjualan_per_cabang as $c): ?>
                            <tr>
                                <td><?= htmlspecialchars($c['nama_cabang']) ?></td>
                                <td><?= number_format($c['jumlah_transaksi']) ?></td>
                                <td><?= formatRupiah($c['total_pendapatan']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Top Penjual -->
<div class="card">
    <div class="card-header">Top 10 Penjual</div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nama</th>
                        <th>Cabang</th>
                        <th>Transaksi</th>
                        <th>Total Penjualan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($top_penjual as $i => $p): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= htmlspecialchars($p['nama']) ?></td>
                        <td><?= htmlspecialchars($p['nama_cabang']) ?></td>
                        <td><?= number_format($p['transaksi']) ?></td>
                        <td class="fw-bold"><?= formatRupiah($p['total']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Chart Harian
new Chart(document.getElementById('chartHarian'), {
    type: 'line',
    data: {
        labels: <?= json_encode(array_column($penjualan_harian, 'tanggal')) ?>,
        datasets: [{
            label: 'Penjualan',
            data: <?= json_encode(array_map('floatval', array_column($penjualan_harian, 'total'))) ?>,
            borderColor: 'rgb(54, 162, 235)',
            backgroundColor: 'rgba(54, 162, 235, 0.1)',
            fill: true,
            tension: 0.3
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return 'Rp ' + value.toLocaleString('id-ID');
                    }
                }
            }
        }
    }
});

// Chart Kategori
new Chart(document.getElementById('chartKategori'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(array_column($penjualan_per_kategori, 'kategori')) ?>,
        datasets: [{
            data: <?= json_encode(array_map('floatval', array_column($penjualan_per_kategori, 'total'))) ?>,
            backgroundColor: [
                'rgb(255, 99, 132)',
                'rgb(54, 162, 235)',
                'rgb(255, 205, 86)',
                'rgb(75, 192, 192)',
                'rgb(153, 102, 255)'
            ]
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});
</script>

<?php include '../includes/footer.php'; ?>
