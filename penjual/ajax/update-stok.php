<?php
require_once '../../config/config.php';
require_once '../../includes/auth.php';

header('Content-Type: application/json');

checkRole(['penjual']);

$user_id = $_SESSION['user_id'];
$db = db();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$produk_id = $_POST['produk_id'] ?? null;
$jumlah_tambah = $_POST['jumlah_tambah'] ?? null;

// Validasi input
if (!$produk_id || $jumlah_tambah === null) {
    echo json_encode(['success' => false, 'message' => 'Data tidak lengkap']);
    exit;
}

if (!is_numeric($jumlah_tambah) || $jumlah_tambah < 0) {
    echo json_encode(['success' => false, 'message' => 'Jumlah harus berupa angka positif']);
    exit;
}

try {
    $db->beginTransaction();
    
    // Get gerobak_id from penjualan records for this user
    $gerobak_query = $db->prepare("
        SELECT DISTINCT gerobak_id 
        FROM penjualan 
        WHERE user_id = ? AND gerobak_id IS NOT NULL 
        LIMIT 1
    ");
    $gerobak_query->execute([$user_id]);
    $gerobak_data = $gerobak_query->fetch();
    $gerobak_id = $gerobak_data['gerobak_id'] ?? null;
    
    if (!$gerobak_id) {
        throw new Exception('Gerobak tidak ditemukan untuk user ini');
    }
    
    // Get cabang_id from gerobak
    $cabang_query = $db->prepare("SELECT cabang_id FROM gerobak WHERE id = ?");
    $cabang_query->execute([$gerobak_id]);
    $cabang_data = $cabang_query->fetch();
    $cabang_id = $cabang_data['cabang_id'] ?? null;
    
    if (!$cabang_id) {
        throw new Exception('Cabang tidak ditemukan untuk gerobak ini');
    }
    
    // Check stok cabang
    $stok_cabang_query = $db->prepare("
        SELECT jumlah FROM stok_cabang 
        WHERE cabang_id = ? AND produk_id = ?
    ");
    $stok_cabang_query->execute([$cabang_id, $produk_id]);
    $stok_cabang = $stok_cabang_query->fetch();
    
    if (!$stok_cabang || $stok_cabang['jumlah'] < $jumlah_tambah) {
        throw new Exception('Stok di cabang tidak mencukupi. Stok tersedia: ' . ($stok_cabang['jumlah'] ?? 0));
    }
    
    // Insert distribusi_botol (tambah stok gerobak)
    $insert_distribusi = $db->prepare("
        INSERT INTO distribusi_botol (cabang_id, gerobak_id, produk_id, jumlah_botol, jumlah_kembali, tanggal, user_id)
        VALUES (?, ?, ?, ?, 0, CURDATE(), ?)
    ");
    $insert_distribusi->execute([$cabang_id, $gerobak_id, $produk_id, $jumlah_tambah, $user_id]);
    
    // Update stok_cabang (kurangi stok cabang)
    $update_stok_cabang = $db->prepare("
        UPDATE stok_cabang 
        SET jumlah = jumlah - ? 
        WHERE cabang_id = ? AND produk_id = ?
    ");
    $update_stok_cabang->execute([$jumlah_tambah, $cabang_id, $produk_id]);
    
    // Insert riwayat_stok_cabang
    $insert_riwayat = $db->prepare("
        INSERT INTO riwayat_stok_cabang (cabang_id, produk_id, jenis_transaksi, jumlah, keterangan, created_at)
        VALUES (?, ?, 'keluar', ?, ?, NOW())
    ");
    $keterangan = "Distribusi ke gerobak (ID: $gerobak_id) oleh penjual";
    $insert_riwayat->execute([$cabang_id, $produk_id, $jumlah_tambah, $keterangan]);
    
    $db->commit();
    
    // Get updated stock
    $stok_query = $db->prepare("
        SELECT COALESCE(SUM(db.jumlah_botol - db.jumlah_kembali), 0) as jumlah
        FROM distribusi_botol db
        WHERE db.gerobak_id = ? AND db.produk_id = ?
    ");
    $stok_query->execute([$gerobak_id, $produk_id]);
    $stok_result = $stok_query->fetch();
    
    echo json_encode([
        'success' => true, 
        'message' => 'Stok berhasil ditambahkan',
        'new_stock' => intval($stok_result['jumlah'])
    ]);
    
} catch (Exception $e) {
    $db->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
