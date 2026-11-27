<?php
/**
 * SerbaBed - Halaman Utama (Homepage)
 * File: index.php
 */

declare(strict_types=1);

$pageTitle = 'Toko Perlengkapan Tidur Nyaman & Elegan';
$pageDesc = 'SerbaBed menyediakan sprei tencel organik, sprei katun Jepang, waterproof breathable, dan bed cover empuk berkualitas tinggi.';

require_once __DIR__ . '/includes/header.php';

// Fetch Categories
$categories = $pdo->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order ASC LIMIT 8")->fetchAll();

// Fetch Bestseller Products
$bestSellers = $pdo->query("
    SELECT p.*, c.name AS category_name, c.slug AS category_slug 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.is_active = 1 AND p.is_bestseller = 1 
    ORDER BY p.views_count DESC, p.id DESC 
    LIMIT 4
")->fetchAll();

// Fetch New Arrival Products
$newArrivals = $pdo->query("
    SELECT p.*, c.name AS category_name, c.slug AS category_slug 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.is_active = 1 
    ORDER BY p.id DESC 
    LIMIT 8
")->fetchAll();

// Fetch Real Reviews for Testimonial section
$testimonials = $pdo->query("
    SELECT r.*, u.name AS user_name, p.name AS product_name 
    FROM reviews r
    JOIN users u ON r.user_id = u.id
    JOIN products p ON r.product_id = p.id
    WHERE r.is_approved = 1 AND r.rating >= 4
    ORDER BY r.id DESC 
    LIMIT 3
")->fetchAll();
?>

<!-- 1. Hero Promo Banner Section -->
<section class="sb-hero">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="sb-hero-tag">
                    <i class="bi bi-stars"></i> Koleksi Perlengkapan Tidur Premium
                </span>
                <h1 class="sb-hero-title">
                    Tidur Nyaman, <br>
                    <em>Rumah Lebih Indah</em>
                </h1>
                <p class="sb-hero-desc">
                    Hadirkan sensasi kasur hotel bintang lima di kamar Anda dengan pilihan sprei Katun Jepang murni, serat Tencel organik 60S, dan sprei waterproof yang dingin serta sejuk di kulit.
                </p>
                <div class="d-flex flex-wrap gap-3 align-items-center">
                    <a href="<?= BASE_URL ?>/pages/products.php" class="btn btn-sb-primary btn-lg">
                        <i class="bi bi-bag-check"></i> Belanja Sekarang
                    </a>
                    <a href="#kategori-pilihan" class="btn btn-sb-secondary btn-lg">
                        Lihat Kategori
                    </a>
                </div>

                <!-- Trust Badges -->
                <div class="row mt-5 pt-3 border-top g-3">
                    <div class="col-4">
                        <h4 class="mb-0 fw-bold" style="color: var(--sb-sage-dark);">100%</h4>
                        <span class="small text-muted">Bahan Katun Alami</span>
                    </div>
                    <div class="col-4">
                        <h4 class="mb-0 fw-bold" style="color: var(--sb-sage-dark);">300+</h4>
                        <span class="small text-muted">Ulasan Bintang 5</span>
                    </div>
                    <div class="col-4">
                        <h4 class="mb-0 fw-bold" style="color: var(--sb-sage-dark);">Fast</h4>
                        <span class="small text-muted">Pengiriman Aman</span>
                    </div>
                </div>
            </div>

            <!-- Hero Image Banner -->
            <div class="col-lg-6">
                <div class="sb-hero-card">
                    <img src="<?= BASE_URL ?>/assets/images/banners/hero.jpg" alt="Tidur Nyaman SerbaBed">
                    <div class="sb-hero-float-badge">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                                <i class="bi bi-shield-check fs-4"></i>
                            </div>
                            <div>
                                <div class="fw-bold text-dark">Garansi Kualitas Dingin</div>
                                <div class="small text-muted">Anti-gerah, jahitan kuat 4 sudut keliling</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 2. Kategori Produk Section -->
<section class="py-5" id="kategori-pilihan">
    <div class="container py-4">
        <div class="text-center mb-5">
            <span class="text-uppercase small fw-bold" style="color: var(--sb-brown); letter-spacing: 1.5px;">Pilihan Eksklusif</span>
            <h2 class="display-6 font-serif mt-1">Kategori Produk</h2>
            <p class="text-muted mx-auto" style="max-width: 580px;">
                Temukan sprei dan perlengkapan tidur yang dirancang dengan ukuran presisi untuk kenyamanan tidur tanpa kompromi.
            </p>
        </div>

        <div class="row g-4">
            <?php foreach ($categories as $cat): ?>
                <div class="col-lg-3 col-md-4 col-6">
                    <a href="<?= BASE_URL ?>/pages/products.php?category=<?= urlencode($cat['slug']) ?>" class="sb-cat-card">
                        <div class="sb-cat-img-wrap">
                            <?php if (!empty($cat['image']) && file_exists(__DIR__ . '/assets/images/categories/' . $cat['image'])): ?>
                                <img src="<?= BASE_URL ?>/assets/images/categories/<?= e($cat['image']) ?>" alt="<?= e($cat['name']) ?>">
                            <?php else: ?>
                                <i class="bi <?= e($cat['icon']) ?> fs-2" style="color: var(--sb-sage);"></i>
                            <?php endif; ?>
                        </div>
                        <div class="sb-cat-title"><?= e($cat['name']) ?></div>
                        <div class="sb-cat-count"><?= e($cat['description'] ? mb_strimwidth($cat['description'], 0, 48, '...') : 'Koleksi Lengkap') ?></div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 3. Bagian Produk Terlaris (Bestseller) -->
<section class="py-5" style="background-color: var(--sb-beige-light);">
    <div class="container py-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-5">
            <div>
                <span class="text-uppercase small fw-bold" style="color: var(--sb-brown); letter-spacing: 1.5px;">Favorit Pelanggan</span>
                <h2 class="display-6 font-serif mt-1 mb-0">Produk Terlaris</h2>
            </div>
            <a href="<?= BASE_URL ?>/pages/products.php?bestseller=1" class="btn btn-sb-outline mt-3 mt-md-0">
                Lihat Semua Terlaris &rarr;
            </a>
        </div>

        <div class="row g-4">
            <?php foreach ($bestSellers as $prod): ?>
                <div class="col-lg-3 col-md-6 col-sm-6">
                    <div class="sb-prod-card">
                        <div class="sb-prod-thumb">
                            <img src="<?= BASE_URL ?>/assets/images/products/<?= e($prod['main_image']) ?>" alt="<?= e($prod['name']) ?>" loading="lazy">
                            <?php if (!empty($prod['discount_price']) && $prod['discount_price'] < $prod['price']): 
                                $discountPercent = round((($prod['price'] - $prod['discount_price']) / $prod['price']) * 100);
                            ?>
                                <span class="sb-badge-discount">Hemat <?= $discountPercent ?>%</span>
                            <?php endif; ?>
                            <span class="sb-badge-tag"><i class="bi bi-fire text-danger"></i> Terlaris</span>
                        </div>
                        <div class="sb-prod-body">
                            <span class="sb-prod-category"><?= e($prod['category_name']) ?></span>
                            <h3 class="sb-prod-title">
                                <a href="<?= BASE_URL ?>/pages/product-detail.php?slug=<?= urlencode($prod['slug']) ?>">
                                    <?= e($prod['name']) ?>
                                </a>
                            </h3>
                            <div class="sb-prod-meta">
                                <span><i class="bi bi-aspect-ratio me-1"></i> <?= e($prod['size'] ?: 'Standar') ?></span>
                            </div>
                            <div class="sb-prod-pricing">
                                <?php if (!empty($prod['discount_price']) && $prod['discount_price'] < $prod['price']): ?>
                                    <span class="sb-price-main"><?= format_rupiah($prod['discount_price']) ?></span>
                                    <span class="sb-price-old"><?= format_rupiah($prod['price']) ?></span>
                                <?php else: ?>
                                    <span class="sb-price-main"><?= format_rupiah($prod['price']) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="mt-3">
                                <a href="<?= BASE_URL ?>/pages/product-detail.php?slug=<?= urlencode($prod['slug']) ?>" class="btn btn-sb-outline w-100 btn-sm">
                                    <i class="bi bi-eye"></i> Lihat Detail
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 4. Banner Diskon atau Promo -->
<section class="py-5">
    <div class="container py-2">
        <div class="sb-promo-banner position-relative">
            <div class="row align-items-center">
                <div class="col-lg-7">
                    <span class="badge bg-warning text-dark px-3 py-2 rounded-pill fw-bold text-uppercase mb-3">
                        <i class="bi bi-tag-fill me-1"></i> Promo Terbatas Minggu Ini
                    </span>
                    <h2 class="font-serif">Diskon Hingga 15% Untuk Ruang Tidur Impian Anda</h2>
                    <p class="lead mb-4 text-white-50">
                        Gunakan kode voucher <strong class="text-white px-2 py-1 bg-white bg-opacity-25 rounded font-monospace">SERBACANTIK</strong> saat checkout untuk mendapatkan potongan harga spesial tanpa minimal pembelian yang rumit.
                    </p>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="<?= BASE_URL ?>/pages/products.php" class="btn btn-warning btn-lg fw-bold text-dark px-4 rounded-pill">
                            <i class="bi bi-bag"></i> Klaim &amp; Belanja
                        </a>
                        <a href="<?= BASE_URL ?>/pages/products.php?category=sprei-waterproof" class="btn btn-outline-light btn-lg px-4 rounded-pill">
                            Koleksi Waterproof
                        </a>
                    </div>
                </div>
                <div class="col-lg-5 d-none d-lg-block text-center position-relative">
                    <img src="<?= BASE_URL ?>/assets/images/banners/promo.jpg" alt="Promo Sprei Elegan" class="img-fluid rounded-4 shadow-lg" style="max-height: 320px; object-fit: cover;">
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 5. Bagian Produk Terbaru (New Arrivals) -->
<section class="py-5">
    <div class="container py-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-5">
            <div>
                <span class="text-uppercase small fw-bold" style="color: var(--sb-brown); letter-spacing: 1.5px;">Koleksi Terbaru</span>
                <h2 class="display-6 font-serif mt-1 mb-0">Rilisan Terbaru SerbaBed</h2>
            </div>
            <a href="<?= BASE_URL ?>/pages/products.php" class="btn btn-sb-outline mt-3 mt-md-0">
                Jelajahi Semua Produk &rarr;
            </a>
        </div>

        <div class="row g-4">
            <?php foreach ($newArrivals as $prod): ?>
                <div class="col-lg-3 col-md-6 col-sm-6">
                    <div class="sb-prod-card">
                        <div class="sb-prod-thumb">
                            <img src="<?= BASE_URL ?>/assets/images/products/<?= e($prod['main_image']) ?>" alt="<?= e($prod['name']) ?>" loading="lazy">
                            <?php if (!empty($prod['discount_price']) && $prod['discount_price'] < $prod['price']): 
                                $discountPercent = round((($prod['price'] - $prod['discount_price']) / $prod['price']) * 100);
                            ?>
                                <span class="sb-badge-discount">Hemat <?= $discountPercent ?>%</span>
                            <?php endif; ?>
                            <span class="sb-badge-tag"><i class="bi bi-sparkles"></i> Baru</span>
                        </div>
                        <div class="sb-prod-body">
                            <span class="sb-prod-category"><?= e($prod['category_name']) ?></span>
                            <h3 class="sb-prod-title">
                                <a href="<?= BASE_URL ?>/pages/product-detail.php?slug=<?= urlencode($prod['slug']) ?>">
                                    <?= e($prod['name']) ?>
                                </a>
                            </h3>
                            <div class="sb-prod-meta">
                                <span><i class="bi bi-aspect-ratio me-1"></i> <?= e($prod['size'] ?: 'Standar') ?></span>
                                <span class="ms-2">• <?= e($prod['color_motif'] ?: 'Warna Pilihan') ?></span>
                            </div>
                            <div class="sb-prod-pricing">
                                <?php if (!empty($prod['discount_price']) && $prod['discount_price'] < $prod['price']): ?>
                                    <span class="sb-price-main"><?= format_rupiah($prod['discount_price']) ?></span>
                                    <span class="sb-price-old"><?= format_rupiah($prod['price']) ?></span>
                                <?php else: ?>
                                    <span class="sb-price-main"><?= format_rupiah($prod['price']) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="mt-3">
                                <a href="<?= BASE_URL ?>/pages/product-detail.php?slug=<?= urlencode($prod['slug']) ?>" class="btn btn-sb-outline w-100 btn-sm">
                                    <i class="bi bi-cart-plus"></i> Beli Sekarang
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 6. Testimoni Pelanggan -->
<section class="py-5" style="background-color: #F8F5EF;">
    <div class="container py-4">
        <div class="text-center mb-5">
            <span class="text-uppercase small fw-bold" style="color: var(--sb-brown); letter-spacing: 1.5px;">Cerita Nyata</span>
            <h2 class="display-6 font-serif mt-1">Ulasan &amp; Testimoni Pelanggan</h2>
            <p class="text-muted mx-auto" style="max-width: 580px;">
                Dengarkan apa kata pelanggan kami yang telah merasakan perubahan kualitas tidur dengan produk SerbaBed.
            </p>
        </div>

        <div class="row g-4">
            <?php if (!empty($testimonials)): ?>
                <?php foreach ($testimonials as $testi): ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="sb-testi-card">
                            <div class="sb-stars">
                                <?php for ($i = 0; $i < (int)$testi['rating']; $i++): ?>
                                    <i class="bi bi-star-fill"></i>
                                <?php endfor; ?>
                            </div>
                            <p class="fst-italic text-muted">
                                "<?= e($testi['comment']) ?>"
                            </p>
                            <div class="sb-testi-user">
                                <div class="sb-avatar">
                                    <?= strtoupper(substr($testi['user_name'], 0, 1)) ?>
                                </div>
                                <div>
                                    <div class="fw-bold text-dark"><?= e($testi['user_name']) ?></div>
                                    <div class="small text-muted">Pembeli <?= e(mb_strimwidth($testi['product_name'], 0, 28, '...')) ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-lg-4 col-md-6">
                    <div class="sb-testi-card">
                        <div class="sb-stars"><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i></div>
                        <p class="fst-italic text-muted">"Bahan Tencel-nya luar biasa dingin dan halus! Bangun tidur badan segar sekali, jahitan sprei juga sangat rapi keliling."</p>
                        <div class="sb-testi-user">
                            <div class="sb-avatar">C</div>
                            <div>
                                <div class="fw-bold text-dark">Clarissa Wijaya</div>
                                <div class="small text-muted">Pembeli Sprei Tencel 60S</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="sb-testi-card">
                        <div class="sb-stars"><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i></div>
                        <p class="fst-italic text-muted">"Warna beigenya sangat cantik dan hangat di kamar. Sesuai foto produk, katunnya halus dan adem untuk ber-AC. Recommended!"</p>
                        <div class="sb-testi-user">
                            <div class="sb-avatar">R</div>
                            <div>
                                <div class="fw-bold text-dark">Raditya Pratama</div>
                                <div class="small text-muted">Pembeli Katun Jepang Pure</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="sb-testi-card">
                        <div class="sb-stars"><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i></div>
                        <p class="fst-italic text-muted">"Paket set-nya worth it sekali! Bed covernya empuk seperti awan dan tidak berisik saat dipakai. Pasti repeat order."</p>
                        <div class="sb-testi-user">
                            <div class="sb-avatar">N</div>
                            <div>
                                <div class="fw-bold text-dark">Nadia Kusuma</div>
                                <div class="small text-muted">Pembeli Complete Bedding Set</div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
