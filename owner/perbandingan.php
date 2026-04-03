<?php
require_once '../config/config.php';
require_once '../includes/auth.php';

checkRole(['owner']);

$bulan = $_GET['bulan'] ?? date('Y-m');

// Get penjualan per cabang
$cabang_data = $pdo->prepare("
    SELECT c.nama_cabang, 
           COALESCE(SUM(p.total_harga), 0) as total_penjualan,
           COUNT(p.id) as jumlah_transaksi
    FROM cabang c
    LEFT JOIN penjualan p ON c.id = p.cabang_id AND DATE_FORMAT(p.tanggal_penjualan, '%Y-%m') = ?
    WHERE c.status = 'aktif'
    GROUP BY c.id
    ORDER BY total_penjualan DESC
");
$cabang_data->execute([$bulan]);
$perbandingan = $cabang_data->fetchAll();

// Get trend 6 bulan terakhir
$trend_data = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $trend = $pdo->prepare("
        SELECT c.nama_cabang, COALESCE(SUM(p.total_harga), 0) as total
        FROM cabang c
        LEFT JOIN penjualan p ON c.id = p.cabang_id AND DATE_FORMAT(p.tanggal_penjualan, '%Y-%m') = ?
        WHERE c.status = 'aktif'
        GROUP BY c.id
    ");
    $trend->execute([$month]);
    $trend_data[$month] = $trend->fetchAll(PDO::FETCH_KEY_PAIR);
}

$page_title = "Perbandingan Cabang";
include '../includes/header.php';
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Perbandingan Penjualan Antar Cabang</h1>
</div>

<!-- Filter -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Bulan</label>
                <input type="month" name="bulan" class="form-control" value="<?= $bulan ?>">
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search"></i> Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Chart Perbandingan -->
<div class="row mb-4">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">Penjualan per Cabang - <?= date('F Y', strtotime($bulan . '-01')) ?></div>
            <div class="card-body">
                <canvas id="chartCabang"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">Ranking Cabang</div>
            <div class="card-body">
                <ol class="list-group list-group-numbered">
                    <?php foreach ($perbandingan as $p): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-start">
                        <div class="ms-2 me-auto">
                            <div class="fw-bold"><?= htmlspecialchars($p['nama_cabang']) ?></div>
                            <small><?= $p['jumlah_transaksi'] ?> transaksi</small>
                        </div>
                        <span class="badge bg-primary rounded-pill"><?= formatRupiah($p['total_penjualan']) ?></span>
                    </li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </div>
    </div>
</div>

<!-- Chart Trend -->
<div class="card">
    <div class="card-header">Trend Penjualan 6 Bulan Terakhir</div>
    <div class="card-body">
        <canvas id="chartTrend" height="100"></canvas>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Chart Perbandingan
new Chart(document.getElementById('chartCabang'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($perbandingan, 'nama_cabang')) ?>,
        datasets: [{
            label: 'Total Penjualan',
            data: <?= json_encode(array_map('floatval', array_column($perbandingan, 'total_penjualan'))) ?>,
            backgroundColor: [
                'rgba(255, 99, 132, 0.7)',
                'rgba(54, 162, 235, 0.7)',
                'rgba(255, 206, 86, 0.7)',
                'rgba(75, 192, 192, 0.7)',
                'rgba(153, 102, 255, 0.7)'
            ]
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

// Chart Trend
const trendLabels = <?= json_encode(array_keys($trend_data)) ?>;
const cabangNames = <?= json_encode(array_column($perbandingan, 'nama_cabang')) ?>;
const colors = ['rgb(255, 99, 132)', 'rgb(54, 162, 235)', 'rgb(255, 206, 86)', 'rgb(75, 192, 192)', 'rgb(153, 102, 255)'];

const trendDatasets = cabangNames.map((name, index) => ({
    label: name,
    data: trendLabels.map(month => {
        const monthData = <?= json_encode($trend_data) ?>;
        return monthData[month]?.[name] || 0;
    }),
    borderColor: colors[index % colors.length],
    fill: false,
    tension: 0.1
}));

new Chart(document.getElementById('chartTrend'), {
    type: 'line',
    data: {
        labels: trendLabels,
        datasets: trendDatasets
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
</script>

<?php include '../includes/footer.php'; ?>
