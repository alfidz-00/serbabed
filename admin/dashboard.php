<?php
/**
 * SerbaBed - Dashboard Utama Administrator
 * File: admin/dashboard.php
 */

declare(strict_types=1);

$adminTitle = 'Dashboard Ringkasan';
require_once __DIR__ . '/includes/header.php';

// 1. KPI Counts
$totalProducts = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$totalCustomers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();
$totalOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$totalRevenue = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status != 'dibatalkan'")->fetchColumn();

// 2. Recent Orders
$recentOrders = $pdo->query("
    SELECT * FROM orders 
    ORDER BY id DESC 
    LIMIT 6
")->fetchAll();

// 3. Low Stock Alert Products
$lowStockProducts = $pdo->query("
    SELECT p.*, c.name AS category_name 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.stock <= 5 AND p.is_active = 1 
    ORDER BY p.stock ASC 
    LIMIT 5
")->fetchAll();

// 4. Monthly Sales Data for Chart.js (Last 6 months)
$salesChartRaw = $pdo->query("
    SELECT 
        DATE_FORMAT(created_at, '%b %Y') AS month_label,
        COUNT(id) AS total_orders,
        COALESCE(SUM(total_amount), 0) AS monthly_sales
    FROM orders
    WHERE status != 'dibatalkan' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m'), DATE_FORMAT(created_at, '%b %Y')
    ORDER BY DATE_FORMAT(created_at, '%Y-%m') ASC
")->fetchAll();

$chartLabels = [];
$chartData = [];
foreach ($salesChartRaw as $row) {
    $chartLabels[] = $row['month_label'];
    $chartData[] = (float)$row['monthly_sales'];
}

// Fallback demo data for chart if newly imported
if (empty($chartLabels)) {
    $chartLabels = ['May 2026', 'Jun 2026', 'Jul 2026', 'Aug 2026', 'Sep 2026', 'Oct 2026'];
    $chartData = [1250000, 2400000, 3100000, 2800000, 4200000, $totalRevenue ?: 1082000];
}
?>

<!-- KPI Metric Summary Cards -->
<div class="row g-4 mb-4">
    <div class="col-xl-3 col-sm-6">
        <div class="metric-card">
            <div>
                <div class="metric-title">Total Penjualan</div>
                <div class="metric-value text-success"><?= format_rupiah($totalRevenue) ?></div>
                <div class="small text-muted mt-1">Akumulasi pesanan aktif</div>
            </div>
            <div class="metric-icon-box bg-success-subtle text-success">
                <i class="bi bi-wallet2"></i>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6">
        <div class="metric-card">
            <div>
                <div class="metric-title">Total Pesanan</div>
                <div class="metric-value"><?= $totalOrders ?></div>
                <div class="small text-muted mt-1">Seluruh status transaksi</div>
            </div>
            <div class="metric-icon-box bg-primary-subtle text-primary">
                <i class="bi bi-bag-check"></i>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6">
        <div class="metric-card">
            <div>
                <div class="metric-title">Jumlah Produk</div>
                <div class="metric-value"><?= $totalProducts ?></div>
                <div class="small text-muted mt-1">Katalog sprei &amp; bedding</div>
            </div>
            <div class="metric-icon-box bg-warning-subtle text-warning">
                <i class="bi bi-box-seam"></i>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6">
        <div class="metric-card">
            <div>
                <div class="metric-title">Jumlah Pelanggan</div>
                <div class="metric-value"><?= $totalCustomers ?></div>
                <div class="small text-muted mt-1">Akun terdaftar</div>
            </div>
            <div class="metric-icon-box bg-info-subtle text-info">
                <i class="bi bi-people"></i>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Sales Chart -->
    <div class="col-lg-8">
        <div class="admin-card h-100">
            <div class="admin-card-header">
                <h5><i class="bi bi-graph-up-arrow me-2 text-primary"></i> Tren Penjualan Toko</h5>
                <span class="badge bg-light text-dark">6 Bulan Terakhir</span>
            </div>
            <div class="admin-card-body">
                <canvas id="salesChart" style="min-height: 280px; width: 100%;"></canvas>
            </div>
        </div>
    </div>

    <!-- Low Stock Alert -->
    <div class="col-lg-4">
        <div class="admin-card h-100">
            <div class="admin-card-header">
                <h5><i class="bi bi-exclamation-triangle text-danger me-2"></i> Peringatan Stok Menipis</h5>
                <a href="<?= BASE_URL ?>/admin/products.php" class="small text-primary text-decoration-none">Kelola</a>
            </div>
            <div class="admin-card-body p-0">
                <?php if (empty($lowStockProducts)): ?>
                    <div class="p-4 text-center text-muted small">
                        <i class="bi bi-check-circle fs-3 text-success d-block mb-1"></i>
                        Semua stok produk saat ini dalam batas aman (&gt; 5 unit).
                    </div>
                <?php else: ?>
                    <ul class="list-group list-group-flush small">
                        <?php foreach ($lowStockProducts as $lowP): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center py-3">
                                <div>
                                    <div class="fw-bold text-dark text-truncate" style="max-width: 190px;"><?= e($lowP['name']) ?></div>
                                    <span class="text-muted"><?= e($lowP['category_name']) ?></span>
                                </div>
                                <span class="badge bg-danger rounded-pill px-3 py-2">Sisa <?= $lowP['stock'] ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Recent Orders Table -->
<div class="admin-card">
    <div class="admin-card-header">
        <h5><i class="bi bi-clock-history me-2 text-success"></i> Pesanan Terbaru Masuk</h5>
        <a href="<?= BASE_URL ?>/admin/orders.php" class="btn btn-outline-primary btn-sm">Lihat Semua Pesanan &rarr;</a>
    </div>
    <div class="table-responsive">
        <table class="table table-admin align-middle">
            <thead>
                <tr>
                    <th>No. Pesanan</th>
                    <th>Pelanggan</th>
                    <th>Tanggal</th>
                    <th>Total</th>
                    <th>Metode</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentOrders)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">Belum ada pesanan terbaru.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($recentOrders as $ord): ?>
                        <tr>
                            <td>
                                <strong class="font-monospace text-dark"><?= e($ord['order_number']) ?></strong>
                            </td>
                            <td>
                                <div class="fw-bold"><?= e($ord['customer_name']) ?></div>
                                <div class="small text-muted"><?= e($ord['customer_phone']) ?></div>
                            </td>
                            <td class="small text-muted">
                                <?= date('d M Y, H:i', strtotime($ord['created_at'])) ?>
                            </td>
                            <td class="fw-bold text-dark">
                                <?= format_rupiah($ord['total_amount']) ?>
                            </td>
                            <td class="small text-uppercase">
                                <span class="badge bg-light text-dark border"><?= str_replace('_', ' ', e($ord['payment_method'])) ?></span>
                            </td>
                            <td>
                                <?= get_order_status_badge($ord['status']) ?>
                            </td>
                            <td class="text-end">
                                <a href="<?= BASE_URL ?>/admin/order-detail.php?id=<?= $ord['id'] ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye"></i> Detail
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('salesChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?= json_encode($chartLabels) ?>,
                datasets: [{
                    label: 'Pendapatan Penjualan (Rp)',
                    data: <?= json_encode($chartData) ?>,
                    borderColor: '#5B7F64',
                    backgroundColor: 'rgba(91, 127, 100, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.35,
                    pointBackgroundColor: '#3F5C46',
                    pointRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'Rp ' + (value / 1000).toLocaleString() + 'k';
                            }
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
