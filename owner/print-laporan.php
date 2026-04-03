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
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Laporan Bisnis - KopiBoy</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; color: #333; line-height: 1.6; }
        .container { width: 95%; margin: 0 auto; padding: 20px; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #f89d1b; padding-bottom: 20px; }
        .header h1 { margin: 0; color: #f89d1b; text-transform: uppercase; }
        .header p { margin: 5px 0; color: #666; }
        .meta { margin-bottom: 20px; display: flex; justify-content: space-between; }
        .summary-card { padding: 15px; border: 1px solid #eee; border-radius: 8px; background: #f9f9f9; }
        .summary-card span { display: block; font-size: 14px; color: #666; }
        .summary-card strong { font-size: 20px; color: #333; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f89d1b; color: white; text-transform: uppercase; font-size: 12px; }
        tfoot tr { font-weight: bold; background: #f9f9f9; }
        @media print {
            .no-print { display: none; }
            body { padding: 0; }
            .container { width: 100%; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="no-print" style="margin-bottom: 20px;">
            <button onclick="window.print()" style="padding: 10px 20px; background: #f89d1b; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold;">
                Klik untuk Cetak / Simpan PDF
            </button>
            <button onclick="window.close()" style="padding: 10px 20px; background: #666; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; margin-left: 10px;">
                Tutup Halaman
            </button>
        </div>

        <div class="header">
            <h1>Laporan Bisnis KopiBoy</h1>
            <p>Sistem Informasi Monitoring Penjualan</p>
        </div>

        <div class="meta">
            <div>
                <strong>Periode:</strong> <?= formatTanggal($filterStart) ?> - <?= formatTanggal($filterEnd) ?>
            </div>
            <div>
                <strong>Dicetak pada:</strong> <?= date('d M Y H:i') ?>
            </div>
        </div>

        <div style="display: flex; gap: 20px; margin-bottom: 30px;">
            <div class="summary-card" style="flex: 1;">
                <span>Total Transaksi</span>
                <strong><?= number_format($grandTransaksi) ?></strong>
            </div>
            <div class="summary-card" style="flex: 1;">
                <span>Total Penjualan</span>
                <strong style="color: #059669;"><?= formatRupiah($grandTotal) ?></strong>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Jumlah Transaksi</th>
                    <th>Total Penjualan</th>
                    <th>Total Setoran</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($penjualanSummary as $row): ?>
                <tr>
                    <td><?= formatTanggal($row['tanggal']) ?></td>
                    <td><?= number_format($row['total_transaksi']) ?></td>
                    <td><?= formatRupiah($row['total_penjualan']) ?></td>
                    <td><?= formatRupiah($row['total_setoran']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td>GRAND TOTAL</td>
                    <td><?= number_format($grandTransaksi) ?></td>
                    <td><?= formatRupiah($grandTotal) ?></td>
                    <td>-</td>
                </tr>
            </tfoot>
        </table>

        <div style="text-align: right; margin-top: 50px; font-size: 14px;">
            <p>Dicetak secara sistem oleh <?= $_SESSION['nama'] ?></p>
        </div>
    </div>

    <script>
        // Auto trigger print dialog
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 500);
        };
    </script>
</body>
</html>
