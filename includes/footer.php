<?php
/**
 * SerbaBed - Global Frontend Footer
 * File: includes/footer.php
 */

declare(strict_types=1);
?>

<footer class="sb-footer">
    <div class="container">
        <div class="row g-5">
            <!-- Brand & About -->
            <div class="col-lg-4 col-md-6">
                <a href="<?= BASE_URL ?>/index.php" class="d-inline-block mb-3">
                    <img src="<?= BASE_URL ?>/assets/images/logo.svg" alt="SerbaBed" height="42" style="filter: brightness(0) invert(1);">
                </a>
                <p class="small text-muted" style="color: #A8A099 !important; line-height: 1.8;">
                    SerbaBed adalah destinasi utama perlengkapan tidur berkualitas tinggi di Indonesia. 
                    Kami menghadirkan sprei katun Jepang murni, serat organik Tencel 60S, sprei waterproof breathable, 
                    dan bed cover lembut untuk tidur nyenyak maksimal setiap malam.
                </p>
                <div class="mt-4">
                    <a href="https://instagram.com" target="_blank" class="sb-social-btn" title="Instagram"><i class="bi bi-instagram"></i></a>
                    <a href="https://facebook.com" target="_blank" class="sb-social-btn" title="Facebook"><i class="bi bi-facebook"></i></a>
                    <a href="https://tiktok.com" target="_blank" class="sb-social-btn" title="TikTok"><i class="bi bi-tiktok"></i></a>
                    <a href="https://wa.me/<?= STORE_WHATSAPP ?>" target="_blank" class="sb-social-btn" title="WhatsApp"><i class="bi bi-whatsapp"></i></a>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="col-lg-2 col-md-6 col-6">
                <h5>Navigasi</h5>
                <ul class="list-unstyled d-flex flex-column gap-2 small">
                    <li><a href="<?= BASE_URL ?>/index.php">Beranda</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/products.php">Semua Produk</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/products.php?featured=1">Produk Unggulan</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/about.php">Tentang Kami</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/contact.php">Hubungi Kami</a></li>
                    <li><a href="<?= BASE_URL ?>/admin/login.php" class="text-secondary">Portal Admin</a></li>
                </ul>
            </div>

            <!-- Popular Categories -->
            <div class="col-lg-3 col-md-6 col-6">
                <h5>Kategori Populer</h5>
                <ul class="list-unstyled d-flex flex-column gap-2 small">
                    <li><a href="<?= BASE_URL ?>/pages/products.php?category=sprei-king">Sprei King (180x200)</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/products.php?category=sprei-queen">Sprei Queen (160x200)</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/products.php?category=sprei-single">Sprei Single (120x200)</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/products.php?category=sprei-waterproof">Sprei Waterproof TPU</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/products.php?category=paket-sprei-set">Paket Complete Bedding Set</a></li>
                    <li><a href="<?= BASE_URL ?>/pages/products.php?category=bed-cover">Bed Cover Microfiber</a></li>
                </ul>
            </div>

            <!-- Store Contact & Payment -->
            <div class="col-lg-3 col-md-6">
                <h5>Hubungi Kami</h5>
                <div class="small d-flex flex-column gap-2 text-muted" style="color: #A8A099 !important;">
                    <p class="mb-1"><i class="bi bi-geo-alt me-2 text-warning"></i> <?= e(STORE_ADDRESS) ?></p>
                    <p class="mb-1"><i class="bi bi-envelope me-2 text-warning"></i> <?= e(STORE_EMAIL) ?></p>
                    <p class="mb-1"><i class="bi bi-telephone me-2 text-warning"></i> <?= e(STORE_PHONE) ?></p>
                    <p class="mb-3"><i class="bi bi-clock me-2 text-warning"></i> <?= e(STORE_HOURS) ?></p>
                </div>

                <h6 class="text-white text-uppercase small fw-bold mt-4 mb-2">Metode Pembayaran</h6>
                <div class="d-flex flex-wrap gap-2">
                    <span class="sb-payment-badge"><i class="bi bi-bank"></i> BCA</span>
                    <span class="sb-payment-badge"><i class="bi bi-bank"></i> Mandiri</span>
                    <span class="sb-payment-badge"><i class="bi bi-bank"></i> BRI</span>
                    <span class="sb-payment-badge"><i class="bi bi-qr-code"></i> QRIS</span>
                    <span class="sb-payment-badge"><i class="bi bi-cash-stack"></i> COD</span>
                </div>
            </div>
        </div>

        <hr class="my-4" style="border-color: rgba(255, 255, 255, 0.1);">

        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center small text-muted" style="color: #8C847E !important;">
            <div>
                &copy; <?= date('Y') ?> <strong><?= APP_NAME ?></strong>. Seluruh Hak Cipta Dilindungi.
            </div>
            <div class="mt-2 mt-md-0 d-flex gap-3">
                <span>Tidur Nyaman, Rumah Lebih Indah</span>
                <span>•</span>
                <span>Garansi 100% Original</span>
            </div>
        </div>
    </div>
</footer>

<!-- Bootstrap 5.3 Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<!-- Custom JS -->
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
