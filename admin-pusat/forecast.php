<?php
require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/forecasting.php';
require_once '../helpers/stock_helper.php';

checkRole(['admin_pusat']);

$pdo = db();

// Get bahan baku list
$bahan = $pdo->query("SELECT id, nama FROM bahan_baku WHERE status = 'aktif' ORDER BY nama");
$bahan_list = $bahan->fetchAll();

// Get cabang list
$cabang = $pdo->query("SELECT * FROM cabang WHERE status = 'aktif' ORDER BY nama");
$cabang_list = $cabang->fetchAll();

// Default values
$selected_bahan = $_GET['bahan_baku_id'] ?? '';
$selected_cabang = $_GET['cabang_id'] ?? '';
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

    // Get historical data
    $cabang_filter = $selected_cabang ?: null;
    
    if ($tipe_waktu == 'hari') {
        $sales_data = getDailyBahanBakuUsage($pdo, $selected_bahan, $periode, $cabang_filter);
    } else {
        $sales_data = getMonthlyBahanBakuUsage($pdo, $selected_bahan, $periode, $cabang_filter);
    }
    
    if (count($sales_data) > 2) {
        $ses = new SingleExponentialSmoothing($alpha);
        $ses->setData(array_values($sales_data));
        
        // Auto-optimize alpha if requested
        if (isset($_GET['auto_alpha'])) {
            $alpha = $ses->findOptimalAlpha(0.05);
        }
        
        $forecast_data = $ses->getResults();
        $predictions = $ses->predictNext($predict_months);
    }
}

$page_title = "Forecasting Kebutuhan Stok (SES)";
include '../includes/header.php';
?>

<!-- Modern header section with gradient badge -->
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-8">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Forecasting Kebutuhan Stok</h1>
        <p class="text-gray-500 mt-1">Prediksi kebutuhan stok menggunakan metode SES</p>
    </div>
    <span class="mt-3 sm:mt-0 inline-flex items-center px-4 py-2 rounded-full text-sm font-medium bg-gradient-to-r from-blue-500 to-indigo-600 text-white shadow-lg shadow-blue-500/30">
        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
        </svg>
        Single Exponential Smoothing
    </span>
</div>

<!-- Modern filter form card -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 mb-6 overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-gray-50 to-white">
        <div class="flex items-center">
            <div class="p-2 bg-indigo-100 rounded-lg mr-3">
                <svg class="w-5 h-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"></path>
                </svg>
            </div>
            <h2 class="text-lg font-semibold text-gray-800">Parameter Forecasting</h2>
        </div>
    </div>
    <div class="p-6">
        <form method="GET" class="space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Bahan Baku</label>
                    <select name="bahan_baku_id" class="w-full px-4 py-2.5 rounded-xl border border-gray-200 bg-gray-50 focus:bg-white focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all text-gray-700" required>
                        <option value="">-- Pilih Bahan Baku --</option>
                        <?php foreach ($bahan_list as $b): ?>
                        <option value="<?= $b['id'] ?>" <?= $selected_bahan == $b['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($b['nama']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Cabang (Opsional)</label>
                    <select name="cabang_id" class="w-full px-4 py-2.5 rounded-xl border border-gray-200 bg-gray-50 focus:bg-white focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all text-gray-700">
                        <option value="">Semua Cabang</option>
                        <?php foreach ($cabang_list as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $selected_cabang == $c['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['nama']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Alpha (α)</label>
                    <input type="number" name="alpha" step="0.05" min="0.05" max="0.95" value="<?= $alpha ?>" class="w-full px-4 py-2.5 rounded-xl border border-gray-200 bg-gray-50 focus:bg-white focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all text-gray-700">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Tipe Waktu</label>
                    <select name="tipe_waktu" class="w-full px-4 py-2.5 rounded-xl border border-gray-200 bg-gray-50 focus:bg-white focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all text-gray-700">
                        <option value="hari" <?= $tipe_waktu == 'hari' ? 'selected' : '' ?>>Harian</option>
                        <option value="bulan" <?= $tipe_waktu == 'bulan' ? 'selected' : '' ?>>Bulanan</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Data Historis</label>
                    <input type="number" name="periode" min="3" value="<?= $periode ?>" class="w-full px-4 py-2.5 rounded-xl border border-gray-200 bg-gray-50 focus:bg-white focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all text-gray-700" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Prediksi (Periode)</label>
                    <input type="number" name="predict" min="1" value="<?= $predict_months ?>" class="w-full px-4 py-2.5 rounded-xl border border-gray-200 bg-gray-50 focus:bg-white focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all text-gray-700" required>
                </div>
            </div>
            
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between pt-4 border-t border-gray-100">
                <label class="flex items-center cursor-pointer group">
                    <input class="w-5 h-5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 transition-all" type="checkbox" name="auto_alpha" value="1" <?= isset($_GET['auto_alpha']) ? 'checked' : '' ?>>
                    <span class="ml-3 text-sm text-gray-600 group-hover:text-gray-900 transition-colors">Optimasi Alpha Otomatis (cari nilai alpha terbaik)</span>
                </label>
                <button type="submit" class="mt-4 sm:mt-0 inline-flex items-center px-6 py-2.5 bg-gradient-to-r from-indigo-600 to-blue-600 text-white font-medium rounded-xl hover:from-indigo-700 hover:to-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-all shadow-lg shadow-indigo-500/30">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                    </svg>
                    Hitung Forecast
                </button>
            </div>
        </form>
    </div>
</div>

<?php if ($forecast_data): ?>
<!-- Modern metrics cards with gradient backgrounds -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
    <div class="bg-gradient-to-br from-indigo-500 to-indigo-600 rounded-2xl p-6 text-white shadow-xl shadow-indigo-500/30">
        <div class="flex items-center justify-between mb-4">
            <div class="p-3 bg-white/20 rounded-xl">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"></path>
                </svg>
            </div>
        </div>
        <p class="text-indigo-100 text-sm font-medium mb-1">Alpha (α)</p>
        <p class="text-3xl font-bold"><?= $alpha ?></p>
    </div>
    
    <div class="bg-gradient-to-br from-cyan-500 to-blue-500 rounded-2xl p-6 text-white shadow-xl shadow-cyan-500/30">
        <div class="flex items-center justify-between mb-4">
            <div class="p-3 bg-white/20 rounded-xl">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                </svg>
            </div>
        </div>
        <p class="text-cyan-100 text-sm font-medium mb-1">MAE</p>
        <p class="text-3xl font-bold"><?= number_format($forecast_data['mae'], 2) ?></p>
        <p class="text-cyan-200 text-xs mt-1">Mean Absolute Error</p>
    </div>
    
    <div class="bg-gradient-to-br from-amber-500 to-orange-500 rounded-2xl p-6 text-white shadow-xl shadow-amber-500/30">
        <div class="flex items-center justify-between mb-4">
            <div class="p-3 bg-white/20 rounded-xl">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                </svg>
            </div>
        </div>
        <p class="text-amber-100 text-sm font-medium mb-1">MSE</p>
        <p class="text-3xl font-bold"><?= number_format($forecast_data['mse'], 2) ?></p>
        <p class="text-amber-200 text-xs mt-1">Mean Squared Error</p>
    </div>
    
    <div class="bg-gradient-to-br from-emerald-500 to-green-500 rounded-2xl p-6 text-white shadow-xl shadow-emerald-500/30">
        <div class="flex items-center justify-between mb-4">
            <div class="p-3 bg-white/20 rounded-xl">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
        </div>
        <p class="text-emerald-100 text-sm font-medium mb-1">MAPE</p>
        <p class="text-3xl font-bold"><?= $forecast_data['mape'] ?>%</p>
        <p class="text-emerald-200 text-xs mt-1">Mean Absolute % Error</p>
    </div>
</div>

<!-- Modern chart card -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 mb-6 overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-gray-50 to-white">
        <div class="flex items-center">
            <div class="p-2 bg-blue-100 rounded-lg mr-3">
                <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"></path>
                </svg>
            </div>
            <h2 class="text-lg font-semibold text-gray-800">Grafik Forecasting</h2>
        </div>
    </div>
    <div class="p-6">
        <canvas id="forecastChart" height="100"></canvas>
    </div>
</div>

<!-- Modern data tables with two columns layout -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-gray-50 to-white">
            <div class="flex items-center">
                <div class="p-2 bg-purple-100 rounded-lg mr-3">
                    <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                    </svg>
                </div>
                <h2 class="text-lg font-semibold text-gray-800">Data Historis & Forecast</h2>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Periode</th>
                        <th class="px-6 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Aktual (Yt)</th>
                        <th class="px-6 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Forecast (Ft)</th>
                        <th class="px-6 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Error</th>
                        <th class="px-6 py-4 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">|Error|</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php 
                    $labels = array_keys($sales_data);
                    foreach ($forecast_data['data'] as $i => $actual): 
                        $forecast = $forecast_data['forecasts'][$i] ?? 0;
                        $error = $actual - $forecast;
                    ?>
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4 text-sm font-medium text-gray-900"><?= $labels[$i] ?></td>
                        <td class="px-6 py-4 text-sm text-gray-700 text-right"><?= $actual ?></td>
                        <td class="px-6 py-4 text-sm text-gray-700 text-right"><?= round($forecast, 2) ?></td>
                        <td class="px-6 py-4 text-sm text-right <?= $error < 0 ? 'text-red-600' : 'text-emerald-600' ?> font-medium"><?= round($error, 2) ?></td>
                        <td class="px-6 py-4 text-sm text-gray-700 text-right"><?= round(abs($error), 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <div class="bg-gradient-to-br from-emerald-500 to-green-600 rounded-2xl shadow-xl shadow-emerald-500/30 overflow-hidden">
        <div class="px-6 py-4 border-b border-white/20">
            <div class="flex items-center">
                <div class="p-2 bg-white/20 rounded-lg mr-3">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                    </svg>
                </div>
                <h2 class="text-lg font-semibold text-white">Prediksi Kebutuhan Mendatang</h2>
            </div>
        </div>
        <div class="p-6">
            <div class="space-y-3">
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
                <div class="bg-white/20 backdrop-blur rounded-xl p-4 flex items-center justify-between">
                    <span class="text-white/90 font-medium"><?= $period ?></span>
                    <span class="text-white font-bold text-lg"><?= formatStokDisplay(round($pred), $bahan_detail) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="mt-6 bg-white/20 backdrop-blur rounded-xl p-4">
                <p class="text-white/80 text-sm font-medium mb-2">Interpretasi MAPE:</p>
                <?php if ($forecast_data['mape'] < 10): ?>
                <div class="flex items-center">
                    <span class="w-3 h-3 rounded-full bg-green-300 mr-2"></span>
                    <span class="text-white font-semibold">Sangat Baik (&lt; 10%)</span>
                </div>
                <?php elseif ($forecast_data['mape'] < 20): ?>
                <div class="flex items-center">
                    <span class="w-3 h-3 rounded-full bg-blue-300 mr-2"></span>
                    <span class="text-white font-semibold">Baik (10-20%)</span>
                </div>
                <?php elseif ($forecast_data['mape'] < 50): ?>
                <div class="flex items-center">
                    <span class="w-3 h-3 rounded-full bg-yellow-300 mr-2"></span>
                    <span class="text-white font-semibold">Cukup (20-50%)</span>
                </div>
                <?php else: ?>
                <div class="flex items-center">
                    <span class="w-3 h-3 rounded-full bg-red-300 mr-2"></span>
                    <span class="text-white font-semibold">Kurang Akurat (&gt; 50%)</span>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('forecastChart').getContext('2d');

const labels = <?= json_encode(array_keys($sales_data)) ?>;
const actualData = <?= json_encode(array_values($forecast_data['data'])) ?>;
const forecastData = <?= json_encode(array_map(function($v) { return round($v, 2); }, $forecast_data['forecasts'])) ?>;

// Add prediction labels and data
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

const allLabels = [...labels, ...predictionLabels];
const allForecast = [...forecastData, ...predictionData];
const allActual = [...actualData, ...Array(predictionLabels.length).fill(null)];

new Chart(ctx, {
    type: 'line',
    data: {
        labels: allLabels,
        datasets: [
            {
                label: 'Aktual',
                data: allActual,
                borderColor: 'rgb(99, 102, 241)',
                backgroundColor: 'rgba(99, 102, 241, 0.1)',
                fill: true,
                tension: 0.4,
                pointBackgroundColor: 'rgb(99, 102, 241)',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 5
            },
            {
                label: 'Forecast',
                data: allForecast,
                borderColor: 'rgb(16, 185, 129)',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                borderDash: [5, 5],
                fill: false,
                tension: 0.4,
                pointBackgroundColor: 'rgb(16, 185, 129)',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 5
            }
        ]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'top',
                labels: {
                    usePointStyle: true,
                    padding: 20,
                    font: {
                        family: 'Inter',
                        size: 12
                    }
                }
            },
            title: {
                display: true,
                text: 'Perbandingan Data Aktual vs Forecast',
                font: {
                    family: 'Inter',
                    size: 16,
                    weight: '600'
                },
                padding: {
                    bottom: 20
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                title: {
                    display: true,
                    text: 'Jumlah Kebutuhan Stok',
                    font: {
                        family: 'Inter',
                        weight: '500'
                    }
                },
                grid: {
                    color: 'rgba(0, 0, 0, 0.05)'
                }
            },
            x: {
                grid: {
                    display: false
                }
            }
        }
    }
});
</script>

<?php elseif ($selected_bahan): ?>
<!-- Modern warning alert -->
<div class="bg-amber-50 border border-amber-200 rounded-2xl p-6 flex items-start">
    <div class="p-2 bg-amber-100 rounded-lg mr-4">
        <svg class="w-6 h-6 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
        </svg>
    </div>
    <div>
        <h3 class="text-amber-800 font-semibold">Data Tidak Cukup</h3>
        <p class="text-amber-700 text-sm mt-1">Data pemakaian historis tidak cukup untuk melakukan forecasting. Minimal diperlukan 3 periode data.</p>
    </div>
</div>
<?php else: ?>
<!-- Modern info alert -->
<div class="bg-blue-50 border border-blue-200 rounded-2xl p-6 flex items-start">
    <div class="p-2 bg-blue-100 rounded-lg mr-4">
        <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
        </svg>
    </div>
    <div>
        <h3 class="text-blue-800 font-semibold">Mulai Forecasting</h3>
        <p class="text-blue-700 text-sm mt-1">Pilih bahan baku dan parameter untuk memulai forecasting kebutuhan stok.</p>
    </div>
</div>
<?php endif; ?>

<!-- Modern info card about SES -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 mt-6 overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-gray-50 to-white">
        <div class="flex items-center">
            <div class="p-2 bg-indigo-100 rounded-lg mr-3">
                <svg class="w-5 h-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                </svg>
            </div>
            <h2 class="text-lg font-semibold text-gray-800">Tentang Single Exponential Smoothing (SES)</h2>
        </div>
    </div>
    <div class="p-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <div>
                <h3 class="text-sm font-semibold text-gray-900 uppercase tracking-wider mb-3">Formula</h3>
                <div class="bg-gradient-to-r from-indigo-50 to-blue-50 rounded-xl p-4 font-mono text-indigo-800">
                    F<sub>t+1</sub> = α × Y<sub>t</sub> + (1-α) × F<sub>t</sub>
                </div>
                
                <h3 class="text-sm font-semibold text-gray-900 uppercase tracking-wider mt-6 mb-3">Keterangan</h3>
                <ul class="space-y-2 text-sm text-gray-600">
                    <li class="flex items-start">
                        <span class="w-20 font-mono text-indigo-600 font-medium">F<sub>t+1</sub></span>
                        <span>Forecast untuk periode berikutnya</span>
                    </li>
                    <li class="flex items-start">
                        <span class="w-20 font-mono text-indigo-600 font-medium">Y<sub>t</sub></span>
                        <span>Nilai aktual pada periode t</span>
                    </li>
                    <li class="flex items-start">
                        <span class="w-20 font-mono text-indigo-600 font-medium">F<sub>t</sub></span>
                        <span>Forecast pada periode t</span>
                    </li>
                    <li class="flex items-start">
                        <span class="w-20 font-mono text-indigo-600 font-medium">α</span>
                        <span>Smoothing constant (0 &lt; α &lt; 1)</span>
                    </li>
                </ul>
            </div>
            
            <div>
                <h3 class="text-sm font-semibold text-gray-900 uppercase tracking-wider mb-3">Interpretasi Alpha</h3>
                <div class="space-y-4">
                    <div class="bg-gradient-to-r from-emerald-50 to-green-50 rounded-xl p-4 border-l-4 border-emerald-500">
                        <p class="font-semibold text-emerald-800">α mendekati 1</p>
                        <p class="text-emerald-700 text-sm mt-1">Lebih responsif terhadap perubahan terbaru</p>
                    </div>
                    <div class="bg-gradient-to-r from-blue-50 to-cyan-50 rounded-xl p-4 border-l-4 border-blue-500">
                        <p class="font-semibold text-blue-800">α mendekati 0</p>
                        <p class="text-blue-700 text-sm mt-1">Lebih stabil, kurang responsif terhadap fluktuasi</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
