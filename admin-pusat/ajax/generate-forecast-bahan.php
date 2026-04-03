<?php
require_once '../../config/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/forecasting.php';

checkRole([ROLE_ADMIN_PUSAT]);

$db = db();
$auth = new Auth();

try {
    // Determine target prediction month (next month from today)
    $targetDate = date('Y-m-01', strtotime('+1 month'));
    
    // Get all active materials
    $stmt = $db->query("SELECT id, nama FROM bahan_baku WHERE status = 'aktif'");
    $bahanList = $stmt->fetchAll();
    
    $successCount = 0;
    
    foreach ($bahanList as $bahan) {
        $bahanId = $bahan['id'];
        
        // Get historical monthly usage from stok_harian_bahan_baku (stok_terpakai)
        // Group by Year-Month. We get the past 24 months.
        $stmtHistory = $db->prepare("
            SELECT DATE_FORMAT(tanggal, '%Y-%m-01') as periode_bulan,
                   SUM(stok_terpakai) as total_terpakai
            FROM stok_harian_bahan_baku
            WHERE bahan_baku_id = ?
              AND tanggal < DATE_FORMAT(CURDATE(), '%Y-%m-01')
            GROUP BY periode_bulan
            ORDER BY periode_bulan ASC
            LIMIT 24
        ");
        $stmtHistory->execute([$bahanId]);
        $history = $stmtHistory->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($history) == 0) {
            continue; // No data at all
        }
        
        if (count($history) == 1) {
            // Not enough data for SES, perform naive forecast (use the single month's usage)
            $forecastValue = $history[0]['total_terpakai'];
            $bestAlpha = 1.0;
            $mape = 0;
        } else {
            // Prepare array of values for SES
            $dataValues = array_column($history, 'total_terpakai');
            
            // Run SES
            $ses = new SingleExponentialSmoothing();
            $ses->setData($dataValues);
            $bestAlpha = $ses->findOptimalAlpha();
            
            $predictions = $ses->predictNext(1);
            $forecastValue = $predictions[0];
            
            $results = $ses->getResults();
            $mape = $results['mape'];
        }
        
        // Save to forecast_ses
        // Clear previous prediction for this target month
        $db->prepare("DELETE FROM forecast_ses WHERE bahan_baku_id = ? AND periode = ?")->execute([$bahanId, $targetDate]);
        
        $db->prepare("
            INSERT INTO forecast_ses (bahan_baku_id, periode, nilai_forecast, alpha)
            VALUES (?, ?, ?, ?)
        ")->execute([$bahanId, $targetDate, $forecastValue, $bestAlpha]);
        
        // Prepare periode strings for mape_result
        $periodeAwal = $history[0]['periode_bulan'];
        $periodeAkhir = end($history)['periode_bulan'];
        
        // Save MAPE result
        $db->prepare("DELETE FROM mape_result WHERE bahan_baku_id = ?")->execute([$bahanId]);
        $db->prepare("
            INSERT INTO mape_result (bahan_baku_id, periode_awal, periode_akhir, alpha, nilai_mape, keterangan)
            VALUES (?, ?, ?, ?, ?, 'Auto-Forecast')
        ")->execute([$bahanId, $periodeAwal, $periodeAkhir, $bestAlpha, $mape]);
        
        // Auto Update Stok Minimum! 
        // Forecast is for 1 month (30 days). User requested 7 days buffer.
        $forecastDaily = $forecastValue / 30;
        $minStok = max(0, ceil($forecastDaily * 7));
        
        $db->prepare("UPDATE bahan_baku SET stok_minimum = ? WHERE id = ?")->execute([$minStok, $bahanId]);
        
        $successCount++;
    }
    
    $auth->logActivity($_SESSION['user_id'], 'update', 'bahan_baku', "Generate Forecast Bahan Baku & Update Min Stok: $successCount bahan berhasil");
    
    echo json_encode([
        'status' => 'success',
        'message' => "Berhasil memproses forecast untuk $successCount bahan baku.",
        'count' => $successCount
    ]);
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Terjadi kesalahan: ' . $e->getMessage()
    ]);
}
