<?php
/**
 * Single Exponential Smoothing (SES) Forecasting
 * Metode peramalan untuk memprediksi penjualan
 */

class SingleExponentialSmoothing {
    private $alpha; // Smoothing factor (0 < alpha < 1)
    private $data;
    private $forecasts;
    
    public function __construct($alpha = 0.3) {
        $this->alpha = $alpha;
        $this->data = [];
        $this->forecasts = [];
    }
    
    /**
     * Set data historis
     */
    public function setData($data) {
        $this->data = array_values($data);
    }
    
    /**
     * Set alpha value
     */
    public function setAlpha($alpha) {
        $this->alpha = max(0.01, min(0.99, $alpha));
    }
    
    /**
     * Hitung forecast menggunakan SES
     */
    public function calculate() {
        if (count($this->data) < 2) {
            return [];
        }
        
        $this->forecasts = [];
        
        // F1 = Y1 (forecast pertama = data pertama)
        $this->forecasts[0] = $this->data[0];
        
        // Ft+1 = α * Yt + (1-α) * Ft
        for ($i = 1; $i < count($this->data); $i++) {
            $this->forecasts[$i] = $this->alpha * $this->data[$i - 1] + (1 - $this->alpha) * $this->forecasts[$i - 1];
        }
        
        return $this->forecasts;
    }
    
    /**
     * Prediksi periode berikutnya
     */
    public function predictNext($periods = 1) {
        if (count($this->data) < 2) {
            return [];
        }
        
        $this->calculate();
        
        $predictions = [];
        $lastForecast = end($this->forecasts);
        $lastActual = end($this->data);
        
        // Prediksi pertama
        $nextForecast = $this->alpha * $lastActual + (1 - $this->alpha) * $lastForecast;
        $predictions[] = round($nextForecast, 2);
        
        // Prediksi berikutnya (menggunakan forecast sebelumnya)
        for ($i = 1; $i < $periods; $i++) {
            $nextForecast = $this->alpha * $predictions[$i - 1] + (1 - $this->alpha) * $nextForecast;
            $predictions[] = round($nextForecast, 2);
        }
        
        return $predictions;
    }
    
    /**
     * Hitung Mean Absolute Error (MAE)
     */
    public function calculateMAE() {
        $this->calculate();
        
        if (count($this->forecasts) < 2) {
            return 0;
        }
        
        $totalError = 0;
        $count = 0;
        
        for ($i = 1; $i < count($this->data); $i++) {
            $totalError += abs($this->data[$i] - $this->forecasts[$i]);
            $count++;
        }
        
        return $count > 0 ? round($totalError / $count, 2) : 0;
    }
    
    /**
     * Hitung Mean Squared Error (MSE)
     */
    public function calculateMSE() {
        $this->calculate();
        
        if (count($this->forecasts) < 2) {
            return 0;
        }
        
        $totalError = 0;
        $count = 0;
        
        for ($i = 1; $i < count($this->data); $i++) {
            $totalError += pow($this->data[$i] - $this->forecasts[$i], 2);
            $count++;
        }
        
        return $count > 0 ? round($totalError / $count, 2) : 0;
    }
    
    /**
     * Hitung Mean Absolute Percentage Error (MAPE)
     */
    public function calculateMAPE() {
        $this->calculate();
        
        if (count($this->forecasts) < 2) {
            return 0;
        }
        
        $totalError = 0;
        $count = 0;
        
        for ($i = 1; $i < count($this->data); $i++) {
            if ($this->data[$i] != 0) {
                $totalError += abs(($this->data[$i] - $this->forecasts[$i]) / $this->data[$i]);
                $count++;
            }
        }
        
        return $count > 0 ? round(($totalError / $count) * 100, 2) : 0;
    }
    
    /**
     * Cari alpha optimal menggunakan grid search
     */
    public function findOptimalAlpha($step = 0.1) {
        $bestAlpha = 0.1;
        $bestMAE = PHP_INT_MAX;
        
        for ($alpha = 0.1; $alpha <= 0.9; $alpha += $step) {
            $this->setAlpha($alpha);
            $mae = $this->calculateMAE();
            
            if ($mae < $bestMAE) {
                $bestMAE = $mae;
                $bestAlpha = $alpha;
            }
        }
        
        $this->setAlpha($bestAlpha);
        return $bestAlpha;
    }
    
    /**
     * Get hasil lengkap
     */
    public function getResults() {
        $this->calculate();
        
        return [
            'data' => $this->data,
            'forecasts' => $this->forecasts,
            'alpha' => $this->alpha,
            'mae' => $this->calculateMAE(),
            'mse' => $this->calculateMSE(),
            'mape' => $this->calculateMAPE()
        ];
    }
}

/**
 * Helper function untuk mendapatkan data penjualan bulanan
 * Fixed query to use correct column name jumlah_terjual from detail_penjualan table
 */
function getMonthlyProductSales($pdo, $produk_id, $months = 12, $cabang_id = null) {
    $data = [];
    if ($cabang_id) {
        $sql = "SELECT DATE_FORMAT(p.tanggal, '%Y-%m') as dateKey, SUM(dp.jumlah_terjual) as total 
                FROM penjualan p
                INNER JOIN detail_penjualan dp ON p.id = dp.penjualan_id
                INNER JOIN gerobak g ON p.gerobak_id = g.id
                WHERE dp.produk_id = :produk 
                AND g.cabang_id = :cabang
                GROUP BY dateKey 
                HAVING total > 0
                ORDER BY dateKey DESC LIMIT :limit";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':produk', $produk_id, PDO::PARAM_INT);
        $stmt->bindValue(':cabang', $cabang_id, PDO::PARAM_INT);
        $stmt->bindValue(':limit', intval($months), PDO::PARAM_INT);
    } else {
        $sql = "SELECT DATE_FORMAT(p.tanggal, '%Y-%m') as dateKey, SUM(dp.jumlah_terjual) as total 
                FROM penjualan p
                INNER JOIN detail_penjualan dp ON p.id = dp.penjualan_id
                WHERE dp.produk_id = :produk 
                GROUP BY dateKey 
                HAVING total > 0
                ORDER BY dateKey DESC LIMIT :limit";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':produk', $produk_id, PDO::PARAM_INT);
        $stmt->bindValue(':limit', intval($months), PDO::PARAM_INT);
    }
    
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $rows = array_reverse($rows);
    foreach ($rows as $row) { $data[$row['dateKey']] = intval($row['total']); }
    return $data;
}

function getDailyProductSales($pdo, $produk_id, $days = 30, $cabang_id = null) {
    $data = [];
    if ($cabang_id) {
        $sql = "SELECT DATE(p.tanggal) as dateKey, SUM(dp.jumlah_terjual) as total 
                FROM penjualan p
                INNER JOIN detail_penjualan dp ON p.id = dp.penjualan_id
                INNER JOIN gerobak g ON p.gerobak_id = g.id
                WHERE dp.produk_id = :produk 
                AND g.cabang_id = :cabang
                GROUP BY dateKey 
                HAVING total > 0
                ORDER BY dateKey DESC LIMIT :limit";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':produk', $produk_id, PDO::PARAM_INT);
        $stmt->bindValue(':cabang', $cabang_id, PDO::PARAM_INT);
        $stmt->bindValue(':limit', intval($days), PDO::PARAM_INT);
    } else {
        $sql = "SELECT DATE(p.tanggal) as dateKey, SUM(dp.jumlah_terjual) as total 
                FROM penjualan p
                INNER JOIN detail_penjualan dp ON p.id = dp.penjualan_id
                WHERE dp.produk_id = :produk 
                GROUP BY dateKey 
                HAVING total > 0
                ORDER BY dateKey DESC LIMIT :limit";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':produk', $produk_id, PDO::PARAM_INT);
        $stmt->bindValue(':limit', intval($days), PDO::PARAM_INT);
    }
    
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $rows = array_reverse($rows);
    foreach ($rows as $row) { $data[$row['dateKey']] = intval($row['total']); }
    return $data;
}

function getMonthlyTotalSales($pdo, $months = 12, $cabang_id = null) {
    $data = [];
    if ($cabang_id) {
        $sql = "SELECT DATE_FORMAT(p.tanggal, '%Y-%m') as dateKey, SUM(p.total_penjualan) as total 
                FROM penjualan p
                INNER JOIN gerobak g ON p.gerobak_id = g.id
                WHERE g.cabang_id = :cabang
                GROUP BY dateKey
                HAVING total > 0
                ORDER BY dateKey DESC LIMIT :limit";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':cabang', $cabang_id, PDO::PARAM_INT);
        $stmt->bindValue(':limit', intval($months), PDO::PARAM_INT);
    } else {
        $sql = "SELECT DATE_FORMAT(tanggal, '%Y-%m') as dateKey, SUM(total_penjualan) as total 
                FROM penjualan
                GROUP BY dateKey
                HAVING total > 0
                ORDER BY dateKey DESC LIMIT :limit";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':limit', intval($months), PDO::PARAM_INT);
    }
    
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $rows = array_reverse($rows);
    foreach ($rows as $row) { $data[$row['dateKey']] = floatval($row['total']); }
    return $data;
}

function getMonthlyBahanBakuUsage($pdo, $bahan_baku_id, $months = 12, $cabang_id = null) {
    $data = [];
    if ($cabang_id) {
        $sql = "SELECT DATE_FORMAT(tanggal, '%Y-%m') as dateKey, SUM(stok_terpakai) as total 
                FROM stok_harian_cabang 
                WHERE bahan_baku_id = :bahan 
                AND cabang_id = :cabang
                GROUP BY dateKey 
                HAVING total > 0
                ORDER BY dateKey DESC LIMIT :limit";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':bahan', $bahan_baku_id, PDO::PARAM_INT);
        $stmt->bindValue(':cabang', $cabang_id, PDO::PARAM_INT);
        $stmt->bindValue(':limit', intval($months), PDO::PARAM_INT);
    } else {
        $sql = "SELECT DATE_FORMAT(tanggal, '%Y-%m') as dateKey, SUM(stok_terpakai) as total 
                FROM stok_harian_bahan_baku
                WHERE bahan_baku_id = :bahan 
                GROUP BY dateKey 
                HAVING total > 0
                ORDER BY dateKey DESC LIMIT :limit";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':bahan', $bahan_baku_id, PDO::PARAM_INT);
        $stmt->bindValue(':limit', intval($months), PDO::PARAM_INT);
    }
    
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $rows = array_reverse($rows);
    foreach ($rows as $row) { $data[$row['dateKey']] = intval($row['total']); }
    return $data;
}

function getDailyBahanBakuUsage($pdo, $bahan_baku_id, $days = 30, $cabang_id = null) {
    $data = [];
    if ($cabang_id) {
        $sql = "SELECT tanggal as dateKey, SUM(stok_terpakai) as total 
                FROM stok_harian_cabang 
                WHERE bahan_baku_id = :bahan 
                AND cabang_id = :cabang
                GROUP BY dateKey 
                HAVING total > 0
                ORDER BY dateKey DESC LIMIT :limit";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':bahan', $bahan_baku_id, PDO::PARAM_INT);
        $stmt->bindValue(':cabang', $cabang_id, PDO::PARAM_INT);
        $stmt->bindValue(':limit', intval($days), PDO::PARAM_INT);
    } else {
        $sql = "SELECT tanggal as dateKey, SUM(stok_terpakai) as total 
                FROM stok_harian_bahan_baku
                WHERE bahan_baku_id = :bahan 
                GROUP BY dateKey 
                HAVING total > 0
                ORDER BY dateKey DESC LIMIT :limit";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':bahan', $bahan_baku_id, PDO::PARAM_INT);
        $stmt->bindValue(':limit', intval($days), PDO::PARAM_INT);
    }
    
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $rows = array_reverse($rows);
    foreach ($rows as $row) { $data[$row['dateKey']] = intval($row['total']); }
    return $data;
}
