<?php
/**
 * SerbaBed - Laporan Penjualan Admin & Ekspor CSV
 * File: admin/reports.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();

// Date range filters (Default: Current Month)
$startDate = sanitize($_GET['start_date'] ?? date('Y-m-01'));
$endDate   = sanitize($_GET['end_date'] ?? date('Y-m-d'));

// Query orders in date range
$sql = "
    SELECT 
        o.*, 
        p.payment_status,
        (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS total_items
    FROM orders o 
    LEFT JOIN payments p ON o.id = p.order_id 
    WHERE DATE(o.created_at) >= ? AND DATE(o.created_at) <= ?
    ORDER BY o.id DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$startDate, $endDate]);
$reportOrders = $stmt->fetchAll();

// Calculate Totals
$totalRevenue = 0;
$validOrdersCount = 0;
$totalItemsSold = 0;

foreach ($reportOrders as $ord) {
    if ($ord['status'] !== 'dibatalkan') {
        $totalRevenue += (float)$ord['total_amount'];
        $validOrdersCount++;
        $totalItemsSold += (int)$ord['total_items'];
    }
}

// Handle CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $filename = "Laporan_Penjualan_SerbaBed_{$startDate}_sampai_{$endDate}.csv";

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . $filename);

    $output = fopen('php://output', 'w');
    // UTF-8 BOM for Excel
    fputs($output, "\xEF\xBB\xBF");

    // CSV Headers
    fputcsv($output, ['No. Pesanan', 'Tanggal', 'Nama Pelanggan', 'Email', 'Kota', 'Kurir', 'Metode Bayar', 'Subtotal (Rp)', 'Ongkir (Rp)', 'Diskon (Rp)', 'Total (Rp)', 'Status']);

    foreach ($reportOrders as $ord) {
        fputcsv($output, [
            $ord['order_number'],
            $ord['created_at'],
            $ord['customer_name'],
            $ord['customer_email'],
            $ord['city'],
            $ord['courier_name'],
            strtoupper($ord['payment_method']),
            $ord['subtotal'],
            $ord['shipping_cost'],
            $ord['discount_amount'],
            $ord['total_amount'],
            ucfirst($ord['status'])
        ]);
    }

    fclose($output);
    exit;
}

$adminTitle = 'Laporan Penjualan';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Laporan Penjualan &amp; Transaksi</h4>
        <span class="text-muted small">Periode: <strong><?= date('d M Y', strtotime($startDate)) ?></strong> s/d <strong><?= date('d M Y', strtotime($endDate)) ?></strong></span>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/admin/reports.php?export=csv&start_date=<?= urlencode($startDate) ?>&end_date=<?= urlencode($endDate) ?>" class="btn btn-outline-success btn-sm">
            <i class="bi bi-file-earmark-excel me-1"></i> Ekspor CSV
        </a>
        <a href="<?= BASE_URL ?>/admin/print-report.php?start_date=<?= urlencode($startDate) ?>&end_date=<?= urlencode($endDate) ?>" target="_blank" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-printer me-1"></i> Cetak Laporan
        </a>
    </div>
</div>

<!-- Date Filter Form -->
<div class="admin-card p-3 mb-4">
    <form method="GET" action="<?= BASE_URL ?>/admin/reports.php" class="row g-3 align-items-end">
        <div class="col-md-4">
            <label class="form-label small fw-bold">Tanggal Mulai:</label>
            <input type="date" name="start_date" class="form-control form-control-sm" value="<?= e($startDate) ?>" required>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-bold">Tanggal Selesai:</label>
            <input type="date" name="end_date" class="form-control form-control-sm" value="<?= e($endDate) ?>" required>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-sb-primary btn-sm w-100">
                <i class="bi bi-funnel me-1"></i> Tampilkan Laporan
            </button>
            <a href="<?= BASE_URL ?>/admin/reports.php" class="btn btn-outline-secondary btn-sm" title="Bulan Ini"><i class="bi bi-arrow-counterclockwise"></i></a>
        </div>
    </form>
</div>

<!-- Summary Metrics in Period -->
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="metric-card">
            <div>
                <div class="metric-title">Total Pendapatan</div>
                <div class="metric-value text-success"><?= format_rupiah($totalRevenue) ?></div>
                <div class="small text-muted mt-1">Pesanan aktif / non-batal</div>
            </div>
            <div class="metric-icon-box bg-success-subtle text-success">
                <i class="bi bi-cash-stack"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="metric-card">
            <div>
                <div class="metric-title">Jumlah Transaksi Sukses</div>
                <div class="metric-value"><?= $validOrdersCount ?> Pesanan</div>
                <div class="small text-muted mt-1">Dari <?= count($reportOrders) ?> total transaksi</div>
            </div>
            <div class="metric-icon-box bg-primary-subtle text-primary">
                <i class="bi bi-receipt"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="metric-card">
            <div>
                <div class="metric-title">Total Item Dipesan</div>
                <div class="metric-value"><?= $totalItemsSold ?> Item</div>
                <div class="small text-muted mt-1">Sprei &amp; perlengkapan tidur</div>
            </div>
            <div class="metric-icon-box bg-warning-subtle text-warning">
                <i class="bi bi-box-seam"></i>
            </div>
        </div>
    </div>
</div>

<!-- Report Table -->
<div class="admin-card">
    <div class="table-responsive">
        <table class="table table-admin align-middle">
            <thead>
                <tr>
                    <th>No. Pesanan</th>
                    <th>Tanggal</th>
                    <th>Nama Pelanggan</th>
                    <th>Kurir &amp; Kota</th>
                    <th>Metode</th>
                    <th>Total Transaksi</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($reportOrders)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">Tidak ada transaksi pesanan pada rentang tanggal yang dipilih.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($reportOrders as $ord): ?>
                        <tr>
                            <td>
                                <a href="<?= BASE_URL ?>/admin/order-detail.php?id=<?= $ord['id'] ?>" class="font-monospace fw-bold text-dark text-decoration-none">
                                    <?= e($ord['order_number']) ?>
                                </a>
                            </td>
                            <td class="small text-muted">
                                <?= date('d M Y, H:i', strtotime($ord['created_at'])) ?>
                            </td>
                            <td>
                                <div class="fw-bold"><?= e($ord['customer_name']) ?></div>
                                <div class="smaller text-muted" style="font-size: 0.78rem;"><?= e($ord['customer_email']) ?></div>
                            </td>
                            <td class="small">
                                <?= e($ord['courier_name']) ?> (<?= e($ord['city']) ?>)
                            </td>
                            <td class="small text-uppercase">
                                <span class="badge bg-light text-dark border"><?= str_replace('_', ' ', e($ord['payment_method'])) ?></span>
                            </td>
                            <td class="fw-bold" style="color: var(--sb-sage-dark);">
                                <?= format_rupiah($ord['total_amount']) ?>
                            </td>
                            <td>
                                <?= get_order_status_badge($ord['status']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
