<?php
require_once '../config/config.php';
require_once '../includes/auth.php';

checkRole(['owner']);

$bulan = $_GET['bulan'] ?? date('Y-m');
$cabang_id = $_GET['cabang_id'] ?? '';

// Build query
$where = "WHERE DATE_FORMAT(p.tanggal_penjualan, '%Y-%m') = ?";
$params = [$bulan];

if ($cabang_id) {
    $where .= " AND p.cabang_id = ?";
    $params[] = $cabang_id;
}

$penjualan = $pdo->prepare("
    SELECT p.*, pr.nama_produk, c.nama_cabang, u.nama as penjual 
    FROM penjualan p 
    JOIN produk pr ON p.produk_id = pr.id 
    JOIN cabang c ON p.cabang_id = c.id
    JOIN users u ON p.user_id = u.id
    $where
    ORDER BY p.tanggal_penjualan
");
$penjualan->execute($params);
$data = $penjualan->fetchAll();

// Generate CSV
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="laporan-owner-' . $bulan . '.csv"');

$output = fopen('php://output', 'w');
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

fputcsv($output, ['No', 'Tanggal', 'Cabang', 'Produk', 'Jumlah', 'Harga Satuan', 'Total', 'Penjual']);

$no = 1;
foreach ($data as $row) {
    fputcsv($output, [
        $no++,
        date('d/m/Y H:i', strtotime($row['tanggal_penjualan'])),
        $row['nama_cabang'],
        $row['nama_produk'],
        $row['jumlah'],
        $row['harga_satuan'],
        $row['total_harga'],
        $row['penjual']
    ]);
}

fclose($output);
exit;
