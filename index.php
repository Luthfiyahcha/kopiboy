<?php
require_once __DIR__ . '/config/config.php';

// Redirect to login or dashboard
if (isLoggedIn()) {
    $role = $_SESSION['role'];
    switch ($role) {
        case ROLE_OWNER:
            redirect('owner/dashboard.php');
            break;
        case ROLE_ADMIN_PUSAT:
            redirect('admin-pusat/dashboard.php');
            break;
        case ROLE_ADMIN_CABANG:
            redirect('admin-cabang/dashboard.php');
            break;
        case ROLE_MITRA:
            redirect('mitra/dashboard.php');
            break;
        case ROLE_PENJUAL:
            redirect('penjual/dashboard.php');
            break;
    }
} else {
    redirect('login.php');
}
