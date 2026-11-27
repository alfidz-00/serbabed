<?php
/**
 * SerbaBed - Portal Login Administrator
 * File: admin/login.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';

// If already admin logged in, redirect
if (is_admin_logged_in()) {
    header('Location: ' . BASE_URL . '/admin/dashboard.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token sesi tidak valid.';
    } else {
        $username = sanitize($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            $errors[] = 'Username dan password administrator wajib diisi.';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM admins WHERE (username = ? OR email = ?) LIMIT 1");
            $stmt->execute([$username, $username]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                login_admin($admin);
                set_flash('success', 'Selamat datang di Panel Admin SerbaBed, ' . e($admin['name']) . '!');
                $redir = $_SESSION['admin_redirect'] ?? (BASE_URL . '/admin/dashboard.php');
                unset($_SESSION['admin_redirect']);
                header('Location: ' . $redir);
                exit;
            } else {
                $errors[] = 'Username atau kata sandi administrator salah.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Administrator - SerbaBed</title>

    <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/assets/images/logo.svg">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: linear-gradient(135deg, #1E293B 0%, #0F172A 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .admin-login-box {
            background: #FFFFFF;
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
            width: 100%;
            max-width: 440px;
            padding: 40px;
        }
    </style>
</head>
<body>

<div class="admin-login-box">
    <div class="text-center mb-4">
        <div class="rounded-circle bg-dark text-white d-inline-flex align-items-center justify-content-center p-3 mb-3" style="width: 64px; height: 64px;">
            <i class="bi bi-shield-lock-fill fs-2 text-warning"></i>
        </div>
        <h3 class="font-serif fw-bold text-dark mb-1">SerbaBed Admin</h3>
        <p class="text-muted small">Panel Kontrol Manajemen Toko Sprei</p>
    </div>

    <?= render_flash() ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger py-2 small mb-3">
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= BASE_URL ?>/admin/login.php">
        <?= csrf_field() ?>

        <div class="mb-3">
            <label class="form-label small fw-bold">Username / Email Admin</label>
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-person"></i></span>
                <input type="text" name="username" class="form-control" placeholder="admin" value="<?= e($_POST['username'] ?? '') ?>" required autofocus>
            </div>
        </div>

        <div class="mb-4">
            <label class="form-label small fw-bold">Kata Sandi</label>
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-key"></i></span>
                <input type="password" name="password" class="form-control" placeholder="••••••••" required>
            </div>
        </div>

        <button type="submit" class="btn btn-dark w-100 py-3 fw-bold rounded-3 mb-3" style="background-color: #5B7F64; border-color: #5B7F64;">
            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk ke Dashboard
        </button>
    </form>

    <div class="alert alert-light border small text-muted mb-3">
        <strong>Kredensial Default Admin:</strong><br>
        Username: <code>admin</code><br>
        Password: <code>admin123</code>
    </div>

    <div class="text-center">
        <a href="<?= BASE_URL ?>/index.php" class="small text-muted text-decoration-none">
            &larr; Kembali ke Halaman Utama Toko
        </a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
