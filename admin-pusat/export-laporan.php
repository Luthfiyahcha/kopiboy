<?php
require_once __DIR__ . '/../config/config.php';
checkRole([ROLE_ADMIN_PUSAT]);

$db = db();
$type = $_GET['type'] ?? 'csv';
$filterStart = $_GET['start'] ?? date('Y-m-01');
$filterEnd = $_GET['end'] ?? date('Y-m-d');

$stmt = $db->prepare("
    SELECT p.tanggal, p.kode_transaksi, g.nama as gerobak_nama, c.nama as cabang_nama, 
           p.total_penjualan, p.total_setoran
    FROM penjualan p
    LEFT JOIN gerobak g ON p.gerobak_id = g.id
    LEFT JOIN cabang c ON g.cabang_id = c.id
    WHERE p.tipe_penjual = 'gerobak'
    AND p.tanggal BETWEEN ? AND ?
    ORDER BY p.tanggal DESC
");
$stmt->execute([$filterStart, $filterEnd]);
$data = $stmt->fetchAll();

if ($type === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="laporan_penjualan_' . date('Ymd') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Tanggal', 'Kode Transaksi', 'Gerobak/Mitra', 'Cabang', 'Total Penjualan', 'Total Setoran']);
    
    foreach ($data as $row) {
        fputcsv($output, [
            $row['tanggal'],
            $row['kode_transaksi'],
            $row['gerobak_nama'] ?? '-',
            $row['cabang_nama'] ?? '-',
            $row['total_penjualan'],
            $row['total_setoran']
        ]);
    }
    
    fclose($output);
} else {
    // Simple PDF generation (HTML to PDF concept)
    header('Content-Type: text/html; charset=utf-8');
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Laporan Penjualan KopiBoy</title>
        <style>
            body { font-family: Arial, sans-serif; font-size: 12px; }
            h1 { color: #D97706; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            th { background-color: #f3f4f6; }
            .total { font-weight: bold; background-color: #fef3c7; }
        </style>
    </head>
    <body>
        <h1>Laporan Penjualan KopiBoy</h1>
        <p>Periode: <?= $filterStart ?> s/d <?= $filterEnd ?></p>
        <p>Dicetak: <?= date('d M Y H:i') ?></p>
        
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Kode</th>
                    <th>Gerobak/Mitra</th>
                    <th>Cabang</th>
                    <th>Penjualan</th>
                    <th>Setoran</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $totalPenjualan = 0;
                $totalSetoran = 0;
                foreach ($data as $row): 
                    $totalPenjualan += $row['total_penjualan'];
                    $totalSetoran += $row['total_setoran'];
                ?>
                <tr>
                    <td><?= $row['tanggal'] ?></td>
                    <td><?= $row['kode_transaksi'] ?></td>
                    <td><?= $row['gerobak_nama'] ?? '-' ?></td>
                    <td><?= $row['cabang_nama'] ?? '-' ?></td>
                    <td><?= formatRupiah($row['total_penjualan']) ?></td>
                    <td><?= formatRupiah($row['total_setoran']) ?></td>
                </tr>
                <?php endforeach; ?>
                <tr class="total">
                    <td colspan="4">TOTAL</td>
                    <td><?= formatRupiah($totalPenjualan) ?></td>
                    <td><?= formatRupiah($totalSetoran) ?></td>
                </tr>
            </tbody>
        </table>
        
        <script>window.print();</script>
    </body>
    </html>
    <?php
}
