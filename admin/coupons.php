<?php
/**
 * SerbaBed - Manajemen Kupon Promo & Diskon
 * File: admin/coupons.php
 */

declare(strict_types=1);

$adminTitle = 'Kupon Promo & Diskon';
require_once __DIR__ . '/includes/header.php';

$errors = [];

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token CSRF tidak valid.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'create') {
            $code    = strtoupper(sanitize($_POST['code'] ?? ''));
            $desc    = sanitize($_POST['description'] ?? '');
            $type    = sanitize($_POST['discount_type'] ?? 'percentage');
            $val     = (float)($_POST['discount_value'] ?? 0);
            $min     = (float)($_POST['min_spend'] ?? 0);
            $max     = !empty($_POST['max_discount']) ? (float)$_POST['max_discount'] : null;
            $limit   = (int)($_POST['usage_limit'] ?? 100);
            $expires = !empty($_POST['expires_at']) ? sanitize($_POST['expires_at']) : null;

            if (empty($code)) $errors[] = 'Kode kupon wajib diisi.';
            if ($val <= 0) $errors[] = 'Nilai diskon harus lebih dari 0.';

            if (empty($errors)) {
                $stmtCheck = $pdo->prepare("SELECT id FROM coupons WHERE code = ? LIMIT 1");
                $stmtCheck->execute([$code]);
                if ($stmtCheck->fetch()) {
                    $errors[] = 'Kode kupon ini sudah ada.';
                } else {
                    $stmtIns = $pdo->prepare("
                        INSERT INTO coupons (code, description, discount_type, discount_value, min_spend, max_discount, usage_limit, expires_at, is_active)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)
                    ");
                    $stmtIns->execute([$code, $desc, $type, $val, $min, $max, $limit, $expires]);
                    set_flash('success', 'Kupon promo "' . e($code) . '" berhasil dibuat!');
                    header('Location: ' . BASE_URL . '/admin/coupons.php');
                    exit;
                }
            }
        }

        if ($action === 'toggle_active') {
            $cId = (int)($_POST['coupon_id'] ?? 0);
            $curr = (int)($_POST['current_status'] ?? 1);
            $new = $curr === 1 ? 0 : 1;

            $pdo->prepare("UPDATE coupons SET is_active = ? WHERE id = ?")->execute([$new, $cId]);
            set_flash('success', 'Status keaktifan kupon berhasil diubah.');
            header('Location: ' . BASE_URL . '/admin/coupons.php');
            exit;
        }

        if ($action === 'delete') {
            $cId = (int)($_POST['coupon_id'] ?? 0);
            $pdo->prepare("DELETE FROM coupons WHERE id = ?")->execute([$cId]);
            set_flash('success', 'Kupon promo berhasil dihapus.');
            header('Location: ' . BASE_URL . '/admin/coupons.php');
            exit;
        }
    }
}

// Fetch all coupons
$coupons = $pdo->query("SELECT * FROM coupons ORDER BY id DESC")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Manajemen Promo &amp; Kupon Diskon</h4>
        <span class="text-muted small">Kelola kode voucher belanja untuk meningkatkan penjualan toko</span>
    </div>
    <button class="btn btn-success d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#createCouponModal">
        <i class="bi bi-plus-circle"></i> Tambah Kupon Baru
    </button>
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

<!-- Coupons Table -->
<div class="admin-card">
    <div class="table-responsive">
        <table class="table table-admin align-middle">
            <thead>
                <tr>
                    <th>Kode Kupon</th>
                    <th>Potongan Diskon</th>
                    <th>Min. Belanja</th>
                    <th>Maks. Diskon</th>
                    <th>Pemakaian</th>
                    <th>Berlaku Sampai</th>
                    <th>Status</th>
                    <th class="text-end" style="width: 140px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($coupons)): ?>
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">Belum ada kupon promo yang dibuat.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($coupons as $c): ?>
                        <tr>
                            <td>
                                <strong class="font-monospace text-primary fs-6"><?= e($c['code']) ?></strong>
                                <div class="smaller text-muted" style="font-size: 0.78rem;"><?= e($c['description'] ?: '-') ?></div>
                            </td>
                            <td>
                                <?php if ($c['discount_type'] === 'percentage'): ?>
                                    <span class="badge bg-warning text-dark font-monospace fs-6">Diskon <?= (int)$c['discount_value'] ?>%</span>
                                <?php else: ?>
                                    <span class="badge bg-info text-white font-monospace fs-6">Potongan <?= format_rupiah($c['discount_value']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="small"><?= format_rupiah($c['min_spend']) ?></td>
                            <td class="small"><?= $c['max_discount'] ? format_rupiah($c['max_discount']) : 'Tanpa Batas' ?></td>
                            <td>
                                <span class="badge bg-light text-dark border">
                                    <?= $c['used_count'] ?> / <?= $c['usage_limit'] ?> kali
                                </span>
                            </td>
                            <td class="small text-muted">
                                <?= $c['expires_at'] ? date('d M Y', strtotime($c['expires_at'])) : 'Selamanya' ?>
                            </td>
                            <td>
                                <?php if ($c['is_active']): ?>
                                    <span class="badge bg-success">Aktif</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Non-Aktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <form action="<?= BASE_URL ?>/admin/coupons.php" method="POST" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle_active">
                                    <input type="hidden" name="coupon_id" value="<?= $c['id'] ?>">
                                    <input type="hidden" name="current_status" value="<?= $c['is_active'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-secondary btn-action" title="Ubah Status">
                                        <i class="bi <?= $c['is_active'] ? 'bi-toggle-on text-success' : 'bi-toggle-off text-muted' ?>"></i>
                                    </button>
                                </form>
                                <form action="<?= BASE_URL ?>/admin/coupons.php" method="POST" class="d-inline" onsubmit="return confirm('Hapus kupon ini?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="coupon_id" value="<?= $c['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger btn-action" title="Hapus Kupon">
                                        <i class="bi bi-trash"></i>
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

<!-- Modal Create Coupon -->
<div class="modal fade" id="createCouponModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title font-serif fw-bold">Tambah Kupon Promo Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="<?= BASE_URL ?>/admin/coupons.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create">

                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Kode Kupon (Huruf Kapital) <span class="text-danger">*</span></label>
                        <input type="text" name="code" class="form-control text-uppercase font-monospace" placeholder="Contoh: MERDEKA50" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Deskripsi Promo</label>
                        <input type="text" name="description" class="form-control" placeholder="Diskon Spesial Kemerdekaan">
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Tipe Diskon <span class="text-danger">*</span></label>
                            <select name="discount_type" class="form-select form-select-sm">
                                <option value="percentage">Persentase (%)</option>
                                <option value="fixed">Nominal Tetap (Rp)</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Nilai Diskon <span class="text-danger">*</span></label>
                            <input type="number" name="discount_value" class="form-control form-control-sm" placeholder="Contoh: 15 atau 25000" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Minimal Belanja (Rp)</label>
                            <input type="number" name="min_spend" class="form-control form-control-sm" value="0" placeholder="0">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Maks. Potongan (Rp)</label>
                            <input type="number" name="max_discount" class="form-control form-control-sm" placeholder="Opsional (untuk %)">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Batas Penggunaan</label>
                            <input type="number" name="usage_limit" class="form-control form-control-sm" value="100">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Berlaku Sampai</label>
                            <input type="date" name="expires_at" class="form-control form-control-sm">
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-top py-3">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sb-primary btn-sm px-4">Simpan Kupon</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
