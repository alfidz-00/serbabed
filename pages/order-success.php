<?php
/**
 * SerbaBed - Konfirmasi Pesanan Berhasil
 * File: pages/order-success.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';

$orderNumber = sanitize($_GET['order'] ?? '');
if (!$orderNumber) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM orders WHERE order_number = ? LIMIT 1");
$stmt->execute([$orderNumber]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

// Payment details
$stmtPay = $pdo->prepare("SELECT * FROM payments WHERE order_id = ? LIMIT 1");
$stmtPay->execute([$order['id']]);
$payment = $stmtPay->fetch();

$bankKey = match ($order['payment_method']) {
    'transfer_bca'     => 'BCA',
    'transfer_mandiri' => 'MANDIRI',
    'transfer_bri'     => 'BRI',
    default            => null
};
$bankInfo = $bankKey ? (BANK_ACCOUNTS[$bankKey] ?? null) : null;

$pageTitle = 'Pesanan Berhasil Dibuat #' . $order['order_number'];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-0 shadow-lg rounded-4 p-4 p-md-5 bg-white text-center">
                <div class="rounded-circle bg-success-subtle text-success d-inline-flex align-items-center justify-content-center mb-4 mx-auto" style="width: 80px; height: 80px;">
                    <i class="bi bi-check-lg display-4"></i>
                </div>

                <h1 class="h3 font-serif fw-bold text-dark mb-2">Terima Kasih, Pesanan Anda Berhasil Dibuat!</h1>
                <p class="text-muted mb-4">
                    Nomor Pesanan: <strong class="text-dark fs-5 font-monospace"><?= e($order['order_number']) ?></strong>
                </p>

                <!-- Payment Instructions Box -->
                <?php if ($bankInfo): ?>
                    <div class="card border-0 rounded-4 p-4 mb-4 text-start" style="background-color: var(--sb-beige-light);">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <i class="bi bi-credit-card-2-front-fill fs-4 text-primary"></i>
                            <h5 class="fw-bold mb-0">Petunjuk Pembayaran Transfer Bank</h5>
                        </div>

                        <p class="small text-muted mb-3">
                            Silakan lakukan transfer sebesar nominal tepat berikut ke rekening resmi SerbaBed:
                        </p>

                        <div class="bg-white p-3 rounded-3 border mb-3">
                            <div class="row align-items-center g-2">
                                <div class="col-md-7">
                                    <span class="small text-muted d-block"><?= e($bankInfo['bank']) ?></span>
                                    <span class="fs-4 fw-bold font-monospace text-dark d-block" id="rekening-number"><?= e($bankInfo['number']) ?></span>
                                    <span class="small text-muted">Atas Nama: <strong><?= e($bankInfo['holder']) ?></strong></span>
                                </div>
                                <div class="col-md-5 text-md-end">
                                    <button class="btn btn-outline-secondary btn-sm" onclick="navigator.clipboard.writeText('<?= str_replace(' ', '', $bankInfo['number']) ?>'); showToast('Nomor rekening berhasil disalin!');">
                                        <i class="bi bi-clipboard"></i> Salin No. Rekening
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center bg-white p-3 rounded-3 border">
                            <span class="small text-muted">Total Jumlah Transfer:</span>
                            <span class="fs-4 fw-bold" style="color: var(--sb-sage-dark);"><?= format_rupiah($order['total_amount']) ?></span>
                        </div>
                    </div>
                <?php elseif ($order['payment_method'] === 'cod'): ?>
                    <div class="alert alert-info text-start rounded-4 p-4 mb-4">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="bi bi-cash-coin fs-4"></i>
                            <h6 class="fw-bold mb-0">Metode Pembayaran COD (Bayar di Tempat)</h6>
                        </div>
                        <p class="small mb-0">
                            Pesanan Anda akan segera dipersiapkan oleh tim gudang SerbaBed. Siapkan uang tunai sebesar <strong><?= format_rupiah($order['total_amount']) ?></strong> saat kurir <?= e($order['courier_name']) ?> mengantarkan paket ke alamat Anda.
                        </p>
                    </div>
                <?php endif; ?>

                <!-- Next Steps -->
                <div class="row g-3 mb-4 text-start">
                    <div class="col-md-6">
                        <div class="p-3 border rounded-3 bg-light h-100">
                            <span class="small text-muted d-block">Penerima &amp; Alamat:</span>
                            <strong class="d-block text-dark"><?= e($order['customer_name']) ?> (<?= e($order['customer_phone']) ?>)</strong>
                            <span class="small text-muted d-block"><?= e($order['shipping_address']) ?>, <?= e($order['city']) ?></span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 border rounded-3 bg-light h-100">
                            <span class="small text-muted d-block">Metode Pengiriman:</span>
                            <strong class="d-block text-dark"><?= e($order['courier_name']) ?></strong>
                            <span class="small text-muted d-block">Status Pesanan: <?= get_order_status_badge($order['status']) ?></span>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap justify-content-center gap-3">
                    <a href="<?= BASE_URL ?>/pages/print-invoice.php?order=<?= urlencode($order['order_number']) ?>" target="_blank" class="btn btn-outline-dark btn-lg shadow-sm">
                        <i class="bi bi-printer me-1"></i> Cetak Invoice Resmi
                    </a>
                    <a href="<?= BASE_URL ?>/pages/order-detail.php?order=<?= urlencode($order['order_number']) ?>" class="btn btn-sb-primary btn-lg">
                        <i class="bi bi-receipt"></i> Lihat Detail &amp; Upload Bukti Bayar
                    </a>
                    <a href="<?= BASE_URL ?>/index.php" class="btn btn-sb-secondary btn-lg">
                        Kembali ke Beranda
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
