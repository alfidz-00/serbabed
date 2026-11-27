<?php
/**
 * SerbaBed - Kelola Detail Pesanan Admin
 * File: admin/order-detail.php
 */

declare(strict_types=1);

$adminTitle = 'Detail & Pemrosesan Pesanan';
require_once __DIR__ . '/includes/header.php';

$orderId = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;
if ($orderId <= 0) {
    header('Location: ' . BASE_URL . '/admin/orders.php');
    exit;
}

// Fetch Order
$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? LIMIT 1");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    set_flash('danger', 'Pesanan tidak ditemukan.');
    header('Location: ' . BASE_URL . '/admin/orders.php');
    exit;
}

// Fetch Order Items
$stmtItems = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
$stmtItems->execute([$orderId]);
$items = $stmtItems->fetchAll();

// Fetch Payment Info
$stmtPay = $pdo->prepare("SELECT * FROM payments WHERE order_id = ? LIMIT 1");
$stmtPay->execute([$orderId]);
$payment = $stmtPay->fetch();

// Handle Order Update (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('danger', 'Token CSRF tidak valid.');
    } else {
        $action = $_POST['action'] ?? '';

        // 1. Update Order Status & Tracking Number
        if ($action === 'update_status') {
            $newStatus = sanitize($_POST['status'] ?? '');
            $trackingNo = sanitize($_POST['tracking_number'] ?? '');
            $courierName = sanitize($_POST['courier_name'] ?? $order['courier_name']);

            $validStatuses = ['menunggu pembayaran', 'diproses', 'dikirim', 'selesai', 'dibatalkan'];
            if (in_array($newStatus, $validStatuses, true)) {
                // If status was not cancelled, but is now changed to cancelled -> restore inventory
                if ($order['status'] !== 'dibatalkan' && $newStatus === 'dibatalkan') {
                    foreach ($items as $it) {
                        if ($it['variant_id']) {
                            $pdo->prepare("UPDATE product_variants SET stock = stock + ? WHERE id = ?")->execute([$it['quantity'], $it['variant_id']]);
                        }
                        if ($it['product_id']) {
                            $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?")->execute([$it['quantity'], $it['product_id']]);
                        }
                    }
                }

                $stmtUpd = $pdo->prepare("
                    UPDATE orders SET 
                        status = ?, tracking_number = ?, courier_name = ?
                    WHERE id = ?
                ");
                $stmtUpd->execute([$newStatus, $trackingNo, $courierName, $orderId]);

                set_flash('success', 'Status pesanan berhasil diubah menjadi: ' . ucfirst($newStatus));
                header('Location: ' . BASE_URL . '/admin/order-detail.php?id=' . $orderId);
                exit;
            }
        }

        // 2. Verify Payment
        if ($action === 'verify_payment') {
            $pStatus = sanitize($_POST['payment_status'] ?? 'verified');
            $now = date('Y-m-d H:i:s');

            $pdo->prepare("
                UPDATE payments SET 
                    payment_status = ?, verified_at = ?
                WHERE order_id = ?
            ")->execute([$pStatus, $now, $orderId]);

            // If verified and order status is still waiting payment, auto promote to 'diproses'
            if ($pStatus === 'verified' && $order['status'] === 'menunggu pembayaran') {
                $pdo->prepare("UPDATE orders SET status = 'diproses' WHERE id = ?")->execute([$orderId]);
            }

            set_flash('success', 'Status verifikasi pembayaran berhasil disimpan!');
            header('Location: ' . BASE_URL . '/admin/order-detail.php?id=' . $orderId);
            exit;
        }
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1 small">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/orders.php">Pesanan</a></li>
                <li class="breadcrumb-item active"><?= e($order['order_number']) ?></li>
            </ol>
        </nav>
        <h4 class="fw-bold mb-0">Pesanan <span class="font-monospace text-primary">#<?= e($order['order_number']) ?></span></h4>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/pages/print-invoice.php?order=<?= urlencode($order['order_number']) ?>" target="_blank" class="btn btn-outline-primary btn-sm btn-no-print">
            <i class="bi bi-printer me-1"></i> Cetak Faktur / Invoice
        </a>
        <a href="<?= BASE_URL ?>/admin/orders.php" class="btn btn-outline-dark btn-sm btn-no-print">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
    </div>
</div>

<div class="row g-4">
    <!-- Left: Order Details & Items -->
    <div class="col-lg-8">
        <!-- Order Items -->
        <div class="admin-card mb-4">
            <div class="admin-card-header d-flex justify-content-between align-items-center">
                <h5>Rincian Produk Dipesan</h5>
                <span class="small text-muted"><?= count($items) ?> Item</span>
            </div>
            <div class="table-responsive">
                <table class="table table-admin align-middle">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th>Harga Satuan</th>
                            <th class="text-center">Jumlah</th>
                            <th class="text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $it): ?>
                            <tr>
                                <td>
                                    <div class="fw-bold text-dark"><?= e($it['product_name']) ?></div>
                                    <?php if ($it['size'] || $it['color']): ?>
                                        <span class="badge bg-light text-muted border small">
                                            <?= e($it['size']) ?> <?= $it['color'] ? '• ' . e($it['color']) : '' ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td><?= format_rupiah($it['price']) ?></td>
                                <td class="text-center"><?= $it['quantity'] ?></td>
                                <td class="text-end fw-bold"><?= format_rupiah($it['subtotal']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-top bg-light rounded-bottom small">
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-muted">Subtotal Produk:</span>
                    <span><?= format_rupiah($order['subtotal']) ?></span>
                </div>
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-muted">Biaya Pengiriman (<?= e($order['courier_name']) ?>):</span>
                    <span><?= format_rupiah($order['shipping_cost']) ?></span>
                </div>
                <?php if ($order['discount_amount'] > 0): ?>
                    <div class="d-flex justify-content-between mb-1 text-success">
                        <span>Potongan Diskon Kupon (<?= e($order['coupon_code']) ?>):</span>
                        <span>-<?= format_rupiah($order['discount_amount']) ?></span>
                    </div>
                <?php endif; ?>
                <div class="d-flex justify-content-between border-top pt-2 fs-5 fw-bold text-dark">
                    <span>Total Transaksi:</span>
                    <span style="color: var(--sb-sage-dark);"><?= format_rupiah($order['total_amount']) ?></span>
                </div>
            </div>
        </div>

        <!-- Customer & Shipping Info -->
        <div class="admin-card">
            <div class="admin-card-header">
                <h5>Data Penerima &amp; Alamat Pengiriman</h5>
            </div>
            <div class="admin-card-body">
                <div class="row g-3 small">
                    <div class="col-md-6">
                        <span class="text-muted d-block">Nama Lengkap Penerima:</span>
                        <strong class="fs-6 text-dark d-block"><?= e($order['customer_name']) ?></strong>
                        <span class="text-muted">Telepon / WhatsApp:</span> <?= e($order['customer_phone']) ?><br>
                        <span class="text-muted">Email:</span> <?= e($order['customer_email']) ?>
                    </div>
                    <div class="col-md-6 border-start-md">
                        <span class="text-muted d-block">Alamat Pengiriman:</span>
                        <p class="mb-1 text-dark"><?= nl2br(e($order['shipping_address'])) ?></p>
                        <strong><?= e($order['city']) ?>, <?= e($order['province']) ?> <?= e($order['postal_code']) ?></strong>
                    </div>
                    <?php if ($order['notes']): ?>
                        <div class="col-12 border-top pt-2">
                            <span class="text-muted">Catatan Pembeli:</span>
                            <em class="text-dark">"<?= e($order['notes']) ?>"</em>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Right: Status Update & Payment Proof -->
    <div class="col-lg-4">
        <!-- Status Update Card -->
        <div class="admin-card mb-4">
            <div class="admin-card-header">
                <h5>Perbarui Status Pesanan</h5>
            </div>
            <div class="admin-card-body">
                <form method="POST" action="<?= BASE_URL ?>/admin/order-detail.php?id=<?= $orderId ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_status">

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Status Pesanan Saat Ini:</label>
                        <select name="status" class="form-select">
                            <option value="menunggu pembayaran" <?= $order['status'] === 'menunggu pembayaran' ? 'selected' : '' ?>>Menunggu Pembayaran</option>
                            <option value="diproses" <?= $order['status'] === 'diproses' ? 'selected' : '' ?>>Diproses (Sedang Dikemas)</option>
                            <option value="dikirim" <?= $order['status'] === 'dikirim' ? 'selected' : '' ?>>Dikirim (Dalam Ekspedisi)</option>
                            <option value="selesai" <?= $order['status'] === 'selesai' ? 'selected' : '' ?>>Selesai (Diterima Pelanggan)</option>
                            <option value="dibatalkan" <?= $order['status'] === 'dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Kurir Ekspedisi:</label>
                        <input type="text" name="courier_name" class="form-control form-control-sm" value="<?= e($order['courier_name']) ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nomor Resi Pengiriman:</label>
                        <input type="text" name="tracking_number" class="form-control form-control-sm font-monospace" placeholder="Contoh: JNE88291039401" value="<?= e($order['tracking_number'] ?? '') ?>">
                        <span class="smaller text-muted" style="font-size: 0.78rem;">Pelanggan dapat melihat no resi ini di akun mereka</span>
                    </div>

                    <button type="submit" class="btn btn-sb-primary btn-sm w-100 py-2">
                        <i class="bi bi-save me-1"></i> Perbarui Status
                    </button>
                </form>
            </div>
        </div>

        <!-- Payment Verification Card -->
        <div class="admin-card">
            <div class="admin-card-header">
                <h5>Pemeriksaan Pembayaran</h5>
            </div>
            <div class="admin-card-body small">
                <div class="mb-2">
                    <span class="text-muted">Metode:</span>
                    <strong class="text-uppercase ms-1"><?= str_replace('_', ' ', e($order['payment_method'])) ?></strong>
                </div>

                <div class="mb-3">
                    <span class="text-muted">Status Pembayaran:</span>
                    <?php if ($payment['payment_status'] === 'verified'): ?>
                        <span class="badge bg-success ms-1">Sudah Terverifikasi</span>
                    <?php elseif ($payment['payment_status'] === 'rejected'): ?>
                        <span class="badge bg-danger ms-1">Ditolak</span>
                    <?php else: ?>
                        <span class="badge bg-warning text-dark ms-1">Menunggu Konfirmasi</span>
                    <?php endif; ?>
                </div>

                <?php if (!empty($payment['payment_proof'])): ?>
                    <div class="mb-3">
                        <span class="text-muted d-block mb-1">Bukti Struk Transfer:</span>
                        <a href="<?= BASE_URL ?>/assets/images/uploads/<?= e($payment['payment_proof']) ?>" target="_blank">
                            <img src="<?= BASE_URL ?>/assets/images/uploads/<?= e($payment['payment_proof']) ?>" alt="Bukti Transfer" class="img-fluid rounded-3 border shadow-sm" style="max-height: 220px;">
                        </a>
                        <span class="smaller text-muted d-block mt-1">Klik gambar untuk melihat ukuran penuh</span>
                    </div>

                    <div class="p-2 border rounded-3 bg-light mb-3">
                        <div><strong>Pengirim:</strong> <?= e($payment['sender_name'] ?: '-') ?></div>
                        <div><strong>Bank:</strong> <?= e($payment['sender_bank'] ?: '-') ?></div>
                        <?php if ($payment['paid_at']): ?>
                            <div><strong>Waktu Transfer:</strong> <?= date('d M Y, H:i', strtotime($payment['paid_at'])) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Action Buttons -->
                    <form method="POST" action="<?= BASE_URL ?>/admin/order-detail.php?id=<?= $orderId ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="verify_payment">

                        <div class="d-flex gap-2">
                            <button type="submit" name="payment_status" value="verified" class="btn btn-success btn-sm flex-grow-1">
                                <i class="bi bi-check-lg"></i> Verifikasi Sah
                            </button>
                            <button type="submit" name="payment_status" value="rejected" class="btn btn-outline-danger btn-sm">
                                <i class="bi bi-x-lg"></i> Tolak
                            </button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="alert alert-light border small text-muted mb-0">
                        <i class="bi bi-info-circle me-1"></i> Pelanggan belum mengunggah foto struk transfer untuk pesanan ini.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
