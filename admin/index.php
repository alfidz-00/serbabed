<?php
/**
 * SerbaBed - Admin Index Redirect
 * File: admin/index.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';

header('Location: ' . BASE_URL . '/admin/dashboard.php');
exit;

