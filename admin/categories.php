<?php
/**
 * SerbaBed - Manajemen Kategori Produk
 * File: admin/categories.php
 */

declare(strict_types=1);

$adminTitle = 'Manajemen Kategori Produk';
require_once __DIR__ . '/includes/header.php';

$errors = [];

// Handle POST actions (Create, Update, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token sesi CSRF tidak valid.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'create' || $action === 'update') {
            $catId   = (int)($_POST['category_id'] ?? 0);
            $name    = sanitize($_POST['name'] ?? '');
            $desc    = sanitize($_POST['description'] ?? '');
            $icon    = sanitize($_POST['icon'] ?? 'bi-box-seam');
            $sortOrd = (int)($_POST['sort_order'] ?? 0);
            $isActive = isset($_POST['is_active']) ? 1 : 0;

            if (empty($name)) {
                $errors[] = 'Nama kategori wajib diisi.';
            }

            if (empty($errors)) {
                $slug = slugify($name);

                if ($action === 'update' && $catId > 0) {
                    $stmtUpd = $pdo->prepare("
                        UPDATE categories SET 
                            name = ?, slug = ?, description = ?, icon = ?, sort_order = ?, is_active = ?
                        WHERE id = ?
                    ");
                    $stmtUpd->execute([$name, $slug, $desc, $icon, $sortOrd, $isActive, $catId]);
                    set_flash('success', 'Kategori "' . e($name) . '" berhasil diperbarui!');
                } else {
                    $stmtIns = $pdo->prepare("
                        INSERT INTO categories (name, slug, description, icon, sort_order, is_active)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    $stmtIns->execute([$name, $slug, $desc, $icon, $sortOrd, $isActive]);
                    set_flash('success', 'Kategori baru "' . e($name) . '" berhasil ditambahkan!');
                }
                header('Location: ' . BASE_URL . '/admin/categories.php');
                exit;
            }
        }

        if ($action === 'delete') {
            $catId = (int)($_POST['category_id'] ?? 0);

            // Check if products exist in category
            $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
            $stmtCount->execute([$catId]);
            $prodCount = (int)$stmtCount->fetchColumn();

            if ($prodCount > 0) {
                set_flash('danger', 'Kategori tidak dapat dihapus karena masih memiliki ' . $prodCount . ' produk terkait. Pindahkan produk terlebih dahulu.');
            } else {
                $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$catId]);
                set_flash('success', 'Kategori berhasil dihapus.');
            }
            header('Location: ' . BASE_URL . '/admin/categories.php');
            exit;
        }
    }
}

// Fetch categories with product counts
$categories = $pdo->query("
    SELECT c.*, COUNT(p.id) AS product_count 
    FROM categories c 
    LEFT JOIN products p ON c.id = p.category_id 
    GROUP BY c.id 
    ORDER BY c.sort_order ASC, c.name ASC
")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Kategori Produk Sprei</h4>
        <span class="text-muted small">Kelola klasifikasi perlengkapan tidur SerbaBed</span>
    </div>
    <button class="btn btn-success d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#categoryModal" onclick="openCreateModal()">
        <i class="bi bi-plus-circle"></i> Tambah Kategori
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

<!-- Categories Table -->
<div class="admin-card">
    <div class="table-responsive">
        <table class="table table-admin align-middle">
            <thead>
                <tr>
                    <th style="width: 50px;">Urutan</th>
                    <th>Nama Kategori</th>
                    <th>Slug URL</th>
                    <th>Ikon</th>
                    <th>Jumlah Produk</th>
                    <th>Status</th>
                    <th class="text-end" style="width: 120px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $cat): ?>
                    <tr>
                        <td class="text-center fw-bold text-muted"><?= $cat['sort_order'] ?></td>
                        <td>
                            <div class="fw-bold text-dark"><?= e($cat['name']) ?></div>
                            <div class="smaller text-muted" style="font-size: 0.78rem;"><?= e($cat['description'] ?: 'Tidak ada deskripsi') ?></div>
                        </td>
                        <td><code class="small text-muted"><?= e($cat['slug']) ?></code></td>
                        <td>
                            <span class="badge bg-light text-dark border p-2">
                                <i class="bi <?= e($cat['icon']) ?> fs-6"></i>
                            </span>
                        </td>
                        <td>
                            <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 fw-bold">
                                <?= $cat['product_count'] ?> Produk
                            </span>
                        </td>
                        <td>
                            <?php if ($cat['is_active']): ?>
                                <span class="badge bg-success">Aktif</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Non-Aktif</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-primary btn-action" 
                                    data-bs-toggle="modal" data-bs-target="#categoryModal"
                                    onclick="openEditModal(<?= htmlspecialchars(json_encode($cat), ENT_QUOTES, 'UTF-8') ?>)"
                                    title="Edit Kategori">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <form action="<?= BASE_URL ?>/admin/categories.php" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus kategori ini?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="category_id" value="<?= $cat['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger btn-action" title="Hapus Kategori">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Create / Edit Category -->
<div class="modal fade" id="categoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title font-serif fw-bold" id="catModalTitle">Tambah Kategori Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="<?= BASE_URL ?>/admin/categories.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" id="catFormAction" value="create">
                <input type="hidden" name="category_id" id="catFormId" value="0">

                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nama Kategori <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="catInputName" class="form-control" placeholder="Contoh: Sprei King" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Deskripsi Singkat</label>
                        <textarea name="description" id="catInputDesc" rows="2" class="form-control" placeholder="Penjelasan singkat ukuran atau kegunaan..."></textarea>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Ikon Bootstrap</label>
                            <input type="text" name="icon" id="catInputIcon" class="form-control form-control-sm" value="bi-box-seam" placeholder="bi-box-seam">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Nomor Urutan</label>
                            <input type="number" name="sort_order" id="catInputSort" class="form-control form-control-sm" value="1">
                        </div>
                    </div>

                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" id="catInputActive" checked>
                        <label class="form-check-label small fw-bold" for="catInputActive">Kategori Aktif (Tampil di Menu)</label>
                    </div>
                </div>

                <div class="modal-footer border-top py-3">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sb-primary btn-sm px-4">Simpan Kategori</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openCreateModal() {
    document.getElementById('catModalTitle').textContent = 'Tambah Kategori Baru';
    document.getElementById('catFormAction').value = 'create';
    document.getElementById('catFormId').value = '0';
    document.getElementById('catInputName').value = '';
    document.getElementById('catInputDesc').value = '';
    document.getElementById('catInputIcon').value = 'bi-box-seam';
    document.getElementById('catInputSort').value = '1';
    document.getElementById('catInputActive').checked = true;
}

function openEditModal(cat) {
    document.getElementById('catModalTitle').textContent = 'Edit Kategori: ' + cat.name;
    document.getElementById('catFormAction').value = 'update';
    document.getElementById('catFormId').value = cat.id;
    document.getElementById('catInputName').value = cat.name;
    document.getElementById('catInputDesc').value = cat.description || '';
    document.getElementById('catInputIcon').value = cat.icon || 'bi-box-seam';
    document.getElementById('catInputSort').value = cat.sort_order || 0;
    document.getElementById('catInputActive').checked = parseInt(cat.is_active) === 1;
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
