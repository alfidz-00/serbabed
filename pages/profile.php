<?php
/**
 * SerbaBed - Profil Pelanggan & Alamat
 * File: pages/profile.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

$userId = (int)$_SESSION['user']['id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$userId]);
$user = $stmt->fetch();

$errors = [];

// Handle Profile Update (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token keamanan CSRF tidak valid.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'update_profile') {
            $name  = sanitize($_POST['name'] ?? '');
            $phone = sanitize($_POST['phone'] ?? '');

            if (mb_strlen($name) < 3) $errors[] = 'Nama minimal 3 karakter.';
            if (empty($phone)) $errors[] = 'Nomor telepon wajib diisi.';

            if (empty($errors)) {
                $stmtUpd = $pdo->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ?");
                $stmtUpd->execute([$name, $phone, $userId]);
                $_SESSION['user']['name'] = $name;
                $_SESSION['user']['phone'] = $phone;
                set_flash('success', 'Profil Anda berhasil diperbarui.');
                header('Location: ' . BASE_URL . '/pages/profile.php');
                exit;
            }
        }

        if ($action === 'change_password') {
            $oldPass = $_POST['old_password'] ?? '';
            $newPass = $_POST['new_password'] ?? '';
            $cnfPass = $_POST['confirm_password'] ?? '';

            if (!password_verify($oldPass, $user['password'])) {
                $errors[] = 'Kata sandi saat ini tidak sesuai.';
            }
            if (mb_strlen($newPass) < 6) {
                $errors[] = 'Kata sandi baru minimal 6 karakter.';
            }
            if ($newPass !== $cnfPass) {
                $errors[] = 'Konfirmasi kata sandi baru tidak sama.';
            }

            if (empty($errors)) {
                $hash = password_hash($newPass, PASSWORD_DEFAULT);
                $stmtPass = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmtPass->execute([$hash, $userId]);
                set_flash('success', 'Kata sandi Anda berhasil diubah.');
                header('Location: ' . BASE_URL . '/pages/profile.php');
                exit;
            }
        }

        if ($action === 'save_address') {
            $recName = sanitize($_POST['recipient_name'] ?? '');
            $recPhone = sanitize($_POST['phone'] ?? '');
            $fullAddr = sanitize($_POST['full_address'] ?? '');
            $city = sanitize($_POST['city'] ?? '');
            $prov = sanitize($_POST['province'] ?? 'DKI Jakarta');
            $post = sanitize($_POST['postal_code'] ?? '');

            if (empty($recName) || empty($recPhone) || empty($fullAddr) || empty($city)) {
                $errors[] = 'Semua bidang alamat wajib diisi.';
            }

            if (empty($errors)) {
                $stmtAddr = $pdo->prepare("
                    INSERT INTO addresses (user_id, recipient_name, phone, full_address, province, city, postal_code, is_default)
                    VALUES (?, ?, ?, ?, ?, ?, ?, 1)
                ");
                $stmtAddr->execute([$userId, $recName, $recPhone, $fullAddr, $prov, $city, $post]);
                set_flash('success', 'Alamat pengiriman berhasil disimpan.');
                header('Location: ' . BASE_URL . '/pages/profile.php');
                exit;
            }
        }
    }
}

// Fetch addresses
$stmtAddresses = $pdo->prepare("SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC");
$stmtAddresses->execute([$userId]);
$addresses = $stmtAddresses->fetchAll();

$pageTitle = 'Profil Saya';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="py-4 border-bottom bg-white">
    <div class="container">
        <h1 class="h3 font-serif mb-1">Pengaturan Profil &amp; Akun</h1>
        <p class="text-muted small mb-0">Kelola identitas diri, kata sandi, dan alamat pengiriman pesanan Anda.</p>
    </div>
</div>

<div class="container py-5">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger mb-4 shadow-sm">
            <ul class="mb-0 ps-3 small">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Edit Profile Info -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                <h5 class="fw-bold font-serif mb-3 pb-2 border-bottom">Informasi Pribadi</h5>

                <form method="POST" action="<?= BASE_URL ?>/pages/profile.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_profile">

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nama Lengkap</label>
                        <input type="text" name="name" class="form-control" value="<?= e($user['name']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Alamat Email (Akun)</label>
                        <input type="email" class="form-control bg-light" value="<?= e($user['email']) ?>" readonly>
                        <span class="smaller text-muted" style="font-size: 0.78rem;">Email akun tidak dapat diubah</span>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nomor WhatsApp / HP</label>
                        <input type="tel" name="phone" class="form-control" value="<?= e($user['phone'] ?? '') ?>" required>
                    </div>

                    <button type="submit" class="btn btn-sb-primary">
                        <i class="bi bi-save me-1"></i> Simpan Perubahan Profil
                    </button>
                </form>
            </div>

            <!-- Change Password -->
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <h5 class="fw-bold font-serif mb-3 pb-2 border-bottom">Ubah Kata Sandi</h5>

                <form method="POST" action="<?= BASE_URL ?>/pages/profile.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="change_password">

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Kata Sandi Saat Ini</label>
                        <input type="password" name="old_password" class="form-control" placeholder="••••••••" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Kata Sandi Baru</label>
                        <input type="password" name="new_password" class="form-control" placeholder="Min. 6 Karakter" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Ulangi Kata Sandi Baru</label>
                        <input type="password" name="confirm_password" class="form-control" placeholder="••••••••" required>
                    </div>

                    <button type="submit" class="btn btn-sb-secondary">
                        <i class="bi bi-key me-1"></i> Perbarui Kata Sandi
                    </button>
                </form>
            </div>
        </div>

        <!-- Addresses Management -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                <h5 class="fw-bold font-serif mb-3 pb-2 border-bottom">Alamat Tersimpan</h5>

                <?php if (empty($addresses)): ?>
                    <p class="text-muted small">Anda belum menyimpan alamat pengiriman.</p>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3 mb-4">
                        <?php foreach ($addresses as $addr): ?>
                            <div class="p-3 border rounded-3 bg-light">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <strong class="text-dark"><?= e($addr['recipient_name']) ?></strong>
                                    <?php if ($addr['is_default']): ?>
                                        <span class="badge bg-success-subtle text-success small">Alamat Utama</span>
                                    <?php endif; ?>
                                </div>
                                <div class="small text-muted mb-1"><?= e($addr['phone']) ?></div>
                                <div class="small text-muted"><?= e($addr['full_address']) ?>, <?= e($addr['city']) ?>, <?= e($addr['province']) ?> <?= e($addr['postal_code']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <h6 class="fw-bold font-serif mb-3">Tambah Alamat Baru</h6>
                <form method="POST" action="<?= BASE_URL ?>/pages/profile.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="save_address">

                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <input type="text" name="recipient_name" class="form-control form-control-sm" placeholder="Nama Penerima" required>
                        </div>
                        <div class="col-6">
                            <input type="tel" name="phone" class="form-control form-control-sm" placeholder="Nomor Telepon" required>
                        </div>
                    </div>
                    <div class="mb-2">
                        <textarea name="full_address" rows="2" class="form-control form-control-sm" placeholder="Alamat Lengkap (Jl, No, RT/RW, Kelurahan)" required></textarea>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-5">
                            <input type="text" name="city" class="form-control form-control-sm" placeholder="Kota / Kab" required>
                        </div>
                        <div class="col-4">
                            <input type="text" name="province" class="form-control form-control-sm" placeholder="Provinsi" value="DKI Jakarta">
                        </div>
                        <div class="col-3">
                            <input type="text" name="postal_code" class="form-control form-control-sm" placeholder="Kode Pos">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-sb-outline btn-sm w-100">
                        <i class="bi bi-plus-circle me-1"></i> Tambahkan Alamat Baru
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
