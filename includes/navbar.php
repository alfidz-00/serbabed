<?php
/**
 * SerbaBed - Navigation Bar
 * File: includes/navbar.php
 */

declare(strict_types=1);

$currentUri = $_SERVER['REQUEST_URI'] ?? '';
$categoriesNav = $pdo->query("SELECT id, name, slug FROM categories WHERE is_active = 1 ORDER BY sort_order ASC, name ASC")->fetchAll();
?>

<!-- Top Info Bar -->
<div class="bg-dark text-white py-1 px-3 small border-bottom" style="background-color: #2D2825 !important; font-size: 0.82rem;">
    <div class="container d-flex justify-content-between align-items-center">
        <div>
            <i class="bi bi-truck me-1 text-warning"></i> Gratis Ongkir s/d Rp 20.000 dengan kupon <span class="badge bg-light text-dark fw-bold">SERBACANTIK</span>
        </div>
        <div class="d-none d-md-flex gap-3 align-items-center">
            <span><i class="bi bi-clock me-1"></i> Buka Setiap Hari: 08:00 - 21:00</span>
            <span><i class="bi bi-whatsapp me-1 text-success"></i> <?= e(STORE_PHONE) ?></span>
            <?php if (is_admin_logged_in()): ?>
                <a href="<?= BASE_URL ?>/admin/dashboard.php" class="badge bg-success text-white text-decoration-none">
                    <i class="bi bi-speedometer2"></i> Dashboard Admin
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Main Navbar -->
<nav class="navbar navbar-expand-lg sb-navbar sticky-top">
    <div class="container">
        <!-- Brand Logo -->
        <a class="navbar-brand sb-brand" href="<?= BASE_URL ?>/index.php">
            <img src="<?= BASE_URL ?>/assets/images/logo.svg" alt="SerbaBed Logo" height="38">
        </a>

        <!-- Mobile Toggler -->
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#sbNavbarContent" aria-controls="sbNavbarContent" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Navbar Links & Actions -->
        <div class="collapse navbar-collapse" id="sbNavbarContent">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-1">
                <li class="nav-item">
                    <a class="nav-link sb-nav-link <?= str_ends_with($currentUri, 'index.php') || str_ends_with($currentUri, '/serbabed/') || str_ends_with($currentUri, '/serbabed') ? 'active' : '' ?>" href="<?= BASE_URL ?>/index.php">
                        Beranda
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link sb-nav-link <?= str_contains($currentUri, 'pages/products.php') && !isset($_GET['category']) ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/products.php">
                        Produk
                    </a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link sb-nav-link dropdown-toggle <?= isset($_GET['category']) ? 'active' : '' ?>" href="#" id="categoryDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Kategori
                    </a>
                    <ul class="dropdown-menu border-0 shadow-lg py-2 rounded-3" aria-labelledby="categoryDropdown" style="min-width: 220px;">
                        <li><h6 class="dropdown-header text-uppercase small fw-bold text-muted">Koleksi Perlengkapan Tidur</h6></li>
                        <?php foreach ($categoriesNav as $cat): ?>
                            <li>
                                <a class="dropdown-item py-2 d-flex align-items-center justify-content-between" href="<?= BASE_URL ?>/pages/products.php?category=<?= urlencode($cat['slug']) ?>">
                                    <span><?= e($cat['name']) ?></span>
                                    <i class="bi bi-chevron-right small text-muted"></i>
                                </a>
                            </li>
                        <?php endforeach; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item py-2 text-center text-primary fw-semibold small" href="<?= BASE_URL ?>/pages/products.php">
                                Lihat Semua Koleksi &rarr;
                            </a>
                        </li>
                    </ul>
                </li>
                <li class="nav-item">
                    <a class="nav-link sb-nav-link <?= str_contains($currentUri, 'pages/about.php') ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/about.php">
                        Tentang Kami
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link sb-nav-link <?= str_contains($currentUri, 'pages/contact.php') ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/contact.php">
                        Kontak
                    </a>
                </li>
            </ul>

            <!-- Right Actions: Search, Cart, User -->
            <div class="d-flex align-items-center gap-2 mt-3 mt-lg-0">
                <!-- Search Button (Opens Modal) -->
                <button type="button" class="sb-icon-btn" data-bs-toggle="modal" data-bs-target="#searchModal" title="Cari Produk">
                    <i class="bi bi-search"></i>
                </button>

                <!-- Shopping Cart Button -->
                <a href="<?= BASE_URL ?>/pages/cart.php" class="sb-icon-btn" title="Keranjang Belanja">
                    <i class="bi bi-bag"></i>
                    <?php if ($cartCount > 0): ?>
                        <span class="sb-badge-count" id="cart-counter-badge"><?= $cartCount ?></span>
                    <?php endif; ?>
                </a>

                <!-- User Account Dropdown -->
                <div class="dropdown">
                    <button class="sb-icon-btn dropdown-toggle" type="button" id="userMenuDropdown" data-bs-toggle="dropdown" aria-expanded="false" title="Akun Pengguna">
                        <i class="bi bi-person"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg py-2 rounded-3" aria-labelledby="userMenuDropdown" style="min-width: 240px;">
                        <?php if (is_logged_in()): ?>
                            <li class="px-3 py-2 border-bottom">
                                <div class="fw-bold text-truncate"><?= e($_SESSION['user']['name']) ?></div>
                                <div class="small text-muted text-truncate"><?= e($_SESSION['user']['email']) ?></div>
                            </li>
                            <li>
                                <a class="dropdown-item py-2" href="<?= BASE_URL ?>/pages/profile.php">
                                    <i class="bi bi-person-gear me-2 text-muted"></i> Profil Saya
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2" href="<?= BASE_URL ?>/pages/orders.php">
                                    <i class="bi bi-receipt me-2 text-muted"></i> Riwayat Pesanan
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item py-2 text-danger" href="<?= BASE_URL ?>/auth/logout.php">
                                    <i class="bi bi-box-arrow-right me-2"></i> Keluar (Logout)
                                </a>
                            </li>
                        <?php else: ?>
                            <li class="px-3 py-2 text-muted small">
                                Masuk untuk melihat pesanan dan checkout lebih cepat.
                            </li>
                            <li>
                                <a class="dropdown-item py-2 fw-semibold text-primary" href="<?= BASE_URL ?>/auth/login.php">
                                    <i class="bi bi-box-arrow-in-right me-2"></i> Masuk (Login)
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2" href="<?= BASE_URL ?>/auth/register.php">
                                    <i class="bi bi-person-plus me-2"></i> Daftar Akun Baru
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item py-2 small text-muted" href="<?= BASE_URL ?>/admin/login.php">
                                    <i class="bi bi-shield-lock me-2"></i> Login Admin
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</nav>

<!-- Search Modal -->
<div class="modal fade" id="searchModal" tabindex="-1" aria-labelledby="searchModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title font-serif" id="searchModalLabel">Pencarian Produk Sprei</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form action="<?= BASE_URL ?>/pages/products.php" method="GET">
                    <div class="input-group input-group-lg mb-3">
                        <span class="input-group-text bg-white border-end-0 text-muted">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text" name="q" class="form-control border-start-0 ps-0" placeholder="Ketik nama sprei, bahan (Tencel, Katun), warna..." autofocus required>
                        <button class="btn btn-sb-primary" type="submit">Cari</button>
                    </div>
                </form>
                <div class="small text-muted">
                    <span class="fw-bold">Pencarian Populer:</span>
                    <a href="<?= BASE_URL ?>/pages/products.php?q=Sage+Green" class="badge bg-light text-dark text-decoration-none me-1">Sage Green</a>
                    <a href="<?= BASE_URL ?>/pages/products.php?q=Tencel" class="badge bg-light text-dark text-decoration-none me-1">Tencel 60S</a>
                    <a href="<?= BASE_URL ?>/pages/products.php?q=Waterproof" class="badge bg-light text-dark text-decoration-none me-1">Waterproof</a>
                    <a href="<?= BASE_URL ?>/pages/products.php?q=King" class="badge bg-light text-dark text-decoration-none me-1">King Size</a>
                </div>
            </div>
        </div>
    </div>
</div>
