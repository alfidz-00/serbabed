<?php
/**
 * SerbaBed - Admin Layout Header & Sidebar
 * File: admin/includes/header.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/functions.php';

// Strict Admin Access Check
require_admin();

$admin = current_admin();
$currentAdminPage = basename($_SERVER['PHP_SELF'] ?? '');

// Counts for badges
$pendingOrdersCount = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'menunggu pembayaran'")->fetchColumn();
$lowStockCount = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE stock <= 5 AND is_active = 1")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($adminTitle ?? 'Dashboard Admin') ?> - SerbaBed Admin</title>

    <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/assets/images/logo.svg">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Admin Styling -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/admin.css">
</head>
<body class="admin-body">

<div class="admin-wrapper">
    <!-- Sidebar Navigation -->
    <aside class="admin-sidebar">
        <div class="admin-sidebar-brand">
            <i class="bi bi-shield-check text-success"></i>
            SerbaBed <span>Admin</span>
        </div>

        <ul class="admin-nav list-unstyled mb-0">
            <li class="admin-nav-item">
                <a href="<?= BASE_URL ?>/admin/dashboard.php" class="admin-nav-link <?= $currentAdminPage === 'dashboard.php' ? 'active' : '' ?>">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard Utama</span>
                </a>
            </li>

            <li class="admin-nav-item">
                <a href="<?= BASE_URL ?>/admin/orders.php" class="admin-nav-link <?= str_contains($currentAdminPage, 'order') ? 'active' : '' ?>">
                    <i class="bi bi-receipt"></i>
                    <span class="flex-grow-1">Kelola Pesanan</span>
                    <?php if ($pendingOrdersCount > 0): ?>
                        <span class="badge bg-warning text-dark small"><?= $pendingOrdersCount ?></span>
                    <?php endif; ?>
                </a>
            </li>

            <li class="admin-nav-item">
                <a href="<?= BASE_URL ?>/admin/products.php" class="admin-nav-link <?= in_array($currentAdminPage, ['products.php', 'product-form.php']) ? 'active' : '' ?>">
                    <i class="bi bi-box-seam"></i>
                    <span class="flex-grow-1">Katalog Produk</span>
                    <?php if ($lowStockCount > 0): ?>
                        <span class="badge bg-danger small" title="Stok Menipis"><?= $lowStockCount ?>!</span>
                    <?php endif; ?>
                </a>
            </li>

            <li class="admin-nav-item">
                <a href="<?= BASE_URL ?>/admin/categories.php" class="admin-nav-link <?= $currentAdminPage === 'categories.php' ? 'active' : '' ?>">
                    <i class="bi bi-grid"></i>
                    <span>Kategori Produk</span>
                </a>
            </li>

            <li class="admin-nav-item">
                <a href="<?= BASE_URL ?>/admin/customers.php" class="admin-nav-link <?= $currentAdminPage === 'customers.php' ? 'active' : '' ?>">
                    <i class="bi bi-people"></i>
                    <span>Data Pelanggan</span>
                </a>
            </li>

            <li class="admin-nav-item">
                <a href="<?= BASE_URL ?>/admin/coupons.php" class="admin-nav-link <?= $currentAdminPage === 'coupons.php' ? 'active' : '' ?>">
                    <i class="bi bi-tags"></i>
                    <span>Kupon &amp; Promo</span>
                </a>
            </li>

            <li class="admin-nav-item">
                <a href="<?= BASE_URL ?>/admin/reports.php" class="admin-nav-link <?= in_array($currentAdminPage, ['reports.php', 'print-report.php']) ? 'active' : '' ?>">
                    <i class="bi bi-file-earmark-bar-graph"></i>
                    <span>Laporan Penjualan</span>
                </a>
            </li>

            <li class="admin-nav-item mt-3 pt-3 border-top border-secondary border-opacity-25">
                <a href="<?= BASE_URL ?>/index.php" target="_blank" class="admin-nav-link text-white-50">
                    <i class="bi bi-box-arrow-up-right"></i>
                    <span>Lihat Toko Publik</span>
                </a>
            </li>
        </ul>

        <div class="admin-sidebar-footer d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2 overflow-hidden">
                <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold" style="width: 34px; height: 34px; font-size: 0.85rem;">
                    <?= strtoupper(substr($admin['name'], 0, 1)) ?>
                </div>
                <div class="overflow-hidden">
                    <div class="small fw-bold text-white text-truncate"><?= e($admin['name']) ?></div>
                    <div class="smaller text-muted" style="font-size: 0.75rem;"><?= e(ucfirst($admin['role'])) ?></div>
                </div>
            </div>
            <a href="<?= BASE_URL ?>/admin/logout.php" class="text-danger small" title="Logout Admin">
                <i class="bi bi-box-arrow-right fs-5"></i>
            </a>
        </div>
    </aside>

    <!-- Main Content Shell -->
    <div class="admin-main">
        <!-- Topbar -->
        <header class="admin-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-outline-secondary btn-sm d-lg-none" id="sidebarToggle" type="button">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <h5 class="mb-0 fw-bold text-dark"><?= e($adminTitle ?? 'Dashboard Admin') ?></h5>
            </div>

            <div class="d-flex align-items-center gap-3">
                <span class="small text-muted d-none d-md-inline">
                    <i class="bi bi-calendar3 me-1"></i> <?= date('d M Y, H:i') ?> WIB
                </span>
                <a href="<?= BASE_URL ?>/admin/logout.php" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-box-arrow-right me-1"></i> Keluar
                </a>
            </div>
        </header>

        <!-- Main Page Container -->
        <main class="admin-page-content">
            <?= render_flash() ?>
