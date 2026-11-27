<?php
/**
 * SerbaBed - Admin Logout
 * File: admin/logout.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';

logout_admin();
set_flash('info', 'Anda telah berhasil keluar dari Dashboard Admin.');
header('Location: ' . BASE_URL . '/admin/login.php');
exit;
