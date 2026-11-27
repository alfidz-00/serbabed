<?php
/**
 * SerbaBed - Keranjang Belanja (Shopping Cart)
 * File: pages/cart.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('danger', 'Sesi tidak valid. Silakan coba kembali.');
        header('Location: ' . BASE_URL . '/pages/cart.php');
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $productId = (int)($_POST['product_id'] ?? 0);
        $variantId = !empty($_POST['variant_id']) ? (int)$_POST['variant_id'] : null;
        $qty       = (int)($_POST['quantity'] ?? 1);

        $res = add_to_cart($pdo, $productId, $variantId, $qty);
        if ($res['success']) {
            set_flash('success', $res['message']);
        } else {
            set_flash('danger', $res['message']);
        }
        header('Location: ' . BASE_URL . '/pages/cart.php');
        exit;
    }

    if ($action === 'update') {
        $itemId = (int)($_POST['item_id'] ?? 0);
        $qty    = (int)($_POST['quantity'] ?? 1);
        update_cart_item($pdo, $itemId, $qty);
        set_flash('success', 'Jumlah produk berhasil diperbarui.');
        header('Location: ' . BASE_URL . '/pages/cart.php');
        exit;
    }

    if ($action === 'remove') {
        $itemId = (int)($_POST['item_id'] ?? 0);
        remove_from_cart($pdo, $itemId);
        set_flash('info', 'Item berhasil dihapus dari keranjang.');
        header('Location: ' . BASE_URL . '/pages/cart.php');
        exit;
    }

    if ($action === 'clear') {
        clear_cart($pdo);
        unset($_SESSION['applied_coupon']);
        set_flash('info', 'Keranjang belanja telah dikosongkan.');
        header('Location: ' . BASE_URL . '/pages/cart.php');
        exit;
    }

    if ($action === 'apply_coupon') {
        $code = strtoupper(sanitize($_POST['coupon_code'] ?? ''));
        $stmtC = $pdo->prepare("SELECT * FROM coupons WHERE code = ? AND is_active = 1 AND (expires_at IS NULL OR expires_at >= CURDATE()) LIMIT 1");
        $stmtC->execute([$code]);
        $coupon = $stmtC->fetch();

        if ($coupon) {
            $_SESSION['applied_coupon'] = $coupon;
            set_flash('success', 'Kupon "' . e($coupon['code']) . '" berhasil diterapkan!');
        } else {
            unset($_SESSION['applied_coupon']);
            set_flash('danger', 'Kode kupon tidak valid atau sudah kedaluwarsa.');
        }
        header('Location: ' . BASE_URL . '/pages/cart.php');
        exit;
    }

    if ($action === 'remove_coupon') {
        unset($_SESSION['applied_coupon']);
        set_flash('info', 'Kupon promo berhasil dibatalkan.');
        header('Location: ' . BASE_URL . '/pages/cart.php');
        exit;
    }
}

$pageTitle = 'Keranjang Belanja';
require_once __DIR__ . '/../includes/header.php';

$cartItems = get_cart_items($pdo);
$subtotal = 0;
foreach ($cartItems as $it) {
    $subtotal += ($it['price'] * $it['quantity']);
}

// Coupon discount calculation
$discountAmount = 0;
$appliedCoupon = $_SESSION['applied_coupon'] ?? null;
if ($appliedCoupon && $subtotal >= (float)$appliedCoupon['min_spend']) {
    if ($appliedCoupon['discount_type'] === 'percentage') {
        $discountAmount = ($subtotal * (float)$appliedCoupon['discount_value']) / 100;
        if (!empty($appliedCoupon['max_discount']) && $discountAmount > (float)$appliedCoupon['max_discount']) {
            $discountAmount = (float)$appliedCoupon['max_discount'];
        }
    } else {
        $discountAmount = (float)$appliedCoupon['discount_value'];
    }
} elseif ($appliedCoupon && $subtotal < (float)$appliedCoupon['min_spend']) {
    // If under min spend, inform user
    $minDiff = (float)$appliedCoupon['min_spend'] - $subtotal;
    set_flash('warning', 'Belanja minimal untuk kupon ini adalah ' . format_rupiah($appliedCoupon['min_spend']) . '. Tambahkan ' . format_rupiah($minDiff) . ' lagi.');
    $discountAmount = 0;
}

$total = max(0, $subtotal - $discountAmount);
?>

<div class="py-4 border-bottom bg-white">
    <div class="container">
        <h1 class="h3 font-serif mb-1">Keranjang Belanja</h1>
        <p class="text-muted small mb-0">Periksa kembali item sprei pilihan Anda sebelum melangkah ke proses checkout.</p>
    </div>
</div>

<div class="container py-5">
    <?php if (empty($cartItems)): ?>
        <div class="text-center py-5 bg-white rounded-4 shadow-sm p-5">
            <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center p-4 mb-3" style="width: 100px; height: 100px;">
                <i class="bi bi-bag-x display-4 text-muted"></i>
            </div>
            <h4 class="font-serif">Keranjang Belanja Masih Kosong</h4>
            <p class="text-muted mx-auto" style="max-width: 420px;">
                Anda belum memilih sprei atau perlengkapan tidur. Jelajahi katalog kami dan temukan sprei ternyaman untuk hunian Anda.
            </p>
            <a href="<?= BASE_URL ?>/pages/products.php" class="btn btn-sb-primary btn-lg mt-2">
                <i class="bi bi-cart-plus me-1"></i> Mulai Berbelanja
            </a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <!-- Items Table -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
                    <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center border-bottom">
                        <span class="fw-bold">Daftar Item (<?= count($cartItems) ?> Produk)</span>
                        <form action="<?= BASE_URL ?>/pages/cart.php" method="POST" onsubmit="return confirm('Kosongkan semua item di keranjang?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="clear">
                            <button type="submit" class="btn btn-link text-danger p-0 small text-decoration-none">
                                <i class="bi bi-trash3"></i> Kosongkan Keranjang
                            </button>
                        </form>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light small text-uppercase">
                                <tr>
                                    <th class="ps-4" style="width: 45%;">Produk</th>
                                    <th style="width: 18%;">Harga</th>
                                    <th style="width: 20%;">Jumlah</th>
                                    <th class="text-end pe-4" style="width: 17%;">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cartItems as $item): 
                                    $itemSub = $item['price'] * $item['quantity'];
                                    $maxStock = $item['variant_stock'] !== null ? (int)$item['variant_stock'] : (int)$item['product_stock'];
                                ?>
                                    <tr class="border-bottom">
                                        <td class="ps-4 py-3">
                                            <div class="d-flex align-items-center gap-3">
                                                <img src="<?= BASE_URL ?>/assets/images/products/<?= e($item['main_image']) ?>" alt="<?= e($item['product_name']) ?>" class="rounded-3" style="width: 68px; height: 68px; object-fit: cover;">
                                                <div>
                                                    <a href="<?= BASE_URL ?>/pages/product-detail.php?slug=<?= urlencode($item['product_slug']) ?>" class="fw-bold text-dark text-decoration-none small d-block">
                                                        <?= e($item['product_name']) ?>
                                                    </a>
                                                    <?php if ($item['variant_size'] || $item['variant_color']): ?>
                                                        <span class="badge bg-light text-muted border small mt-1">
                                                            <?= e($item['variant_size']) ?> <?= $item['variant_color'] ? '• ' . e($item['variant_color']) : '' ?>
                                                        </span>
                                                    <?php endif; ?>
                                                    <div class="mt-1">
                                                        <form action="<?= BASE_URL ?>/pages/cart.php" method="POST" class="d-inline">
                                                            <?= csrf_field() ?>
                                                            <input type="hidden" name="action" value="remove">
                                                            <input type="hidden" name="item_id" value="<?= $item['item_id'] ?>">
                                                            <button type="submit" class="btn btn-link text-danger p-0 smaller text-decoration-none" style="font-size: 0.8rem;">
                                                                <i class="bi bi-x-circle"></i> Hapus
                                                            </button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="small fw-semibold">
                                            <?= format_rupiah($item['price']) ?>
                                        </td>
                                        <td>
                                            <form action="<?= BASE_URL ?>/pages/cart.php" method="POST" class="d-flex align-items-center gap-1">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="update">
                                                <input type="hidden" name="item_id" value="<?= $item['item_id'] ?>">
                                                <div class="input-group input-group-sm" style="width: 110px;">
                                                    <button class="btn btn-outline-secondary qty-btn-minus" type="button">-</button>
                                                    <input type="number" name="quantity" class="form-control text-center qty-input" value="<?= $item['quantity'] ?>" min="1" max="<?= $maxStock ?>" onchange="this.form.submit()">
                                                    <button class="btn btn-outline-secondary qty-btn-plus" type="button">+</button>
                                                </div>
                                            </form>
                                        </td>
                                        <td class="text-end pe-4 fw-bold" style="color: var(--sb-sage-dark);">
                                            <?= format_rupiah($itemSub) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center">
                    <a href="<?= BASE_URL ?>/pages/products.php" class="btn btn-sb-outline btn-sm">
                        <i class="bi bi-arrow-left"></i> Lanjut Belanja
                    </a>
                </div>
            </div>

            <!-- Order Summary Card -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                    <h5 class="fw-bold font-serif mb-4 pb-2 border-bottom">Ringkasan Pesanan</h5>

                    <!-- Coupon Code Form -->
                    <div class="mb-4">
                        <label class="form-label small fw-bold text-muted">Punya Kupon Promo?</label>
                        <?php if ($appliedCoupon): ?>
                            <div class="alert alert-success d-flex justify-content-between align-items-center py-2 px-3 mb-0 small">
                                <div>
                                    <i class="bi bi-tag-fill me-1"></i> <strong><?= e($appliedCoupon['code']) ?></strong>
                                    <div class="smaller text-muted"><?= e($appliedCoupon['description']) ?></div>
                                </div>
                                <form action="<?= BASE_URL ?>/pages/cart.php" method="POST">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="remove_coupon">
                                    <button type="submit" class="btn-close small" title="Hapus Kupon"></button>
                                </form>
                            </div>
                        <?php else: ?>
                            <form action="<?= BASE_URL ?>/pages/cart.php" method="POST" class="d-flex gap-2">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="apply_coupon">
                                <input type="text" name="coupon_code" class="form-control form-control-sm text-uppercase" placeholder="Contoh: SERBACANTIK" required>
                                <button type="submit" class="btn btn-sb-secondary btn-sm text-nowrap">Pakai</button>
                            </form>
                            <span class="smaller text-muted d-block mt-1" style="font-size: 0.78rem;">Coba kupon: <strong class="text-dark">SERBACANTIK</strong> atau <strong class="text-dark">TIDURNYAMAN</strong></span>
                        <?php endif; ?>
                    </div>

                    <!-- Summary Price Lines -->
                    <div class="d-flex flex-column gap-2 border-top pt-3 mb-3 small">
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Subtotal Barang</span>
                            <span class="fw-semibold"><?= format_rupiah($subtotal) ?></span>
                        </div>
                        <?php if ($discountAmount > 0): ?>
                            <div class="d-flex justify-content-between text-success">
                                <span>Potongan Kupon</span>
                                <span class="fw-bold">-<?= format_rupiah($discountAmount) ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="d-flex justify-content-between text-muted">
                            <span>Estimasi Biaya Pengiriman</span>
                            <span>Dihitung di checkout</span>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center border-top pt-3 mb-4">
                        <span class="fw-bold fs-6">Total Belanja</span>
                        <span class="fw-bold fs-4" style="color: var(--sb-sage-dark);"><?= format_rupiah($total) ?></span>
                    </div>

                    <a href="<?= BASE_URL ?>/pages/checkout.php" class="btn btn-sb-primary btn-lg w-100 py-3 shadow-sm">
                        Lanjut ke Pembayaran <i class="bi bi-arrow-right ms-1"></i>
                    </a>

                    <div class="text-center mt-3 small text-muted">
                        <i class="bi bi-shield-lock-fill text-success me-1"></i> Transaksi Terenkripsi &amp; Aman 100%
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
