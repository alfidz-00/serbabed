<?php
/**
 * SerbaBed - Manajemen Pesanan Admin
 * File: admin/orders.php
 */

declare(strict_types=1);

$adminTitle = 'Manajemen Pesanan Masuk';
require_once __DIR__ . '/includes/header.php';

// Filter status
$statusFilter = sanitize($_GET['status'] ?? '');
$q            = sanitize($_GET['q'] ?? '');

$where = ['1=1'];
$params = [];

if ($statusFilter !== '') {
    $where[] = 'o.status = ?';
    $params[] = $statusFilter;
}

if ($q !== '') {
    $where[] = '(o.order_number LIKE ? OR o.customer_name LIKE ? OR o.customer_email LIKE ? OR o.customer_phone LIKE ?)';
    $params[] = "%{$q}%";
    $params[] = "%{$q}%";
    $params[] = "%{$q}%";
    $params[] = "%{$q}%";
}

$sql = "
    SELECT o.*, p.payment_status, p.payment_proof 
    FROM orders o 
    LEFT JOIN payments p ON o.id = p.order_id 
    WHERE " . implode(' AND ', $where) . " 
    ORDER BY o.id DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Status counts
$counts = [
    'all'                 => (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
    'menunggu pembayaran' => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'menunggu pembayaran'")->fetchColumn(),
    'diproses'            => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'diproses'")->fetchColumn(),
    'dikirim'             => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'dikirim'")->fetchColumn(),
    'selesai'             => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'selesai'")->fetchColumn(),
    'dibatalkan'          => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'dibatalkan'")->fetchColumn(),
];
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Daftar Transaksi Pesanan</h4>
        <span class="text-muted small">Kelola proses pesanan, verifikasi transfer, dan input resi ekspedisi</span>
    </div>
</div>

<!-- Status Tabs Filter -->
<div class="d-flex flex-wrap gap-2 mb-4">
    <a href="<?= BASE_URL ?>/admin/orders.php" class="btn btn-sm <?= $statusFilter === '' ? 'btn-dark' : 'btn-outline-secondary' ?>">
        Semua (<?= $counts['all'] ?>)
    </a>
    <a href="<?= BASE_URL ?>/admin/orders.php?status=menunggu+pembayaran" class="btn btn-sm <?= $statusFilter === 'menunggu pembayaran' ? 'btn-warning text-dark' : 'btn-outline-warning text-dark' ?>">
        Menunggu Bayar (<?= $counts['menunggu pembayaran'] ?>)
    </a>
    <a href="<?= BASE_URL ?>/admin/orders.php?status=diproses" class="btn btn-sm <?= $statusFilter === 'diproses' ? 'btn-info text-white' : 'btn-outline-info' ?>">
        Diproses (<?= $counts['diproses'] ?>)
    </a>
    <a href="<?= BASE_URL ?>/admin/orders.php?status=dikirim" class="btn btn-sm <?= $statusFilter === 'dikirim' ? 'btn-primary' : 'btn-outline-primary' ?>">
        Dikirim (<?= $counts['dikirim'] ?>)
    </a>
    <a href="<?= BASE_URL ?>/admin/orders.php?status=selesai" class="btn btn-sm <?= $statusFilter === 'selesai' ? 'btn-success' : 'btn-outline-success' ?>">
        Selesai (<?= $counts['selesai'] ?>)
    </a>
    <a href="<?= BASE_URL ?>/admin/orders.php?status=dibatalkan" class="btn btn-sm <?= $statusFilter === 'dibatalkan' ? 'btn-danger' : 'btn-outline-danger' ?>">
        Dibatalkan (<?= $counts['dibatalkan'] ?>)
    </a>
</div>

<!-- Search Bar -->
<div class="admin-card p-3 mb-4">
    <form method="GET" action="<?= BASE_URL ?>/admin/orders.php" class="row g-2 align-items-center">
        <?php if ($statusFilter): ?>
            <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
        <?php endif; ?>
        <div class="col-md-9">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                <input type="text" name="q" class="form-control" placeholder="Cari No. Pesanan (ORD-...), nama penerima, email, no telepon..." value="<?= e($q) ?>">
            </div>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-outline-primary btn-sm w-100">Cari Pesanan</button>
            <?php if ($q || $statusFilter): ?>
                <a href="<?= BASE_URL ?>/admin/orders.php" class="btn btn-outline-secondary btn-sm" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Orders Table -->
<div class="admin-card">
    <div class="table-responsive">
        <table class="table table-admin align-middle">
            <thead>
                <tr>
                    <th>No. Pesanan</th>
                    <th>Pelanggan</th>
                    <th>Tanggal</th>
                    <th>Total Belanja</th>
                    <th>Metode Pembayaran</th>
                    <th>Bukti Bayar</th>
                    <th>Status Pesanan</th>
                    <th class="text-end" style="width: 110px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">Tidak ada pesanan yang sesuai dengan filter.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($orders as $ord): ?>
                        <tr>
                            <td>
                                <strong class="font-monospace text-dark d-block"><?= e($ord['order_number']) ?></strong>
                                <span class="smaller text-muted" style="font-size: 0.78rem;"><?= e($ord['courier_name']) ?></span>
                            </td>
                            <td>
                                <div class="fw-bold"><?= e($ord['customer_name']) ?></div>
                                <div class="smaller text-muted" style="font-size: 0.78rem;"><?= e($ord['customer_phone']) ?> • <?= e($ord['city']) ?></div>
                            </td>
                            <td class="small text-muted">
                                <?= date('d M Y, H:i', strtotime($ord['created_at'])) ?>
                            </td>
                            <td class="fw-bold" style="color: var(--sb-sage-dark);">
                                <?= format_rupiah($ord['total_amount']) ?>
                            </td>
                            <td class="small text-uppercase">
                                <span class="badge bg-light text-dark border"><?= str_replace('_', ' ', e($ord['payment_method'])) ?></span>
                            </td>
                            <td>
                                <?php if (!empty($ord['payment_proof'])): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle" title="Bukti transfer sudah diunggah">
                                        <i class="bi bi-image"></i> Ada Bukti
                                    </span>
                                <?php elseif ($ord['payment_method'] === 'cod'): ?>
                                    <span class="badge bg-light text-muted border">COD</span>
                                <?php else: ?>
                                    <span class="badge bg-light text-muted border">Belum Ada</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= get_order_status_badge($ord['status']) ?>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="<?= BASE_URL ?>/pages/print-invoice.php?order=<?= urlencode($ord['order_number']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary" title="Cetak Faktur / Invoice">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                    <a href="<?= BASE_URL ?>/admin/order-detail.php?id=<?= $ord['id'] ?>" class="btn btn-sm btn-outline-primary" title="Kelola Pesanan">
                                        <i class="bi bi-gear me-1"></i> Proses
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
