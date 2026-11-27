<?php
/**
 * SerbaBed - Customer Login
 * File: auth/login.php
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
        $email    = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Harap masukkan alamat email yang valid.';
        }
        if (empty($password)) {
            $errors[] = 'Harap masukkan password Anda.';
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                if ((int)$user['is_active'] !== 1) {
                    $errors[] = 'Akun Anda saat ini dinonaktifkan. Silakan hubungi customer service kami.';
                } else {
                    login_user($user);

                    // Re-link guest cart to logged-in customer
                    $guestSessionId = session_id();
                    $stmtMigrate = $pdo->prepare("UPDATE carts SET user_id = ? WHERE session_id = ? AND user_id IS NULL");
                    $stmtMigrate->execute([$user['id'], $guestSessionId]);

                    set_flash('success', 'Selamat datang kembali, ' . e($user['name']) . '!');

                    $redirect = $_SESSION['redirect_after_login'] ?? (BASE_URL . '/index.php');
                    unset($_SESSION['redirect_after_login']);
                    header('Location: ' . $redirect);
                    exit;
                }
            } else {
                $errors[] = 'Email atau kata sandi yang Anda masukkan salah.';
            }
        }
    }
}

$pageTitle = 'Masuk ke Akun Pelanggan';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="card border-0 shadow-lg rounded-4 p-4 p-md-5 bg-white">
                <div class="text-center mb-4">
                    <img src="<?= BASE_URL ?>/assets/images/logo.svg" alt="SerbaBed" height="38" class="mb-3">
                    <h2 class="h4 font-serif fw-bold">Selamat Datang Kembali</h2>
                    <p class="text-muted small">Masuk ke akun Anda untuk melanjutkan belanja dan memantau status pesanan.</p>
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

                <form method="POST" action="<?= BASE_URL ?>/auth/login.php">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Alamat Email</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-envelope"></i></span>
                            <input type="email" name="email" class="form-control border-start-0 ps-0" placeholder="nama@email.com" value="<?= e($_POST['email'] ?? '') ?>" required autofocus>
                        </div>
                    </div>

                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label small fw-bold mb-0">Kata Sandi</label>
                            <span class="small text-muted" style="font-size: 0.78rem;">Demo: <code>user123</code></span>
                        </div>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-lock"></i></span>
                            <input type="password" name="password" class="form-control border-start-0 ps-0" placeholder="••••••••" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-sb-primary btn-lg w-100 py-3 mb-3">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Sekarang
                    </button>
                </form>

                <div class="text-center pt-3 border-top small text-muted">
                    Belum memiliki akun SerbaBed? 
                    <a href="<?= BASE_URL ?>/auth/register.php" class="fw-bold text-decoration-none">Daftar Akun Baru</a>
                </div>

                <div class="alert alert-light border small text-muted mt-4 mb-0">
                    <i class="bi bi-info-circle me-1"></i> <strong>Akun Demo Pelanggan:</strong><br>
                    Email: <code>clarissa@example.com</code><br>
                    Password: <code>user123</code>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
