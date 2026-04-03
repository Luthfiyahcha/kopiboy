<?php
/**
 * Global Helper Functions
 * KopiBoy - Sistem Informasi Monitoring Penjualan
 */

require_once __DIR__ . '/../config/config.php';

// Get dashboard stats for Admin Pusat (EXCLUDE MITRA DATA)
function getDashboardStatsPusat() {
    $db = db();
    
    // Total penjualan bulan ini (ONLY GEROBAK, NOT MITRA)
    $stmt = $db->query("
        SELECT COALESCE(SUM(total_penjualan), 0) as total 
        FROM penjualan 
        WHERE tipe_penjual = 'gerobak'
        AND MONTH(tanggal) = MONTH(CURRENT_DATE()) 
        AND YEAR(tanggal) = YEAR(CURRENT_DATE())
    ");
    $penjualanBulanIni = $stmt->fetch()['total'];

    // Total penjualan hari ini (ONLY GEROBAK, NOT MITRA)
    $stmt = $db->query("
        SELECT COALESCE(SUM(total_penjualan), 0) as total 
        FROM penjualan 
        WHERE tipe_penjual = 'gerobak'
        AND DATE(tanggal) = CURRENT_DATE()
    ");
    $penjualanHariIni = $stmt->fetch()['total'];

    // Total gerobak aktif
    $stmt = $db->query("SELECT COUNT(*) as total FROM gerobak WHERE status = 'aktif'");
    $totalGerobak = $stmt->fetch()['total'];

    // Total produk
    $stmt = $db->query("SELECT COUNT(*) as total FROM produk WHERE status = 'aktif'");
    $totalProduk = $stmt->fetch()['total'];

    // Pertumbuhan penjualan (bandingkan bulan ini vs bulan lalu) - ONLY GEROBAK
    $stmt = $db->query("
        SELECT COALESCE(SUM(total_penjualan), 0) as total 
        FROM penjualan 
        WHERE tipe_penjual = 'gerobak'
        AND MONTH(tanggal) = MONTH(DATE_SUB(CURRENT_DATE(), INTERVAL 1 MONTH))
        AND YEAR(tanggal) = YEAR(DATE_SUB(CURRENT_DATE(), INTERVAL 1 MONTH))
    ");
    $penjualanBulanLalu = $stmt->fetch()['total'];
    
    $pertumbuhan = $penjualanBulanLalu > 0 
        ? round((($penjualanBulanIni - $penjualanBulanLalu) / $penjualanBulanLalu) * 100, 1) 
        : 0;

    return [
        'penjualan_bulan_ini' => $penjualanBulanIni,
        'penjualan_hari_ini' => $penjualanHariIni,
        'total_gerobak' => $totalGerobak,
        'total_produk' => $totalProduk,
        'pertumbuhan' => $pertumbuhan
    ];
}

// Get dashboard stats for Mitra
function getDashboardStatsMitra($mitraId) {
    $db = db();
    
    // Total penjualan bulan ini
    $stmt = $db->prepare("
        SELECT COALESCE(SUM(total_penjualan), 0) as total 
        FROM penjualan 
        WHERE mitra_id = ?
        AND MONTH(tanggal) = MONTH(CURRENT_DATE()) 
        AND YEAR(tanggal) = YEAR(CURRENT_DATE())
    ");
    $stmt->execute([$mitraId]);
    $penjualanBulanIni = $stmt->fetch()['total'];

    // Total penjualan hari ini
    $stmt = $db->prepare("
        SELECT COALESCE(SUM(total_penjualan), 0) as total 
        FROM penjualan 
        WHERE mitra_id = ? AND DATE(tanggal) = CURRENT_DATE()
    ");
    $stmt->execute([$mitraId]);
    $penjualanHariIni = $stmt->fetch()['total'];

    // Pertumbuhan penjualan
    $stmt = $db->prepare("
        SELECT COALESCE(SUM(total_penjualan), 0) as total 
        FROM penjualan 
        WHERE mitra_id = ?
        AND MONTH(tanggal) = MONTH(DATE_SUB(CURRENT_DATE(), INTERVAL 1 MONTH))
        AND YEAR(tanggal) = YEAR(DATE_SUB(CURRENT_DATE(), INTERVAL 1 MONTH))
    ");
    $stmt->execute([$mitraId]);
    $penjualanBulanLalu = $stmt->fetch()['total'];
    
    $pertumbuhan = $penjualanBulanLalu > 0 
        ? round((($penjualanBulanIni - $penjualanBulanLalu) / $penjualanBulanLalu) * 100, 1) 
        : 0;

    return [
        'penjualan_bulan_ini' => $penjualanBulanIni,
        'penjualan_hari_ini' => $penjualanHariIni,
        'pertumbuhan' => $pertumbuhan
    ];
}

// Get penjualan 6 bulan terakhir untuk grafik (role-based)
function getPenjualan6Bulan() {
    $db = db();
    
    // Template 6 bulan terakhir dengan label bahasa Indonesia
    $months = [];
    $indonesian_months = [
        'Jan' => 'Jan', 'Feb' => 'Feb', 'Mar' => 'Mar', 'Apr' => 'Apr', 'May' => 'Mei', 'Jun' => 'Jun',
        'Jul' => 'Jul', 'Aug' => 'Agt', 'Sep' => 'Sep', 'Oct' => 'Okt', 'Nov' => 'Nov', 'Dec' => 'Des'
    ];
    
    for ($i = 5; $i >= 0; $i--) {
        // Gunakan tanggal 1 agar aman dari perbedaan jumlah hari per bulan
        $timestamp = strtotime(date('Y-m-01') . " -$i months");
        $bulanKey = date('Y-m', $timestamp);
        $enMonth = date('M', $timestamp);
        $label = ($indonesian_months[$enMonth] ?? $enMonth) . ' ' . date('Y', $timestamp);
        
        $months[$bulanKey] = [
            'bulan' => $bulanKey,
            'label' => $label,
            'total' => 0
        ];
    }
    
    $filter = getPenjualanWhereClause("tanggal >= DATE_SUB(CURRENT_DATE(), INTERVAL 6 MONTH)");
    
    $sql = "
        SELECT 
            DATE_FORMAT(tanggal, '%Y-%m') as bulan,
            COALESCE(SUM(total_penjualan), 0) as total
        FROM penjualan
        {$filter['clause']}
        GROUP BY DATE_FORMAT(tanggal, '%Y-%m')
        ORDER BY bulan ASC
    ";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($filter['params']);
    $results = $stmt->fetchAll();
    
    // Masukkan hasil query ke template 6 bulan
    foreach ($results as $row) {
        $bulan = $row['bulan'];
        if (isset($months[$bulan])) {
            $months[$bulan]['total'] = $row['total'];
        }
    }
    
    return array_values($months);
}

// Get produk terlaris
function getProdukTerlaris($limit = 5) {
    $db = db();
    $stmt = $db->prepare("
        SELECT 
            p.nama,
            p.kode,
            COALESCE(SUM(dp.jumlah_terjual), 0) as total_terjual
        FROM produk p
        LEFT JOIN detail_penjualan dp ON p.id = dp.produk_id
        LEFT JOIN penjualan pj ON dp.penjualan_id = pj.id
        WHERE p.status = 'aktif'
        GROUP BY p.id
        ORDER BY total_terjual DESC
        LIMIT ?
    ");
    $stmt->execute([$limit]);
    return $stmt->fetchAll();
}

// Get status stok bahan baku
function getStatusStokBahanBaku() {
    $db = db();
    $stmt = $db->query("
        SELECT 
            bb.id,
            bb.kode,
            bb.nama,
            bb.stok_minimum,
            s.nama as satuan,
            COALESCE(sp.jumlah, 0) as stok_saat_ini,
            CASE 
                WHEN COALESCE(sp.jumlah, 0) <= 0 THEN 'habis'
                WHEN COALESCE(sp.jumlah, 0) < bb.stok_minimum THEN 'rendah'
                WHEN COALESCE(sp.jumlah, 0) < bb.stok_minimum * 1.5 THEN 'perlu_restok'
                ELSE 'aman'
            END as status_stok
        FROM bahan_baku bb
        LEFT JOIN stok_pusat sp ON bb.id = sp.bahan_baku_id
        LEFT JOIN satuan s ON bb.satuan_id = s.id
        WHERE bb.status = 'aktif'
        ORDER BY 
            CASE 
                WHEN COALESCE(sp.jumlah, 0) <= 0 THEN 1
                WHEN COALESCE(sp.jumlah, 0) < bb.stok_minimum THEN 2
                ELSE 3
            END,
            bb.nama ASC
    ");
    return $stmt->fetchAll();
}

// Get pesanan stok pending
function getPesananPending() {
    $db = db();
    $stmt = $db->query("
        SELECT 
            ps.*,
            c.nama as cabang_nama,
            m.nama as mitra_nama,
            u.nama as user_nama
        FROM pesanan_stok ps
        LEFT JOIN cabang c ON ps.cabang_id = c.id
        LEFT JOIN mitra m ON ps.mitra_id = m.id
        LEFT JOIN users u ON ps.user_id = u.id
        WHERE ps.status = 'menunggu'
        ORDER BY ps.tanggal_pesan DESC
    ");
    return $stmt->fetchAll();
}

// Get dashboard stats untuk cabang
function getDashboardStatsCabang($cabangId) {
    $db = db();
    
    // Total penjualan hari ini
    $stmt = $db->prepare("
        SELECT COALESCE(SUM(p.total_penjualan), 0) as total 
        FROM penjualan p
        JOIN gerobak g ON p.gerobak_id = g.id
        WHERE g.cabang_id = ? AND DATE(p.tanggal) = CURRENT_DATE()
    ");
    $stmt->execute([$cabangId]);
    $penjualanHariIni = $stmt->fetch()['total'];

    // Total penjualan bulan ini
    $stmt = $db->prepare("
        SELECT COALESCE(SUM(p.total_penjualan), 0) as total 
        FROM penjualan p
        JOIN gerobak g ON p.gerobak_id = g.id
        WHERE g.cabang_id = ? 
        AND MONTH(p.tanggal) = MONTH(CURRENT_DATE()) 
        AND YEAR(p.tanggal) = YEAR(CURRENT_DATE())
    ");
    $stmt->execute([$cabangId]);
    $penjualanBulanIni = $stmt->fetch()['total'];

    // Pertumbuhan penjualan bulan ini vs bulan lalu
    $stmt = $db->prepare("
        SELECT COALESCE(SUM(p.total_penjualan), 0) as total 
        FROM penjualan p
        JOIN gerobak g ON p.gerobak_id = g.id
        WHERE g.cabang_id = ? 
        AND MONTH(p.tanggal) = MONTH(DATE_SUB(CURRENT_DATE(), INTERVAL 1 MONTH))
        AND YEAR(p.tanggal) = YEAR(DATE_SUB(CURRENT_DATE(), INTERVAL 1 MONTH))
    ");
    $stmt->execute([$cabangId]);
    $penjualanBulanLalu = $stmt->fetch()['total'];
    
    $pertumbuhan = $penjualanBulanLalu > 0 
        ? round((($penjualanBulanIni - $penjualanBulanLalu) / $penjualanBulanLalu) * 100, 1) 
        : 0;

    // Total gerobak cabang
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM gerobak WHERE cabang_id = ? AND status = 'aktif'");
    $stmt->execute([$cabangId]);
    $totalGerobak = $stmt->fetch()['total'];

    // Stok rendah di cabang
    $stmt = $db->prepare("
        SELECT COUNT(*) as total
        FROM stok_cabang sc
        JOIN bahan_baku bb ON sc.bahan_baku_id = bb.id
        WHERE sc.cabang_id = ? AND sc.jumlah < bb.stok_minimum
    ");
    $stmt->execute([$cabangId]);
    $stokRendah = $stmt->fetch()['total'];

    return [
        'penjualan_hari_ini' => $penjualanHariIni,
        'penjualan_bulan_ini' => $penjualanBulanIni,
        'total_gerobak' => $totalGerobak,
        'stok_rendah' => $stokRendah,
        'pertumbuhan' => $pertumbuhan
    ];
}

// Get penjualan per cabang
function getPenjualanPerCabang() {
    $db = db();
    $stmt = $db->query("
        SELECT 
            c.nama as cabang,
            COALESCE(SUM(p.total_penjualan), 0) as total
        FROM cabang c
        LEFT JOIN gerobak g ON c.id = g.cabang_id
        LEFT JOIN penjualan p ON g.id = p.gerobak_id 
            AND MONTH(p.tanggal) = MONTH(CURRENT_DATE())
            AND YEAR(p.tanggal) = YEAR(CURRENT_DATE())
        WHERE c.status = 'aktif'
        GROUP BY c.id
        ORDER BY total DESC
    ");
    return $stmt->fetchAll();
}

// Generate unique transaction code
function generateTransactionCode() {
    $db = db();
    $prefix = 'TRX';
    $date = date('Ym');
    
    $stmt = $db->prepare("
        SELECT kode_transaksi FROM penjualan 
        WHERE kode_transaksi LIKE ? 
        ORDER BY id DESC LIMIT 1
    ");
    $stmt->execute([$prefix . '-' . $date . '-%']);
    $last = $stmt->fetch();
    
    if ($last) {
        $lastNumber = (int) substr($last['kode_transaksi'], -4);
    } else {
        $lastNumber = 0;
    }
    
    return generateKode($prefix, $lastNumber);
}

// Generate pesanan code
function generatePesananCode() {
    $db = db();
    $prefix = 'PSN';
    $date = date('Ym');
    
    $stmt = $db->prepare("
        SELECT kode_pesanan FROM pesanan_stok 
        WHERE kode_pesanan LIKE ? 
        ORDER BY id DESC LIMIT 1
    ");
    $stmt->execute([$prefix . '-' . $date . '-%']);
    $last = $stmt->fetch();
    
    if ($last) {
        $lastNumber = (int) substr($last['kode_pesanan'], -4);
    } else {
        $lastNumber = 0;
    }
    
    return generateKode($prefix, $lastNumber);
}
