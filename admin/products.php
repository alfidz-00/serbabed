<?php
/**
 * SerbaBed - Manajemen Produk Admin
 * File: admin/products.php
 */

declare(strict_types=1);

$adminTitle = 'Manajemen Produk Sprei';
require_once __DIR__ . '/includes/header.php';

// Handle Delete Product (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_product') {
    if (!validate_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('danger', 'Token CSRF tidak valid.');
    } else {
        $delId = (int)($_POST['product_id'] ?? 0);
        // Check if product is in order_items
        $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM order_items WHERE product_id = ?");
        $stmtCheck->execute([$delId]);
        $hasOrders = (int)$stmtCheck->fetchColumn() > 0;

        if ($hasOrders) {
            // Soft delete/deactivate if has past orders
            $pdo->prepare("UPDATE products SET is_active = 0 WHERE id = ?")->execute([$delId]);
            set_flash('warning', 'Produk memiliki riwayat pesanan, status telah diubah menjadi non-aktif.');
        } else {
            $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$delId]);
            set_flash('success', 'Produk berhasil dihapus dari sistem.');
        }
    }
    header('Location: ' . BASE_URL . '/admin/products.php');
    exit;
}

// Filters
$q       = sanitize($_GET['q'] ?? '');
$catId   = isset($_GET['category_id']) && is_numeric($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
$stockSt = sanitize($_GET['stock_status'] ?? '');

$where = ['1=1'];
$params = [];

if ($q !== '') {
    $where[] = '(p.name LIKE ? OR p.color_motif LIKE ?)';
    $params[] = "%{$q}%";
    $params[] = "%{$q}%";
}

if ($catId > 0) {
    $where[] = 'p.category_id = ?';
    $params[] = $catId;
}

if ($stockSt === 'low') {
    $where[] = 'p.stock <= 5';
} elseif ($stockSt === 'out') {
    $where[] = 'p.stock = 0';
}

$sql = "
    SELECT p.*, c.name AS category_name 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    WHERE " . implode(' AND ', $where) . " 
    ORDER BY p.id DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Daftar Produk Sprei &amp; Bedding</h4>
        <span class="text-muted small">Total <strong><?= count($products) ?></strong> produk terdaftar</span>
    </div>
    <div>
        <a href="<?= BASE_URL ?>/admin/product-form.php" class="btn btn-success d-inline-flex align-items-center gap-2">
            <i class="bi bi-plus-circle"></i> Tambah Produk Baru
        </a>
    </div>
</div>

<!-- Filters Card -->
<div class="admin-card p-3 mb-4">
    <form method="GET" action="<?= BASE_URL ?>/admin/products.php" class="row g-2 align-items-center">
        <div class="col-md-5">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                <input type="text" name="q" class="form-control" placeholder="Cari nama produk, motif..." value="<?= e($q) ?>">
            </div>
        </div>
        <div class="col-md-3">
            <select name="category_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="0">Semua Kategori</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>" <?= $catId === (int)$cat['id'] ? 'selected' : '' ?>>
                        <?= e($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <select name="stock_status" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Stok</option>
                <option value="low" <?= $stockSt === 'low' ? 'selected' : '' ?>>Stok Menipis (&le; 5)</option>
                <option value="out" <?= $stockSt === 'out' ? 'selected' : '' ?>>Stok Habis (0)</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-outline-primary btn-sm w-100">Filter</button>
            <?php if ($q || $catId || $stockSt): ?>
                <a href="<?= BASE_URL ?>/admin/products.php" class="btn btn-outline-secondary btn-sm" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Products Table -->
<div class="admin-card">
    <div class="table-responsive">
        <table class="table table-admin align-middle">
            <thead>
                <tr>
                    <th style="width: 70px;">Foto</th>
                    <th>Nama Produk</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Status</th>
                    <th class="text-end" style="width: 130px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">Tidak ada produk yang cocok dengan pencarian.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($products as $p): ?>
                        <tr>
                            <td>
                                <img src="<?= BASE_URL ?>/assets/images/products/<?= e($p['main_image']) ?>" 
                                     alt="<?= e($p['name']) ?>" 
                                     class="rounded-3 border" 
                                     style="width: 50px; height: 50px; object-fit: cover;">
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= e($p['name']) ?></div>
                                <div class="small text-muted">
                                    Ukuran: <?= e($p['size'] ?: '-') ?> • Warna: <?= e($p['color_motif'] ?: '-') ?>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border"><?= e($p['category_name']) ?></span>
                            </td>
                            <td>
                                <?php if (!empty($p['discount_price']) && $p['discount_price'] < $p['price']): ?>
                                    <div class="fw-bold text-success"><?= format_rupiah($p['discount_price']) ?></div>
                                    <div class="smaller text-muted text-decoration-line-through"><?= format_rupiah($p['price']) ?></div>
                                <?php else: ?>
                                    <div class="fw-bold"><?= format_rupiah($p['price']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($p['stock'] <= 0): ?>
                                    <span class="badge bg-danger">Habis (0)</span>
                                <?php elseif ($p['stock'] <= 5): ?>
                                    <span class="badge bg-warning text-dark">Sisa <?= $p['stock'] ?></span>
                                <?php else: ?>
                                    <span class="badge bg-success-subtle text-success"><?= $p['stock'] ?> unit</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($p['is_active']): ?>
                                    <span class="badge bg-success">Aktif</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Non-Aktif</span>
                                <?php endif; ?>
                                <?php if ($p['is_bestseller']): ?>
                                    <span class="badge bg-warning text-dark"><i class="bi bi-star-fill"></i> Best</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a href="<?= BASE_URL ?>/admin/product-form.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary btn-action" title="Edit Produk">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form action="<?= BASE_URL ?>/admin/products.php" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus produk ini?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_product">
                                    <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger btn-action" title="Hapus Produk">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
