<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';

checkRole([ROLE_ADMIN_PUSAT]);

$db = db();

$filterStart = $_GET['start'] ?? date('Y-m-01');
$filterEnd = $_GET['end'] ?? date('Y-m-d');
$filterCabang = $_GET['cabang_id'] ?? '';

// Build query
$where = "WHERE p.tanggal BETWEEN ? AND ?";
$params = [$filterStart, $filterEnd];

if ($filterCabang) {
    $where .= " AND g.cabang_id = ?";
    $params[] = $filterCabang;
}

$stmt = $db->prepare("
    SELECT 
        p.tanggal,
        pr.nama as nama_produk,
        CASE 
            WHEN pr.kode IN ('Koboy001', 'Koboy002', 'Koboy003', 'Koboy006', 'Koboy013', 'Koboy014') THEN 'Coffee'
            ELSE 'Non Coffee'
        END AS kategori,
        SUM(dp.jumlah_terjual) as terjual,
        dp.harga_satuan,
        SUM(dp.subtotal) as subtotal,
        c.nama as nama_cabang
    FROM detail_penjualan dp
    JOIN penjualan p ON dp.penjualan_id = p.id
    JOIN produk pr ON dp.produk_id = pr.id
    JOIN gerobak g ON p.gerobak_id = g.id
    JOIN cabang c ON g.cabang_id = c.id
    $where
    GROUP BY p.tanggal, pr.id, g.cabang_id
    ORDER BY p.tanggal DESC, kategori ASC, nama_produk ASC
");
$stmt->execute($params);
$dataPenjualan = $stmt->fetchAll();

// Get Cabang name for filename
$cabangName = 'Semua_Cabang';
if ($filterCabang) {
    $stmtCbg = $db->prepare("SELECT nama FROM cabang WHERE id = ?");
    $stmtCbg->execute([$filterCabang]);
    $c = $stmtCbg->fetch();
    if ($c) {
        $cabangName = str_replace(' ', '_', $c['nama']);
    }
}

$filename = "Laporan_Penjualan_{$cabangName}_{$filterStart}_sd_{$filterEnd}.csv";

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// Open file pointer connected to output stream
$output = fopen('php://output', 'w');

// Output column headings
fputcsv($output, ['Tanggal', 'Nama Produk', 'Kategori', 'Terjual', 'Harga Satuan', 'Subtotal', 'Cabang']);

$totalAll = 0;
// Fetch the data and write to CSV
foreach ($dataPenjualan as $row) {
    fputcsv($output, [
        $row['tanggal'],
        $row['nama_produk'],
        $row['kategori'],
        $row['terjual'],
        $row['harga_satuan'],
        $row['subtotal'],
        $row['nama_cabang']
    ]);
    $totalAll += $row['subtotal'];
}

// Write Grand Total row at the end
fputcsv($output, ['', '', '', '', 'GRAND TOTAL', $totalAll, '']);

fclose($output);
exit;
?>
