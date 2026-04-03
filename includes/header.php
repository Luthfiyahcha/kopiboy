<?php
require_once __DIR__ . '/../config/config.php';
checkLogin();
$user = currentUser();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? APP_NAME ?> - <?= APP_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/modern-dashboard.css">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/modern-sidebar.css">
    <!-- Robust Fallback Styles ensuring sidebar layout even if CDN/CSS drops -->
    <style>
        :root {
            --premium-bg: #2d1810;
            --premium-text: #ffffff;
        }

        .premium-sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: 85%;
            max-width: 320px;
            background-color: var(--premium-bg);
            color: var(--premium-text);
            z-index: 1000;
            display: flex;
            flex-direction: column;
            transform: translateX(-100%);
            transition: transform 0.3s ease-in-out;
            box-shadow: 4px 0 15px rgba(0, 0, 0, 0.5);
            font-family: 'Inter', sans-serif;
        }

        .premium-sidebar.mobile-open {
            transform: translateX(0);
        }

        .premium-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 24px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .premium-profile {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .premium-avatar {
            width: 50px;
            height: 50px;
            background: #ea580c;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 20px;
            font-weight: bold;
            border: 2px solid white;
            flex-shrink: 0;
        }

        .premium-user-desc {
            display: flex;
            flex-direction: column;
        }

        .premium-name {
            font-size: 18px;
            font-weight: 600;
            line-height: 1.2;
            word-break: break-word;
        }

        .premium-role {
            font-size: 13px;
            color: rgba(255, 255, 255, 0.7);
            margin-top: 4px;
        }

        .premium-close {
            cursor: pointer;
            color: white;
            padding: 10px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            border: none;
            flex-shrink: 0;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .premium-nav-container {
            flex: 1;
            overflow-y: auto;
            padding: 20px 0;
        }

        .premium-nav-item {
            display: flex;
            align-items: center;
            padding: 12px 24px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            font-size: 15px;
            font-weight: 500;
            transition: all 0.2s;
            gap: 16px;
        }

        .premium-nav-item:hover,
        .premium-nav-item.active {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            border-left: 4px solid #ea580c;
            padding-left: 20px;
        }

        .premium-footer {
            padding: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .premium-logout {
            display: flex;
            align-items: center;
            width: 100%;
            color: white;
            text-decoration: none;
            padding: 12px;
            font-size: 15px;
            font-weight: 500;
            gap: 12px;
            border-radius: 8px;
            transition: background 0.2s;
        }

        .premium-logout:hover {
            background: rgba(239, 68, 68, 0.2);
            color: #f87171;
        }

        .sidebar-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s;
        }

        .sidebar-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        @media (min-width: 768px) {
            .premium-sidebar {
                transform: translateX(0);
                width: 260px;
            }

            .premium-sidebar .premium-close {
                display: none;
            }

            .main-content {
                margin-left: 260px;
            }

            .sidebar-overlay {
                display: none !important;
            }
        }
    </style>
</head>

<body>
    <!-- Sidebar Overlay for Mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Premium Mobile Sidebar -->
    <aside class="premium-sidebar hidden md:flex" id="modernSidebar">
        <!-- Profile Section -->
        <div class="flex gap-x-2 items-center justify-center mb-4">
            <img src="<?= APP_URL ?>/assets/images/kopiboy-logo.jpg" alt="Logo KopiBoy" class="w-24 h-24 object-contain rounded-full shadow-lg border-2 border-amber-600">
            <img src="<?= APP_URL ?>/assets/images/kopiboy-nama.jpg" alt="Logo KopiBoy Nama" class="w-24 h-24 object-contain rounded-full shadow-lg border-2 border-amber-600">
        </div>

        <!-- Navigation Menu -->
        <nav class="premium-nav-container">
            <?php include __DIR__ . '/sidebar_menu.php'; ?>
        </nav>

        <!-- Bottom Logout Section -->
        <div class="premium-footer">
            <div class="premium-header">
                <div class="premium-profile">
                    <div class="premium-avatar">
                        <?= strtoupper(substr($user['nama'], 0, 1)) ?>
                    </div>
                    <div class="premium-user-desc">
                        <span class="premium-name"><?= htmlspecialchars($user['nama']) ?></span>
                        <span class="premium-role"><?= ucfirst(str_replace('_', ' ', $user['role'])) ?></span>
                    </div>
                </div>
                <button class="premium-close" id="sidebarCloseBtn">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                    </svg>
                </button>
            </div>

            <a href="<?= APP_URL ?>/logout.php" class="premium-logout">
                <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                </svg>
                <span>Log Out</span>
            </a>


        </div>
    </aside>

    <!-- Main Content Area -->
    <div class="main-content sidebar-expanded" id="mainContent">
        <!-- Top Header (Mobile Only) -->
        <header class="bg-white/80 backdrop-blur-md sticky top-0 z-50 px-4 py-3 md:hidden border-b border-amber-100 shadow-sm">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <button id="mobileSidebarToggle" class="p-2 text-amber-800 hover:bg-amber-50 rounded-lg transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                    </button>
                    <div class="flex items-center gap-2">
                        <img src="<?= APP_URL ?>/assets/images/kopiboy-logo.jpg" alt="Logo" class="w-8 h-8 rounded-lg object-contain">
                        <span class="text-sm font-bold text-amber-900"><?= $pageTitle ?? 'Dashboard' ?></span>
                    </div>
                </div>
                <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-amber-400 to-amber-600 text-white flex items-center justify-center font-bold text-xs shadow-sm flex-shrink-0">
                    <?= strtoupper(substr($user['nama'], 0, 1)) ?>
                </div>
            </div>
        </header>

        <!-- Page Content -->
        <main class="flex-1 overflow-y-auto p-4 md:p-6 pb-24 md:pb-6">
            <?= showAlert() ?>