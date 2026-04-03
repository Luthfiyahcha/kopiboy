<?php
$pageTitle = 'Import Excel/CSV Penjualan';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';

checkRole([ROLE_OWNER]);

$db = db();
$user_id = $_SESSION['user_id'];

$errors = [];
$successCount = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file']['tmp_name'];
    
    // Default to first active gerobak
    $stmtDef = $db->query("SELECT id FROM gerobak WHERE status = 'aktif' LIMIT 1");
    $defGerobak = $stmtDef->fetch();
    $gerobak_id = $defGerobak['id'] ?? 1;

    if (($handle = fopen($file, "r")) !== FALSE) {
        fgetcsv($handle, 1000, ",");
        
        $db->beginTransaction();
        try {
            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                // Column Mapping (from screenshot): 0: Tanggal, 1: Produk, 2: Kat, 3: Terjual, 4: Harga, 5: Sub
                if (count($data) < 4) continue;

                $tanggalRaw = trim($data[0]);
                $namaProduk = trim($data[1]);
                $jumlahTerjual = intval(preg_replace('/[^0-9]/', '', $data[3]));

                if (!$tanggalRaw || !$namaProduk || $jumlahTerjual <= 0) continue;

                $tanggal = date('Y-m-d', strtotime($tanggalRaw));

                // Lookup Produk
                $stmtP = $db->prepare("SELECT id, harga_jual, cup_per_botol FROM produk WHERE nama LIKE ?");
                $stmtP->execute(["%$namaProduk%"]);
                $produk = $stmtP->fetch();
                if (!$produk) {
                    $errors[] = "Produk '$namaProduk' tidak ditemukan.";
                    continue;
                }

                $kodeTransaksi = 'OWN-IMP-' . date('Ymd', strtotime($tanggal)) . '-' . strtoupper(substr(uniqid(), -4));
                $hargaSatuan = $produk['harga_jual'];
                $subtotal = $jumlahTerjual * $hargaSatuan;
                $totalCup = $jumlahTerjual * ($produk['cup_per_botol'] ?? 12);

                $stmtInsP = $db->prepare("
                    INSERT INTO penjualan 
                    (kode_transaksi, tanggal, tipe_penjual, gerobak_id, user_id, shift, lokasi_jualan, 
                     total_penjualan, total_setoran, setoran_tunai, catatan) 
                    VALUES (?, ?, 'gerobak', ?, ?, '1', 'Owner Import', ?, ?, ?, ?)
                ");
                $stmtInsP->execute([
                    $kodeTransaksi, $tanggal, $gerobak_id, $user_id, 
                    $subtotal, $subtotal, $subtotal, "Imported from Excel Screenshot Format (Owner)"
                ]);

                $penjualanId = $db->lastInsertId();

                $stmtInsD = $db->prepare("
                    INSERT INTO detail_penjualan 
                    (penjualan_id, produk_id, jumlah_terjual, total_cup, harga_satuan, subtotal) 
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmtInsD->execute([
                    $penjualanId, $produk['id'], $jumlahTerjual, 
                    $totalCup, $hargaSatuan, $subtotal
                ]);

                $successCount++;
            }
            $db->commit();
            if ($successCount > 0) {
                alert("Berhasil mengimpor $successCount baris data!", "success");
            }
        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = "Database Error: " . $e->getMessage();
        }
        fclose($handle);
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-900">Import Excel/CSV Penjualan (Owner)</h1>
    <p class="text-gray-600">Unggah file CSV untuk memasukkan data penjualan historis.</p>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-8">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
        <h3 class="font-semibold text-gray-900 mb-4">Pilih File</h3>
        <form method="POST" enctype="multipart/form-data" class="space-y-4">
            <div class="border-2 border-dashed border-gray-200 rounded-xl p-8 text-center" id="dropzone">
                <input type="file" name="csv_file" id="file_input" accept=".csv" class="hidden" required>
                <label for="file_input" class="cursor-pointer">
                    <svg class="w-12 h-12 text-gray-400 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                    </svg>
                    <span class="text-amber-600 font-medium">Pilih file CSV</span> atau tarik ke sini
                </label>
            </div>
            <div id="file_name" class="text-sm text-gray-600 italic"></div>
            
            <button type="submit" class="w-full bg-amber-600 hover:bg-amber-700 text-white px-6 py-3 rounded-xl font-bold shadow-lg transition">
                Mulai Import Data
            </button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 p-6">
        <h3 class="font-semibold text-gray-900 mb-4">Format CSV Sesuai Screenshot</h3>
        <p class="text-sm text-gray-600 mb-4">Pastikan urutan kolom adalah:</p>
        <ol class="text-sm text-gray-700 space-y-2 list-decimal list-inside mb-4">
            <li><strong>Tanggal</strong> (08-Jun-25 atau 2025-06-08)</li>
            <li><strong>Nama Produk</strong></li>
            <li><strong>Kategori</strong> (Opsional)</li>
            <li><strong>Terjual</strong> (Angka)</li>
            <li><strong>Harga</strong> (Opsional)</li>
            <li><strong>Subtotal</strong> (Opsional)</li>
        </ol>
        <div class="p-3 bg-amber-50 rounded-lg text-xs text-amber-800">
            <strong>Catatan:</strong> Data akan dimasukkan ke Gerobak/Cabang utama secara default karena di Excel tidak ada kolom Cabang.
        </div>
        <div class="mt-6">
            <a href="data-penjualan.php" class="text-amber-700 hover:underline text-sm font-medium">&larr; Kembali</a>
        </div>
    </div>
</div>

<script>
const fileInput = document.getElementById('file_input');
const fileNameDisplay = document.getElementById('file_name');
const dropzone = document.getElementById('dropzone');

fileInput.onchange = () => {
    if (fileInput.files.length > 0) {
        fileNameDisplay.textContent = 'File terpilih: ' + fileInput.files[0].name;
    }
};

dropzone.ondragover = (e) => {
    e.preventDefault();
    dropzone.classList.add('bg-amber-100', 'border-amber-300');
};

dropzone.ondragleave = () => {
    dropzone.classList.remove('bg-amber-100', 'border-amber-300');
};

dropzone.ondrop = (e) => {
    e.preventDefault();
    dropzone.classList.remove('bg-amber-100', 'border-amber-300');
    if (e.dataTransfer.files.length > 0) {
        fileInput.files = e.dataTransfer.files;
        fileNameDisplay.textContent = 'File terpilih: ' + fileInput.files[0].name;
    }
};
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
