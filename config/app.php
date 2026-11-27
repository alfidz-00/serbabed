<?php
/**
 * SerbaBed - Application Settings & Constants
 * File: config/app.php
 */

declare(strict_types=1);

if (!defined('APP_NAME')) {
    define('APP_NAME', 'SerbaBed');
}

if (!defined('APP_TAGLINE')) {
    define('APP_TAGLINE', 'Tidur Nyaman, Rumah Lebih Indah');
}

// Auto-detect base URL
if (!defined('BASE_URL')) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || ($_SERVER['SERVER_PORT'] ?? '') == 443) ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    
    // Check if script is run within subfolder /serbabed
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    // If inside /serbabed/admin or /serbabed/pages, strip down to /serbabed
    $pos = strpos($scriptDir, '/serbabed');
    if ($pos !== false) {
        $baseFolder = substr($scriptDir, 0, $pos + strlen('/serbabed'));
    } else {
        $baseFolder = '/serbabed';
    }
    
    define('BASE_URL', rtrim($protocol . $host . $baseFolder, '/'));
}

// Store Contact Information
define('STORE_PHONE', '+62 812-3456-7890');
define('STORE_WHATSAPP', '6281234567890');
define('STORE_EMAIL', 'halo@serbabed.com');
define('STORE_ADDRESS', 'Jl. Kemang Raya No. 88, Mampang Prapatan, Jakarta Selatan 12730');
define('STORE_HOURS', 'Senin - Minggu: 08:00 - 21:00 WIB');

// Bank Accounts for Manual Bank Transfer
define('BANK_ACCOUNTS', [
    'BCA' => [
        'bank' => 'Bank Central Asia (BCA)',
        'number' => '8012 3456 78',
        'holder' => 'PT SERBABED INDONESIA',
        'code' => '014',
        'logo' => 'bca.png'
    ],
    'MANDIRI' => [
        'bank' => 'Bank Mandiri',
        'number' => '137 00 9876 5432',
        'holder' => 'PT SERBABED INDONESIA',
        'code' => '008',
        'logo' => 'mandiri.png'
    ],
    'BRI' => [
        'bank' => 'Bank Rakyat Indonesia (BRI)',
        'number' => '0206 01 003456 500',
        'holder' => 'PT SERBABED INDONESIA',
        'code' => '002',
        'logo' => 'bri.png'
    ],
]);

// Courier Shipping Rates Estimation (Flat per transaction for demo simplicity)
define('SHIPPING_RATES', [
    'JNE_REG' => ['name' => 'JNE Regular (2-3 hari)', 'cost' => 18000],
    'JNT_EZ'  => ['name' => 'J&T Express (1-2 hari)', 'cost' => 22000],
    'SICEPAT' => ['name' => 'SiCepat BEST (1 hari kilat)', 'cost' => 28000],
    'CARGO'   => ['name' => 'JNE Trucking / Kargo (Hemat)', 'cost' => 35000],
]);

// Payment Gateway Settings
define('MIDTRANS_ACTIVE', filter_var($_ENV['MIDTRANS_IS_ACTIVE'] ?? false, FILTER_VALIDATE_BOOLEAN));
define('MIDTRANS_IS_PRODUCTION', filter_var($_ENV['MIDTRANS_IS_PRODUCTION'] ?? false, FILTER_VALIDATE_BOOLEAN));
define('MIDTRANS_SERVER_KEY', $_ENV['MIDTRANS_SERVER_KEY'] ?? 'SB-Mid-server-demo');
define('MIDTRANS_CLIENT_KEY', $_ENV['MIDTRANS_CLIENT_KEY'] ?? 'SB-Mid-client-demo');
