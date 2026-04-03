<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';

checkRole([ROLE_ADMIN_PUSAT, ROLE_OWNER]);

$cabangId = $_GET['cabang_id'] ?? '';

if (!$cabangId) {
    echo '<option value="">-- Pilih Gerobak --</option>';
    exit;
}

$db = db();
$stmt = $db->prepare("SELECT id, nama, kode FROM gerobak WHERE cabang_id = ? AND status = 'aktif' ORDER BY nama ASC");
$stmt->execute([$cabangId]);
$gerobaks = $stmt->fetchAll();

echo '<option value="">-- Pilih Gerobak --</option>';
foreach ($gerobaks as $g) {
    echo '<option value="' . $g['id'] . '">' . htmlspecialchars($g['nama']) . ' (' . $g['kode'] . ')</option>';
}
?>
