<?php
/**
 * Application Configuration
 * KopiBoy - Sistem Informasi Monitoring Penjualan
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Application settings
define('APP_NAME', 'KopiBoy');
define('APP_VERSION', '1.0.0');

// Deteksi apakah dijalankan di localhost atau server online InfinityFree
if (isset($_SERVER['HTTP_HOST']) && ($_SERVER['HTTP_HOST'] === 'localhost' || $_SERVER['HTTP_HOST'] === '127.0.0.1')) {
    define('APP_URL', 'http://localhost/kopiboy');
} else {
    define('APP_URL', 'http://kopiboy-system.ct.ws');
}

// Timezone
date_default_timezone_set('Asia/Jakarta');

// Include database
require_once __DIR__ . '/database.php';

// Role constants
define('ROLE_OWNER', 'owner');
define('ROLE_ADMIN_PUSAT', 'admin_pusat');
define('ROLE_ADMIN_CABANG', 'admin_cabang');
define('ROLE_MITRA', 'mitra');
define('ROLE_PENJUAL', 'penjual');

// Status constants
define('STATUS_AKTIF', 'aktif');
define('STATUS_NONAKTIF', 'nonaktif');

// Pesanan status
define('PESANAN_MENUNGGU', 'menunggu');
define('PESANAN_DISETUJUI', 'disetujui');
define('PESANAN_DITOLAK', 'ditolak');
define('PESANAN_SELESAI', 'selesai');

// Helper functions
function redirect($url) {
    header("Location: " . APP_URL . "/" . $url);
    exit;
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function checkLogin() {
    if (!isLoggedIn()) {
        redirect('login.php');
    }
}

function checkRole($allowedRoles) {
    checkLogin();
    if (!in_array($_SESSION['role'], $allowedRoles)) {
        redirect('403.php');
    }
}

function currentUser() {
    if (!isLoggedIn()) return null;
    return [
        'id' => $_SESSION['user_id'],
        'nama' => $_SESSION['nama'],
        'email' => $_SESSION['email'],
        'role' => $_SESSION['role'],
        'cabang_id' => $_SESSION['cabang_id'] ?? null,
        'mitra_id' => $_SESSION['mitra_id'] ?? null
    ];
}

function formatRupiah($number) {
    return 'Rp ' . number_format($number, 0, ',', '.');
}

function formatTanggal($date, $format = 'd M Y') {
    return date($format, strtotime($date));
}

function generateKode($prefix, $lastNumber) {
    $date = date('Ym');
    $number = str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
    return $prefix . '-' . $date . '-' . $number;
}

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function alert($message, $type = 'success') {
    $_SESSION['alert'] = [
        'message' => $message,
        'type' => $type
    ];
}

function showAlert() {
    if (isset($_SESSION['alert'])) {
        $alert = $_SESSION['alert'];
        unset($_SESSION['alert']);
        $bgColor = $alert['type'] === 'success' ? 'bg-green-100 border-green-400 text-green-700' : 
                  ($alert['type'] === 'error' ? 'bg-red-100 border-red-400 text-red-700' : 
                  'bg-yellow-100 border-yellow-400 text-yellow-700');
        return "<div class='border px-4 py-3 rounded relative mb-4 {$bgColor}' role='alert'>
                    <span class='block sm:inline'>{$alert['message']}</span>
                </div>";
    }
    return '';
}

// ============================================
// DATA ISOLATION & RBAC FUNCTIONS
// ============================================

/**
 * Get cabang_id filter for current user
 * Returns cabang_id for admin_cabang and penjual, null for others
 */
function getCabangIdFilter() {
    if (!isLoggedIn()) return null;
    
    $role = $_SESSION['role'];
    if ($role === ROLE_ADMIN_CABANG || $role === ROLE_PENJUAL) {
        return $_SESSION['cabang_id'] ?? null;
    }
    
    return null;
}

/**
 * Get mitra_id filter for current user
 * Returns mitra_id for mitra role, null for others
 */
function getMitraIdFilter() {
    if (!isLoggedIn()) return null;
    
    if ($_SESSION['role'] === ROLE_MITRA) {
        return $_SESSION['mitra_id'] ?? null;
    }
    
    return null;
}

/**
 * Get user_id filter for current user
 * Returns user_id for penjual role, null for others
 */
function getUserIdFilter() {
    if (!isLoggedIn()) return null;
    
    if ($_SESSION['role'] === ROLE_PENJUAL) {
        return $_SESSION['user_id'];
    }
    
    return null;
}

/**
 * Check if current user can access specific cabang
 */
function canAccessCabang($cabangId) {
    if (!isLoggedIn()) return false;
    
    $role = $_SESSION['role'];
    
    // Owner and Admin Pusat can access all cabang
    if ($role === ROLE_OWNER || $role === ROLE_ADMIN_PUSAT) {
        return true;
    }
    
    // Admin Cabang and Penjual can only access their own cabang
    if ($role === ROLE_ADMIN_CABANG || $role === ROLE_PENJUAL) {
        return $_SESSION['cabang_id'] == $cabangId;
    }
    
    // Mitra cannot access cabang data
    return false;
}

/**
 * Check if current user can access specific mitra
 */
function canAccessMitra($mitraId) {
    if (!isLoggedIn()) return false;
    
    $role = $_SESSION['role'];
    
    // Only mitra can access their own data
    if ($role === ROLE_MITRA) {
        return $_SESSION['mitra_id'] == $mitraId;
    }
    
    // Owner and Admin Pusat CANNOT access mitra transaction data
    // They can only manage mitra accounts, not see transactions
    return false;
}

/**
 * Check if current user can see mitra sales data
 * Owner and Admin Pusat CANNOT see mitra sales
 */
function canSeeMitraSales() {
    if (!isLoggedIn()) return false;
    
    $role = $_SESSION['role'];
    
    // ONLY mitra can see their own sales
    return $role === ROLE_MITRA;
}

/**
 * Get SQL WHERE clause for penjualan filtering based on role
 * Returns array with 'clause' and 'params'
 */
function getPenjualanWhereClause($additionalWhere = '') {
    if (!isLoggedIn()) {
        return ['clause' => 'WHERE 1=0', 'params' => []];
    }
    
    $role = $_SESSION['role'];
    $where = [];
    $params = [];
    
    switch ($role) {
        case ROLE_OWNER:
        case ROLE_ADMIN_PUSAT:
            // Can see all GEROBAK sales, NOT mitra
            $where[] = "tipe_penjual = 'gerobak'";
            break;
            
        case ROLE_ADMIN_CABANG:
            // Can only see their cabang's sales
            $cabangId = $_SESSION['cabang_id'] ?? null;
            if (!$cabangId) {
                return ['clause' => 'WHERE 1=0', 'params' => []];
            }
            $where[] = "tipe_penjual = 'gerobak' AND gerobak_id IN (SELECT id FROM gerobak WHERE cabang_id = ?)";
            $params[] = $cabangId;
            break;
            
        case ROLE_MITRA:
            // Can only see their own sales
            $mitraId = $_SESSION['mitra_id'] ?? null;
            if (!$mitraId) {
                return ['clause' => 'WHERE 1=0', 'params' => []];
            }
            $where[] = "tipe_penjual = 'mitra' AND mitra_id = ?";
            $params[] = $mitraId;
            break;
            
        case ROLE_PENJUAL:
            // Can only see their own sales
            $userId = $_SESSION['user_id'];
            $where[] = "user_id = ?";
            $params[] = $userId;
            break;
            
        default:
            return ['clause' => 'WHERE 1=0', 'params' => []];
    }
    
    if ($additionalWhere) {
        $where[] = $additionalWhere;
    }
    
    $clause = 'WHERE ' . implode(' AND ', $where);
    
    return ['clause' => $clause, 'params' => $params];
}

/**
 * Validate that current user has required cabang_id or mitra_id
 * Dies with error message if validation fails
 */
function validateUserRelation() {
    if (!isLoggedIn()) {
        die('Anda harus login terlebih dahulu');
    }
    
    $role = $_SESSION['role'];
    
    if ($role === ROLE_ADMIN_CABANG || $role === ROLE_PENJUAL) {
        if (empty($_SESSION['cabang_id'])) {
            die('Akun Anda belum terhubung dengan cabang. Silakan hubungi administrator.');
        }
    }
    
    if ($role === ROLE_MITRA) {
        if (empty($_SESSION['mitra_id'])) {
            die('Akun Anda belum terhubung dengan mitra. Silakan hubungi administrator.');
        }
    }
}

/**
 * Check if current user can manage users (create/edit/delete)
 */
function canManageUsers() {
    if (!isLoggedIn()) return false;
    return $_SESSION['role'] === ROLE_ADMIN_PUSAT;
}

/**
 * Get allowed cabang IDs for current user
 * Returns array of cabang IDs or null for all
 */
function getAllowedCabangIds() {
    if (!isLoggedIn()) return [];
    
    $role = $_SESSION['role'];
    
    if ($role === ROLE_OWNER || $role === ROLE_ADMIN_PUSAT) {
        // Can access all cabang
        return null; // null means all
    }
    
    if ($role === ROLE_ADMIN_CABANG || $role === ROLE_PENJUAL) {
        $cabangId = $_SESSION['cabang_id'] ?? null;
        return $cabangId ? [$cabangId] : [];
    }
    
    return [];
}
