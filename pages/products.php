<?php
/**
 * SerbaBed - Katalog & Pencarian Produk
 * File: pages/products.php
 */

declare(strict_types=1);

$pageTitle = 'Katalog Koleksi Sprei & Perlengkapan Tidur';
$pageDesc = 'Jelajahi beragam pilihan sprei katun, tencel, waterproof, dan bed cover nyaman dengan harga terbaik di SerbaBed.';

require_once __DIR__ . '/../includes/header.php';

// Get Filter Parameters
$q           = sanitize($_GET['q'] ?? '');
$catSlug     = sanitize($_GET['category'] ?? '');
$sizeFilter  = sanitize($_GET['size'] ?? '');
$sort        = sanitize($_GET['sort'] ?? 'newest');
$minPrice    = isset($_GET['min_price']) && is_numeric($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$maxPrice    = isset($_GET['max_price']) && is_numeric($_GET['max_price']) ? (float)$_GET['max_price'] : 0;
$isFeatured  = isset($_GET['featured']) ? (int)$_GET['featured'] : null;
$isBest      = isset($_GET['bestseller']) ? (int)$_GET['bestseller'] : null;

// Build query
$where = ['p.is_active = 1'];
$params = [];

if ($q !== '') {
    $where[] = '(p.name LIKE ? OR p.description LIKE ? OR p.color_motif LIKE ?)';
    $searchTerm = "%{$q}%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if ($catSlug !== '') {
    $where[] = 'c.slug = ?';
    $params[] = $catSlug;
}

if ($sizeFilter !== '') {
    $where[] = 'p.size LIKE ?';
    $params[] = "%{$sizeFilter}%";
}

if ($minPrice > 0) {
    $where[] = 'COALESCE(p.discount_price, p.price) >= ?';
    $params[] = $minPrice;
}

if ($maxPrice > 0 && $maxPrice >= $minPrice) {
    $where[] = 'COALESCE(p.discount_price, p.price) <= ?';
    $params[] = $maxPrice;
}

if ($isFeatured !== null) {
    $where[] = 'p.is_featured = ?';
    $params[] = $isFeatured;
}

if ($isBest !== null) {
    $where[] = 'p.is_bestseller = ?';
    $params[] = $isBest;
}

// Sorting logic
$orderBy = match ($sort) {
    'price_asc'  => 'COALESCE(p.discount_price, p.price) ASC',
    'price_desc' => 'COALESCE(p.discount_price, p.price) DESC',
    'popular'    => 'p.views_count DESC',
    default      => 'p.id DESC',
};

$sql = "
    SELECT p.*, c.name AS category_name, c.slug AS category_slug 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    WHERE " . implode(' AND ', $where) . " 
    ORDER BY {$orderBy}
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();
$totalFound = count($products);

// All Categories for filter sidebar
$allCategories = $pdo->query("
    SELECT c.*, COUNT(p.id) AS total_prod 
    FROM categories c 
    LEFT JOIN products p ON c.id = p.category_id AND p.is_active = 1
    WHERE c.is_active = 1 
    GROUP BY c.id 
    ORDER BY c.sort_order ASC
")->fetchAll();
?>

<div class="py-4 border-bottom bg-white">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1 small">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/index.php">Beranda</a></li>
                <li class="breadcrumb-item active" aria-current="page">Katalog Produk</li>
                <?php if ($catSlug): ?>
                    <li class="breadcrumb-item active text-capitalize"><?= e(str_replace('-', ' ', $catSlug)) ?></li>
                <?php endif; ?>
            </ol>
        </nav>
        <h1 class="h3 font-serif mb-0">
            <?= $catSlug ? 'Koleksi ' . e(ucwords(str_replace('-', ' ', $catSlug))) : 'Semua Koleksi Sprei' ?>
        </h1>
    </div>
</div>

<div class="container py-5">
    <div class="row g-4">
        <!-- Sidebar Filter -->
        <div class="col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 p-4 sticky-top" style="top: 90px; background-color: #fff;">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold mb-0"><i class="bi bi-funnel me-1"></i> Filter Produk</h5>
                    <a href="<?= BASE_URL ?>/pages/products.php" class="small text-muted text-decoration-underline">Reset</a>
                </div>

                <form method="GET" action="<?= BASE_URL ?>/pages/products.php">
                    <?php if ($q): ?>
                        <input type="hidden" name="q" value="<?= e($q) ?>">
                    <?php endif; ?>

                    <!-- Filter Kategori -->
                    <div class="mb-4">
                        <label class="form-label fw-bold small text-uppercase" style="color: var(--sb-brown);">Kategori</label>
                        <div class="d-flex flex-column gap-2">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="category" id="cat-all" value="" <?= $catSlug === '' ? 'checked' : '' ?> onchange="this.form.submit()">
                                <label class="form-check-label small" for="cat-all">Semua Kategori</label>
                            </div>
                            <?php foreach ($allCategories as $c): ?>
                                <div class="form-check d-flex justify-content-between align-items-center">
                                    <div>
                                        <input class="form-check-input" type="radio" name="category" id="cat-<?= $c['id'] ?>" value="<?= e($c['slug']) ?>" <?= $catSlug === $c['slug'] ? 'checked' : '' ?> onchange="this.form.submit()">
                                        <label class="form-check-label small" for="cat-<?= $c['id'] ?>"><?= e($c['name']) ?></label>
                                    </div>
                                    <span class="badge rounded-pill bg-light text-muted small"><?= $c['total_prod'] ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <hr class="my-3">

                    <!-- Filter Ukuran -->
                    <div class="mb-4">
                        <label class="form-label fw-bold small text-uppercase" style="color: var(--sb-brown);">Ukuran Sprei</label>
                        <select name="size" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Semua Ukuran</option>
                            <option value="Single" <?= $sizeFilter === 'Single' ? 'selected' : '' ?>>Single (100x200 / 120x200)</option>
                            <option value="Queen" <?= $sizeFilter === 'Queen' ? 'selected' : '' ?>>Queen (160x200)</option>
                            <option value="King" <?= $sizeFilter === 'King' ? 'selected' : '' ?>>King (180x200)</option>
                            <option value="Super King" <?= $sizeFilter === 'Super King' ? 'selected' : '' ?>>Super King (200x200)</option>
                        </select>
                    </div>

                    <hr class="my-3">

                    <!-- Filter Rentang Harga -->
                    <div class="mb-4">
                        <label class="form-label fw-bold small text-uppercase" style="color: var(--sb-brown);">Rentang Harga (Rp)</label>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <input type="number" name="min_price" class="form-control form-control-sm" placeholder="Min" value="<?= $minPrice > 0 ? (int)$minPrice : '' ?>">
                            </div>
                            <div class="col-6">
                                <input type="number" name="max_price" class="form-control form-control-sm" placeholder="Max" value="<?= $maxPrice > 0 ? (int)$maxPrice : '' ?>">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-sb-primary btn-sm w-100">Terapkan Filter</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Product Grid List -->
        <div class="col-lg-9">
            <!-- Header Sort & Status -->
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-4 pb-3 border-bottom">
                <div class="text-muted small mb-2 mb-sm-0">
                    Menampilkan <strong><?= $totalFound ?></strong> produk
                    <?php if ($q): ?> untuk kata kunci "<em><?= e($q) ?></em>"<?php endif; ?>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <span class="small text-muted text-nowrap">Urutkan:</span>
                    <form method="GET" action="<?= BASE_URL ?>/pages/products.php" id="sortForm">
                        <?php if ($q): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
                        <?php if ($catSlug): ?><input type="hidden" name="category" value="<?= e($catSlug) ?>"><?php endif; ?>
                        <?php if ($sizeFilter): ?><input type="hidden" name="size" value="<?= e($sizeFilter) ?>"><?php endif; ?>
                        <?php if ($minPrice > 0): ?><input type="hidden" name="min_price" value="<?= (int)$minPrice ?>"><?php endif; ?>
                        <?php if ($maxPrice > 0): ?><input type="hidden" name="max_price" value="<?= (int)$maxPrice ?>"><?php endif; ?>

                        <select name="sort" class="form-select form-select-sm" onchange="document.getElementById('sortForm').submit()">
                            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Terbaru</option>
                            <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Harga: Rendah ke Tinggi</option>
                            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Harga: Tinggi ke Rendah</option>
                            <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Paling Populer</option>
                        </select>
                    </form>
                </div>
            </div>

            <!-- Product Cards -->
            <?php if (empty($products)): ?>
                <div class="text-center py-5 bg-white rounded-4 shadow-sm p-5">
                    <i class="bi bi-search display-3 text-muted"></i>
                    <h4 class="mt-3 font-serif">Produk Tidak Ditemukan</h4>
                    <p class="text-muted">Maaf, kami tidak menemukan produk yang cocok dengan kriteria filter atau pencarian Anda.</p>
                    <a href="<?= BASE_URL ?>/pages/products.php" class="btn btn-sb-primary mt-2">
                        Reset Filter &amp; Lihat Semua
                    </a>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($products as $prod): ?>
                        <div class="col-md-4 col-sm-6">
                            <div class="sb-prod-card">
                                <div class="sb-prod-thumb">
                                    <img src="<?= BASE_URL ?>/assets/images/products/<?= e($prod['main_image']) ?>" alt="<?= e($prod['name']) ?>" loading="lazy">
                                    <?php if (!empty($prod['discount_price']) && $prod['discount_price'] < $prod['price']): 
                                        $discountPercent = round((($prod['price'] - $prod['discount_price']) / $prod['price']) * 100);
                                    ?>
                                        <span class="sb-badge-discount">-<?= $discountPercent ?>%</span>
                                    <?php endif; ?>
                                    <?php if ($prod['is_bestseller']): ?>
                                        <span class="sb-badge-tag"><i class="bi bi-star-fill text-warning"></i> Best</span>
                                    <?php endif; ?>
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
                                        <?php if ($prod['color_motif']): ?>
                                            <span class="ms-1">• <?= e($prod['color_motif']) ?></span>
                                        <?php endif; ?>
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
                                            <i class="bi bi-eye"></i> Detail Produk
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
