<?php
/**
 * SerbaBed - Manajemen Data Pelanggan
 * File: admin/customers.php
 */

declare(strict_types=1);

$adminTitle = 'Data Pelanggan';
require_once __DIR__ . '/includes/header.php';

// Handle Toggle Active (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_active') {
    if (!validate_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('danger', 'Token CSRF tidak valid.');
    } else {
        $cId = (int)($_POST['customer_id'] ?? 0);
        $curr = (int)($_POST['current_status'] ?? 1);
        $new = $curr === 1 ? 0 : 1;

        $pdo->prepare("UPDATE users SET is_active = ? WHERE id = ? AND role = 'customer'")->execute([$new, $cId]);
        set_flash('success', 'Status akun pelanggan berhasil diubah.');
    }
    header('Location: ' . BASE_URL . '/admin/customers.php');
    exit;
}

$q = sanitize($_GET['q'] ?? '');
$where = ["u.role = 'customer'"];
$params = [];

if ($q !== '') {
    $where[] = '(u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
    $params[] = "%{$q}%";
    $params[] = "%{$q}%";
    $params[] = "%{$q}%";
}

$sql = "
    SELECT 
        u.*, 
        COUNT(o.id) AS total_orders, 
        COALESCE(SUM(CASE WHEN o.status != 'dibatalkan' THEN o.total_amount ELSE 0 END), 0) AS total_spent
    FROM users u 
    LEFT JOIN orders o ON u.id = o.user_id 
    WHERE " . implode(' AND ', $where) . " 
    GROUP BY u.id 
    ORDER BY u.id DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$customers = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Manajemen Pelanggan</h4>
        <span class="text-muted small">Total <strong><?= count($customers) ?></strong> pelanggan terdaftar di SerbaBed</span>
    </div>
</div>

<!-- Search Form -->
<div class="admin-card p-3 mb-4">
    <form method="GET" action="<?= BASE_URL ?>/admin/customers.php" class="row g-2 align-items-center">
        <div class="col-md-9">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                <input type="text" name="q" class="form-control" placeholder="Cari nama pelanggan, email, nomor HP/WhatsApp..." value="<?= e($q) ?>">
            </div>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-outline-primary btn-sm w-100">Cari Pelanggan</button>
            <?php if ($q): ?>
                <a href="<?= BASE_URL ?>/admin/customers.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-counterclockwise"></i></a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Customers Table -->
<div class="admin-card">
    <div class="table-responsive">
        <table class="table table-admin align-middle">
            <thead>
                <tr>
                    <th>Pelanggan</th>
                    <th>Kontak</th>
                    <th>Jumlah Pesanan</th>
                    <th>Total Belanja</th>
                    <th>Terdaftar Sejak</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($customers)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">Belum ada pelanggan yang ditemukan.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($customers as $c): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-circle bg-light d-flex align-items-center justify-content-center fw-bold text-dark" style="width: 36px; height: 36px;">
                                        <?= strtoupper(substr($c['name'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <strong class="text-dark d-block"><?= e($c['name']) ?></strong>
                                        <span class="smaller text-muted" style="font-size: 0.78rem;">ID: #<?= $c['id'] ?></span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="small"><?= e($c['email']) ?></div>
                                <div class="smaller text-muted"><?= e($c['phone'] ?: '-') ?></div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">
                                    <?= $c['total_orders'] ?> Pesanan
                                </span>
                            </td>
                            <td class="fw-bold" style="color: var(--sb-sage-dark);">
                                <?= format_rupiah($c['total_spent']) ?>
                            </td>
                            <td class="small text-muted">
                                <?= date('d M Y', strtotime($c['created_at'])) ?>
                            </td>
                            <td>
                                <?php if ($c['is_active']): ?>
                                    <span class="badge bg-success">Aktif</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Non-Aktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <form action="<?= BASE_URL ?>/admin/customers.php" method="POST" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle_active">
                                    <input type="hidden" name="customer_id" value="<?= $c['id'] ?>">
                                    <input type="hidden" name="current_status" value="<?= $c['is_active'] ?>">
                                    <button type="submit" class="btn btn-sm <?= $c['is_active'] ? 'btn-outline-danger' : 'btn-outline-success' ?>" title="<?= $c['is_active'] ? 'Nonaktifkan Akun' : 'Aktifkan Akun' ?>">
                                        <i class="bi <?= $c['is_active'] ? 'bi-lock' : 'bi-unlock' ?>"></i>
                                        <?= $c['is_active'] ? 'Blokir' : 'Aktifkan' ?>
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
