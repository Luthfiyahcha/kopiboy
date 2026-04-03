<?php
require_once '../config/config.php';
require_once '../includes/auth.php';

checkRole(['admin_cabang']);

$cabang_id = $_SESSION['cabang_id'];
$bulan = $_GET['bulan'] ?? date('Y-m');

// Get data penjualan
$penjualan = $pdo->prepare("
    SELECT p.*, pr.nama_produk, u.nama as penjual 
    FROM penjualan p 
    JOIN produk pr ON p.produk_id = pr.id 
    JOIN users u ON p.user_id = u.id
    WHERE p.cabang_id = ? AND DATE_FORMAT(p.tanggal_penjualan, '%Y-%m') = ?
    ORDER BY p.tanggal_penjualan
");
$penjualan->execute([$cabang_id, $bulan]);
$data = $penjualan->fetchAll();

// Generate CSV
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="laporan-penjualan-' . $bulan . '.csv"');

$output = fopen('php://output', 'w');
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM for Excel

// Header
fputcsv($output, ['No', 'Tanggal', 'Produk', 'Jumlah', 'Harga Satuan', 'Total', 'Penjual']);

// Data
$no = 1;
foreach ($data as $row) {
    fputcsv($output, [
        $no++,
        date('d/m/Y H:i', strtotime($row['tanggal_penjualan'])),
        $row['nama_produk'],
        $row['jumlah'],
        $row['harga_satuan'],
        $row['total_harga'],
        $row['penjual']
    ]);
}

fclose($output);
exit;
