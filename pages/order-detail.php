<?php
/**
 * SerbaBed - Detail & Konfirmasi Pembayaran Pesanan
 * File: pages/order-detail.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';

$orderNumber = sanitize($_GET['order'] ?? '');
if (!$orderNumber) {
    header('Location: ' . BASE_URL . '/pages/orders.php');
    exit;
}

// Fetch Order
$stmt = $pdo->prepare("SELECT * FROM orders WHERE order_number = ? LIMIT 1");
$stmt->execute([$orderNumber]);
$order = $stmt->fetch();

if (!$order) {
    set_flash('danger', 'Pesanan tidak ditemukan.');
    header('Location: ' . BASE_URL . '/pages/orders.php');
    exit;
}

// Check authorization (if order belongs to a user, ensure current user matches or admin)
$currentUser = current_user();
if ($order['user_id'] !== null && !is_admin_logged_in()) {
    if (!$currentUser || (int)$currentUser['id'] !== (int)$order['user_id']) {
        set_flash('danger', 'Anda tidak memiliki akses untuk melihat pesanan ini.');
        header('Location: ' . BASE_URL . '/pages/orders.php');
        exit;
    }
}

// Fetch Items
$stmtItems = $pdo->prepare("
    SELECT oi.*, p.main_image, p.slug 
    FROM order_items oi 
    LEFT JOIN products p ON oi.product_id = p.id 
    WHERE oi.order_id = ?
");
$stmtItems->execute([$order['id']]);
$items = $stmtItems->fetchAll();

// Fetch Payment Record
$stmtPayment = $pdo->prepare("SELECT * FROM payments WHERE order_id = ? LIMIT 1");
$stmtPayment->execute([$order['id']]);
$payment = $stmtPayment->fetch();

// Handle Payment Proof Upload (POST)
$uploadErrors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_payment_proof') {
    if (!validate_csrf($_POST['csrf_token'] ?? '')) {
        $uploadErrors[] = 'Token keamanan CSRF tidak valid.';
    } else {
        $senderName = sanitize($_POST['sender_name'] ?? '');
        $senderBank = sanitize($_POST['sender_bank'] ?? '');
        $notes      = sanitize($_POST['payment_notes'] ?? '');

        if (empty($senderName)) $uploadErrors[] = 'Nama pemilik rekening pengirim wajib diisi.';
        if (empty($senderBank)) $uploadErrors[] = 'Nama bank pengirim wajib diisi.';
        if (!isset($_FILES['payment_proof']) || $_FILES['payment_proof']['error'] === UPLOAD_ERR_NO_FILE) {
            $uploadErrors[] = 'Silakan pilih file foto bukti struk / transfer.';
        }

        if (empty($uploadErrors)) {
            $uploadRes = upload_image($_FILES['payment_proof'], 'uploads');
            if ($uploadRes['success']) {
                $proofFilename = $uploadRes['filename'];
                $now = date('Y-m-d H:i:s');

                $stmtUpdPay = $pdo->prepare("
                    UPDATE payments SET 
                        payment_proof = ?,
                        sender_name = ?,
                        sender_bank = ?,
                        notes = ?,
                        paid_at = ?,
                        payment_status = 'pending'
                    WHERE order_id = ?
                ");
                $stmtUpdPay->execute([$proofFilename, $senderName, $senderBank, $notes, $now, $order['id']]);

                set_flash('success', 'Bukti pembayaran berhasil diunggah! Admin akan segera memverifikasi pesanan Anda.');
                header('Location: ' . BASE_URL . '/pages/order-detail.php?order=' . urlencode($orderNumber));
                exit;
            } else {
                $uploadErrors[] = $uploadRes['message'];
            }
        }
    }
}

$pageTitle = 'Rincian Pesanan #' . $order['order_number'];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="py-4 border-bottom bg-white">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
            <div>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-1 small">
                        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/index.php">Beranda</a></li>
                        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/pages/orders.php">Riwayat Pesanan</a></li>
                        <li class="breadcrumb-item active"><?= e($order['order_number']) ?></li>
                    </ol>
                </nav>
                <h1 class="h3 font-serif mb-0">Rincian Pesanan <span class="text-muted fs-5">#<?= e($order['order_number']) ?></span></h1>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="<?= BASE_URL ?>/pages/print-invoice.php?order=<?= urlencode($order['order_number']) ?>" target="_blank" class="btn btn-outline-dark btn-sm rounded-pill px-3 shadow-sm">
                    <i class="bi bi-printer me-1"></i> Cetak Invoice
                </a>
                <?= get_order_status_badge($order['status']) ?>
            </div>
        </div>
    </div>
</div>

<div class="container py-5">
    <?php if (!empty($uploadErrors)): ?>
        <div class="alert alert-danger mb-4 shadow-sm">
            <h6 class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Gagal Mengunggah Bukti Pembayaran:</h6>
            <ul class="mb-0 ps-3 small">
                <?php foreach ($uploadErrors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- Status Tracking Timeline -->
    <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
        <h5 class="fw-bold font-serif mb-4 pb-2 border-bottom">Status Progres Pesanan</h5>
        <?php
        $statuses = ['menunggu pembayaran', 'diproses', 'dikirim', 'selesai'];
        $currentIdx = array_search($order['status'], $statuses);
        if ($order['status'] === 'dibatalkan') $currentIdx = -1;
        ?>

        <?php if ($order['status'] === 'dibatalkan'): ?>
            <div class="alert alert-danger d-flex align-items-center gap-2 mb-0">
                <i class="bi bi-x-circle-fill fs-4"></i>
                <div>Pesanan ini telah <strong>Dibatalkan</strong>. Jika Anda memerlukan bantuan lebih lanjut, hubungi layanan pelanggan kami.</div>
            </div>
        <?php else: ?>
            <div class="row text-center g-3">
                <div class="col-3">
                    <div class="rounded-circle mx-auto d-flex align-items-center justify-content-center mb-2 <?= $currentIdx >= 0 ? 'bg-success text-white' : 'bg-light text-muted' ?>" style="width: 44px; height: 44px;">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <span class="small fw-bold d-block <?= $currentIdx >= 0 ? 'text-dark' : 'text-muted' ?>">1. Menunggu Pembayaran</span>
                </div>
                <div class="col-3">
                    <div class="rounded-circle mx-auto d-flex align-items-center justify-content-center mb-2 <?= $currentIdx >= 1 ? 'bg-success text-white' : 'bg-light text-muted' ?>" style="width: 44px; height: 44px;">
                        <i class="bi bi-box-seam"></i>
                    </div>
                    <span class="small fw-bold d-block <?= $currentIdx >= 1 ? 'text-dark' : 'text-muted' ?>">2. Sedang Diproses</span>
                </div>
                <div class="col-3">
                    <div class="rounded-circle mx-auto d-flex align-items-center justify-content-center mb-2 <?= $currentIdx >= 2 ? 'bg-success text-white' : 'bg-light text-muted' ?>" style="width: 44px; height: 44px;">
                        <i class="bi bi-truck"></i>
                    </div>
                    <span class="small fw-bold d-block <?= $currentIdx >= 2 ? 'text-dark' : 'text-muted' ?>">3. Dalam Pengiriman</span>
                </div>
                <div class="col-3">
                    <div class="rounded-circle mx-auto d-flex align-items-center justify-content-center mb-2 <?= $currentIdx >= 3 ? 'bg-success text-white' : 'bg-light text-muted' ?>" style="width: 44px; height: 44px;">
                        <i class="bi bi-check2-circle"></i>
                    </div>
                    <span class="small fw-bold d-block <?= $currentIdx >= 3 ? 'text-dark' : 'text-muted' ?>">4. Pesanan Selesai</span>
                </div>
            </div>

            <?php if ($order['tracking_number']): ?>
                <div class="alert alert-success mt-4 mb-0 d-flex align-items-center justify-content-between">
                    <div>
                        <i class="bi bi-truck me-2"></i> Nomor Resi Pengiriman: <strong class="font-monospace fs-6"><?= e($order['tracking_number']) ?></strong> (<?= e($order['courier_name']) ?>)
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <div class="row g-4">
        <!-- Left: Items & Breakdown -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                <h5 class="fw-bold font-serif mb-3 pb-2 border-bottom">Produk yang Dipesan</h5>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead class="table-light small text-uppercase">
                            <tr>
                                <th>Produk</th>
                                <th>Harga</th>
                                <th>Qty</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $it): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold small"><?= e($it['product_name']) ?></div>
                                        <?php if ($it['size'] || $it['color']): ?>
                                            <span class="badge bg-light text-muted border smaller"><?= e($it['size']) ?> <?= $it['color'] ? '• ' . e($it['color']) : '' ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small"><?= format_rupiah($it['price']) ?></td>
                                    <td class="small"><?= $it['quantity'] ?></td>
                                    <td class="small text-end fw-bold"><?= format_rupiah($it['subtotal']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Price Summary -->
                <div class="border-top pt-3 small d-flex flex-column gap-2">
                    <div class="d-flex justify-content-between text-muted">
                        <span>Subtotal Barang:</span>
                        <span><?= format_rupiah($order['subtotal']) ?></span>
                    </div>
                    <div class="d-flex justify-content-between text-muted">
                        <span>Biaya Pengiriman (<?= e($order['courier_name']) ?>):</span>
                        <span><?= format_rupiah($order['shipping_cost']) ?></span>
                    </div>
                    <?php if ($order['discount_amount'] > 0): ?>
                        <div class="d-flex justify-content-between text-success">
                            <span>Diskon Kupon (<?= e($order['coupon_code']) ?>):</span>
                            <span>-<?= format_rupiah($order['discount_amount']) ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="d-flex justify-content-between fs-5 fw-bold text-dark border-top pt-2">
                        <span>Total Pembayaran:</span>
                        <span style="color: var(--sb-sage-dark);"><?= format_rupiah($order['total_amount']) ?></span>
                    </div>
                </div>
            </div>

            <!-- Shipping Info -->
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <h5 class="fw-bold font-serif mb-3 pb-2 border-bottom">Informasi Pengiriman</h5>
                <div class="small text-muted d-flex flex-column gap-2">
                    <div><strong>Nama Penerima:</strong> <?= e($order['customer_name']) ?></div>
                    <div><strong>Nomor Telepon:</strong> <?= e($order['customer_phone']) ?></div>
                    <div><strong>Alamat Lengkap:</strong> <?= e($order['shipping_address']) ?></div>
                    <div><strong>Kota / Provinsi:</strong> <?= e($order['city']) ?>, <?= e($order['province']) ?> <?= e($order['postal_code']) ?></div>
                    <?php if ($order['notes']): ?>
                        <div><strong>Catatan:</strong> <em>"<?= e($order['notes']) ?>"</em></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Right: Payment Action / Proof Upload -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                <h5 class="fw-bold font-serif mb-3 pb-2 border-bottom">Status &amp; Konfirmasi Pembayaran</h5>

                <div class="small mb-3">
                    <span class="text-muted">Metode Pembayaran:</span>
                    <strong class="text-uppercase d-block fs-6"><?= str_replace('_', ' ', e($order['payment_method'])) ?></strong>
                </div>

                <!-- Proof of Payment Status -->
                <?php if (!empty($payment['payment_proof'])): ?>
                    <div class="alert alert-success small mb-3">
                        <i class="bi bi-check-circle-fill me-1"></i> Bukti pembayaran telah diunggah pada <strong><?= date('d M Y, H:i', strtotime($payment['paid_at'] ?? 'now')) ?></strong>.
                        <?php if ($payment['payment_status'] === 'verified'): ?>
                            <span class="badge bg-success d-block mt-2 py-2 fs-6">Pembayaran Sudah Terverifikasi</span>
                        <?php else: ?>
                            <span class="badge bg-warning text-dark d-block mt-2 py-2 fs-6">Menunggu Verifikasi Admin</span>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3 text-center">
                        <span class="small text-muted d-block mb-1">Foto Bukti Transfer:</span>
                        <img src="<?= BASE_URL ?>/assets/images/uploads/<?= e($payment['payment_proof']) ?>" alt="Bukti Transfer" class="img-fluid rounded-3 shadow-sm border" style="max-height: 250px;">
                    </div>
                <?php else: ?>
                    <?php if (str_starts_with($order['payment_method'], 'transfer_')): ?>
                        <div class="alert alert-warning small mb-3">
                            <i class="bi bi-exclamation-circle-fill me-1"></i> Anda belum mengunggah bukti pembayaran. Silakan transfer ke rekening resmi lalu unggah struk di bawah ini.
                        </div>

                        <!-- Upload Proof Form -->
                        <form method="POST" action="<?= BASE_URL ?>/pages/order-detail.php?order=<?= urlencode($orderNumber) ?>" enctype="multipart/form-data">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="upload_payment_proof">

                            <div class="mb-3">
                                <label class="form-label small fw-bold">Nama Pemilik Rekening Pengirim <span class="text-danger">*</span></label>
                                <input type="text" name="sender_name" class="form-control form-control-sm" placeholder="Nama Sesuai Rekening Bank" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-bold">Nama Bank Pengirim <span class="text-danger">*</span></label>
                                <input type="text" name="sender_bank" class="form-control form-control-sm" placeholder="Contoh: BCA / Mandiri / BRI / BNI" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-bold">Foto Bukti Transfer (JPG, PNG, WEBP) <span class="text-danger">*</span></label>
                                <input type="file" name="payment_proof" class="form-control form-control-sm" accept="image/*" required>
                                <span class="smaller text-muted" style="font-size: 0.78rem;">Maksimal 3MB</span>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-bold">Catatan Tambahan (Opsional)</label>
                                <input type="text" name="payment_notes" class="form-control form-control-sm" placeholder="Contoh: Transfer via m-BCA pk 14:00">
                            </div>

                            <button type="submit" class="btn btn-sb-primary w-100">
                                <i class="bi bi-upload me-1"></i> Unggah Bukti Pembayaran
                            </button>
                        </form>
                    <?php elseif ($order['payment_method'] === 'cod'): ?>
                        <div class="alert alert-info small mb-0">
                            <i class="bi bi-info-circle me-1"></i> <strong>Pembayaran COD:</strong> Tidak diperlukan transfer. Pembayaran sebesar <strong><?= format_rupiah($order['total_amount']) ?></strong> dibayarkan langsung kepada kurir saat pesanan tiba.
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <div class="text-center">
                <a href="<?= BASE_URL ?>/pages/orders.php" class="btn btn-sb-secondary btn-sm">
                    <i class="bi bi-arrow-left"></i> Kembali ke Daftar Pesanan
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
