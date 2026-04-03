<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';

checkRole([ROLE_OWNER]);

$db = db();

$filterType = $_GET['type'] ?? 'bulanan';
$filterStart = $_GET['start'] ?? date('Y-m-01');
$filterEnd = $_GET['end'] ?? date('Y-m-d');

// Get penjualan summary (EXCLUDE MITRA - only gerobak sales)
$stmt = $db->prepare("
    SELECT 
        DATE(p.tanggal) as tanggal,
        COUNT(*) as total_transaksi,
        SUM(p.total_penjualan) as total_penjualan,
        SUM(p.total_setoran) as total_setoran
    FROM penjualan p
    WHERE p.tipe_penjual = 'gerobak' AND p.tanggal BETWEEN ? AND ?
    GROUP BY DATE(p.tanggal)
    ORDER BY tanggal DESC
");
$stmt->execute([$filterStart, $filterEnd]);
$penjualanSummary = $stmt->fetchAll();

$grandTotal = array_sum(array_column($penjualanSummary, 'total_penjualan'));
$grandTransaksi = array_sum(array_column($penjualanSummary, 'total_transaksi'));

// Set headers for Excel download
header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=Laporan_Bisnis_KopiBoy_" . date('Y-m-d') . ".xls");
header("Expires: 0");
header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
header("Cache-Control: private", false);

// Output HTML table that Excel can read
?>
<meta http-equiv="content-type" content="application/xhtml+xml; charset=UTF-8" />
<table border="1">
    <thead>
        <tr>
            <th colspan="4" style="font-size: 18px; font-weight: bold; background-color: #f89d1b; color: white; padding: 10px;">
                LAPORAN BISNIS KOPIBOY
            </th>
        </tr>
        <tr>
            <th colspan="4" style="font-size: 14px; background-color: #eee; padding: 5px;">
                Periode: <?= formatTanggal($filterStart) ?> - <?= formatTanggal($filterEnd) ?>
            </th>
        </tr>
        <tr style="background-color: #f2f2f2; font-weight: bold;">
            <th style="padding: 8px;">Tanggal</th>
            <th style="padding: 8px;">Jumlah Transaksi</th>
            <th style="padding: 8px;">Total Penjualan</th>
            <th style="padding: 8px;">Total Setoran</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($penjualanSummary as $row): ?>
        <tr>
            <td style="padding: 8px;"><?= formatTanggal($row['tanggal']) ?></td>
            <td style="padding: 8px; text-align: center;"><?= number_format($row['total_transaksi']) ?></td>
            <td style="padding: 8px; text-align: right;"><?= formatRupiah($row['total_penjualan']) ?></td>
            <td style="padding: 8px; text-align: right;"><?= formatRupiah($row['total_setoran']) ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
    <tfoot>
        <tr style="background-color: #f2f2f2; font-weight: bold;">
            <td style="padding: 8px; text-align: right;">GRAND TOTAL</td>
            <td style="padding: 8px; text-align: center;"><?= number_format($grandTransaksi) ?></td>
            <td style="padding: 8px; text-align: right;"><?= formatRupiah($grandTotal) ?></td>
            <td style="padding: 8px; text-align: right;">-</td>
        </tr>
    </tfoot>
</table>
<?php exit; ?>
