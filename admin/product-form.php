<?php
/**
 * SerbaBed - Form Tambah & Edit Produk
 * File: admin/product-form.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();

$productId = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;
$isEdit = $productId > 0;
$adminTitle = $isEdit ? 'Edit Produk Sprei' : 'Tambah Produk Baru';

$product = null;
$variants = [];

if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? LIMIT 1");
    $stmt->execute([$productId]);
    $product = $stmt->fetch();

    if (!$product) {
        set_flash('danger', 'Produk tidak ditemukan.');
        header('Location: ' . BASE_URL . '/admin/products.php');
        exit;
    }

    $stmtV = $pdo->prepare("SELECT * FROM product_variants WHERE product_id = ? ORDER BY id ASC");
    $stmtV->execute([$productId]);
    $variants = $stmtV->fetchAll();
}

$categories = $pdo->query("SELECT id, name FROM categories WHERE is_active = 1 ORDER BY name ASC")->fetchAll();
$errors = [];

// Handle Form Submission (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token sesi tidak valid.';
    } else {
        $name        = sanitize($_POST['name'] ?? '');
        $categoryId  = (int)($_POST['category_id'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $details     = trim($_POST['details'] ?? '');
        $price       = (float)($_POST['price'] ?? 0);
        $discPrice   = !empty($_POST['discount_price']) ? (float)$_POST['discount_price'] : null;
        $stock       = (int)($_POST['stock'] ?? 0);
        $size        = sanitize($_POST['size'] ?? '');
        $colorMotif  = sanitize($_POST['color_motif'] ?? '');
        $isActive    = isset($_POST['is_active']) ? 1 : 0;
        $isFeatured  = isset($_POST['is_featured']) ? 1 : 0;
        $isBest      = isset($_POST['is_bestseller']) ? 1 : 0;

        if (empty($name)) $errors[] = 'Nama produk wajib diisi.';
        if ($categoryId <= 0) $errors[] = 'Pilih kategori produk.';
        if (empty($description)) $errors[] = 'Deskripsi produk wajib diisi.';
        if ($price <= 0) $errors[] = 'Harga produk harus lebih dari 0.';

        // Slug generation
        $slug = slugify($name);
        if ($isEdit) {
            $stmtSlug = $pdo->prepare("SELECT id FROM products WHERE slug = ? AND id != ? LIMIT 1");
            $stmtSlug->execute([$slug, $productId]);
            if ($stmtSlug->fetch()) {
                $slug = $slug . '-' . time();
            }
        } else {
            $stmtSlug = $pdo->prepare("SELECT id FROM products WHERE slug = ? LIMIT 1");
            $stmtSlug->execute([$slug]);
            if ($stmtSlug->fetch()) {
                $slug = $slug . '-' . time();
            }
        }

        // Image upload handling
        $mainImage = $product['main_image'] ?? 'prod-1.jpg';
        if (isset($_FILES['main_image']) && $_FILES['main_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadRes = upload_image($_FILES['main_image'], 'products');
            if ($uploadRes['success']) {
                $mainImage = $uploadRes['filename'];
            } else {
                $errors[] = $uploadRes['message'];
            }
        }

        if (empty($errors)) {
            try {
                $pdo->beginTransaction();

                if ($isEdit) {
                    $stmtUpd = $pdo->prepare("
                        UPDATE products SET 
                            category_id = ?, name = ?, slug = ?, description = ?, details = ?,
                            price = ?, discount_price = ?, stock = ?, size = ?, color_motif = ?,
                            main_image = ?, is_active = ?, is_featured = ?, is_bestseller = ?
                        WHERE id = ?
                    ");
                    $stmtUpd->execute([
                        $categoryId, $name, $slug, $description, $details,
                        $price, $discPrice, $stock, $size, $colorMotif,
                        $mainImage, $isActive, $isFeatured, $isBest, $productId
                    ]);
                    $targetProdId = $productId;
                } else {
                    $stmtIns = $pdo->prepare("
                        INSERT INTO products (
                            category_id, name, slug, description, details,
                            price, discount_price, stock, size, color_motif,
                            main_image, is_active, is_featured, is_bestseller
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmtIns->execute([
                        $categoryId, $name, $slug, $description, $details,
                        $price, $discPrice, $stock, $size, $colorMotif,
                        $mainImage, $isActive, $isFeatured, $isBest
                    ]);
                    $targetProdId = (int)$pdo->lastInsertId();
                }

                // Handle Variants
                if (!empty($_POST['variant_size'])) {
                    // Remove existing variants on edit
                    if ($isEdit) {
                        $pdo->prepare("DELETE FROM product_variants WHERE product_id = ?")->execute([$targetProdId]);
                    }

                    $vSizes     = $_POST['variant_size'];
                    $vColors    = $_POST['variant_color'] ?? [];
                    $vMotifs    = $_POST['variant_motif'] ?? [];
                    $vModifiers = $_POST['variant_modifier'] ?? [];
                    $vStocks    = $_POST['variant_stock'] ?? [];

                    $stmtInsVar = $pdo->prepare("
                        INSERT INTO product_variants (product_id, size, color, motif, price_modifier, stock)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");

                    for ($i = 0; $i < count($vSizes); $i++) {
                        $vSize = trim($vSizes[$i]);
                        if (!empty($vSize)) {
                            $vColor = trim($vColors[$i] ?? 'Standar');
                            $vMotif = trim($vMotifs[$i] ?? '');
                            $vMod   = (float)($vModifiers[$i] ?? 0);
                            $vStk   = (int)($vStocks[$i] ?? 10);
                            $stmtInsVar->execute([$targetProdId, $vSize, $vColor, $vMotif, $vMod, $vStk]);
                        }
                    }
                }

                $pdo->commit();
                set_flash('success', $isEdit ? 'Data produk berhasil diperbarui!' : 'Produk baru berhasil ditambahkan!');
                header('Location: ' . BASE_URL . '/admin/products.php');
                exit;

            } catch (Exception $e) {
                $pdo->rollBack();
                $errors[] = 'Gagal menyimpan produk: ' . $e->getMessage();
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><?= $isEdit ? 'Edit Produk: ' . e($product['name']) : 'Tambah Produk Baru' ?></h4>
        <span class="text-muted small">Kelola informasi sprei, harga, foto, dan varian ukuran/warna</span>
    </div>
    <a href="<?= BASE_URL ?>/admin/products.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Kembali ke Daftar
    </a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger mb-4 shadow-sm">
        <ul class="mb-0 ps-3 small">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="POST" action="<?= $isEdit ? BASE_URL . '/admin/product-form.php?id=' . $productId : BASE_URL . '/admin/product-form.php' ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <div class="row g-4">
        <!-- Left: Primary Details -->
        <div class="col-lg-8">
            <div class="admin-card mb-4">
                <div class="admin-card-header">
                    <h5>Informasi Utama Produk</h5>
                </div>
                <div class="admin-card-body">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nama Produk <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="Contoh: Sprei Tencel 60S Luxury - Sage Green Botanical" 
                               value="<?= e($_POST['name'] ?? ($product['name'] ?? '')) ?>" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Kategori Produk <span class="text-danger">*</span></label>
                            <select name="category_id" class="form-select" required>
                                <option value="">-- Pilih Kategori --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= (int)($_POST['category_id'] ?? ($product['category_id'] ?? 0)) === (int)$cat['id'] ? 'selected' : '' ?>>
                                        <?= e($cat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Warna / Motif Utama</label>
                            <input type="text" name="color_motif" class="form-control" placeholder="Contoh: Sage Green Botanical" 
                                   value="<?= e($_POST['color_motif'] ?? ($product['color_motif'] ?? '')) ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Deskripsi Lengkap <span class="text-danger">*</span></label>
                        <textarea name="description" rows="5" class="form-control" placeholder="Jelaskan kenyamanan, sensasi dingin, dan keunggulan produk sprei ini..." required><?= e($_POST['description'] ?? ($product['description'] ?? '')) ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Spesifikasi Material &amp; Instruksi Perawatan</label>
                        <textarea name="details" rows="4" class="form-control" placeholder="Material: 100% Katun Combed / Tencel 60S&#10;Tinggi Karet: 35cm keliling fitted&#10;Cara Cuci: Mesin cuci putaran lembut"><?= e($_POST['details'] ?? ($product['details'] ?? '')) ?></textarea>
                    </div>
                </div>
            </div>

            <!-- Variants Box -->
            <div class="admin-card">
                <div class="admin-card-header d-flex justify-content-between align-items-center">
                    <h5>Varian Produk (Ukuran &amp; Warna)</h5>
                    <button type="button" class="btn btn-outline-primary btn-sm" id="btnAddVariant">
                        <i class="bi bi-plus-circle me-1"></i> Tambah Varian
                    </button>
                </div>
                <div class="admin-card-body">
                    <p class="small text-muted mb-3">Atur varian ukuran kasur (King, Queen, Single), warna, dan selisih harganya.</p>
                    
                    <div id="variantsContainer" class="d-flex flex-column gap-3">
                        <?php if (!empty($variants)): ?>
                            <?php foreach ($variants as $idx => $v): ?>
                                <div class="row g-2 align-items-center p-2 border rounded-3 bg-light variant-row">
                                    <div class="col-md-3">
                                        <input type="text" name="variant_size[]" class="form-control form-control-sm" placeholder="Ukuran (King 180x200)" value="<?= e($v['size']) ?>" required>
                                    </div>
                                    <div class="col-md-3">
                                        <input type="text" name="variant_color[]" class="form-control form-control-sm" placeholder="Warna/Motif" value="<?= e($v['color']) ?>">
                                    </div>
                                    <div class="col-md-2">
                                        <input type="number" name="variant_modifier[]" class="form-control form-control-sm" placeholder="+/- Harga (Rp)" value="<?= (int)$v['price_modifier'] ?>">
                                    </div>
                                    <div class="col-md-2">
                                        <input type="number" name="variant_stock[]" class="form-control form-control-sm" placeholder="Stok" value="<?= $v['stock'] ?>" required>
                                    </div>
                                    <div class="col-md-2 text-end">
                                        <button type="button" class="btn btn-outline-danger btn-sm" onclick="this.closest('.variant-row').remove();">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Pricing, Stock, Photos & Status -->
        <div class="col-lg-4">
            <!-- Pricing & Stock -->
            <div class="admin-card mb-4">
                <div class="admin-card-header">
                    <h5>Harga &amp; Ketersediaan</h5>
                </div>
                <div class="admin-card-body">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Harga Normal (Rp) <span class="text-danger">*</span></label>
                        <input type="number" name="price" class="form-control" placeholder="329000" 
                               value="<?= e($_POST['price'] ?? ($product['price'] ?? '')) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Harga Promo / Diskon (Rp)</label>
                        <input type="number" name="discount_price" class="form-control" placeholder="289000 (Kosongkan jika tidak ada)" 
                               value="<?= e($_POST['discount_price'] ?? ($product['discount_price'] ?? '')) ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Stok Utama (Unit) <span class="text-danger">*</span></label>
                        <input type="number" name="stock" class="form-control" placeholder="35" 
                               value="<?= e($_POST['stock'] ?? ($product['stock'] ?? '15')) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Ukuran Default / Tertera</label>
                        <input type="text" name="size" class="form-control" placeholder="King (180x200x35)" 
                               value="<?= e($_POST['size'] ?? ($product['size'] ?? 'King (180x200x35)')) ?>">
                    </div>
                </div>
            </div>

            <!-- Image Upload -->
            <div class="admin-card mb-4">
                <div class="admin-card-header">
                    <h5>Foto Utama Produk</h5>
                </div>
                <div class="admin-card-body text-center">
                    <?php if ($isEdit && !empty($product['main_image'])): ?>
                        <div class="mb-3">
                            <img id="imagePreview" src="<?= BASE_URL ?>/assets/images/products/<?= e($product['main_image']) ?>" 
                                 alt="Preview" class="img-fluid rounded-3 border" style="max-height: 200px; object-fit: cover;">
                        </div>
                    <?php else: ?>
                        <div class="mb-3">
                            <img id="imagePreview" src="#" alt="Preview" class="img-fluid rounded-3 border" style="max-height: 200px; display: none;">
                        </div>
                    <?php endif; ?>

                    <input type="file" name="main_image" class="form-control form-control-sm image-upload-preview" 
                           data-preview-target="imagePreview" accept="image/*">
                    <span class="smaller text-muted d-block mt-1" style="font-size: 0.78rem;">Format: JPG, PNG, WEBP (Maks 3MB)</span>
                </div>
            </div>

            <!-- Status Checkboxes -->
            <div class="admin-card mb-4">
                <div class="admin-card-header">
                    <h5>Visibilitas &amp; Label</h5>
                </div>
                <div class="admin-card-body">
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="is_active" id="isActiveCheck" 
                               <?= !isset($product) || $product['is_active'] ? 'checked' : '' ?>>
                        <label class="form-check-label small fw-bold" for="isActiveCheck">Produk Aktif (Tampil di Toko)</label>
                    </div>

                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="is_bestseller" id="isBestCheck" 
                               <?= !empty($product['is_bestseller']) ? 'checked' : '' ?>>
                        <label class="form-check-label small fw-bold" for="isBestCheck">Tandai Sebagai Terlaris (Bestseller)</label>
                    </div>

                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_featured" id="isFeatCheck" 
                               <?= !empty($product['is_featured']) ? 'checked' : '' ?>>
                        <label class="form-check-label small fw-bold" for="isFeatCheck">Tandai Sebagai Produk Unggulan</label>
                    </div>
                </div>
            </div>

            <!-- Submit Button -->
            <button type="submit" class="btn btn-sb-primary btn-lg w-100 py-3 shadow">
                <i class="bi bi-save me-1"></i> <?= $isEdit ? 'Simpan Perubahan' : 'Terbitkan Produk Baru' ?>
            </button>
        </div>
    </div>
</form>

<script>
document.getElementById('btnAddVariant')?.addEventListener('click', function () {
    const container = document.getElementById('variantsContainer');
    const div = document.createElement('div');
    div.className = 'row g-2 align-items-center p-2 border rounded-3 bg-light variant-row';
    div.innerHTML = `
        <div class="col-md-3">
            <input type="text" name="variant_size[]" class="form-control form-control-sm" placeholder="Ukuran (Queen 160x200)" required>
        </div>
        <div class="col-md-3">
            <input type="text" name="variant_color[]" class="form-control form-control-sm" placeholder="Warna/Motif">
        </div>
        <div class="col-md-2">
            <input type="number" name="variant_modifier[]" class="form-control form-control-sm" placeholder="+/- Harga (Rp)" value="0">
        </div>
        <div class="col-md-2">
            <input type="number" name="variant_stock[]" class="form-control form-control-sm" placeholder="Stok" value="10" required>
        </div>
        <div class="col-md-2 text-end">
            <button type="button" class="btn btn-outline-danger btn-sm" onclick="this.closest('.variant-row').remove();">
                <i class="bi bi-trash"></i>
            </button>
        </div>
    `;
    container.appendChild(div);
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
