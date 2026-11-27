<?php
/**
 * SerbaBed - Detail Produk
 * File: pages/product-detail.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';

$slug = sanitize($_GET['slug'] ?? '');
if (!$slug) {
    header('Location: ' . BASE_URL . '/pages/products.php');
    exit;
}

// Fetch Product
$stmt = $pdo->prepare("
    SELECT p.*, c.name AS category_name, c.slug AS category_slug 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.slug = ? AND p.is_active = 1 
    LIMIT 1
");
$stmt->execute([$slug]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: ' . BASE_URL . '/pages/products.php');
    exit;
}

// Increment view counter
$pdo->prepare("UPDATE products SET views_count = views_count + 1 WHERE id = ?")->execute([$product['id']]);

// Fetch Product Gallery Images
$stmtImages = $pdo->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order ASC");
$stmtImages->execute([$product['id']]);
$galleryImages = $stmtImages->fetchAll();

// Fetch Product Variants (sizes, colors, stock)
$stmtVar = $pdo->prepare("SELECT * FROM product_variants WHERE product_id = ? ORDER BY id ASC");
$stmtVar->execute([$product['id']]);
$variants = $stmtVar->fetchAll();

// Fetch Reviews & Rating
$ratingData = get_product_rating($pdo, (int)$product['id']);
$stmtReviews = $pdo->prepare("
    SELECT r.*, u.name AS user_name 
    FROM reviews r 
    JOIN users u ON r.user_id = u.id 
    WHERE r.product_id = ? AND r.is_approved = 1 
    ORDER BY r.id DESC
");
$stmtReviews->execute([$product['id']]);
$reviews = $stmtReviews->fetchAll();

// Related Products
$stmtRelated = $pdo->prepare("
    SELECT p.*, c.name AS category_name 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.category_id = ? AND p.id != ? AND p.is_active = 1 
    LIMIT 4
");
$stmtRelated->execute([$product['category_id'], $product['id']]);
$relatedProducts = $stmtRelated->fetchAll();

// Handle Submit Review (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_review') {
    require_login();
    if (!validate_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('danger', 'Token keamanan CSRF tidak valid.');
        header("Location: " . BASE_URL . "/pages/product-detail.php?slug=" . urlencode($slug));
        exit;
    }

    $rating  = (int)($_POST['rating'] ?? 5);
    $comment = sanitize($_POST['comment'] ?? '');

    if ($rating < 1 || $rating > 5) $rating = 5;

    if (empty($comment)) {
        set_flash('danger', 'Mohon tuliskan isi ulasan Anda.');
    } else {
        $userId = (int)$_SESSION['user']['id'];
        $stmtInsRev = $pdo->prepare("INSERT INTO reviews (product_id, user_id, rating, comment, is_approved) VALUES (?, ?, ?, ?, 1)");
        $stmtInsRev->execute([$product['id'], $userId, $rating, $comment]);
        set_flash('success', 'Terima kasih! Ulasan Anda berhasil diterbitkan.');
    }
    header("Location: " . BASE_URL . "/pages/product-detail.php?slug=" . urlencode($slug));
    exit;
}

$pageTitle = $product['name'];
$pageDesc = mb_strimwidth(strip_tags($product['description']), 0, 150, '...');

require_once __DIR__ . '/../includes/header.php';

$activePrice = $product['discount_price'] ?: $product['price'];
?>

<div class="py-3 border-bottom bg-white">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/index.php">Beranda</a></li>
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/pages/products.php">Produk</a></li>
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/pages/products.php?category=<?= urlencode($product['category_slug']) ?>"><?= e($product['category_name']) ?></a></li>
                <li class="breadcrumb-item active text-truncate" style="max-width: 320px;" aria-current="page"><?= e($product['name']) ?></li>
            </ol>
        </nav>
    </div>
</div>

<div class="container py-5">
    <div class="row g-5">
        <!-- Gallery Images Column -->
        <div class="col-lg-6">
            <div class="sb-detail-img-main mb-3 position-relative">
                <img id="main-product-img" src="<?= BASE_URL ?>/assets/images/products/<?= e($product['main_image']) ?>" alt="<?= e($product['name']) ?>">
                <?php if (!empty($product['discount_price']) && $product['discount_price'] < $product['price']): 
                    $discP = round((($product['price'] - $product['discount_price']) / $product['price']) * 100);
                ?>
                    <span class="sb-badge-discount fs-6 px-3 py-2">Hemat <?= $discP ?>%</span>
                <?php endif; ?>
            </div>

            <!-- Thumbnail Selector -->
            <div class="d-flex gap-3 overflow-auto pb-2">
                <img src="<?= BASE_URL ?>/assets/images/products/<?= e($product['main_image']) ?>" 
                     class="gallery-thumb rounded-3 border border-2 border-primary" 
                     style="width: 76px; height: 76px; object-fit: cover; cursor: pointer;" 
                     data-full-src="<?= BASE_URL ?>/assets/images/products/<?= e($product['main_image']) ?>"
                     alt="Thumbnail Utama">

                <?php foreach ($galleryImages as $gImg): ?>
                    <img src="<?= BASE_URL ?>/assets/images/uploads/<?= e($gImg['image_url']) ?>" 
                         class="gallery-thumb rounded-3 border border-2" 
                         style="width: 76px; height: 76px; object-fit: cover; cursor: pointer;" 
                         data-full-src="<?= BASE_URL ?>/assets/images/uploads/<?= e($gImg['image_url']) ?>"
                         alt="Thumbnail Tambahan">
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Product Details Column -->
        <div class="col-lg-6">
            <div class="mb-2">
                <a href="<?= BASE_URL ?>/pages/products.php?category=<?= urlencode($product['category_slug']) ?>" class="badge bg-light text-uppercase fw-bold text-decoration-none px-3 py-2" style="color: var(--sb-brown);">
                    <?= e($product['category_name']) ?>
                </a>
            </div>

            <h1 class="h2 font-serif fw-bold text-dark mb-3"><?= e($product['name']) ?></h1>

            <!-- Ratings Summary -->
            <div class="d-flex align-items-center gap-2 mb-3">
                <div class="sb-stars mb-0 fs-6">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <i class="bi <?= $i <= round($ratingData['avg']) ? 'bi-star-fill text-warning' : 'bi-star text-muted' ?>"></i>
                    <?php endfor; ?>
                </div>
                <span class="fw-bold small"><?= $ratingData['avg'] ?></span>
                <span class="text-muted small">• (<?= $ratingData['count'] ?> ulasan pembeli)</span>
                <span class="text-muted small">• <?= $product['views_count'] ?> kali dilihat</span>
            </div>

            <!-- Pricing Box -->
            <div class="p-3 rounded-4 mb-4" style="background-color: var(--sb-beige-light);">
                <div class="d-flex align-items-baseline gap-3">
                    <span class="display-6 fw-bold" id="display-product-price" style="color: var(--sb-sage-dark);">
                        <?= format_rupiah($activePrice) ?>
                    </span>
                    <?php if (!empty($product['discount_price']) && $product['discount_price'] < $product['price']): ?>
                        <span class="fs-5 text-muted text-decoration-line-through">
                            <?= format_rupiah($product['price']) ?>
                        </span>
                    <?php endif; ?>
                </div>
                <div class="small text-muted mt-1">
                    <i class="bi bi-patch-check-fill text-success me-1"></i> Harga sudah termasuk garansi originalitas kain SerbaBed
                </div>
            </div>

            <!-- Form Add to Cart & Buy -->
            <form action="<?= BASE_URL ?>/pages/cart.php" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">

                <!-- Variants Selection (if any) -->
                <?php if (!empty($variants)): ?>
                    <div class="mb-4">
                        <label class="form-label fw-bold small text-uppercase" style="color: var(--sb-brown);">
                            Pilih Varian Ukuran &amp; Motif:
                        </label>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($variants as $idx => $v): 
                                $vPrice = $activePrice + (float)$v['price_modifier'];
                            ?>
                                <label class="sb-variant-pill <?= $idx === 0 ? 'active' : '' ?>">
                                    <input type="radio" name="variant_id" value="<?= $v['id'] ?>" class="d-none" 
                                           data-price="<?= format_rupiah($vPrice) ?>" 
                                           data-stock="<?= $v['stock'] ?>"
                                           <?= $idx === 0 ? 'checked' : '' ?>
                                           onchange="this.closest('.d-flex').querySelectorAll('.sb-variant-pill').forEach(el => el.classList.remove('active')); this.closest('.sb-variant-pill').classList.add('active');">
                                    <div class="small fw-bold"><?= e($v['size']) ?></div>
                                    <div class="smaller text-muted" style="font-size: 0.78rem;">
                                        <?= e($v['motif'] ?: $v['color']) ?> • Stok: <?= $v['stock'] ?>
                                    </div>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="mb-4">
                        <span class="small fw-bold text-muted">Spesifikasi Ukuran &amp; Warna:</span>
                        <div class="d-flex gap-2 mt-1">
                            <span class="badge bg-light text-dark border px-3 py-2"><i class="bi bi-aspect-ratio me-1"></i> <?= e($product['size'] ?: 'Ukuran Standar') ?></span>
                            <span class="badge bg-light text-dark border px-3 py-2"><i class="bi bi-palette me-1"></i> <?= e($product['color_motif'] ?: 'Warna Original') ?></span>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Stock Info & Quantity Selector -->
                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="form-label fw-bold small text-uppercase mb-0" style="color: var(--sb-brown);">Jumlah Pesanan:</label>
                        <span class="small text-muted">
                            Sisa Stok: <strong id="display-product-stock" class="text-dark"><?= !empty($variants) ? $variants[0]['stock'] : $product['stock'] ?></strong> unit
                        </span>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <div class="input-group" style="width: 140px;">
                            <button class="btn btn-outline-secondary qty-btn-minus" type="button"><i class="bi bi-dash"></i></button>
                            <input type="number" name="quantity" id="product-qty-input" class="form-control text-center qty-input" value="1" min="1" max="<?= !empty($variants) ? $variants[0]['stock'] : $product['stock'] ?>">
                            <button class="btn btn-outline-secondary qty-btn-plus" type="button"><i class="bi bi-plus"></i></button>
                        </div>
                        <span class="small text-muted">Maksimal per transaksi</span>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="d-flex gap-3 mb-4">
                    <button type="submit" class="btn btn-sb-primary btn-lg flex-grow-1" <?= ($product['stock'] <= 0) ? 'disabled' : '' ?>>
                        <i class="bi bi-cart-plus"></i> <?= $product['stock'] > 0 ? 'Tambah ke Keranjang' : 'Stok Habis' ?>
                    </button>
                    <a href="https://wa.me/<?= STORE_WHATSAPP ?>?text=Halo%20SerbaBed,%20saya%20mau%20tanya%20produk:%20<?= urlencode($product['name']) ?>" target="_blank" class="btn btn-sb-secondary btn-lg" title="Tanya via WhatsApp">
                        <i class="bi bi-whatsapp text-success"></i>
                    </a>
                </div>
            </form>

            <!-- Store Guarantee Points -->
            <div class="card border-0 rounded-4 p-3 bg-light">
                <div class="row g-2 text-muted small">
                    <div class="col-6 d-flex align-items-center gap-2">
                        <i class="bi bi-truck fs-5 text-success"></i>
                        <span>Pengiriman Seluruh Indonesia</span>
                    </div>
                    <div class="col-6 d-flex align-items-center gap-2">
                        <i class="bi bi-shield-check fs-5 text-success"></i>
                        <span>100% Produk Berkualitas</span>
                    </div>
                    <div class="col-6 d-flex align-items-center gap-2">
                        <i class="bi bi-arrow-repeat fs-5 text-success"></i>
                        <span>Retur Bila Cacat Jahitan</span>
                    </div>
                    <div class="col-6 d-flex align-items-center gap-2">
                        <i class="bi bi-clock-history fs-5 text-success"></i>
                        <span>Proses Cepat 1x24 Jam</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Product Description & Reviews Tabs -->
    <div class="mt-5 pt-4 border-top">
        <ul class="nav nav-tabs nav-fill mb-4 border-bottom-2" id="prodDetailTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active fw-bold fs-6 py-3" id="desc-tab" data-bs-toggle="tab" data-bs-target="#desc-pane" type="button" role="tab">
                    <i class="bi bi-file-text me-1"></i> Deskripsi Produk
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-bold fs-6 py-3" id="spec-tab" data-bs-toggle="tab" data-bs-target="#spec-pane" type="button" role="tab">
                    <i class="bi bi-card-checklist me-1"></i> Spesifikasi &amp; Perawatan
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-bold fs-6 py-3" id="review-tab" data-bs-toggle="tab" data-bs-target="#review-pane" type="button" role="tab">
                    <i class="bi bi-star me-1"></i> Ulasan Pembeli (<?= $ratingData['count'] ?>)
                </button>
            </li>
        </ul>

        <div class="tab-content bg-white p-4 rounded-4 shadow-sm" id="prodDetailTabContent">
            <!-- Deskripsi Tab -->
            <div class="tab-pane fade show active" id="desc-pane" role="tabpanel">
                <h5 class="fw-bold mb-3 font-serif">Tentang Produk Ini</h5>
                <div class="text-muted" style="line-height: 1.8;">
                    <?= nl2br(e($product['description'])) ?>
                </div>
            </div>

            <!-- Spesifikasi Tab -->
            <div class="tab-pane fade" id="spec-pane" role="tabpanel">
                <h5 class="fw-bold mb-3 font-serif">Spesifikasi Material &amp; Instruksi Perawatan</h5>
                <?php if (!empty($product['details'])): ?>
                    <div class="bg-light p-3 rounded-3 mb-3 text-muted" style="white-space: pre-line;">
                        <?= e($product['details']) ?>
                    </div>
                <?php else: ?>
                    <ul class="list-unstyled text-muted">
                        <li><strong>Kategori:</strong> <?= e($product['category_name']) ?></li>
                        <li><strong>Ukuran Standar:</strong> <?= e($product['size'] ?: 'Tersedia multi-ukuran') ?></li>
                        <li><strong>Warna/Motif:</strong> <?= e($product['color_motif'] ?: 'Beragam pilihan elegan') ?></li>
                        <li><strong>Perawatan:</strong> Cuci dengan putaran mesin lembut atau air dingin untuk keawetan serat kain.</li>
                    </ul>
                <?php endif; ?>
            </div>

            <!-- Ulasan Tab -->
            <div class="tab-pane fade" id="review-pane" role="tabpanel">
                <div class="row g-4">
                    <!-- Form Ulasan -->
                    <div class="col-lg-5 border-end-lg">
                        <h5 class="fw-bold mb-3 font-serif">Tulis Ulasan Anda</h5>
                        <?php if (is_logged_in()): ?>
                            <form action="<?= BASE_URL ?>/pages/product-detail.php?slug=<?= urlencode($slug) ?>" method="POST">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="submit_review">

                                <div class="mb-3">
                                    <label class="form-label small fw-bold">Rating Bintang:</label>
                                    <select name="rating" class="form-select form-select-sm" required>
                                        <option value="5">⭐⭐⭐⭐⭐ 5 - Sangat Puas &amp; Rekomendasi</option>
                                        <option value="4">⭐⭐⭐⭐ 4 - Puas &amp; Bahan Bagus</option>
                                        <option value="3">⭐⭐⭐ 3 - Cukup Baik</option>
                                        <option value="2">⭐⭐ 2 - Kurang Sesuai</option>
                                        <option value="1">⭐ 1 - Mengecewakan</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small fw-bold">Pengalaman Anda:</label>
                                    <textarea name="comment" rows="4" class="form-control" placeholder="Ceritakan bagaimana kelembutan sprei, kenyamanan saat tidur, atau kerapian jahitan..." required></textarea>
                                </div>

                                <button type="submit" class="btn btn-sb-primary btn-sm w-100">
                                    <i class="bi bi-send"></i> Kirim Ulasan
                                </button>
                            </form>
                        <?php else: ?>
                            <div class="alert alert-light border small text-muted">
                                <i class="bi bi-info-circle me-1"></i> Silakan <a href="<?= BASE_URL ?>/auth/login.php" class="fw-bold">masuk ke akun Anda</a> untuk memberikan rating dan ulasan pada produk ini.
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Daftar Ulasan -->
                    <div class="col-lg-7">
                        <h5 class="fw-bold mb-3 font-serif">Ulasan Terbaru</h5>
                        <?php if (empty($reviews)): ?>
                            <p class="text-muted small">Belum ada ulasan untuk produk ini. Jadilah yang pertama memberikan penilaian!</p>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-3">
                                <?php foreach ($reviews as $rev): ?>
                                    <div class="border-bottom pb-3">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <div class="fw-bold text-dark small"><?= e($rev['user_name']) ?> <span class="badge bg-success-subtle text-success small ms-1"><i class="bi bi-patch-check"></i> Pembeli Terverifikasi</span></div>
                                            <div class="small text-muted"><?= date('d M Y', strtotime($rev['created_at'])) ?></div>
                                        </div>
                                        <div class="sb-stars mb-1 fs-6">
                                            <?php for ($i = 0; $i < (int)$rev['rating']; $i++): ?><i class="bi bi-star-fill text-warning"></i><?php endfor; ?>
                                        </div>
                                        <p class="small text-muted mb-0"><?= e($rev['comment']) ?></p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Related Products -->
    <?php if (!empty($relatedProducts)): ?>
        <div class="mt-5 pt-4">
            <h3 class="font-serif mb-4">Produk Terkait Pilihan</h3>
            <div class="row g-4">
                <?php foreach ($relatedProducts as $rel): ?>
                    <div class="col-lg-3 col-md-6 col-sm-6">
                        <div class="sb-prod-card">
                            <div class="sb-prod-thumb">
                                <img src="<?= BASE_URL ?>/assets/images/products/<?= e($rel['main_image']) ?>" alt="<?= e($rel['name']) ?>" loading="lazy">
                            </div>
                            <div class="sb-prod-body">
                                <span class="sb-prod-category"><?= e($rel['category_name']) ?></span>
                                <h4 class="sb-prod-title">
                                    <a href="<?= BASE_URL ?>/pages/product-detail.php?slug=<?= urlencode($rel['slug']) ?>">
                                        <?= e($rel['name']) ?>
                                    </a>
                                </h4>
                                <div class="sb-prod-pricing">
                                    <span class="sb-price-main"><?= format_rupiah($rel['discount_price'] ?: $rel['price']) ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
