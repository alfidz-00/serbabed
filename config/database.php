<?php
/**
 * SerbaBed - Database Configuration (PDO)
 * File: config/database.php
 */

declare(strict_types=1);

// Load env if .env exists
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $_ENV[trim($key)] = trim($value);
    }
}

$dbHost = $_ENV['DB_HOST'] ?? '127.0.0.1';
$dbPort = $_ENV['DB_PORT'] ?? '3306';
$dbName = $_ENV['DB_NAME'] ?? 'serbabed';
$dbUser = $_ENV['DB_USER'] ?? 'root';
$dbPass = $_ENV['DB_PASS'] ?? '';

$dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
];

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, $options);
} catch (PDOException $e) {
    // Elegant fallback error display for production/development
    die("
    <div style='font-family: sans-serif; max-width: 600px; margin: 50px auto; padding: 25px; border-radius: 12px; background: #fff5f5; border: 1px solid #fed7d7; color: #9b2c2c;'>
        <h3 style='margin-top:0;'>⚠️ Gagal Menghubungkan ke Database MySQL</h3>
        <p>Pastikan layanan MySQL di <strong>XAMPP Control Panel</strong> sudah berstatus <strong>Start</strong> dan database <code>serbabed</code> sudah diimpor.</p>
        <p style='font-size: 13px; color: #742a2a; background: #fff; padding: 10px; border-radius: 6px; border: 1px solid #feb2b2;'>
            <strong>Pesan Error:</strong> " . htmlspecialchars($e->getMessage()) . "
        </p>
        <p style='font-size: 13px; margin-bottom: 0;'>
            File konfigurasi: <code>config/database.php</code>
        </p>
    </div>
    ");
}

return $pdo;
