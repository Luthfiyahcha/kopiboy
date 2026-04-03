<?php
$pageTitle = 'Kelola User';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';

checkRole([ROLE_ADMIN_PUSAT]);

$db = db();
$auth = new Auth();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $result = $auth->register([
            'nama' => sanitize($_POST['nama']),
            'email' => sanitize($_POST['email']),
            'username' => sanitize($_POST['username']),
            'password' => $_POST['password'],
            'role' => $_POST['role'],
            'cabang_id' => $_POST['cabang_id'] ?: null,
            'mitra_id' => $_POST['mitra_id'] ?: null
        ]);
        
        if ($result['success']) {
            alert('User berhasil ditambahkan');
        } else {
            alert($result['message'], 'error');
        }
    } elseif ($action === 'update_status') {
        $auth->updateStatus($_POST['user_id'], $_POST['status']);
        alert('Status user berhasil diperbarui');
    } elseif ($action === 'reset_password') {
        $auth->resetPassword($_POST['user_id'], $_POST['new_password']);
        alert('Password berhasil direset');
    }
    
    redirect('admin-pusat/users.php');
}

// Get all users
$stmt = $db->query("
    SELECT u.*, c.nama as cabang_nama, m.nama as mitra_nama
    FROM users u
    LEFT JOIN cabang c ON u.cabang_id = c.id
    LEFT JOIN mitra m ON u.mitra_id = m.id
    WHERE u.role != 'owner'
    ORDER BY u.role, u.nama
");
$userList = $stmt->fetchAll();

// Get cabang & mitra for dropdowns
$cabangList = $db->query("SELECT * FROM cabang WHERE status = 'aktif' ORDER BY nama")->fetchAll();
$mitraList = $db->query("SELECT * FROM mitra WHERE status = 'aktif' ORDER BY nama")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="flex items-center justify-between mb-6">
    <div>
        <p class="text-gray-600">Kelola akun pengguna sistem</p>
    </div>
    <button onclick="openModal('create')" class="bg-amber-600 hover:bg-amber-700 text-white px-4 py-2 rounded-lg font-medium flex items-center">
        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
        </svg>
        Tambah User
    </button>
</div>

<!-- Filter by Role -->
<div class="mb-6 flex flex-wrap gap-2">
    <button onclick="filterRole('')" class="filter-btn px-4 py-2 rounded-lg text-sm font-medium bg-amber-600 text-white" data-role="">
        Semua
    </button>
    <button onclick="filterRole('admin_pusat')" class="filter-btn px-4 py-2 rounded-lg text-sm font-medium bg-gray-100 text-gray-700 hover:bg-gray-200" data-role="admin_pusat">
        Admin Pusat
    </button>
    <button onclick="filterRole('admin_cabang')" class="filter-btn px-4 py-2 rounded-lg text-sm font-medium bg-gray-100 text-gray-700 hover:bg-gray-200" data-role="admin_cabang">
        Admin Cabang
    </button>
    <button onclick="filterRole('mitra')" class="filter-btn px-4 py-2 rounded-lg text-sm font-medium bg-gray-100 text-gray-700 hover:bg-gray-200" data-role="mitra">
        Mitra
    </button>
    <button onclick="filterRole('penjual')" class="filter-btn px-4 py-2 rounded-lg text-sm font-medium bg-gray-100 text-gray-700 hover:bg-gray-200" data-role="penjual">
        Penjual
    </button>
</div>

<!-- Users Table -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Role</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cabang/Mitra</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Login Terakhir</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($userList as $user): ?>
                <tr class="hover:bg-gray-50 user-row" data-role="<?= $user['role'] ?>">
                    <td class="px-6 py-4">
                        <div class="flex items-center">
                            <div class="w-10 h-10 rounded-full bg-amber-100 flex items-center justify-center text-amber-600 font-semibold">
                                <?= strtoupper(substr($user['nama'], 0, 1)) ?>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm font-medium text-gray-900"><?= htmlspecialchars($user['nama']) ?></p>
                                <p class="text-xs text-gray-500">@<?= htmlspecialchars($user['username']) ?></p>
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-4 text-sm text-gray-600"><?= htmlspecialchars($user['email']) ?></td>
                    <td class="px-6 py-4">
                        <span class="px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-700">
                            <?= ucfirst(str_replace('_', ' ', $user['role'])) ?>
                        </span>
                    </td>
                    <td class="px-6 py-4 text-sm text-gray-600">
                        <?= htmlspecialchars($user['cabang_nama'] ?? $user['mitra_nama'] ?? '-') ?>
                    </td>
                    <td class="px-6 py-4">
                        <span class="px-2 py-1 rounded-full text-xs font-medium <?= $user['status'] === 'aktif' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                            <?= ucfirst($user['status']) ?>
                        </span>
                    </td>
                    <td class="px-6 py-4 text-sm text-gray-500">
                        <?= $user['last_login'] ? formatTanggal($user['last_login'], 'd M Y H:i') : '-' ?>
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex space-x-2">
                            <button onclick='toggleStatus(<?= $user["id"] ?>, "<?= $user["status"] === "aktif" ? "nonaktif" : "aktif" ?>")' 
                                class="text-sm font-medium <?= $user['status'] === 'aktif' ? 'text-red-600 hover:text-red-700' : 'text-green-600 hover:text-green-700' ?>">
                                <?= $user['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?>
                            </button>
                            <button onclick='openResetModal(<?= $user["id"] ?>, "<?= htmlspecialchars($user["nama"]) ?>")' 
                                class="text-amber-600 hover:text-amber-700 font-medium text-sm">
                                Reset Password
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Create User -->
<div id="modal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-black opacity-50" onclick="closeModal()"></div>
    <div class="absolute inset-0 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-md relative max-h-[90vh] overflow-y-auto">
            <div class="p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Tambah User Baru</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="create">
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Nama Lengkap</label>
                        <input type="text" name="nama" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                        <input type="email" name="email" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Username</label>
                        <input type="text" name="username" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Password</label>
                        <input type="password" name="password" required minlength="6"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Role</label>
                        <select name="role" id="roleSelect" required onchange="toggleAssignment()"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                            <option value="admin_pusat">Admin Pusat</option>
                            <option value="admin_cabang">Admin Cabang</option>
                            <option value="mitra">Mitra</option>
                            <option value="penjual">Penjual</option>
                        </select>
                    </div>
                    
                    <div id="cabangField" class="mb-4 hidden">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Pilih Cabang</label>
                        <select name="cabang_id"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                            <option value="">-- Pilih Cabang --</option>
                            <?php foreach ($cabangList as $cabang): ?>
                            <option value="<?= $cabang['id'] ?>"><?= htmlspecialchars($cabang['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div id="mitraField" class="mb-4 hidden">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Pilih Mitra</label>
                        <select name="mitra_id"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                            <option value="">-- Pilih Mitra --</option>
                            <?php foreach ($mitraList as $mitra): ?>
                            <option value="<?= $mitra['id'] ?>"><?= htmlspecialchars($mitra['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="flex space-x-3">
                        <button type="button" onclick="closeModal()" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg font-medium">
                            Batal
                        </button>
                        <button type="submit" class="flex-1 bg-amber-600 hover:bg-amber-700 text-white px-4 py-2 rounded-lg font-medium">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Reset Password -->
<div id="resetModal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-black opacity-50" onclick="closeResetModal()"></div>
    <div class="absolute inset-0 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-sm relative p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Reset Password</h3>
            <p class="text-gray-600 mb-4">Reset password untuk <strong id="resetUserName"></strong></p>
            <form method="POST">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="user_id" id="resetUserId">
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Password Baru</label>
                    <input type="password" name="new_password" required minlength="6"
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                </div>
                
                <div class="flex space-x-3">
                    <button type="button" onclick="closeResetModal()" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg font-medium">
                        Batal
                    </button>
                    <button type="submit" class="flex-1 bg-amber-600 hover:bg-amber-700 text-white px-4 py-2 rounded-lg font-medium">
                        Reset
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Hidden form for status toggle -->
<form id="statusForm" method="POST" class="hidden">
    <input type="hidden" name="action" value="update_status">
    <input type="hidden" name="user_id" id="statusUserId">
    <input type="hidden" name="status" id="statusValue">
</form>

<script>
function openModal(mode) {
    document.getElementById('modal').classList.remove('hidden');
    toggleAssignment();
}

function closeModal() {
    document.getElementById('modal').classList.add('hidden');
}

function toggleAssignment() {
    const role = document.getElementById('roleSelect').value;
    document.getElementById('cabangField').classList.add('hidden');
    document.getElementById('mitraField').classList.add('hidden');
    
    if (role === 'admin_cabang' || role === 'penjual') {
        document.getElementById('cabangField').classList.remove('hidden');
    } else if (role === 'mitra') {
        document.getElementById('mitraField').classList.remove('hidden');
    }
}

function openResetModal(userId, userName) {
    document.getElementById('resetUserId').value = userId;
    document.getElementById('resetUserName').textContent = userName;
    document.getElementById('resetModal').classList.remove('hidden');
}

function closeResetModal() {
    document.getElementById('resetModal').classList.add('hidden');
}

function toggleStatus(userId, newStatus) {
    if (confirm('Yakin ingin mengubah status user ini?')) {
        document.getElementById('statusUserId').value = userId;
        document.getElementById('statusValue').value = newStatus;
        document.getElementById('statusForm').submit();
    }
}

function filterRole(role) {
    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.classList.remove('bg-amber-600', 'text-white');
        btn.classList.add('bg-gray-100', 'text-gray-700');
    });
    
    document.querySelector(`.filter-btn[data-role="${role}"]`).classList.remove('bg-gray-100', 'text-gray-700');
    document.querySelector(`.filter-btn[data-role="${role}"]`).classList.add('bg-amber-600', 'text-white');
    
    document.querySelectorAll('.user-row').forEach(row => {
        if (role === '' || row.dataset.role === role) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
