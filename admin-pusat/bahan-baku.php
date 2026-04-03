<?php
$pageTitle = 'Kelola Bahan Baku';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../helpers/stock_helper.php';

checkRole([ROLE_ADMIN_PUSAT]);

$db = db();
$auth = new Auth();

// =====================
// LOGIC TAMBAH BAHAN BAKU
// =====================
if (isset($_POST['tambah_bahan'])) {
    try {
        // Ambil data dari form
        $jenisBahan = $_POST['jenis_bahan'];
        $satuanDasar = getSatuanDasar($jenisBahan);
        $isiKemasan = !empty($_POST['isi_kemasan']) ? (int)$_POST['isi_kemasan'] : getIsiKemasanDefault($jenisBahan);
        $namaKemasan = !empty($_POST['nama_kemasan']) ? $_POST['nama_kemasan'] : getKemasanDefault($jenisBahan);
        $hargaKemasan = !empty($_POST['harga_kemasan']) ? $_POST['harga_kemasan'] : null;
        
        // Stok minimum dalam satuan dasar
        $stokMinimum = !empty($_POST['stok_minimum']) ? (int)$_POST['stok_minimum'] : 0;
        
        $stmt = $db->prepare("
            INSERT INTO bahan_baku (
                kode, nama, satuan_id, harga, 
                jenis_bahan, satuan_dasar, isi_kemasan, nama_kemasan, harga_kemasan,
                stok_minimum, status
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'aktif')
        ");
        $stmt->execute([
            $_POST['kode'],
            $_POST['nama'],
            $_POST['satuan_id'],
            $_POST['harga'],
            $jenisBahan,
            $satuanDasar,
            $isiKemasan,
            $namaKemasan,
            $hargaKemasan,
            $stokMinimum
        ]);
        
        $auth->logActivity($_SESSION['user_id'], 'create', 'bahan_baku', "Tambah bahan baku: {$_POST['nama']}");
        alert('Bahan baku berhasil ditambahkan');
        header("Location: bahan-baku.php");
        exit;
    } catch (Exception $e) {
        alert('Gagal menambahkan bahan baku: ' . $e->getMessage(), 'error');
    }
}

// =====================
// LOGIC EDIT BAHAN BAKU
// =====================
if (isset($_POST['edit_bahan'])) {
    try {
        // Ambil data dari form
        $jenisBahan = $_POST['jenis_bahan'];
        $satuanDasar = getSatuanDasar($jenisBahan);
        $isiKemasan = !empty($_POST['isi_kemasan']) ? (int)$_POST['isi_kemasan'] : getIsiKemasanDefault($jenisBahan);
        $namaKemasan = !empty($_POST['nama_kemasan']) ? $_POST['nama_kemasan'] : getKemasanDefault($jenisBahan);
        $hargaKemasan = !empty($_POST['harga_kemasan']) ? $_POST['harga_kemasan'] : null;
        
        // Stok minimum dalam satuan dasar
        $stokMinimum = !empty($_POST['stok_minimum']) ? (int)$_POST['stok_minimum'] : 0;
        
        $stmt = $db->prepare("
            UPDATE bahan_baku SET
                kode = ?,
                nama = ?,
                satuan_id = ?,
                harga = ?,
                jenis_bahan = ?,
                satuan_dasar = ?,
                isi_kemasan = ?,
                nama_kemasan = ?,
                harga_kemasan = ?,
                stok_minimum = ?
            WHERE id = ?
        ");
        $stmt->execute([
            $_POST['kode'],
            $_POST['nama'],
            $_POST['satuan_id'],
            $_POST['harga'],
            $jenisBahan,
            $satuanDasar,
            $isiKemasan,
            $namaKemasan,
            $hargaKemasan,
            $stokMinimum,
            $_POST['id']
        ]);
        
        $auth->logActivity($_SESSION['user_id'], 'update', 'bahan_baku', "Edit bahan baku ID: {$_POST['id']}");
        alert('Bahan baku berhasil diperbarui');
        header("Location: bahan-baku.php");
        exit;
    } catch (Exception $e) {
        alert('Gagal memperbarui bahan baku: ' . $e->getMessage(), 'error');
    }
}

// =====================
// LOGIC HAPUS (SOFT DELETE)
// =====================
if (isset($_POST['hapus_bahan'])) {
    try {
        $stmt = $db->prepare("UPDATE bahan_baku SET status='nonaktif' WHERE id=?");
        $stmt->execute([$_POST['id']]);
        
        $auth->logActivity($_SESSION['user_id'], 'delete', 'bahan_baku', "Nonaktifkan bahan baku ID: {$_POST['id']}");
        alert('Bahan baku berhasil dinonaktifkan');
        header("Location: bahan-baku.php");
        exit;
    } catch (Exception $e) {
        alert('Gagal menonaktifkan bahan baku: ' . $e->getMessage(), 'error');
    }
}

// =====================
// LOGIC UPDATE STOK MINIMUM DARI FORECAST
// =====================
if (isset($_POST['update_stok_minimum_forecast'])) {
    try {
        $bahanId = $_POST['bahan_id'];
        
        // Ambil forecast terbaru (30 hari ke depan)
        $stmt = $db->prepare("
            SELECT AVG(nilai_forecast) as avg_forecast
            FROM forecast_ses
            WHERE bahan_baku_id = ?
            AND periode >= CURDATE()
            AND periode <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
        ");
        $stmt->execute([$bahanId]);
        $forecast = $stmt->fetch();
        
        if ($forecast && $forecast['avg_forecast'] > 0) {
            // Set stok minimum = rata-rata forecast 30 hari (dibulatkan ke atas)
            $stokMinimum = ceil($forecast['avg_forecast']);
            
            $stmt = $db->prepare("UPDATE bahan_baku SET stok_minimum = ? WHERE id = ?");
            $stmt->execute([$stokMinimum, $bahanId]);
            
            $auth->logActivity($_SESSION['user_id'], 'update', 'bahan_baku', "Update stok minimum dari forecast: $stokMinimum");
            alert("Stok minimum berhasil diupdate menjadi " . number_format($stokMinimum) . " (dari forecast)");
        } else {
            alert('Belum ada data forecast untuk bahan ini', 'warning');
        }
        
        header("Location: bahan-baku.php");
        exit;
    } catch (Exception $e) {
        alert('Gagal update stok minimum: ' . $e->getMessage(), 'error');
    }
}

// =====================
// LOGIC STOK HARIAN
// =====================
if (isset($_POST['simpan_stok_harian'])) {
    try {
        $tanggal = $_POST['tanggal'];
        
        // Validasi: tanggal tidak boleh lebih dari hari ini
        if (strtotime($tanggal) > strtotime(date('Y-m-d'))) {
            alert('Tanggal tidak boleh lebih dari hari ini!', 'error');
            header("Location: bahan-baku.php?tanggal=" . date('Y-m-d'));
            exit;
        }
        
        $bahanId = $_POST['bahan_baku_id'];
        
        // Ambil data bahan untuk mendapatkan isi_kemasan
        $stmt = $db->prepare("SELECT isi_kemasan, satuan_dasar, nama_kemasan FROM bahan_baku WHERE id = ?");
        $stmt->execute([$bahanId]);
        $bahan = $stmt->fetch();
        
        if (!$bahan) {
            alert('Bahan baku tidak ditemukan!', 'error');
            header("Location: bahan-baku.php?tanggal=$tanggal");
            exit;
        }
        
        $isiKemasan = $bahan['isi_kemasan'];
        
        // Konversi input kemasan + sisa ke satuan dasar
        // Stok Awal
        $stokAwalKemasan = (int)($_POST['stok_awal_kemasan'] ?? 0);
        $stokAwalSisa = (int)($_POST['stok_awal_sisa'] ?? 0);
        $stokAwal = konversiKeStokDasar($stokAwalKemasan, $stokAwalSisa, $isiKemasan);
        
        // Stok Masuk
        $stokMasukKemasan = (int)($_POST['stok_masuk_kemasan'] ?? 0);
        $stokMasukSisa = (int)($_POST['stok_masuk_sisa'] ?? 0);
        $stokMasuk = konversiKeStokDasar($stokMasukKemasan, $stokMasukSisa, $isiKemasan);
        
        // Stok Terpakai
        $stokTerpakaiKemasan = (int)($_POST['stok_terpakai_kemasan'] ?? 0);
        $stokTerpakaiSisa = (int)($_POST['stok_terpakai_sisa'] ?? 0);
        $stokTerpakai = konversiKeStokDasar($stokTerpakaiKemasan, $stokTerpakaiSisa, $isiKemasan);
        
        // Validasi input
        $validasiAwal = validasiInputStok($stokAwalKemasan, $stokAwalSisa, $isiKemasan, $bahan['satuan_dasar']);
        $validasiMasuk = validasiInputStok($stokMasukKemasan, $stokMasukSisa, $isiKemasan, $bahan['satuan_dasar']);
        $validasiTerpakai = validasiInputStok($stokTerpakaiKemasan, $stokTerpakaiSisa, $isiKemasan, $bahan['satuan_dasar']);
        
        if (!$validasiAwal['valid']) {
            alert('Stok Awal: ' . $validasiAwal['message'], 'error');
            header("Location: bahan-baku.php?tanggal=$tanggal");
            exit;
        }
        if (!$validasiMasuk['valid']) {
            alert('Stok Masuk: ' . $validasiMasuk['message'], 'error');
            header("Location: bahan-baku.php?tanggal=$tanggal");
            exit;
        }
        if (!$validasiTerpakai['valid']) {
            alert('Stok Terpakai: ' . $validasiTerpakai['message'], 'error');
            header("Location: bahan-baku.php?tanggal=$tanggal");
            exit;
        }
        
        // Hitung sisa stok dalam satuan dasar
        $sisaStok = $stokAwal + $stokMasuk - $stokTerpakai;
        
        // Validasi: sisa stok tidak boleh negatif
        if ($sisaStok < 0) {
            alert('Sisa stok tidak boleh negatif! Periksa kembali input Anda.', 'error');
            header("Location: bahan-baku.php?tanggal=$tanggal");
            exit;
        }
        
        $keterangan = sanitize($_POST['keterangan'] ?? '');
        
        // Cek apakah data hari ini sudah ada
        $stmt = $db->prepare("SELECT id FROM stok_harian_bahan_baku WHERE tanggal = ? AND bahan_baku_id = ?");
        $stmt->execute([$tanggal, $bahanId]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            // Update data yang sudah ada
            $stmt = $db->prepare("
                UPDATE stok_harian_bahan_baku 
                SET stok_awal = ?, stok_masuk = ?, stok_terpakai = ?, sisa_stok = ?, keterangan = ?, user_id = ?
                WHERE id = ?
            ");
            $stmt->execute([$stokAwal, $stokMasuk, $stokTerpakai, $sisaStok, $keterangan, $_SESSION['user_id'], $existing['id']]);
            $auth->logActivity($_SESSION['user_id'], 'update', 'stok_harian_bahan_baku', "Update stok harian tanggal: $tanggal");
        } else {
            // Insert data baru
            $stmt = $db->prepare("
                INSERT INTO stok_harian_bahan_baku 
                (tanggal, bahan_baku_id, stok_awal, stok_masuk, stok_terpakai, sisa_stok, keterangan, user_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$tanggal, $bahanId, $stokAwal, $stokMasuk, $stokTerpakai, $sisaStok, $keterangan, $_SESSION['user_id']]);
            $auth->logActivity($_SESSION['user_id'], 'create', 'stok_harian_bahan_baku', "Tambah stok harian tanggal: $tanggal");
        }
        
        // Update stok_pusat agar sinkron dengan opname (dalam satuan dasar)
        $stmt = $db->prepare("
            INSERT INTO stok_pusat (bahan_baku_id, jumlah, updated_at)
            VALUES (?, ?, NOW())
            ON DUPLICATE KEY UPDATE 
                jumlah = VALUES(jumlah),
                updated_at = NOW()
        ");
        $stmt->execute([$bahanId, $sisaStok]);
        
        alert('Data stok harian berhasil disimpan');
        header("Location: bahan-baku.php?tanggal=$tanggal");
        exit;
    } catch (Exception $e) {
        alert('Gagal menyimpan stok harian: ' . $e->getMessage(), 'error');
    }
}

// =====================
// QUERY DATA
// =====================

// Get selected date (default: today)
$selectedDate = $_GET['tanggal'] ?? date('Y-m-d');

// Validasi: tanggal tidak boleh lebih dari hari ini
if (strtotime($selectedDate) > strtotime(date('Y-m-d'))) {
    $selectedDate = date('Y-m-d');
    alert('Tanggal tidak boleh lebih dari hari ini. Menampilkan data hari ini.', 'warning');
}

// Auto-insert satuan baru jika belum ada (bantal dan carton)
try {
    // Cek dan insert Bantal
    $stmt = $db->prepare("SELECT COUNT(*) FROM satuan WHERE LOWER(nama) = 'bantal'");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        $db->exec("INSERT INTO satuan (nama, kode, created_at, updated_at) VALUES ('Bantal', 'BNTL', NOW(), NOW())");
    }
    
    // Cek dan insert Carton
    $stmt = $db->prepare("SELECT COUNT(*) FROM satuan WHERE LOWER(nama) = 'carton'");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        $db->exec("INSERT INTO satuan (nama, kode, created_at, updated_at) VALUES ('Carton', 'CTN', NOW(), NOW())");
    }
} catch (Exception $e) {
    // Silent fail - satuan mungkin sudah ada
}

// Auto-fix: Tambah kolom user_id jika belum ada di stok_harian_bahan_baku
try {
    $stmt = $db->query("SHOW COLUMNS FROM stok_harian_bahan_baku LIKE 'user_id'");
    if ($stmt->rowCount() == 0) {
        // Kolom user_id belum ada, tambahkan
        $db->exec("ALTER TABLE stok_harian_bahan_baku ADD COLUMN user_id INT NOT NULL DEFAULT 1 AFTER keterangan");
        $db->exec("ALTER TABLE stok_harian_bahan_baku ADD FOREIGN KEY (user_id) REFERENCES users(id)");
    }
} catch (Exception $e) {
    // Silent fail
}

// Get list satuan untuk dropdown
$satuanList = $db->query("SELECT * FROM satuan ORDER BY nama")->fetchAll();

// Get all bahan baku dengan data stok harian dan forecast
$stmt = $db->prepare("
    SELECT 
        bb.id,
        bb.kode,
        bb.nama,
        bb.harga,
        bb.stok_minimum,
        bb.jenis_bahan,
        bb.satuan_dasar,
        bb.isi_kemasan,
        bb.nama_kemasan,
        bb.harga_kemasan,
        s.nama AS satuan_nama,
        s.id AS satuan_id,

        -- stok pusat (untuk referensi saja, tidak digunakan sebagai fallback)
        COALESCE(sp.jumlah, 0) AS stok_pusat,

        -- stok harian (opname) - jika belum ada data, tampilkan 0
        COALESCE(sh.stok_awal, 0) AS stok_awal,
        COALESCE(sh.stok_masuk, 0) AS stok_masuk,
        COALESCE(sh.stok_terpakai, 0) AS stok_terpakai,
        COALESCE(sh.sisa_stok, 0) AS sisa_stok,

        sh.keterangan,
        sh.id AS stok_harian_id,
        
        -- forecast data (rata-rata 30 hari ke depan)
        (SELECT AVG(nilai_forecast) 
         FROM forecast_ses 
         WHERE bahan_baku_id = bb.id 
         AND periode >= CURDATE() 
         AND periode <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
        ) AS avg_forecast_30d

    FROM bahan_baku bb
    JOIN satuan s ON bb.satuan_id = s.id
    LEFT JOIN stok_pusat sp 
        ON bb.id = sp.bahan_baku_id
    LEFT JOIN stok_harian_bahan_baku sh 
        ON bb.id = sh.bahan_baku_id 
        AND sh.tanggal = ?

    WHERE bb.status = 'aktif'
    ORDER BY bb.kode ASC
");

$stmt->execute([$selectedDate]);
$bahanList = $stmt->fetchAll();

// Calculate totals
$totalItem = count($bahanList);
$totalNilaiAset = 0;
$lowStockCount = 0;
$belumInputCount = 0;

foreach ($bahanList as $bahan) {
    // Hanya hitung nilai aset jika sudah ada stok opname
    if ($bahan['stok_harian_id']) {
        $nilaiBahan = $bahan['sisa_stok'] * $bahan['harga'];
        $totalNilaiAset += $nilaiBahan;
        
        if ($bahan['sisa_stok'] < $bahan['stok_minimum']) {
            $lowStockCount++;
        }
    } else {
        $belumInputCount++;
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Header Section -->
<div class="mb-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <p class="text-gray-600">Kelola data bahan baku dan stok harian</p>
        </div>
        <div class="flex flex-col sm:flex-row gap-3">
            <!-- Date Picker -->
            <div class="flex items-center gap-2">
                <input 
                    type="date" 
                    id="datePicker" 
                    value="<?= $selectedDate ?>"
                    max="<?= date('Y-m-d') ?>"
                    class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500"
                    onchange="window.location.href='bahan-baku.php?tanggal='+this.value"
                >
                <button 
                    onclick="window.location.href='bahan-baku.php?tanggal=<?= date('Y-m-d') ?>'"
                    class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg font-medium whitespace-nowrap"
                >
                    Hari Ini
                </button>
            </div>
            <button 
                onclick="openTambahModal()"
                class="bg-amber-600 hover:bg-amber-700 text-white px-4 py-2 rounded-lg font-medium flex items-center justify-center"
            >
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                </svg>
                Tambah Bahan Baku
            </button>
        </div>
    </div>
</div>

<!-- Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
        <div class="flex items-center">
            <div class="flex-shrink-0 bg-blue-100 rounded-lg p-3">
                <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                </svg>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-600">Total Item</p>
                <p class="text-2xl font-semibold text-gray-900"><?= $totalItem ?></p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
        <div class="flex items-center">
            <div class="flex-shrink-0 bg-yellow-100 rounded-lg p-3">
                <svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-600">Belum Input</p>
                <p class="text-2xl font-semibold text-yellow-600"><?= $belumInputCount ?></p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
        <div class="flex items-center">
            <div class="flex-shrink-0 bg-red-100 rounded-lg p-3">
                <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-600">Stok Rendah</p>
                <p class="text-2xl font-semibold text-red-600"><?= $lowStockCount ?></p>
            </div>
        </div>
    </div>
    
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
        <div class="flex items-center">
            <div class="flex-shrink-0 bg-green-100 rounded-lg p-3">
                <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-600">Total Nilai Aset</p>
                <p class="text-xl font-semibold text-green-600"><?= formatRupiah($totalNilaiAset) ?></p>
            </div>
        </div>
    </div>
</div>

<!-- Date Display -->
<div class="bg-amber-50 border border-amber-200 rounded-lg p-4 mb-4">
    <div class="flex items-center">
        <svg class="w-5 h-5 text-amber-600 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
        </svg>
        <span class="text-amber-900 font-medium">
            Menampilkan data untuk tanggal: 
            <span class="font-semibold"><?= date('d F Y', strtotime($selectedDate)) ?></span>
        </span>
    </div>
</div>

<!-- Table Bahan Baku -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">No</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kode</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama Bahan Baku</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Satuan</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Harga</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Sisa Stok</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nilai Bahan</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($bahanList)): ?>
                <tr>
                    <td colspan="8" class="px-6 py-12 text-center">
                        <div class="flex flex-col items-center justify-center">
                            <svg class="w-16 h-16 text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path>
                            </svg>
                            <p class="text-gray-500 text-lg font-medium mb-2">Belum ada data bahan baku</p>
                            <p class="text-gray-400 text-sm">Silakan tambah data bahan baku terlebih dahulu</p>
                        </div>
                    </td>
                </tr>
                <?php else: ?>
                <?php 
                $no = 1;
                foreach ($bahanList as $bahan): 
                    $nilaiBahan = $bahan['sisa_stok'] * $bahan['harga'];
                ?>
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-6 py-4 text-sm text-gray-900"><?= $no++ ?></td>
                    <td class="px-6 py-4 text-sm font-medium text-gray-900"><?= htmlspecialchars($bahan['kode']) ?></td>
                    <td class="px-6 py-4">
                        <div class="flex items-center gap-2">
                            <div>
                                <div class="text-sm font-medium text-gray-900"><?= htmlspecialchars($bahan['nama']) ?></div>
                                <div class="text-xs text-gray-500">
                                    Min. Stok: <?= formatStokDisplay($bahan['stok_minimum'], $bahan) ?>
                                </div>
                            </div>
                            <?php if (!$bahan['stok_harian_id']): ?>
                            <span class="px-2 py-1 text-xs font-medium bg-yellow-100 text-yellow-700 rounded">Belum Input</span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="px-6 py-4 text-sm text-gray-600"><?= htmlspecialchars($bahan['satuan_nama']) ?></td>
                    <td class="px-6 py-4 text-sm text-gray-900"><?= formatRupiah($bahan['harga']) ?></td>
                    <td class="px-6 py-4">
                        <?php if ($bahan['stok_harian_id']): ?>
                            <?php
                            // Determine stock status badge
                            if ($bahan['sisa_stok'] < $bahan['stok_minimum']) {
                                $badgeClass = 'bg-red-100 text-red-700';
                                $badgeIcon = '🔴';
                            } elseif ($bahan['sisa_stok'] < ($bahan['stok_minimum'] * 1.5)) {
                                $badgeClass = 'bg-yellow-100 text-yellow-700';
                                $badgeIcon = '🟡';
                            } else {
                                $badgeClass = 'bg-green-100 text-green-700';
                                $badgeIcon = '🟢';
                            }
                            
                            // Format stok display (human-friendly)
                            $stokDisplay = formatStokDisplay($bahan['sisa_stok'], $bahan);
                            ?>
                            <span class="px-3 py-1 rounded-full text-sm font-semibold <?= $badgeClass ?>">
                                <?= $badgeIcon ?> <?= $stokDisplay ?>
                            </span>
                        <?php else: ?>
                            <span class="px-3 py-1 rounded-full text-sm font-semibold bg-gray-100 text-gray-500">
                                - Belum Input -
                            </span>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-4 text-sm font-medium text-gray-900">
                        <?php if ($bahan['stok_harian_id']): ?>
                            <?= formatRupiah($nilaiBahan) ?>
                        <?php else: ?>
                            <span class="text-gray-400">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex gap-2">
                            <button 
                                onclick='openStokModal(<?= json_encode($bahan) ?>)'
                                class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors"
                                title="Input Stok Harian"
                            >
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                                </svg>
                            </button>
                            <button 
                                onclick='openEditModal(<?= json_encode($bahan) ?>)'
                                class="p-2 text-amber-600 hover:bg-amber-50 rounded-lg transition-colors"
                                title="Edit Bahan Baku"
                            >
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                </svg>
                            </button>
                            <?php if ($bahan['avg_forecast_30d'] > 0): ?>
                            <button 
                                onclick='updateStokMinimumForecast(<?= $bahan["id"] ?>, <?= ceil($bahan["avg_forecast_30d"]) ?>)'
                                class="p-2 text-purple-600 hover:bg-purple-50 rounded-lg transition-colors"
                                title="Set Stok Min dari Forecast (<?= number_format(ceil($bahan['avg_forecast_30d'])) ?>)"
                            >
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                                </svg>
                            </button>
                            <?php endif; ?>
                            <button 
                                onclick='confirmDelete(<?= $bahan["id"] ?>, "<?= htmlspecialchars($bahan["nama"]) ?>")'
                                class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors"
                                title="Nonaktifkan"
                            >
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                </svg>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <!-- Total Row -->
                <tr class="bg-amber-50 font-semibold">
                    <td colspan="6" class="px-6 py-4 text-right text-sm text-gray-900 uppercase">Total Nilai Aset:</td>
                    <td colspan="2" class="px-6 py-4 text-sm text-amber-900 font-bold text-lg"><?= formatRupiah($totalNilaiAset) ?></td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- =====================
     MODAL TAMBAH BAHAN BAKU
     ===================== -->
<div id="modalTambahBahan" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-black opacity-50" onclick="closeTambahModal()"></div>
    <div class="absolute inset-0 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-2xl relative max-h-[90vh] overflow-y-auto">
            <div class="sticky top-0 bg-white flex items-center justify-between p-6 border-b">
                <h3 class="text-xl font-semibold text-gray-900">Tambah Bahan Baku Baru</h3>
                <button onclick="closeTambahModal()" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            <form method="POST" class="p-6">
                <div class="space-y-4">
                    <!-- Kode dan Nama -->
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Kode Bahan <span class="text-red-500">*</span></label>
                            <input type="text" name="kode" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500" required placeholder="Contoh: BB-001">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Nama Bahan <span class="text-red-500">*</span></label>
                            <input type="text" name="nama" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500" required placeholder="Contoh: Kopi Arabica">
                        </div>
                    </div>
                    
                    <!-- Jenis Bahan -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Jenis Bahan <span class="text-red-500">*</span></label>
                        <select name="jenis_bahan" id="tambah_jenis_bahan" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500" required onchange="updateKemasanDefaults('tambah')">
                            <option value="">-- Pilih Jenis Bahan --</option>
                            <option value="padat">Padat (gram)</option>
                            <option value="cair">Cair (ml)</option>
                            <option value="unit">Unit (pcs)</option>
                        </select>
                        <p class="text-xs text-gray-500 mt-1">💡 Padat: kopi, gula, tepung | Cair: sirup, susu cair | Unit: gelas, sedotan</p>
                    </div>
                    
                    <!-- Kemasan -->
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Nama Kemasan <span class="text-red-500">*</span></label>
                            <input type="text" name="nama_kemasan" id="tambah_nama_kemasan" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500" required placeholder="Contoh: sak, botol, pack">
                            <p class="text-xs text-gray-500 mt-1">Nama kemasan untuk input/tampilan</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Isi per Kemasan <span class="text-red-500">*</span></label>
                            <div class="flex gap-2">
                                <input type="number" name="isi_kemasan" id="tambah_isi_kemasan" class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500" required min="1" placeholder="1000">
                                <span class="px-3 py-2 bg-gray-100 border border-gray-300 rounded-lg text-sm text-gray-600" id="tambah_satuan_display">-</span>
                            </div>
                            <p class="text-xs text-gray-500 mt-1">Misal: 1 sak = 1000 gram</p>
                        </div>
                    </div>
                    
                    <!-- Satuan (untuk backward compatibility) -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Satuan <span class="text-red-500">*</span></label>
                        <select name="satuan_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500" required>
                            <option value="">-- Pilih Satuan --</option>
                            <?php foreach ($satuanList as $satuan): ?>
                            <option value="<?= $satuan['id'] ?>"><?= htmlspecialchars($satuan['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="text-xs text-gray-500 mt-1">Untuk kompatibilitas sistem lama</p>
                    </div>
                    
                    <!-- Harga -->
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Harga per Satuan Dasar <span class="text-red-500">*</span></label>
                            <input type="number" name="harga" id="tambah_harga" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500" required min="0" placeholder="0" oninput="hitungHargaKemasan('tambah')">
                            <p class="text-xs text-gray-500 mt-1">Harga per <span id="tambah_harga_satuan">satuan dasar</span></p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Harga per Kemasan (Opsional)</label>
                            <input type="number" name="harga_kemasan" id="tambah_harga_kemasan" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500" min="0" placeholder="Auto">
                            <p class="text-xs text-gray-500 mt-1">Kosongkan untuk hitung otomatis</p>
                        </div>
                    </div>
                    
                    <!-- Stok Minimum -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Stok Minimum (dalam satuan dasar)
                            <span class="text-gray-400 text-xs">(Opsional - bisa diisi otomatis dari forecast)</span>
                        </label>
                        <input type="number" name="stok_minimum" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500" min="0" value="0" placeholder="0 (otomatis dari forecast)">
                    </div>
                </div>
                <div class="flex gap-3 mt-6">
                    <button type="button" onclick="closeTambahModal()" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg font-medium">Batal</button>
                    <button type="submit" name="tambah_bahan" class="flex-1 bg-amber-600 hover:bg-amber-700 text-white px-4 py-2 rounded-lg font-medium">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- =====================
     MODAL EDIT BAHAN BAKU
     ===================== -->
<div id="modalEditBahan" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-black opacity-50" onclick="closeEditModal()"></div>
    <div class="absolute inset-0 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-md relative">
            <div class="flex items-center justify-between p-6 border-b">
                <h3 class="text-xl font-semibold text-gray-900">Edit Bahan Baku</h3>
                <button onclick="closeEditModal()" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            <form method="POST" class="p-6">
                <input type="hidden" name="id" id="edit_id">
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Kode Bahan <span class="text-red-500">*</span></label>
                        <input type="text" name="kode" id="edit_kode" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Nama Bahan <span class="text-red-500">*</span></label>
                        <input type="text" name="nama" id="edit_nama" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Satuan <span class="text-red-500">*</span></label>
                        <select name="satuan_id" id="edit_satuan_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500" required>
                            <option value="">-- Pilih Satuan --</option>
                            <?php foreach ($satuanList as $satuan): ?>
                            <option value="<?= $satuan['id'] ?>"><?= htmlspecialchars($satuan['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Harga per Unit <span class="text-red-500">*</span></label>
                        <input type="number" name="harga" id="edit_harga" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500" required min="0">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Stok Minimum
                            <span class="text-gray-400 text-xs">(Opsional - bisa diisi otomatis dari forecast)</span>
                        </label>
                        <input type="number" name="stok_minimum" id="edit_stok_minimum" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500" min="0" placeholder="0 (otomatis dari forecast)">
                    </div>
                </div>
                <div class="flex gap-3 mt-6">
                    <button type="button" onclick="closeEditModal()" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg font-medium">Batal</button>
                    <button type="submit" name="edit_bahan" class="flex-1 bg-amber-600 hover:bg-amber-700 text-white px-4 py-2 rounded-lg font-medium">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- =====================
     MODAL STOK HARIAN
     ===================== -->
<div id="modalStokHarian" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-black opacity-50" onclick="closeStokModal()"></div>
    <div class="absolute inset-0 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-2xl relative max-h-[90vh] overflow-y-auto">
            <div class="sticky top-0 bg-white flex items-center justify-between p-6 border-b">
                <div>
                    <h3 id="stokModalTitle" class="text-xl font-semibold text-gray-900">Input Stok Harian</h3>
                    <p class="text-sm text-gray-600 mt-1">Tanggal: <?= date('d F Y', strtotime($selectedDate)) ?></p>
                </div>
                <button onclick="closeStokModal()" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            <form method="POST" class="p-6">
                <input type="hidden" name="tanggal" value="<?= $selectedDate ?>">
                <input type="hidden" name="bahan_baku_id" id="stok_bahan_id">
                
                <!-- Display Info -->
                <div class="bg-gray-50 rounded-lg p-4 mb-6">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Nama Bahan</p>
                            <p class="font-semibold text-gray-900" id="stok_display_nama">-</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Kode</p>
                            <p class="font-semibold text-gray-900" id="stok_display_kode">-</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Satuan</p>
                            <p class="font-semibold text-gray-900" id="stok_display_satuan">-</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Harga per Unit</p>
                            <p class="font-semibold text-gray-900" id="stok_display_harga">-</p>
                        </div>
                    </div>
                </div>
                
                <!-- Input Fields -->
                <div class="space-y-4 mb-4">
                    <!-- Stok Awal Hari -->
                    <div class="border rounded-lg p-4 bg-blue-50">
                        <label class="block text-sm font-medium text-gray-700 mb-3">
                            Stok Awal Hari <span class="text-red-500">*</span>
                        </label>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="text-xs text-gray-600">Kemasan Utuh (<span id="label_kemasan_awal">-</span>)</label>
                                <input type="number" name="stok_awal_kemasan" id="stok_awal_kemasan" min="0" value="0" 
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500" 
                                       oninput="hitungSisa()">
                            </div>
                            <div>
                                <label class="text-xs text-gray-600">Sisa (<span id="label_satuan_awal">-</span>)</label>
                                <input type="number" name="stok_awal_sisa" id="stok_awal_sisa" min="0" value="0" 
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500" 
                                       oninput="hitungSisa()">
                            </div>
                        </div>
                        <p class="text-xs text-gray-500 mt-2">
                            💡 Total: <span id="total_awal_display" class="font-semibold">0</span>
                        </p>
                    </div>

                    <!-- Stok Masuk -->
                    <div class="border rounded-lg p-4 bg-green-50">
                        <label class="block text-sm font-medium text-gray-700 mb-3">
                            Stok Masuk <span class="text-red-500">*</span>
                        </label>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="text-xs text-gray-600">Kemasan Utuh (<span id="label_kemasan_masuk">-</span>)</label>
                                <input type="number" name="stok_masuk_kemasan" id="stok_masuk_kemasan" min="0" value="0" 
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500" 
                                       oninput="hitungSisa()">
                            </div>
                            <div>
                                <label class="text-xs text-gray-600">Sisa (<span id="label_satuan_masuk">-</span>)</label>
                                <input type="number" name="stok_masuk_sisa" id="stok_masuk_sisa" min="0" value="0" 
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500" 
                                       oninput="hitungSisa()">
                            </div>
                        </div>
                        <p class="text-xs text-gray-500 mt-2">
                            💡 Total: <span id="total_masuk_display" class="font-semibold">0</span>
                        </p>
                    </div>

                    <!-- Stok Terpakai -->
                    <div class="border rounded-lg p-4 bg-red-50">
                        <label class="block text-sm font-medium text-gray-700 mb-3">
                            Stok Terpakai <span class="text-red-500">*</span>
                        </label>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="text-xs text-gray-600">Kemasan Utuh (<span id="label_kemasan_terpakai">-</span>)</label>
                                <input type="number" name="stok_terpakai_kemasan" id="stok_terpakai_kemasan" min="0" value="0" 
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500" 
                                       oninput="hitungSisa()">
                            </div>
                            <div>
                                <label class="text-xs text-gray-600">Sisa (<span id="label_satuan_terpakai">-</span>)</label>
                                <input type="number" name="stok_terpakai_sisa" id="stok_terpakai_sisa" min="0" value="0" 
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500" 
                                       oninput="hitungSisa()">
                            </div>
                        </div>
                        <p class="text-xs text-gray-500 mt-2">
                            💡 Total: <span id="total_terpakai_display" class="font-semibold">0</span>
                        </p>
                    </div>
                </div>
                
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Keterangan (Opsional)</label>
                    <textarea name="keterangan" id="stok_keterangan" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500" rows="2" placeholder="Catatan tambahan..."></textarea>
                </div>
                
                <!-- Calculation Display -->
                <div class="bg-gradient-to-r from-amber-50 to-orange-50 border-2 border-amber-200 rounded-lg p-4 mb-6">
                    <p class="text-sm text-gray-600 mb-2">Perhitungan:</p>
                    <div class="font-mono text-sm text-gray-700 mb-3">
                        Sisa Stok = <span id="calc_awal">0</span> + 
                        <span id="calc_masuk">0</span> - 
                        <span id="calc_terpakai">0</span>
                    </div>
                    <div class="flex items-center justify-between pt-3 border-t border-amber-300">
                        <div>
                            <p class="text-xs text-gray-600 uppercase">Sisa Stok</p>
                            <p class="text-2xl font-bold text-amber-900">
                                <span id="result_kemasan">0</span> <span id="result_nama_kemasan">-</span> + 
                                <span id="result_sisa">0</span> <span id="result_satuan">-</span>
                            </p>
                            <p class="text-xs text-gray-500 mt-1">
                                Total: <span id="result_total">0</span> <span id="result_satuan_total">-</span>
                            </p>
                        </div>
                        <div class="text-right">
                            <p class="text-xs text-gray-600 uppercase">Nilai Bahan</p>
                            <p class="text-xl font-bold text-green-700" id="result_nilai">Rp 0</p>
                        </div>
                    </div>
                </div>
                
                <div class="flex gap-3">
                    <button type="button" onclick="closeStokModal()" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-3 rounded-lg font-medium">Batal</button>
                    <button type="submit" name="simpan_stok_harian" class="flex-1 bg-amber-600 hover:bg-amber-700 text-white px-4 py-3 rounded-lg font-medium">Simpan Data</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Form Hidden untuk Delete -->
<form id="formHapus" method="POST" style="display: none;">
    <input type="hidden" name="id" id="hapus_id">
    <input type="hidden" name="hapus_bahan" value="1">
</form>

<script>
// =====================
// MODAL TAMBAH
// =====================
function openTambahModal() {
    document.getElementById('modalTambahBahan').classList.remove('hidden');
}

function closeTambahModal() {
    document.getElementById('modalTambahBahan').classList.add('hidden');
}

// =====================
// MODAL EDIT
// =====================
function openEditModal(bahan) {
    document.getElementById('edit_id').value = bahan.id;
    document.getElementById('edit_kode').value = bahan.kode;
    document.getElementById('edit_nama').value = bahan.nama;
    document.getElementById('edit_satuan_id').value = bahan.satuan_id;
    document.getElementById('edit_harga').value = bahan.harga;
    document.getElementById('edit_stok_minimum').value = bahan.stok_minimum;
    
    document.getElementById('modalEditBahan').classList.remove('hidden');
}

function closeEditModal() {
    document.getElementById('modalEditBahan').classList.add('hidden');
}

// =====================
// DELETE CONFIRM
// =====================
function confirmDelete(id, nama) {
    if (confirm(`Apakah Anda yakin ingin menonaktifkan bahan baku "${nama}"?\n\nData tidak akan dihapus permanen, hanya dinonaktifkan.`)) {
        document.getElementById('hapus_id').value = id;
        document.getElementById('formHapus').submit();
    }
}

// =====================
// UPDATE STOK MINIMUM DARI FORECAST
// =====================
function updateStokMinimumForecast(bahanId, forecastValue) {
    if (confirm(`Set stok minimum menjadi ${forecastValue.toLocaleString('id-ID')} (dari forecast 30 hari)?`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="update_stok_minimum_forecast" value="1">
            <input type="hidden" name="bahan_id" value="${bahanId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// =====================
// MODAL STOK HARIAN
// =====================
let currentHarga = 0;
let currentSatuan = '';
let currentIsiKemasan = 1;
let currentNamaKemasan = '';
let currentSatuanDasar = '';

function openStokModal(bahan) {
    // Set display info
    document.getElementById('stokModalTitle').textContent = 'Input Stok Harian - ' + bahan.nama;
    document.getElementById('stok_display_nama').textContent = bahan.nama;
    document.getElementById('stok_display_kode').textContent = bahan.kode;
    document.getElementById('stok_display_satuan').textContent = bahan.satuan_dasar || bahan.satuan_nama;
    document.getElementById('stok_display_harga').textContent = formatRupiah(bahan.harga);
    
    // Store for calculation
    currentHarga = parseFloat(bahan.harga);
    currentSatuan = bahan.satuan_nama;
    currentIsiKemasan = parseInt(bahan.isi_kemasan) || 1;
    currentNamaKemasan = bahan.nama_kemasan || 'kemasan';
    currentSatuanDasar = bahan.satuan_dasar || 'unit';
    
    // Set form values
    document.getElementById('stok_bahan_id').value = bahan.id;
    
    // Update labels
    updateLabels();
    
    // Konversi stok existing dari satuan dasar ke kemasan + sisa
    if (bahan.stok_harian_id) {
        // Ada data existing, konversi ke kemasan + sisa
        const stokAwal = parseInt(bahan.stok_awal) || 0;
        const stokMasuk = parseInt(bahan.stok_masuk) || 0;
        const stokTerpakai = parseInt(bahan.stok_terpakai) || 0;
        
        // Konversi stok awal
        const awalKemasan = Math.floor(stokAwal / currentIsiKemasan);
        const awalSisa = stokAwal % currentIsiKemasan;
        document.getElementById('stok_awal_kemasan').value = awalKemasan;
        document.getElementById('stok_awal_sisa').value = awalSisa;
        
        // Konversi stok masuk
        const masukKemasan = Math.floor(stokMasuk / currentIsiKemasan);
        const masukSisa = stokMasuk % currentIsiKemasan;
        document.getElementById('stok_masuk_kemasan').value = masukKemasan;
        document.getElementById('stok_masuk_sisa').value = masukSisa;
        
        // Konversi stok terpakai
        const terpakaiKemasan = Math.floor(stokTerpakai / currentIsiKemasan);
        const terpakaiSisa = stokTerpakai % currentIsiKemasan;
        document.getElementById('stok_terpakai_kemasan').value = terpakaiKemasan;
        document.getElementById('stok_terpakai_sisa').value = terpakaiSisa;
        
        document.getElementById('stok_keterangan').value = bahan.keterangan || '';
    } else {
        // Data baru, reset semua
        document.getElementById('stok_awal_kemasan').value = 0;
        document.getElementById('stok_awal_sisa').value = 0;
        document.getElementById('stok_masuk_kemasan').value = 0;
        document.getElementById('stok_masuk_sisa').value = 0;
        document.getElementById('stok_terpakai_kemasan').value = 0;
        document.getElementById('stok_terpakai_sisa').value = 0;
        document.getElementById('stok_keterangan').value = '';
    }
    
    // Calculate initial values
    hitungSisa();
    
    document.getElementById('modalStokHarian').classList.remove('hidden');
}

function closeStokModal() {
    document.getElementById('modalStokHarian').classList.add('hidden');
}

function updateLabels() {
    // Update all labels with kemasan and satuan names
    const kemasanLabels = ['label_kemasan_awal', 'label_kemasan_masuk', 'label_kemasan_terpakai'];
    const satuanLabels = ['label_satuan_awal', 'label_satuan_masuk', 'label_satuan_terpakai'];
    
    kemasanLabels.forEach(id => {
        document.getElementById(id).textContent = currentNamaKemasan;
    });
    
    satuanLabels.forEach(id => {
        document.getElementById(id).textContent = currentSatuanDasar;
    });
    
    // Update result labels
    document.getElementById('result_nama_kemasan').textContent = currentNamaKemasan;
    document.getElementById('result_satuan').textContent = currentSatuanDasar;
    document.getElementById('result_satuan_total').textContent = currentSatuanDasar;
}

// =====================
// HITUNG SISA STOK
// =====================
function hitungSisa() {
    // Ambil nilai input kemasan + sisa
    const awalKemasan = parseInt(document.getElementById('stok_awal_kemasan').value) || 0;
    const awalSisa = parseInt(document.getElementById('stok_awal_sisa').value) || 0;
    const masukKemasan = parseInt(document.getElementById('stok_masuk_kemasan').value) || 0;
    const masukSisa = parseInt(document.getElementById('stok_masuk_sisa').value) || 0;
    const terpakaiKemasan = parseInt(document.getElementById('stok_terpakai_kemasan').value) || 0;
    const terpakaiSisa = parseInt(document.getElementById('stok_terpakai_sisa').value) || 0;
    
    // Konversi ke satuan dasar
    const totalAwal = (awalKemasan * currentIsiKemasan) + awalSisa;
    const totalMasuk = (masukKemasan * currentIsiKemasan) + masukSisa;
    const totalTerpakai = (terpakaiKemasan * currentIsiKemasan) + terpakaiSisa;
    
    // Hitung sisa
    const totalSisa = totalAwal + totalMasuk - totalTerpakai;
    
    // Konversi sisa kembali ke kemasan + sisa
    const sisaKemasan = Math.floor(totalSisa / currentIsiKemasan);
    const sisaSatuan = totalSisa % currentIsiKemasan;
    
    // Hitung nilai bahan
    const nilaiBahan = totalSisa * currentHarga;
    
    // Update tampilan total per kategori
    document.getElementById('total_awal_display').textContent = 
        formatStokDisplay(totalAwal, awalKemasan, awalSisa);
    document.getElementById('total_masuk_display').textContent = 
        formatStokDisplay(totalMasuk, masukKemasan, masukSisa);
    document.getElementById('total_terpakai_display').textContent = 
        formatStokDisplay(totalTerpakai, terpakaiKemasan, terpakaiSisa);
    
    // Update calculation display
    document.getElementById('calc_awal').textContent = totalAwal + ' ' + currentSatuanDasar;
    document.getElementById('calc_masuk').textContent = totalMasuk + ' ' + currentSatuanDasar;
    document.getElementById('calc_terpakai').textContent = totalTerpakai + ' ' + currentSatuanDasar;
    
    // Update result display
    document.getElementById('result_kemasan').textContent = sisaKemasan.toLocaleString('id-ID');
    document.getElementById('result_sisa').textContent = sisaSatuan.toLocaleString('id-ID');
    document.getElementById('result_total').textContent = totalSisa.toLocaleString('id-ID');
    document.getElementById('result_nilai').textContent = formatRupiah(nilaiBahan);
}

function formatStokDisplay(total, kemasan, sisa) {
    if (kemasan > 0 && sisa > 0) {
        return `${kemasan} ${currentNamaKemasan} + ${sisa} ${currentSatuanDasar} = ${total} ${currentSatuanDasar}`;
    } else if (kemasan > 0) {
        return `${kemasan} ${currentNamaKemasan} = ${total} ${currentSatuanDasar}`;
    } else {
        return `${total} ${currentSatuanDasar}`;
    }
}

function formatRupiah(amount) {
    return 'Rp ' + parseFloat(amount).toLocaleString('id-ID', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    });
}

// =====================
// HELPER FUNCTIONS FOR ADD/EDIT MODAL
// =====================
function updateKemasanDefaults(mode) {
    const jenisBahan = document.getElementById(mode + '_jenis_bahan').value;
    
    let satuanDasar, namaKemasan, isiKemasan;
    
    switch(jenisBahan) {
        case 'padat':
            satuanDasar = 'gram';
            namaKemasan = 'kg';
            isiKemasan = 1000;
            break;
        case 'cair':
            satuanDasar = 'ml';
            namaKemasan = 'botol';
            isiKemasan = 750;
            break;
        case 'unit':
            satuanDasar = 'pcs';
            namaKemasan = 'pack';
            isiKemasan = 1;
            break;
        default:
            return;
    }
    
    // Update fields
    document.getElementById(mode + '_nama_kemasan').value = namaKemasan;
    document.getElementById(mode + '_isi_kemasan').value = isiKemasan;
    document.getElementById(mode + '_satuan_display').textContent = satuanDasar;
    document.getElementById(mode + '_harga_satuan').textContent = satuanDasar;
}

function hitungHargaKemasan(mode) {
    const hargaSatuan = parseFloat(document.getElementById(mode + '_harga').value) || 0;
    const isiKemasan = parseInt(document.getElementById(mode + '_isi_kemasan').value) || 1;
    const hargaKemasan = hargaSatuan * isiKemasan;
    
    // Auto-fill harga kemasan jika kosong
    const hargaKemasanInput = document.getElementById(mode + '_harga_kemasan');
    if (!hargaKemasanInput.value || hargaKemasanInput.value == 0) {
        hargaKemasanInput.placeholder = formatRupiah(hargaKemasan);
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
