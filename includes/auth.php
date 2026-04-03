<?php
/**
 * Authentication Functions
 * KopiBoy - Sistem Informasi Monitoring Penjualan
 */

require_once __DIR__ . '/../config/config.php';

class Auth {
    private $db;

    public function __construct() {
        $this->db = db();
    }

    public function login($email, $password) {
        try {
            $stmt = $this->db->prepare("
                SELECT u.*, c.nama as cabang_nama, m.nama as mitra_nama 
                FROM users u 
                LEFT JOIN cabang c ON u.cabang_id = c.id 
                LEFT JOIN mitra m ON u.mitra_id = m.id 
                WHERE u.email = ? AND u.status = 'aktif'
            ");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                // Set session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['nama'] = $user['nama'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['cabang_id'] = $user['cabang_id'];
                $_SESSION['mitra_id'] = $user['mitra_id'];
                $_SESSION['cabang_nama'] = $user['cabang_nama'];
                $_SESSION['mitra_nama'] = $user['mitra_nama'];

                // Update last login
                $this->updateLastLogin($user['id']);

                // Log aktivitas
                $this->logActivity($user['id'], 'login', 'auth', 'User login berhasil');

                return ['success' => true, 'role' => $user['role']];
            }

            return ['success' => false, 'message' => 'Email atau password salah'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Terjadi kesalahan sistem'];
        }
    }

    public function logout() {
        if (isset($_SESSION['user_id'])) {
            $this->logActivity($_SESSION['user_id'], 'logout', 'auth', 'User logout');
        }
        session_destroy();
        return true;
    }

    public function register($data) {
        try {
            // Check if email or username exists
            $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
            $stmt->execute([$data['email'], $data['username']]);
            if ($stmt->fetch()) {
                return ['success' => false, 'message' => 'Email atau username sudah digunakan'];
            }

            // Hash password
            $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);

            // Insert user
            $stmt = $this->db->prepare("
                INSERT INTO users (nama, email, username, password, role, cabang_id, mitra_id, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 'aktif')
            ");
            $stmt->execute([
                $data['nama'],
                $data['email'],
                $data['username'],
                $hashedPassword,
                $data['role'],
                $data['cabang_id'] ?: null,
                $data['mitra_id'] ?: null
            ]);

            $userId = $this->db->lastInsertId();

            // Log aktivitas
            if (isset($_SESSION['user_id'])) {
                $this->logActivity($_SESSION['user_id'], 'create', 'users', "Membuat user baru: {$data['email']}");
            }

            return ['success' => true, 'user_id' => $userId];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal membuat akun: ' . $e->getMessage()];
        }
    }

    public function resetPassword($userId, $newPassword) {
        try {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $this->db->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashedPassword, $userId]);

            // Log aktivitas
            if (isset($_SESSION['user_id'])) {
                $this->logActivity($_SESSION['user_id'], 'update', 'users', "Reset password untuk user ID: {$userId}");
            }

            return ['success' => true];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal reset password'];
        }
    }

    public function updateStatus($userId, $status) {
        try {
            $stmt = $this->db->prepare("UPDATE users SET status = ? WHERE id = ?");
            $stmt->execute([$status, $userId]);

            // Log aktivitas
            if (isset($_SESSION['user_id'])) {
                $this->logActivity($_SESSION['user_id'], 'update', 'users', "Update status user ID: {$userId} menjadi {$status}");
            }

            return ['success' => true];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Gagal update status'];
        }
    }

    private function updateLastLogin($userId) {
        $stmt = $this->db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        $stmt->execute([$userId]);
    }

    public function logActivity($userId, $aktivitas, $modul, $keterangan) {
        try {
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
            $stmt = $this->db->prepare("
                INSERT INTO log_aktivitas (user_id, aktivitas, modul, keterangan, ip_address) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$userId, $aktivitas, $modul, $keterangan, $ip]);
        } catch (PDOException $e) {
            // Silent fail for logging
        }
    }
}
