<?php
/**
 * SerbaBed - Core Helper Functions & Security Library
 * File: includes/functions.php
 */

declare(strict_types=1);

// Start Session safely
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 86400 * 7,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

/**
 * XSS Clean Escape shorthand
 */
function e(?string $string): string
{
    return htmlspecialchars((string)$string, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Sanitize text input
 */
function sanitize(?string $data): string
{
    if ($data === null) return '';
    return trim(strip_tags($data));
}

/**
 * CSRF Protection Helpers
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    $token = csrf_token();
    return '<input type="hidden" name="csrf_token" value="' . e($token) . '">';
}

function validate_csrf(?string $token): bool
{
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Currency Formatter (Rupiah)
 */
function format_rupiah($amount): string
{
    $num = is_numeric($amount) ? (float)$amount : 0;
    return 'Rp ' . number_format($num, 0, ',', '.');
}

/**
 * Flash Messages
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type, // 'success', 'danger', 'warning', 'info'
        'message' => $message
    ];
}

function get_flash(): ?array
{
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function render_flash(): string
{
    $flash = get_flash();
    if (!$flash) return '';

    $alertType = $flash['type'] === 'error' ? 'danger' : $flash['type'];
    $icon = match ($alertType) {
        'success' => 'bi-check-circle-fill',
        'danger'  => 'bi-exclamation-triangle-fill',
        'warning' => 'bi-exclamation-circle-fill',
        default   => 'bi-info-circle-fill',
    };

    return '
    <div class="alert alert-' . e($alertType) . ' alert-dismissible fade show d-flex align-items-center shadow-sm" role="alert">
        <i class="bi ' . $icon . ' me-2 fs-5"></i>
        <div>' . e($flash['message']) . '</div>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>';
}

/**
 * Customer Authentication Helpers
 */
function is_logged_in(): bool
{
    return !empty($_SESSION['user']) && !empty($_SESSION['user']['id']);
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(string $redirect_to = ''): void
{
    if (!is_logged_in()) {
        $target = $redirect_to ?: $_SERVER['REQUEST_URI'] ?? (BASE_URL . '/index.php');
        $_SESSION['redirect_after_login'] = $target;
        set_flash('warning', 'Silakan masuk ke akun Anda terlebih dahulu.');
        header('Location: ' . BASE_URL . '/auth/login.php');
        exit;
    }
}

function login_user(array $user): void
{
    // Regenerate session ID for session fixation protection
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'    => (int)$user['id'],
        'name'  => $user['name'],
        'email' => $user['email'],
        'phone' => $user['phone'] ?? '',
        'role'  => $user['role'] ?? 'customer'
    ];
}

function logout_user(): void
{
    unset($_SESSION['user']);
}

/**
 * Admin Authentication Helpers
 */
function is_admin_logged_in(): bool
{
    return !empty($_SESSION['admin']) && !empty($_SESSION['admin']['id']);
}

function current_admin(): ?array
{
    return $_SESSION['admin'] ?? null;
}

function require_admin(): void
{
    if (!is_admin_logged_in()) {
        $_SESSION['admin_redirect'] = $_SERVER['REQUEST_URI'] ?? (BASE_URL . '/admin/dashboard.php');
        set_flash('danger', 'Akses ditolak. Silakan login sebagai administrator.');
        header('Location: ' . BASE_URL . '/admin/login.php');
        exit;
    }
}

function login_admin(array $admin): void
{
    session_regenerate_id(true);
    $_SESSION['admin'] = [
        'id'       => (int)$admin['id'],
        'username' => $admin['username'],
        'name'     => $admin['name'],
        'email'    => $admin['email'],
        'role'     => $admin['role']
    ];
}

function logout_admin(): void
{
    unset($_SESSION['admin']);
}

/**
 * Slug generator
 */
function slugify(string $text): string
{
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    return empty($text) ? 'item-' . time() : $text;
}

/**
 * Shopping Cart Database Helpers
 */
function get_or_create_cart_id(PDO $pdo): int
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    $userId = is_logged_in() ? (int)$_SESSION['user']['id'] : null;
    $sessionId = session_id();

    // Check if user has cart
    if ($userId) {
        $stmt = $pdo->prepare("SELECT id FROM carts WHERE user_id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $cart = $stmt->fetch();
        if ($cart) {
            return (int)$cart['id'];
        }

        // Migrate guest session cart to user if exists
        $stmt = $pdo->prepare("SELECT id FROM carts WHERE session_id = ? AND user_id IS NULL LIMIT 1");
        $stmt->execute([$sessionId]);
        $guestCart = $stmt->fetch();
        if ($guestCart) {
            $stmtUpdate = $pdo->prepare("UPDATE carts SET user_id = ? WHERE id = ?");
            $stmtUpdate->execute([$userId, $guestCart['id']]);
            return (int)$guestCart['id'];
        }

        // Create new user cart
        $stmt = $pdo->prepare("INSERT INTO carts (user_id, session_id) VALUES (?, ?)");
        $stmt->execute([$userId, $sessionId]);
        return (int)$pdo->lastInsertId();
    }

    // Guest cart
    $stmt = $pdo->prepare("SELECT id FROM carts WHERE session_id = ? AND user_id IS NULL LIMIT 1");
    $stmt->execute([$sessionId]);
    $cart = $stmt->fetch();
    if ($cart) {
        return (int)$cart['id'];
    }

    $stmt = $pdo->prepare("INSERT INTO carts (session_id) VALUES (?)");
    $stmt->execute([$sessionId]);
    return (int)$pdo->lastInsertId();
}

function get_cart_count(PDO $pdo): int
{
    try {
        $cartId = get_or_create_cart_id($pdo);
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE cart_id = ?");
        $stmt->execute([$cartId]);
        return (int)$stmt->fetchColumn();
    } catch (Exception $e) {
        return 0;
    }
}

function get_cart_items(PDO $pdo): array
{
    $cartId = get_or_create_cart_id($pdo);
    $stmt = $pdo->prepare("
        SELECT 
            ci.id AS item_id,
            ci.cart_id,
            ci.product_id,
            ci.variant_id,
            ci.quantity,
            ci.price,
            p.name AS product_name,
            p.slug AS product_slug,
            p.main_image,
            p.stock AS product_stock,
            pv.size AS variant_size,
            pv.color AS variant_color,
            pv.motif AS variant_motif,
            pv.stock AS variant_stock
        FROM cart_items ci
        JOIN products p ON ci.product_id = p.id
        LEFT JOIN product_variants pv ON ci.variant_id = pv.id
        WHERE ci.cart_id = ?
        ORDER BY ci.id DESC
    ");
    $stmt->execute([$cartId]);
    return $stmt->fetchAll();
}

function add_to_cart(PDO $pdo, int $productId, ?int $variantId, int $qty): array
{
    if ($qty <= 0) $qty = 1;

    // Check product exists and active
    $stmt = $pdo->prepare("SELECT id, name, price, discount_price, stock, is_active FROM products WHERE id = ?");
    $stmt->execute([$productId]);
    $product = $stmt->fetch();

    if (!$product || (int)$product['is_active'] !== 1) {
        return ['success' => false, 'message' => 'Produk tidak ditemukan atau sedang tidak aktif.'];
    }

    $basePrice = $product['discount_price'] ?: $product['price'];
    $maxStock = (int)$product['stock'];

    // Check variant if selected
    if ($variantId) {
        $stmtV = $pdo->prepare("SELECT id, price_modifier, stock FROM product_variants WHERE id = ? AND product_id = ?");
        $stmtV->execute([$variantId, $productId]);
        $variant = $stmtV->fetch();
        if ($variant) {
            $basePrice += (float)$variant['price_modifier'];
            $maxStock = (int)$variant['stock'];
        } else {
            $variantId = null;
        }
    }

    if ($maxStock <= 0) {
        return ['success' => false, 'message' => 'Maaf, stok produk ini sedang habis.'];
    }

    $cartId = get_or_create_cart_id($pdo);

    // Check if product with same variant already in cart
    if ($variantId) {
        $stmtCheck = $pdo->prepare("SELECT id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ? AND variant_id = ?");
        $stmtCheck->execute([$cartId, $productId, $variantId]);
    } else {
        $stmtCheck = $pdo->prepare("SELECT id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ? AND variant_id IS NULL");
        $stmtCheck->execute([$cartId, $productId]);
    }

    $existing = $stmtCheck->fetch();

    if ($existing) {
        $newQty = $existing['quantity'] + $qty;
        if ($newQty > $maxStock) {
            $newQty = $maxStock;
        }
        $stmtUpdate = $pdo->prepare("UPDATE cart_items SET quantity = ?, price = ? WHERE id = ?");
        $stmtUpdate->execute([$newQty, $basePrice, $existing['id']]);
    } else {
        if ($qty > $maxStock) $qty = $maxStock;
        $stmtInsert = $pdo->prepare("INSERT INTO cart_items (cart_id, product_id, variant_id, quantity, price) VALUES (?, ?, ?, ?, ?)");
        $stmtInsert->execute([$cartId, $productId, $variantId, $qty, $basePrice]);
    }

    return ['success' => true, 'message' => 'Produk berhasil ditambahkan ke keranjang!', 'total_items' => get_cart_count($pdo)];
}

function update_cart_item(PDO $pdo, int $itemId, int $qty): bool
{
    $cartId = get_or_create_cart_id($pdo);
    if ($qty <= 0) {
        return remove_from_cart($pdo, $itemId);
    }

    $stmt = $pdo->prepare("UPDATE cart_items SET quantity = ? WHERE id = ? AND cart_id = ?");
    return $stmt->execute([$qty, $itemId, $cartId]);
}

function remove_from_cart(PDO $pdo, int $itemId): bool
{
    $cartId = get_or_create_cart_id($pdo);
    $stmt = $pdo->prepare("DELETE FROM cart_items WHERE id = ? AND cart_id = ?");
    return $stmt->execute([$itemId, $cartId]);
}

function clear_cart(PDO $pdo): void
{
    $cartId = get_or_create_cart_id($pdo);
    $stmt = $pdo->prepare("DELETE FROM cart_items WHERE cart_id = ?");
    $stmt->execute([$cartId]);
}

/**
 * File upload helper with strict validation
 */
function upload_image(array $file, string $targetFolder = 'uploads', int $maxBytes = 3145728): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['success' => false, 'message' => 'Parameter file tidak valid.'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Gagal mengunggah file (Kode error: ' . $file['error'] . ')'];
    }

    if ($file['size'] > $maxBytes) {
        return ['success' => false, 'message' => 'Ukuran file melebihi batas maksimal (Maksimal 3MB).'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    if (!array_key_exists($mimeType, $allowedMimes)) {
        return ['success' => false, 'message' => 'Format file tidak didukung. Harap unggah format JPG, PNG, atau WEBP.'];
    }

    $ext = $allowedMimes[$mimeType];
    $filename = sprintf('%s_%s.%s', uniqid('sb_', true), bin2hex(random_bytes(4)), $ext);
    
    $targetDir = __DIR__ . '/../assets/images/' . trim($targetFolder, '/');
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $destination = $targetDir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => false, 'message' => 'Gagal menyimpan file ke server.'];
    }

    return [
        'success'  => true,
        'filename' => $filename,
        'path'     => 'assets/images/' . trim($targetFolder, '/') . '/' . $filename
    ];
}

/**
 * Get product rating summary
 */
function get_product_rating(PDO $pdo, int $productId): array
{
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) AS total_reviews,
            COALESCE(AVG(rating), 0) AS average_rating
        FROM reviews
        WHERE product_id = ? AND is_approved = 1
    ");
    $stmt->execute([$productId]);
    $res = $stmt->fetch();
    return [
        'count' => (int)$res['total_reviews'],
        'avg'   => round((float)$res['average_rating'], 1)
    ];
}

/**
 * Status Badge for Orders
 */
function get_order_status_badge(string $status): string
{
    $badges = [
        'menunggu pembayaran' => ['bg' => 'warning text-dark', 'icon' => 'bi-clock-history', 'label' => 'Menunggu Pembayaran'],
        'diproses'            => ['bg' => 'info text-white',    'icon' => 'bi-box-seam',      'label' => 'Diproses'],
        'dikirim'             => ['bg' => 'primary',            'icon' => 'bi-truck',         'label' => 'Dalam Pengiriman'],
        'selesai'             => ['bg' => 'success',            'icon' => 'bi-check-circle',  'label' => 'Selesai'],
        'dibatalkan'          => ['bg' => 'danger',             'icon' => 'bi-x-circle',      'label' => 'Dibatalkan'],
    ];

    $cfg = $badges[$status] ?? ['bg' => 'secondary', 'icon' => 'bi-question-circle', 'label' => ucfirst($status)];
    return '<span class="badge bg-' . $cfg['bg'] . ' px-3 py-2 fw-normal rounded-pill d-inline-flex align-items-center gap-1">
        <i class="bi ' . $cfg['icon'] . '"></i> ' . e($cfg['label']) . '
    </span>';
}

/**
 * Convert numbers into Indonesian words (Terbilang)
 */
function terbilang($number): string
{
    $number = abs((float)$number);
    $words = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];
    $temp = '';

    if ($number < 12) {
        $temp = ' ' . $words[(int)$number];
    } elseif ($number < 20) {
        $temp = terbilang($number - 10) . ' Belas';
    } elseif ($number < 100) {
        $temp = terbilang((int)($number / 10)) . ' Puluh ' . terbilang($number % 10);
    } elseif ($number < 200) {
        $temp = ' Seratus ' . terbilang($number - 100);
    } elseif ($number < 1000) {
        $temp = terbilang((int)($number / 100)) . ' Ratus ' . terbilang($number % 100);
    } elseif ($number < 2000) {
        $temp = ' Seribu ' . terbilang($number - 1000);
    } elseif ($number < 1000000) {
        $temp = terbilang((int)($number / 1000)) . ' Ribu ' . terbilang($number % 1000);
    } elseif ($number < 1000000000) {
        $temp = terbilang((int)($number / 1000000)) . ' Juta ' . terbilang($number % 1000000);
    } elseif ($number < 1000000000000) {
        $temp = terbilang((int)($number / 1000000000)) . ' Miliar ' . terbilang(fmod($number, 1000000000));
    } elseif ($number < 1000000000000000) {
        $temp = terbilang((int)($number / 1000000000000)) . ' Triliun ' . terbilang(fmod($number, 1000000000000));
    }

    return trim(preg_replace('/\s+/', ' ', $temp));
}

/**
 * Convert numbers into formatted Indonesian Currency Words
 */
function terbilang_rupiah($number): string
{
    $res = terbilang($number);
    return $res ? $res . ' Rupiah' : 'Nol Rupiah';
}

