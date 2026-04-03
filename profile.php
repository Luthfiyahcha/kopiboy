<?php
require_once 'config/config.php';
require_once 'includes/auth.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

// Get user data
$pdo = db();
$stmt = $pdo->prepare("SELECT u.*, c.nama as nama_cabang FROM users u LEFT JOIN cabang c ON u.cabang_id = c.id WHERE u.id = ?");
$stmt->execute([$user_id]);
$user_data = $stmt->fetch();

// Determine redirect URL based on role
$dashboard_url = match($user_role) {
    ROLE_OWNER => 'owner/dashboard.php',
    ROLE_ADMIN_PUSAT => 'admin-pusat/dashboard.php',
    ROLE_ADMIN_CABANG => 'admin-cabang/dashboard.php',
    ROLE_MITRA => 'mitra/dashboard.php',
    ROLE_PENJUAL => 'penjual/dashboard.php',
    default => 'index.php'
};

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $nama = sanitize($_POST['nama']);
        $email = sanitize($_POST['email']);
        $telepon = sanitize($_POST['telepon']);
        
        // Check email unique
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $check->execute([$email, $user_id]);
        
        if ($check->fetch()) {
            alert("Email sudah digunakan oleh akun lain", "error");
        } else {
            $update = $pdo->prepare("UPDATE users SET nama = ?, email = ?, telepon = ? WHERE id = ?");
            $update->execute([$nama, $email, $telepon, $user_id]);
            $_SESSION['nama'] = $nama;
            $_SESSION['email'] = $email;
            alert("Profil berhasil diperbarui");
        }
    } elseif ($action === 'change_password') {
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];
        
        if (!password_verify($current, $user_data['password'])) {
            alert("Password saat ini salah", "error");
        } elseif ($new !== $confirm) {
            alert("Konfirmasi password tidak cocok", "error");
        } elseif (strlen($new) < 6) {
            alert("Password minimal 6 karakter", "error");
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $update = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $update->execute([$hash, $user_id]);
            alert("Password berhasil diubah");
        }
    }
    
    header("Location: profile.php");
    exit;
}

$pageTitle = "Pengaturan Akun";
include 'includes/header.php';
?>

<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
    <div>
        <h1 class="text-2xl font-bold text-gray-800">Pengaturan Akun</h1>
        <p class="text-gray-500">Kelola informasi profil dan keamanan akun Anda</p>
    </div>
    <a href="<?= APP_URL ?>/<?= $dashboard_url ?>" class="inline-flex items-center px-4 py-2 bg-white border border-gray-200 rounded-xl text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors shadow-sm">
        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
        </svg>
        Kembali ke Dashboard
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- Profile Info -->
    <div class="lg:col-span-2">
        <div class="modern-card p-6 h-full">
            <div class="flex items-center gap-3 mb-6">
                <div class="w-10 h-10 rounded-full bg-amber-100 flex items-center justify-center text-amber-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-gray-800">Informasi Profil</h3>
            </div>
            
            <form method="POST" class="space-y-6">
                <input type="hidden" name="action" value="update_profile">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Nama Lengkap</label>
                        <input type="text" name="nama" class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:ring-2 focus:ring-amber-500 focus:border-transparent transition-all outline-none" value="<?= htmlspecialchars($user_data['nama']) ?>" required>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Alamat Email</label>
                        <input type="email" name="email" class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:ring-2 focus:ring-amber-500 focus:border-transparent transition-all outline-none" value="<?= htmlspecialchars($user_data['email']) ?>" required>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Nomor Telepon</label>
                        <input type="text" name="telepon" class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:ring-2 focus:ring-amber-500 focus:border-transparent transition-all outline-none" value="<?= htmlspecialchars($user_data['telepon'] ?? '') ?>" placeholder="Contoh: 08123456789">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Username</label>
                        <input type="text" class="w-full px-4 py-3 rounded-xl border border-gray-100 bg-gray-50 text-gray-500 cursor-not-allowed outline-none" value="<?= htmlspecialchars($user_data['username']) ?>" disabled>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Role Akses</label>
                        <input type="text" class="w-full px-4 py-3 rounded-xl border border-gray-100 bg-gray-50 text-gray-500 cursor-not-allowed outline-none" value="<?= ucwords(str_replace('_', ' ', $user_data['role'])) ?>" disabled>
                    </div>
                    
                    <?php if ($user_data['nama_cabang']): ?>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Cabang / Lokasi</label>
                        <input type="text" class="w-full px-4 py-3 rounded-xl border border-gray-100 bg-gray-50 text-gray-500 cursor-not-allowed outline-none" value="<?= htmlspecialchars($user_data['nama_cabang']) ?>" disabled>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="flex justify-end pt-4">
                    <button type="submit" class="btn-modern btn-primary inline-flex items-center">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Change Password -->
    <div class="lg:col-span-1">
        <div class="modern-card p-6 border-amber-100 bg-amber-50/30">
            <div class="flex items-center gap-3 mb-6">
                <div class="w-10 h-10 rounded-full bg-orange-100 flex items-center justify-center text-orange-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-gray-800">Keamanan</h3>
            </div>
            
            <form method="POST" class="space-y-5">
                <input type="hidden" name="action" value="change_password">
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Password Saat Ini</label>
                    <input type="password" name="current_password" class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:ring-2 focus:ring-orange-500 focus:border-transparent transition-all outline-none" required>
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Password Baru</label>
                    <input type="password" name="new_password" class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:ring-2 focus:ring-orange-500 focus:border-transparent transition-all outline-none" minlength="6" required>
                    <p class="mt-1 text-xs text-gray-500">Minimal 6 karakter kombinasi.</p>
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Konfirmasi Password Baru</label>
                    <input type="password" name="confirm_password" class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:ring-2 focus:ring-orange-500 focus:border-transparent transition-all outline-none" required>
                </div>
                
                <div class="pt-2">
                    <button type="submit" class="w-full py-4 bg-charcoal text-white rounded-xl font-bold hover:bg-black transition-all shadow-lg flex items-center justify-center gap-2" 
                            style="background-color: var(--accent-charcoal);">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path>
                        </svg>
                        Ubah Password
                    </button>
                </div>
            </form>
        </div>

        <div class="mt-6 p-4 bg-blue-50 border border-blue-100 rounded-xl">
            <div class="flex gap-3">
                <svg class="w-5 h-5 text-blue-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <p class="text-xs text-blue-700 leading-relaxed">
                    <strong>Tip Keamanan:</strong> Gunakan password yang unik dan sulit ditebak. Jangan bagikan informasi akun Anda kepada siapapun termasuk staf pusat.
                </p>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
