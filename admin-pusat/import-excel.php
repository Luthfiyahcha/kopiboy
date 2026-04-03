<?php
$pageTitle = 'Import Excel/CSV Penjualan';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';

checkRole([ROLE_ADMIN_PUSAT, ROLE_OWNER]);

$db = db();
$user_id = $_SESSION['user_id'];

$errors = [];
$successCount = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file']['tmp_name'];
    
    // Default to first branch and gerobak as per user request (no selection)
    // We'll try to find the first active ones
    $stmtDef = $db->query("SELECT id FROM gerobak WHERE status = 'aktif' LIMIT 1");
    $defGerobak = $stmtDef->fetch();
    $gerobak_id = $defGerobak['id'] ?? 1;

    if (($handle = fopen($file, "r")) !== FALSE) {
        // Skip header
        fgetcsv($handle, 1000, ",");
        
        $db->beginTransaction();
        try {
            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                // Column Mapping (from screenshot):
                // 0: Tanggal (e.g., 08-Jun-25)
                // 1: Nama Produk
                // 2: Kategori
                // 3: Terjual
                // 4: Harga
                // 5: Subtotal
                if (count($data) < 4) continue;

                $tanggalRaw = trim($data[0]);
                $namaProduk = trim($data[1]);
                $jumlahTerjual = intval(preg_replace('/[^0-9]/', '', $data[3])); // Clean number
                
                if (!$tanggalRaw || !$namaProduk || $jumlahTerjual <= 0) continue;

                // Format Tanggal (handle DD-Mon-YY or similar)
                $tanggal = date('Y-m-d', strtotime($tanggalRaw));

                // Lookup Produk
                $stmtP = $db->prepare("SELECT id, harga_jual, cup_per_botol FROM produk WHERE nama LIKE ?");
                $stmtP->execute(["%$namaProduk%"]);
                $produk = $stmtP->fetch();
                if (!$produk) {
                    $errors[] = "Produk '$namaProduk' tidak ditemukan.";
                    continue;
                }

                $kodeTransaksi = 'IMP-' . date('Ymd', strtotime($tanggal)) . '-' . strtoupper(substr(uniqid(), -4));
                $hargaSatuan = $produk['harga_jual'];
                $subtotal = $jumlahTerjual * $hargaSatuan;
                $totalCup = $jumlahTerjual * ($produk['cup_per_botol'] ?? 12);

                // Insert Main Penjualan
                $stmtInsP = $db->prepare("
                    INSERT INTO penjualan 
                    (kode_transaksi, tanggal, tipe_penjual, gerobak_id, user_id, shift, lokasi_jualan, 
                     total_penjualan, total_setoran, setoran_tunai, catatan) 
                    VALUES (?, ?, 'gerobak', ?, ?, '1', 'Excel Import', ?, ?, ?, ?)
                ");
                $stmtInsP->execute([
                    $kodeTransaksi, $tanggal, $gerobak_id, $user_id, 
                    $subtotal, $subtotal, $subtotal, "Imported from Excel Screenshot Format"
                ]);

                $penjualanId = $db->lastInsertId();

                // Insert Detail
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
    <h1 class="text-2xl font-bold text-gray-900">Import Excel/CSV Penjualan</h1>
    <p class="text-gray-600">Unggah file CSV untuk memasukkan data penjualan dalam jumlah banyak sekaligus.</p>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-8">
    <!-- Form Upload -->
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
                    <p class="text-xs text-gray-500 mt-1">Hanya file .csv yang didukung</p>
                </label>
            </div>
            <div id="file_name" class="text-sm text-gray-600 italic"></div>
            
            <button type="submit" class="w-full bg-amber-600 hover:bg-amber-700 text-white px-6 py-3 rounded-xl font-bold shadow-lg transition">
                Mulai Import Data
            </button>
        </form>
        
        <?php if (!empty($errors)): ?>
        <div class="mt-6 p-4 bg-red-50 rounded-xl border border-red-100">
            <h4 class="text-red-800 font-bold text-sm mb-2">Terjadi Kesalahan:</h4>
            <ul class="text-xs text-red-700 list-disc list-inside space-y-1">
                <?php foreach (array_slice($errors, 0, 10) as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
                <?php if (count($errors) > 10): ?>
                <li>... dan <?= count($errors) - 10 ?> kesalahan lainnya.</li>
                <?php endif; ?>
            </ul>
        </div>
        <?php endif; ?>
    </div>

    <!-- Instructions -->
    <div class="bg-amber-50 rounded-2xl border border-amber-100 p-6">
        <h3 class="font-semibold text-amber-900 mb-4">Petunjuk Format (.csv)</h3>
        <p class="text-sm text-amber-800 mb-4">Pastikan file Excel Anda disimpan sebagai format **CSV (Comma Delimited)** sesuai urutan kolom screenshot Anda:</p>
        
        <div class="bg-white rounded-lg p-3 border border-amber-200 overflow-x-auto">
            <table class="text-xs w-full text-gray-700">
                <thead>
                    <tr class="bg-gray-50">
                        <th class="p-2 border font-bold">Tanggal</th>
                        <th class="p-2 border font-bold">Produk</th>
                        <th class="p-2 border font-bold">Kategori</th>
                        <th class="p-2 border font-bold">Terjual</th>
                        <th class="p-2 border font-bold">Harga</th>
                        <th class="p-2 border font-bold">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="p-2 border text-gray-500 italic">Contoh:</td>
                        <td colspan="5"></td>
                    </tr>
                    <tr>
                        <td class="p-2 border">08-Jun-25</td>
                        <td class="p-2 border">Kopi Susu</td>
                        <td class="p-2 border">Coffee</td>
                        <td class="p-2 border">406</td>
                        <td class="p-2 border">Rp8.000</td>
                        <td class="p-2 border">Rp3.248.000</td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <ul class="mt-4 text-xs text-amber-800 space-y-2">
            <li>• **Tanggal**: Bisa berupa format 08-Jun-25 atau YYYY-MM-DD.</li>
            <li>• **Urutan Kolom**: Harus mengikuti urutan di atas agar data masuk dengan benar.</li>
            <li>• **Nama Produk**: Akan dicocokkan otomatis dengan database.</li>
            <li>• **Tanpa Cabang**: Data akan dimasukkan ke Gerobak/Cabang utama secara default.</li>
        </ul>
        
        <div class="mt-6">
            <a href="data-penjualan.php" class="text-amber-700 hover:underline text-sm font-medium">
                &larr; Kembali ke Data Penjualan
            </a>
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
