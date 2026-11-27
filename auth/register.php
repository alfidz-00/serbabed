<?php
/**
 * SerbaBed - Customer Registration
 * File: auth/register.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';

// If already logged in, redirect
if (is_logged_in()) {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token sesi CSRF tidak valid. Silakan coba kembali.';
    } else {
        $name     = sanitize($_POST['name'] ?? '');
        $email    = sanitize($_POST['email'] ?? '');
        $phone    = sanitize($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        if (mb_strlen($name) < 3) {
            $errors[] = 'Nama lengkap minimal 3 karakter.';
        }
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Harap masukkan format email yang valid.';
        }
        if (empty($phone) || mb_strlen($phone) < 9) {
            $errors[] = 'Nomor telepon/WhatsApp minimal 9 digit.';
        }
        if (mb_strlen($password) < 6) {
            $errors[] = 'Kata sandi minimal 6 karakter.';
        }
        if ($password !== $confirm) {
            $errors[] = 'Konfirmasi kata sandi tidak cocok.';
        }

        // Check email uniqueness
        if (empty($errors)) {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = 'Email ini sudah terdaftar. Silakan masuk menggunakan akun tersebut.';
            }
        }

        // Insert new user
        if (empty($errors)) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmtIns = $pdo->prepare("INSERT INTO users (name, email, password, phone, role, is_active) VALUES (?, ?, ?, ?, 'customer', 1)");
            $stmtIns->execute([$name, $email, $hash, $phone]);
            $newId = (int)$pdo->lastInsertId();

            $newUser = [
                'id'    => $newId,
                'name'  => $name,
                'email' => $email,
                'phone' => $phone,
                'role'  => 'customer'
            ];
            login_user($newUser);

            // Re-link guest cart
            $guestSessionId = session_id();
            $pdo->prepare("UPDATE carts SET user_id = ? WHERE session_id = ? AND user_id IS NULL")->execute([$newId, $guestSessionId]);

            set_flash('success', 'Selamat, pendaftaran akun berhasil! Selamat datang di SerbaBed.');
            header('Location: ' . BASE_URL . '/index.php');
            exit;
        }
    }
}

$pageTitle = 'Pendaftaran Akun Baru';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card border-0 shadow-lg rounded-4 p-4 p-md-5 bg-white">
                <div class="text-center mb-4">
                    <img src="<?= BASE_URL ?>/assets/images/logo.svg" alt="SerbaBed" height="38" class="mb-3">
                    <h2 class="h4 font-serif fw-bold">Buat Akun SerbaBed Baru</h2>
                    <p class="text-muted small">Dapatkan kemudahan lacak pengiriman, simpan alamat, dan penawaran kupon spesial.</p>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger py-2 small">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?= BASE_URL ?>/auth/register.php">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nama Lengkap</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-person"></i></span>
                            <input type="text" name="name" class="form-control border-start-0 ps-0" placeholder="Nama Anda" value="<?= e($_POST['name'] ?? '') ?>" required autofocus>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Alamat Email</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-envelope"></i></span>
                            <input type="email" name="email" class="form-control border-start-0 ps-0" placeholder="nama@email.com" value="<?= e($_POST['email'] ?? '') ?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nomor Handphone / WhatsApp</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-telephone"></i></span>
                            <input type="tel" name="phone" class="form-control border-start-0 ps-0" placeholder="081234567890" value="<?= e($_POST['phone'] ?? '') ?>" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Kata Sandi</label>
                            <input type="password" name="password" class="form-control" placeholder="Min. 6 Karakter" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Ulangi Kata Sandi</label>
                            <input type="password" name="confirm_password" class="form-control" placeholder="Ketik Ulang Sandi" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-sb-primary btn-lg w-100 py-3 mb-3">
                        <i class="bi bi-check2-circle me-1"></i> Daftar Sekarang
                    </button>
                </form>

                <div class="text-center pt-3 border-top small text-muted">
                    Sudah memiliki akun? 
                    <a href="<?= BASE_URL ?>/auth/login.php" class="fw-bold text-decoration-none">Masuk ke Akun Anda</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
