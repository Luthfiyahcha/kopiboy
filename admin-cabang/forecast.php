<?php
require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/forecasting.php';
require_once '../helpers/stock_helper.php';

checkRole(['admin_cabang']);

$cabang_id = $_SESSION['cabang_id'];

// Get bahan baku list
$bahan = $pdo->query("SELECT * FROM bahan_baku WHERE status = 'aktif' ORDER BY nama");
$bahan_list = $bahan->fetchAll();

// Default values
$selected_bahan = $_GET['bahan_baku_id'] ?? '';
$alpha = floatval($_GET['alpha'] ?? 0.3);
$periode_raw = $_GET['periode'] ?? '12';
$tipe_waktu = $_GET['tipe_waktu'] ?? 'bulan';
$predict_months = intval($_GET['predict'] ?? 3);

$periode = 12;
if (strpos($periode_raw, '_') !== false) {
    list($periode, $tipe_waktu) = explode('_', $periode_raw);
    $periode = intval($periode);
} elseif (is_numeric($periode_raw)) {
    $periode = intval($periode_raw);
}

$forecast_data = null;
$predictions = null;
$bahan_detail = null;

if ($selected_bahan) {
    // Fetch bahan detail for formatting
    $stmtDetail = $pdo->prepare("SELECT b.*, s.nama as satuan_nama FROM bahan_baku b LEFT JOIN satuan s ON b.satuan_id = s.id WHERE b.id = ?");
    $stmtDetail->execute([$selected_bahan]);
    $bahan_detail = $stmtDetail->fetch();

    if ($tipe_waktu == 'hari') {
        $sales_data = getDailyBahanBakuUsage($pdo, $selected_bahan, $periode, $cabang_id);
    } else {
        $sales_data = getMonthlyBahanBakuUsage($pdo, $selected_bahan, $periode, $cabang_id);
    }
    
    if (count($sales_data) > 2) {
        $ses = new SingleExponentialSmoothing($alpha);
        $ses->setData(array_values($sales_data));
        
        if (isset($_GET['auto_alpha'])) {
            $alpha = $ses->findOptimalAlpha(0.05);
        }
        
        $forecast_data = $ses->getResults();
        $predictions = $ses->predictNext($predict_months);
    }
}

$page_title = "Forecasting Kebutuhan Stok Cabang";
include '../includes/header.php';
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Forecasting Kebutuhan Stok Cabang</h1>
    <span class="badge bg-info fs-6">Metode: Single Exponential Smoothing</span>
</div>

<!-- Filter Form -->
<div class="card mb-4">
    <div class="card-header">
        <i class="bi bi-sliders"></i> Parameter Forecasting
    </div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-2">
                <label class="form-label">Bahan Baku</label>
                <select name="bahan_baku_id" class="form-select" required>
                    <option value="">-- Pilih Bahan Baku --</option>
                    <?php foreach ($bahan_list as $b): ?>
                    <option value="<?= $b['id'] ?>" <?= $selected_bahan == $b['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($b['nama']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Alpha (α)</label>
                <input type="number" name="alpha" class="form-control" step="0.05" min="0.05" max="0.95" value="<?= $alpha ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Tipe Waktu</label>
                <select name="tipe_waktu" class="form-select">
                    <option value="hari" <?= $tipe_waktu == 'hari' ? 'selected' : '' ?>>Harian</option>
                    <option value="bulan" <?= $tipe_waktu == 'bulan' ? 'selected' : '' ?>>Bulanan</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Data Historis</label>
                <input type="number" name="periode" min="3" value="<?= $periode ?>" class="form-control" placeholder="Contoh: 14" required>
            </div>
            <div class="col-md-2">
                <label class="form-label">Prediksi (Periode)</label>
                <input type="number" name="predict" min="1" value="<?= $predict_months ?>" class="form-control" placeholder="Contoh: 7" required>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-calculator"></i> Hitung
                </button>
            </div>
            <div class="col-12">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="auto_alpha" value="1" id="autoAlpha" <?= isset($_GET['auto_alpha']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="autoAlpha">
                        Optimasi Alpha Otomatis
                    </label>
                </div>
            </div>
        </form>
    </div>
</div>

<?php if ($forecast_data): ?>
<!-- Metrics -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body text-center">
                <h6>Alpha (α)</h6>
                <h3><?= $alpha ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body text-center">
                <h6>MAE</h6>
                <h3><?= number_format($forecast_data['mae'], 2) ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-dark">
            <div class="card-body text-center">
                <h6>MSE</h6>
                <h3><?= number_format($forecast_data['mse'], 2) ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body text-center">
                <h6>MAPE</h6>
                <h3><?= $forecast_data['mape'] ?>%</h3>
            </div>
        </div>
    </div>
</div>

<!-- Chart -->
<div class="card mb-4">
    <div class="card-header">
        <i class="bi bi-graph-up"></i> Grafik Forecasting
    </div>
    <div class="card-body">
        <canvas id="forecastChart" height="100"></canvas>
    </div>
</div>

<!-- Predictions -->
<div class="card border-success">
    <div class="card-header bg-success text-white">
        <i class="bi bi-lightning"></i> Prediksi Kebutuhan Stok Mendatang
    </div>
    <div class="card-body">
        <div class="row">
            <?php 
            $intervalType = ($tipe_waktu == 'hari') ? 'days' : 'months';
            $dateFormat = ($tipe_waktu == 'hari') ? 'd M Y' : 'F Y';

            $array_keys = array_keys($sales_data);
            $last_date_key = end($array_keys); 

            // Fallback jika tidak ada data
            if (!$last_date_key) {
                $last_date_key = ($tipe_waktu == 'hari') ? date('Y-m-d') : date('Y-m');
            }
            $next_base_time = strtotime("+1 $intervalType", strtotime($last_date_key));

            foreach ($predictions as $i => $pred): 
                $period = date($dateFormat, strtotime("+$i $intervalType", $next_base_time));
            ?>
            <div class="col-md-4">
                <div class="card mb-3">
                    <div class="card-body text-center">
                        <h6 class="text-muted"><?= $period ?></h6>
                        <h2 class="text-success"><?= formatStokDisplay(round($pred), $bahan_detail) ?></h2>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('forecastChart').getContext('2d');
const labels = <?= json_encode(array_keys($sales_data)) ?>;
const actualData = <?= json_encode(array_values($forecast_data['data'])) ?>;
const forecastData = <?= json_encode(array_map(function($v) { return round($v, 2); }, $forecast_data['forecasts'])) ?>;

const predictionLabels = [];
const predictionData = [];
<?php 
foreach ($predictions as $i => $pred): 
    $chartFormat = ($tipe_waktu == 'hari') ? 'd M' : 'Y-m';
    $period = date($chartFormat, strtotime("+$i $intervalType", $next_base_time));
?>
predictionLabels.push('<?= $period ?>');
predictionData.push(<?= round($pred, 2) ?>);
<?php endforeach; ?>

new Chart(ctx, {
    type: 'line',
    data: {
        labels: [...labels, ...predictionLabels],
        datasets: [
            {
                label: 'Aktual',
                data: [...actualData, ...Array(predictionLabels.length).fill(null)],
                borderColor: 'rgb(54, 162, 235)',
                backgroundColor: 'rgba(54, 162, 235, 0.1)',
                fill: true
            },
            {
                label: 'Forecast',
                data: [...forecastData, ...predictionData],
                borderColor: 'rgb(255, 99, 132)',
                borderDash: [5, 5],
                fill: false
            }
        ]
    },
    options: {
        responsive: true,
        scales: { y: { beginAtZero: true } }
    }
});
</script>

<?php elseif ($selected_bahan): ?>
<div class="alert alert-warning">
    Data historis pemakaian tidak cukup untuk forecasting. Minimal 3 periode data diperlukan.
</div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
