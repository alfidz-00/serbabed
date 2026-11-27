<?php
/**
 * SerbaBed - Riwayat Pesanan Pelanggan
 * File: pages/orders.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';

$user = current_user();
$orders = [];

// If logged in, fetch user's orders
if ($user) {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC");
    $stmt->execute([$user['id']]);
    $orders = $stmt->fetchAll();
} else {
    // Guest order lookup
    $searchOrder = sanitize($_GET['order_number'] ?? '');
    $searchEmail = sanitize($_GET['email'] ?? '');

    if ($searchOrder && $searchEmail) {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_number = ? AND customer_email = ? LIMIT 1");
        $stmt->execute([$searchOrder, $searchEmail]);
        $orders = $stmt->fetchAll();
    }
}

$pageTitle = 'Riwayat Pesanan Saya';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="py-4 border-bottom bg-white">
    <div class="container">
        <h1 class="h3 font-serif mb-1">Riwayat &amp; Status Pesanan</h1>
        <p class="text-muted small mb-0">Pantau proses pengiriman sprei dan kelola pembayaran pesanan Anda.</p>
    </div>
</div>

<div class="container py-5">
    <?php if (!$user && empty($orders)): ?>
        <!-- Guest Order Tracker Form -->
        <div class="row justify-content-center mb-5">
            <div class="col-md-7 col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white text-center">
                    <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center p-3 mb-3 mx-auto" style="width: 64px; height: 64px;">
                        <i class="bi bi-search fs-3 text-muted"></i>
                    </div>
                    <h5 class="fw-bold font-serif">Lacak Pesanan Anda</h5>
                    <p class="text-muted small mb-4">Masukkan nomor pesanan dan alamat email yang Anda gunakan saat checkout.</p>

                    <form method="GET" action="<?= BASE_URL ?>/pages/orders.php">
                        <div class="mb-3 text-start">
                            <label class="form-label small fw-bold">Nomor Pesanan</label>
                            <input type="text" name="order_number" class="form-control" placeholder="Contoh: ORD-20261001-XXXX" required>
                        </div>
                        <div class="mb-3 text-start">
                            <label class="form-label small fw-bold">Alamat Email</label>
                            <input type="email" name="email" class="form-control" placeholder="nama@email.com" required>
                        </div>
                        <button type="submit" class="btn btn-sb-primary w-100 py-2">
                            <i class="bi bi-search me-1"></i> Cari Pesanan
                        </button>
                    </form>

                    <div class="mt-4 pt-3 border-top small text-muted">
                        Punya akun SerbaBed? <a href="<?= BASE_URL ?>/auth/login.php" class="fw-bold">Masuk di sini</a>
                    </div>
                </div>
            </div>
        </div>
    <?php elseif (empty($orders)): ?>
        <div class="text-center py-5 bg-white rounded-4 shadow-sm p-5">
            <i class="bi bi-bag-x display-3 text-muted"></i>
            <h4 class="mt-3 font-serif">Belum Ada Riwayat Pesanan</h4>
            <p class="text-muted">Anda belum memiliki pesanan aktif di SerbaBed. Ayo temukan sprei impian Anda!</p>
            <a href="<?= BASE_URL ?>/pages/products.php" class="btn btn-sb-primary mt-2">
                <i class="bi bi-cart-plus me-1"></i> Belanja Sekarang
            </a>
        </div>
    <?php else: ?>
        <div class="d-flex flex-column gap-4">
            <?php foreach ($orders as $ord): 
                // Fetch order items count
                $stmtCount = $pdo->prepare("SELECT COUNT(*) AS total_items FROM order_items WHERE order_id = ?");
                $stmtCount->execute([$ord['id']]);
                $itemCount = (int)$stmtCount->fetchColumn();
            ?>
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
                    <div class="card-header bg-light py-3 px-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <div>
                                <span class="small text-muted d-block">Nomor Pesanan:</span>
                                <strong class="font-monospace text-dark"><?= e($ord['order_number']) ?></strong>
                            </div>
                            <div class="border-start ps-3 d-none d-sm-block">
                                <span class="small text-muted d-block">Tanggal:</span>
                                <span class="small text-dark"><?= date('d M Y, H:i', strtotime($ord['created_at'])) ?></span>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <?= get_order_status_badge($ord['status']) ?>
                        </div>
                    </div>

                    <div class="card-body p-4">
                        <div class="row align-items-center g-3">
                            <div class="col-md-7">
                                <div class="small text-muted mb-1">
                                    Penerima: <strong><?= e($ord['customer_name']) ?></strong> (<?= e($ord['city']) ?>)
                                </div>
                                <div class="small text-muted mb-1">
                                    Kurir: <strong><?= e($ord['courier_name']) ?></strong>
                                    <?php if ($ord['tracking_number']): ?>
                                        • No. Resi: <strong class="text-dark font-monospace"><?= e($ord['tracking_number']) ?></strong>
                                    <?php endif; ?>
                                </div>
                                <div class="small text-muted">
                                    Metode Pembayaran: <strong class="text-uppercase"><?= str_replace('_', ' ', e($ord['payment_method'])) ?></strong>
                                </div>
                            </div>
                            <div class="col-md-5 text-md-end">
                                <span class="small text-muted d-block">Total Pembayaran:</span>
                                <span class="fs-4 fw-bold d-block" style="color: var(--sb-sage-dark);">
                                    <?= format_rupiah($ord['total_amount']) ?>
                                </span>
                                <div class="mt-2 d-flex justify-content-md-end gap-2">
                                    <a href="<?= BASE_URL ?>/pages/print-invoice.php?order=<?= urlencode($ord['order_number']) ?>" target="_blank" class="btn btn-outline-secondary btn-sm" title="Cetak Faktur Resmi">
                                        <i class="bi bi-printer"></i> Invoice
                                    </a>
                                    <a href="<?= BASE_URL ?>/pages/order-detail.php?order=<?= urlencode($ord['order_number']) ?>" class="btn btn-sb-outline btn-sm">
                                        <i class="bi bi-eye"></i> Detail Pesanan
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
