<?php
/**
 * SerbaBed - Customer Logout
 * File: auth/logout.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';

logout_user();
set_flash('info', 'Anda telah berhasil keluar dari akun.');
header('Location: ' . BASE_URL . '/index.php');
exit;
