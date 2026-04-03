<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'] ?? '';

if (!function_exists('modernMenuItem')) {
    function modernMenuItem($href, $icon, $text, $currentPage) {
        $baseName = str_replace('.php', '', basename($href));
        $isActive = preg_match('/^' . preg_quote($baseName, '/') . '(\-.*)?\.php$/', $currentPage);
        $activeClass = $isActive ? 'active' : '';
        return "
        <a href='" . APP_URL . "/{$href}' class='premium-nav-item {$activeClass}' style='display:flex; align-items:center;'>
            <div style='width:24px; height:24px; display:flex; align-items:center; justify-content:center; flex-shrink:0;'>{$icon}</div>
            <span style='margin-left:4px;'>{$text}</span>
        </a>";
    }
}

// Modern SVG Icons
$dashboardIcon = '<svg class="w-full h-full" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>';
$reportIcon = '<svg class="w-full h-full" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>';
$forecastIcon = '<svg class="w-full h-full" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>';
$orderIcon = '<svg class="w-full h-full" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>';
$branchIcon = '<svg class="w-full h-full" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>';
$productIcon = '<svg class="w-full h-full" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>';
$stockIcon = '<svg class="w-full h-full" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 010 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"></path></svg>';
$userIcon = '<svg class="w-full h-full" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>';
$saleIcon = '<svg class="w-full h-full" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>';
$historyIcon = '<svg class="w-full h-full" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>';

$settingsIcon = '<svg class="w-full h-full" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>';

// Menu berdasarkan role dengan sections
switch ($role) {
    case ROLE_OWNER:
        echo "<div style='padding:15px 24px 5px; font-size:12px; color:rgba(255,255,255,0.4); text-transform:uppercase; letter-spacing:1px; margin-top:10px;'>Main</div>";
        echo modernMenuItem('owner/dashboard.php', $dashboardIcon, 'Dashboard', $currentPage);
        echo modernMenuItem('owner/data-penjual.php', $userIcon, 'Data Penjual', $currentPage);
        
        echo "<div style='padding:15px 24px 5px; font-size:12px; color:rgba(255,255,255,0.4); text-transform:uppercase; letter-spacing:1px; margin-top:5px;'>Reports</div>";
        echo modernMenuItem('owner/laporan.php', $reportIcon, 'Laporan Bisnis', $currentPage);
        echo modernMenuItem('owner/data-penjualan.php', $saleIcon, 'Data Penjualan', $currentPage);
        echo modernMenuItem('owner/forecast.php', $forecastIcon, 'Forecast', $currentPage);
        break;

    case ROLE_ADMIN_PUSAT:
        echo "<div style='padding:15px 24px 5px; font-size:12px; color:rgba(255,255,255,0.4); text-transform:uppercase; letter-spacing:1px; margin-top:10px;'>Main</div>";
        echo modernMenuItem('admin-pusat/dashboard.php', $dashboardIcon, 'Dashboard', $currentPage);
        echo modernMenuItem('admin-pusat/pesanan-stok.php', $orderIcon, 'Pesanan Stok', $currentPage);
        
        echo "<div style='padding:15px 24px 5px; font-size:12px; color:rgba(255,255,255,0.4); text-transform:uppercase; letter-spacing:1px; margin-top:5px;'>Management</div>";
        echo modernMenuItem('admin-pusat/cabang.php', $branchIcon, 'Kelola Cabang', $currentPage);
        echo modernMenuItem('admin-pusat/produk.php', $productIcon, 'Kelola Produk', $currentPage);
        echo modernMenuItem('admin-pusat/bahan-baku.php', $productIcon, 'Bahan Baku', $currentPage);
        echo modernMenuItem('admin-pusat/stok-pusat.php', $stockIcon, 'Stok Pusat', $currentPage);
        echo modernMenuItem('admin-pusat/users.php', $userIcon, 'Kelola User', $currentPage);
        
        echo "<div style='padding:15px 24px 5px; font-size:12px; color:rgba(255,255,255,0.4); text-transform:uppercase; letter-spacing:1px; margin-top:5px;'>Analytics</div>";
        echo modernMenuItem('admin-pusat/forecast.php', $forecastIcon, 'Forecast Stok', $currentPage);
        echo modernMenuItem('admin-pusat/laporan.php', $reportIcon, 'Laporan', $currentPage);
        echo modernMenuItem('admin-pusat/data-penjualan.php', $saleIcon, 'Data Penjualan', $currentPage);
        break;

    case ROLE_ADMIN_CABANG:
        echo "<div style='padding:15px 24px 5px; font-size:12px; color:rgba(255,255,255,0.4); text-transform:uppercase; letter-spacing:1px; margin-top:10px;'>Main</div>";
        echo modernMenuItem('admin-cabang/dashboard.php', $dashboardIcon, 'Dashboard', $currentPage);
        echo modernMenuItem('admin-cabang/gerobak.php', $branchIcon, 'Kelola Gerobak', $currentPage);
        
        echo "<div style='padding:15px 24px 5px; font-size:12px; color:rgba(255,255,255,0.4); text-transform:uppercase; letter-spacing:1px; margin-top:5px;'>Operations</div>";
        echo modernMenuItem('admin-cabang/stok-cabang.php', $stockIcon, 'Stok Cabang', $currentPage);
        echo modernMenuItem('admin-cabang/stok-harian.php', $historyIcon, 'Stok Harian (Opname)', $currentPage);
        echo modernMenuItem('admin-cabang/penjualan.php', $saleIcon, 'Penjualan', $currentPage);
        echo modernMenuItem('admin-cabang/laporan.php', $reportIcon, 'Laporan', $currentPage);
        break;

    case ROLE_MITRA:
        echo "<div style='padding:15px 24px 5px; font-size:12px; color:rgba(255,255,255,0.4); text-transform:uppercase; letter-spacing:1px; margin-top:10px;'>Main</div>";
        echo modernMenuItem('mitra/dashboard.php', $dashboardIcon, 'Dashboard', $currentPage);
        echo modernMenuItem('mitra/input-penjualan.php', $saleIcon, 'Input Penjualan', $currentPage);
        echo modernMenuItem('mitra/riwayat-penjualan.php', $historyIcon, 'Riwayat', $currentPage);
        
        echo "<div style='padding:15px 24px 5px; font-size:12px; color:rgba(255,255,255,0.4); text-transform:uppercase; letter-spacing:1px; margin-top:5px;'>Inventory</div>";
        echo modernMenuItem('mitra/stok-mitra.php', $stockIcon, 'Stok Bahan', $currentPage);
        echo modernMenuItem('mitra/stok-harian.php', $historyIcon, 'Stok Harian (Opname)', $currentPage);
        echo modernMenuItem('mitra/pesanan-stok.php', $orderIcon, 'Pesanan Stok', $currentPage);
        echo modernMenuItem('mitra/laporan.php', $reportIcon, 'Laporan', $currentPage);
        break;

    case ROLE_PENJUAL:
        echo "<div style='padding:15px 24px 5px; font-size:12px; color:rgba(255,255,255,0.4); text-transform:uppercase; letter-spacing:1px; margin-top:10px;'>Main</div>";
        echo modernMenuItem('penjual/dashboard.php', $dashboardIcon, 'Dashboard', $currentPage);
        echo modernMenuItem('penjual/input-penjualan.php', $saleIcon, 'Input Penjualan', $currentPage);
        
        echo "<div style='padding:15px 24px 5px; font-size:12px; color:rgba(255,255,255,0.4); text-transform:uppercase; letter-spacing:1px; margin-top:5px;'>History</div>";
        echo modernMenuItem('penjual/riwayat-penjualan.php', $historyIcon, 'Riwayat', $currentPage);
        echo modernMenuItem('penjual/stok.php', $stockIcon, 'Stok', $currentPage);
        break;
}

// Global Account Section for all roles
echo "<div style='padding:15px 24px 5px; font-size:12px; color:rgba(255,255,255,0.4); text-transform:uppercase; letter-spacing:1px; margin-top:5px;'>Account</div>";
echo modernMenuItem('profile.php', $settingsIcon, 'Pengaturan Akun', $currentPage);
?>
