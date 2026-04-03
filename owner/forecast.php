<?php
$pageTitle = 'Forecast Ringkasan';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';

checkRole([ROLE_OWNER]);

$db = db();

// Get forecast results
$stmt = $db->query("
    SELECT f.*, bb.nama as bahan_nama, bb.kode
    FROM forecast_ses f
    JOIN bahan_baku bb ON f.bahan_baku_id = bb.id
    WHERE f.periode >= DATE_SUB(CURDATE(), INTERVAL 3 MONTH)
    ORDER BY f.periode DESC
    LIMIT 20
");
$forecastResults = $stmt->fetchAll();

// Get MAPE results
$stmt = $db->query("
    SELECT m.*, bb.nama as bahan_nama
    FROM mape_result m
    JOIN bahan_baku bb ON m.bahan_baku_id = bb.id
    ORDER BY m.created_at DESC
    LIMIT 10
");
$mapeResults = $stmt->fetchAll();

// Get stok recommendations
$stmt = $db->query("
    SELECT bb.nama, bb.stok_minimum, COALESCE(sp.jumlah, 0) as stok_saat_ini,
    CASE 
        WHEN COALESCE(sp.jumlah, 0) < bb.stok_minimum THEN 'Segera Order'
        WHEN COALESCE(sp.jumlah, 0) < bb.stok_minimum * 1.5 THEN 'Perlu Restok'
        ELSE 'Aman'
    END as rekomendasi
    FROM bahan_baku bb
    LEFT JOIN stok_pusat sp ON bb.id = sp.bahan_baku_id
    WHERE bb.status = 'aktif'
    ORDER BY 
        CASE WHEN COALESCE(sp.jumlah, 0) < bb.stok_minimum THEN 1
             WHEN COALESCE(sp.jumlah, 0) < bb.stok_minimum * 1.5 THEN 2
             ELSE 3 END
    LIMIT 10
");
$recommendations = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-6">
    <p class="text-gray-600">Ringkasan forecast stok menggunakan metode Single Exponential Smoothing (SES)</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <!-- Rekomendasi Pengadaan -->
    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Rekomendasi Pengadaan Bahan Baku</h3>
        <div class="space-y-3">
            <?php foreach ($recommendations as $rec): 
                $statusClass = match($rec['rekomendasi']) {
                    'Segera Order' => 'bg-red-100 text-red-700',
                    'Perlu Restok' => 'bg-yellow-100 text-yellow-700',
                    default => 'bg-green-100 text-green-700'
                };
            ?>
            <div class="flex items-center justify-between p-3 rounded-lg <?= $rec['rekomendasi'] !== 'Aman' ? 'bg-gray-50' : '' ?>">
                <div>
                    <p class="font-medium text-gray-900"><?= htmlspecialchars($rec['nama']) ?></p>
                    <p class="text-xs text-gray-500">Stok: <?= $rec['stok_saat_ini'] ?> / Min: <?= $rec['stok_minimum'] ?></p>
                </div>
                <span class="px-3 py-1 rounded-full text-xs font-medium <?= $statusClass ?>">
                    <?= $rec['rekomendasi'] ?>
                </span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- Hasil MAPE -->
    <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Evaluasi Akurasi (MAPE)</h3>
        <?php if (!empty($mapeResults)): ?>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-2 text-left">Bahan</th>
                        <th class="px-4 py-2 text-left">Alpha</th>
                        <th class="px-4 py-2 text-left">MAPE</th>
                        <th class="px-4 py-2 text-left">Akurasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php foreach ($mapeResults as $mape): 
                        $akurasi = $mape['nilai_mape'] < 10 ? 'Sangat Baik' : 
                                  ($mape['nilai_mape'] < 20 ? 'Baik' : 
                                  ($mape['nilai_mape'] < 50 ? 'Cukup' : 'Kurang'));
                        $akurasiClass = $mape['nilai_mape'] < 10 ? 'text-green-600' : 
                                       ($mape['nilai_mape'] < 20 ? 'text-blue-600' : 
                                       ($mape['nilai_mape'] < 50 ? 'text-yellow-600' : 'text-red-600'));
                    ?>
                    <tr>
                        <td class="px-4 py-2"><?= htmlspecialchars($mape['bahan_nama']) ?></td>
                        <td class="px-4 py-2"><?= $mape['alpha'] ?></td>
                        <td class="px-4 py-2"><?= number_format($mape['nilai_mape'], 2) ?>%</td>
                        <td class="px-4 py-2 font-medium <?= $akurasiClass ?>"><?= $akurasi ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <p class="text-gray-500 text-center py-8">Belum ada data evaluasi MAPE</p>
        <?php endif; ?>
    </div>
</div>

<!-- Informasi Metode -->
<div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
    <h3 class="text-lg font-semibold text-gray-900 mb-4">Tentang Metode Forecasting</h3>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
            <h4 class="font-medium text-gray-900 mb-2">Single Exponential Smoothing (SES)</h4>
            <p class="text-sm text-gray-600 mb-3">
                SES adalah metode peramalan time series yang memberikan bobot lebih besar pada data terbaru. 
                Cocok untuk data yang tidak memiliki tren atau pola musiman yang jelas.
            </p>
            <p class="text-sm text-gray-600">
                <strong>Rumus:</strong> F(t+1) = α × A(t) + (1-α) × F(t)
            </p>
        </div>
        <div>
            <h4 class="font-medium text-gray-900 mb-2">Mean Absolute Percentage Error (MAPE)</h4>
            <p class="text-sm text-gray-600 mb-3">
                MAPE mengukur akurasi peramalan dalam bentuk persentase error rata-rata.
            </p>
            <ul class="text-sm text-gray-600 list-disc list-inside">
                <li>< 10%: Sangat Baik</li>
                <li>10% - 20%: Baik</li>
                <li>20% - 50%: Cukup</li>
                <li>> 50%: Kurang Akurat</li>
            </ul>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
