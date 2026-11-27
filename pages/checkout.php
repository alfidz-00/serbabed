<?php
/**
 * SerbaBed - Formulir Checkout & Pembayaran
 * File: pages/checkout.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';

// Must have items in cart
$cartItems = get_cart_items($pdo);
if (empty($cartItems)) {
    set_flash('warning', 'Keranjang belanja Anda masih kosong. Silakan pilih produk terlebih dahulu.');
    header('Location: ' . BASE_URL . '/pages/products.php');
    exit;
}

// Calculate subtotal
$subtotal = 0;
foreach ($cartItems as $it) {
    $subtotal += ($it['price'] * $it['quantity']);
}

// Apply coupon if any
$discountAmount = 0;
$couponCode = null;
$appliedCoupon = $_SESSION['applied_coupon'] ?? null;
if ($appliedCoupon && $subtotal >= (float)$appliedCoupon['min_spend']) {
    $couponCode = $appliedCoupon['code'];
    if ($appliedCoupon['discount_type'] === 'percentage') {
        $discountAmount = ($subtotal * (float)$appliedCoupon['discount_value']) / 100;
        if (!empty($appliedCoupon['max_discount']) && $discountAmount > (float)$appliedCoupon['max_discount']) {
            $discountAmount = (float)$appliedCoupon['max_discount'];
        }
    } else {
        $discountAmount = (float)$appliedCoupon['discount_value'];
    }
}

// Fetch user's default address if logged in
$user = current_user();
$defaultAddress = null;
if ($user) {
    $stmtAddr = $pdo->prepare("SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC LIMIT 1");
    $stmtAddr->execute([$user['id']]);
    $defaultAddress = $stmtAddr->fetch();
}

$errors = [];

// Handle Checkout Submission (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'place_order') {
    if (!validate_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token sesi CSRF tidak valid. Silakan coba kembali.';
    } else {
        $custName    = sanitize($_POST['customer_name'] ?? '');
        $custEmail   = sanitize($_POST['customer_email'] ?? '');
        $custPhone   = sanitize($_POST['customer_phone'] ?? '');
        $address     = sanitize($_POST['shipping_address'] ?? '');
        $province    = sanitize($_POST['province'] ?? 'DKI Jakarta');
        $city        = sanitize($_POST['city'] ?? '');
        $postalCode  = sanitize($_POST['postal_code'] ?? '');
        $notes       = sanitize($_POST['notes'] ?? '');
        $courierKey  = sanitize($_POST['courier'] ?? 'JNE_REG');
        $payMethod   = sanitize($_POST['payment_method'] ?? 'transfer_bca');

        if (empty($custName)) $errors[] = 'Nama penerima wajib diisi.';
        if (empty($custEmail) || !filter_var($custEmail, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email wajib diisi dengan format valid.';
        if (empty($custPhone) || mb_strlen($custPhone) < 9) $errors[] = 'Nomor telepon minimal 9 digit.';
        if (empty($address) || mb_strlen($address) < 10) $errors[] = 'Alamat pengiriman lengkap wajib diisi.';
        if (empty($city)) $errors[] = 'Kota / Kabupaten wajib diisi.';

        $selectedCourier = SHIPPING_RATES[$courierKey] ?? SHIPPING_RATES['JNE_REG'];
        $shippingCost = (float)$selectedCourier['cost'];
        $courierName = $selectedCourier['name'];

        $totalAmount = max(0, $subtotal + $shippingCost - $discountAmount);

        // Process order in Database Transaction
        if (empty($errors)) {
            try {
                $pdo->beginTransaction();

                // 1. Check & lock stock for each item
                foreach ($cartItems as $it) {
                    if ($it['variant_id']) {
                        $stmtCheck = $pdo->prepare("SELECT stock FROM product_variants WHERE id = ? FOR UPDATE");
                        $stmtCheck->execute([$it['variant_id']]);
                        $currStock = (int)$stmtCheck->fetchColumn();
                        if ($currStock < $it['quantity']) {
                            throw new Exception("Maaf, stok varian untuk '{$it['product_name']}' tidak mencukupi (Tersisa {$currStock}).");
                        }
                    } else {
                        $stmtCheck = $pdo->prepare("SELECT stock FROM products WHERE id = ? FOR UPDATE");
                        $stmtCheck->execute([$it['product_id']]);
                        $currStock = (int)$stmtCheck->fetchColumn();
                        if ($currStock < $it['quantity']) {
                            throw new Exception("Maaf, stok produk '{$it['product_name']}' tidak mencukupi (Tersisa {$currStock}).");
                        }
                    }
                }

                // 2. Generate unique order number: ORD-YYYYMMDD-XXXX
                $orderNumber = 'ORD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

                // 3. Insert into orders
                $userId = $user ? (int)$user['id'] : null;
                $stmtOrder = $pdo->prepare("
                    INSERT INTO orders (
                        order_number, user_id, customer_name, customer_email, customer_phone,
                        shipping_address, province, city, postal_code, notes,
                        subtotal, shipping_cost, discount_amount, coupon_code, total_amount,
                        payment_method, status, courier_name
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'menunggu pembayaran', ?)
                ");
                $stmtOrder->execute([
                    $orderNumber, $userId, $custName, $custEmail, $custPhone,
                    $address, $province, $city, $postalCode, $notes,
                    $subtotal, $shippingCost, $discountAmount, $couponCode, $totalAmount,
                    $payMethod, $courierName
                ]);
                $orderId = (int)$pdo->lastInsertId();

                // 4. Insert into order_items & deduct stock
                $stmtOrderItem = $pdo->prepare("
                    INSERT INTO order_items (
                        order_id, product_id, variant_id, product_name, size, color, quantity, price, subtotal
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $stmtDeductProduct = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
                $stmtDeductVariant = $pdo->prepare("UPDATE product_variants SET stock = stock - ? WHERE id = ?");

                foreach ($cartItems as $it) {
                    $itemTotal = $it['price'] * $it['quantity'];
                    $stmtOrderItem->execute([
                        $orderId, $it['product_id'], $it['variant_id'],
                        $it['product_name'], $it['variant_size'], $it['variant_color'],
                        $it['quantity'], $it['price'], $itemTotal
                    ]);

                    // Deduct stock
                    if ($it['variant_id']) {
                        $stmtDeductVariant->execute([$it['quantity'], $it['variant_id']]);
                    }
                    $stmtDeductProduct->execute([$it['quantity'], $it['product_id']]);
                }

                // 5. Insert initial payment record
                $stmtPayment = $pdo->prepare("
                    INSERT INTO payments (
                        order_id, payment_method, payment_status, payment_amount
                    ) VALUES (?, ?, 'pending', ?)
                ");
                $stmtPayment->execute([$orderId, $payMethod, $totalAmount]);

                // 6. Update coupon usage count if used
                if ($couponCode) {
                    $pdo->prepare("UPDATE coupons SET used_count = used_count + 1 WHERE code = ?")->execute([$couponCode]);
                }

                // 7. Save or update address for logged-in user if requested
                if ($userId && !empty($_POST['save_address'])) {
                    $pdo->prepare("
                        INSERT INTO addresses (user_id, recipient_name, phone, full_address, province, city, postal_code, is_default)
                        VALUES (?, ?, ?, ?, ?, ?, ?, 1)
                    ")->execute([$userId, $custName, $custPhone, $address, $province, $city, $postalCode]);
                }

                // 8. Clear shopping cart
                clear_cart($pdo);
                unset($_SESSION['applied_coupon']);

                $pdo->commit();

                // Redirect to Order Success
                header('Location: ' . BASE_URL . '/pages/order-success.php?order=' . urlencode($orderNumber));
                exit;

            } catch (Exception $e) {
                $pdo->rollBack();
                $errors[] = 'Gagal memproses pesanan: ' . $e->getMessage();
            }
        }
    }
}

$pageTitle = 'Checkout Pesanan';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="py-4 border-bottom bg-white">
    <div class="container">
        <h1 class="h3 font-serif mb-1">Konfirmasi &amp; Pengiriman Pesanan</h1>
        <p class="text-muted small mb-0">Lengkapi alamat pengiriman dan pilih metode pembayaran untuk menyelesaikan pesanan Anda.</p>
    </div>
</div>

<div class="container py-5">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger mb-4 shadow-sm">
            <h6 class="fw-bold mb-2"><i class="bi bi-exclamation-triangle-fill me-1"></i> Mohon Periksa Formulir:</h6>
            <ul class="mb-0 ps-3 small">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= BASE_URL ?>/pages/checkout.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="place_order">

        <div class="row g-4">
            <!-- Left Column: Shipping & Payment Details -->
            <div class="col-lg-7">
                <!-- 1. Data Penerima & Alamat -->
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                    <h5 class="fw-bold font-serif mb-3 d-flex align-items-center gap-2">
                        <span class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center small" style="width: 28px; height: 28px; font-size: 0.85rem;">1</span>
                        Informasi Alamat Pengiriman
                    </h5>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Nama Penerima <span class="text-danger">*</span></label>
                            <input type="text" name="customer_name" class="form-control" placeholder="Nama Lengkap" 
                                   value="<?= e($_POST['customer_name'] ?? ($defaultAddress['recipient_name'] ?? ($user['name'] ?? ''))) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Nomor WhatsApp / Telepon <span class="text-danger">*</span></label>
                            <input type="tel" name="customer_phone" class="form-control" placeholder="081234567890" 
                                   value="<?= e($_POST['customer_phone'] ?? ($defaultAddress['phone'] ?? ($user['phone'] ?? ''))) ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Alamat Email (untuk Konfirmasi Invoice) <span class="text-danger">*</span></label>
                            <input type="email" name="customer_email" class="form-control" placeholder="nama@email.com" 
                                   value="<?= e($_POST['customer_email'] ?? ($user['email'] ?? '')) ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Alamat Lengkap (Jalan, No. Rumah, RT/RW, Kelurahan, Kecamatan) <span class="text-danger">*</span></label>
                            <textarea name="shipping_address" rows="3" class="form-control" placeholder="Contoh: Jl. Menteng Asri No. 42, RT 03 / RW 05, Kel. Kebayoran Baru" required><?= e($_POST['shipping_address'] ?? ($defaultAddress['full_address'] ?? '')) ?></textarea>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-bold">Kota / Kabupaten <span class="text-danger">*</span></label>
                            <input type="text" name="city" class="form-control" placeholder="Contoh: Jakarta Selatan" 
                                   value="<?= e($_POST['city'] ?? ($defaultAddress['city'] ?? '')) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Provinsi</label>
                            <input type="text" name="province" class="form-control" placeholder="DKI Jakarta" 
                                   value="<?= e($_POST['province'] ?? ($defaultAddress['province'] ?? 'DKI Jakarta')) ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Kode Pos</label>
                            <input type="text" name="postal_code" class="form-control" placeholder="12150" 
                                   value="<?= e($_POST['postal_code'] ?? ($defaultAddress['postal_code'] ?? '')) ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Catatan untuk Penjual / Kurir (Opsional)</label>
                            <input type="text" name="notes" class="form-control" placeholder="Contoh: Titipkan ke satpam jika rumah sedang kosong" value="<?= e($_POST['notes'] ?? '') ?>">
                        </div>

                        <?php if ($user && empty($defaultAddress)): ?>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="save_address" value="1" id="saveAddressCheck" checked>
                                    <label class="form-check-label small text-muted" for="saveAddressCheck">
                                        Simpan alamat ini sebagai alamat default saya
                                    </label>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- 2. Pilihan Jasa Pengiriman -->
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                    <h5 class="fw-bold font-serif mb-3 d-flex align-items-center gap-2">
                        <span class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center small" style="width: 28px; height: 28px; font-size: 0.85rem;">2</span>
                        Pilih Jasa Ekspedisi Kurir
                    </h5>

                    <div class="d-flex flex-column gap-2" id="courierSelection">
                        <?php 
                        $firstCourier = true;
                        foreach (SHIPPING_RATES as $ckey => $courier): 
                        ?>
                            <label class="p-3 border rounded-3 d-flex justify-content-between align-items-center cursor-pointer hover-bg-light" style="cursor: pointer;">
                                <div class="d-flex align-items-center gap-3">
                                    <input type="radio" name="courier" value="<?= $ckey ?>" <?= $firstCourier ? 'checked' : '' ?> onchange="updateSummaryShipping(<?= $courier['cost'] ?>)">
                                    <div>
                                        <div class="fw-bold small"><?= e($courier['name']) ?></div>
                                        <div class="smaller text-muted" style="font-size: 0.78rem;">Pengiriman terasuransi dengan resi otomatis</div>
                                    </div>
                                </div>
                                <span class="fw-bold small"><?= format_rupiah($courier['cost']) ?></span>
                            </label>
                        <?php 
                            $firstCourier = false;
                        endforeach; 
                        ?>
                    </div>
                </div>

                <!-- 3. Pilihan Metode Pembayaran -->
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                    <h5 class="fw-bold font-serif mb-3 d-flex align-items-center gap-2">
                        <span class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center small" style="width: 28px; height: 28px; font-size: 0.85rem;">3</span>
                        Pilihan Metode Pembayaran
                    </h5>

                    <div class="d-flex flex-column gap-3">
                        <!-- Transfer BCA -->
                        <label class="p-3 border rounded-3 d-flex justify-content-between align-items-center cursor-pointer" style="cursor: pointer;">
                            <div class="d-flex align-items-center gap-3">
                                <input type="radio" name="payment_method" value="transfer_bca" checked>
                                <div>
                                    <div class="fw-bold small"><i class="bi bi-bank text-primary me-1"></i> Transfer Bank BCA (Verifikasi Cepat)</div>
                                    <div class="smaller text-muted" style="font-size: 0.78rem;">No. Rek: <strong>8012 3456 78</strong> a/n PT SERBABED INDONESIA</div>
                                </div>
                            </div>
                            <span class="badge bg-light text-primary border">Manual Transfer</span>
                        </label>

                        <!-- Transfer Mandiri -->
                        <label class="p-3 border rounded-3 d-flex justify-content-between align-items-center cursor-pointer" style="cursor: pointer;">
                            <div class="d-flex align-items-center gap-3">
                                <input type="radio" name="payment_method" value="transfer_mandiri">
                                <div>
                                    <div class="fw-bold small"><i class="bi bi-bank text-warning me-1"></i> Transfer Bank Mandiri</div>
                                    <div class="smaller text-muted" style="font-size: 0.78rem;">No. Rek: <strong>137 00 9876 5432</strong> a/n PT SERBABED INDONESIA</div>
                                </div>
                            </div>
                            <span class="badge bg-light text-warning border">Manual Transfer</span>
                        </label>

                        <!-- Transfer BRI -->
                        <label class="p-3 border rounded-3 d-flex justify-content-between align-items-center cursor-pointer" style="cursor: pointer;">
                            <div class="d-flex align-items-center gap-3">
                                <input type="radio" name="payment_method" value="transfer_bri">
                                <div>
                                    <div class="fw-bold small"><i class="bi bi-bank text-info me-1"></i> Transfer Bank BRI</div>
                                    <div class="smaller text-muted" style="font-size: 0.78rem;">No. Rek: <strong>0206 01 003456 500</strong> a/n PT SERBABED INDONESIA</div>
                                </div>
                            </div>
                            <span class="badge bg-light text-info border">Manual Transfer</span>
                        </label>

                        <!-- COD -->
                        <label class="p-3 border rounded-3 d-flex justify-content-between align-items-center cursor-pointer" style="cursor: pointer;">
                            <div class="d-flex align-items-center gap-3">
                                <input type="radio" name="payment_method" value="cod">
                                <div>
                                    <div class="fw-bold small"><i class="bi bi-cash-stack text-success me-1"></i> Cash On Delivery (COD)</div>
                                    <div class="smaller text-muted" style="font-size: 0.78rem;">Bayar langsung saat sprei sampai di alamat Anda</div>
                                </div>
                            </div>
                            <span class="badge bg-light text-success border">Bayar di Tempat</span>
                        </label>

                        <!-- Payment Gateway (Midtrans Snap) Option -->
                        <label class="p-3 border rounded-3 d-flex justify-content-between align-items-center cursor-pointer <?= !MIDTRANS_ACTIVE ? 'opacity-75' : '' ?>" style="cursor: pointer;">
                            <div class="d-flex align-items-center gap-3">
                                <input type="radio" name="payment_method" value="midtrans" <?= !MIDTRANS_ACTIVE ? 'disabled' : '' ?>>
                                <div>
                                    <div class="fw-bold small"><i class="bi bi-credit-card-2-front text-dark me-1"></i> Payment Gateway (QRIS, Kartu Kredit, Virtual Account)</div>
                                    <div class="smaller text-muted" style="font-size: 0.78rem;">
                                        <?= MIDTRANS_ACTIVE ? 'Terintegrasi langsung dengan Snap Gateway resmi' : 'Status: Belum diaktifkan (atur MIDTRANS_IS_ACTIVE=true di .env)' ?>
                                    </div>
                                </div>
                            </div>
                            <span class="badge bg-dark text-white">Instant Gateway</span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Right Column: Order Summary & Placement Button -->
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white sticky-top" style="top: 90px;">
                    <h5 class="fw-bold font-serif mb-3 pb-2 border-bottom">Rincian Belanja Anda</h5>

                    <!-- Cart Item Mini List -->
                    <div class="d-flex flex-column gap-3 mb-4" style="max-height: 260px; overflow-y: auto;">
                        <?php foreach ($cartItems as $it): 
                            $itTotal = $it['price'] * $it['quantity'];
                        ?>
                            <div class="d-flex align-items-center justify-content-between small">
                                <div class="d-flex align-items-center gap-2">
                                    <img src="<?= BASE_URL ?>/assets/images/products/<?= e($it['main_image']) ?>" alt="<?= e($it['product_name']) ?>" class="rounded-2" style="width: 44px; height: 44px; object-fit: cover;">
                                    <div>
                                        <div class="fw-bold text-truncate" style="max-width: 190px;"><?= e($it['product_name']) ?></div>
                                        <div class="smaller text-muted"><?= $it['quantity'] ?>x • <?= format_rupiah($it['price']) ?></div>
                                    </div>
                                </div>
                                <div class="fw-bold text-end"><?= format_rupiah($itTotal) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Breakdown Numbers -->
                    <div class="d-flex flex-column gap-2 border-top pt-3 mb-3 small">
                        <div class="d-flex justify-content-between text-muted">
                            <span>Subtotal Barang</span>
                            <span class="fw-bold text-dark"><?= format_rupiah($subtotal) ?></span>
                        </div>
                        <div class="d-flex justify-content-between text-muted">
                            <span>Ongkos Kirim</span>
                            <span class="fw-bold text-dark" id="displayShippingCost">Rp 18.000</span>
                        </div>
                        <?php if ($discountAmount > 0): ?>
                            <div class="d-flex justify-content-between text-success">
                                <span>Diskon Kupon (<?= e($couponCode) ?>)</span>
                                <span class="fw-bold">-<?= format_rupiah($discountAmount) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="d-flex justify-content-between align-items-center border-top pt-3 mb-4">
                        <span class="fw-bold fs-6">Total Pembayaran</span>
                        <span class="fw-bold fs-4" id="displayTotalPayment" style="color: var(--sb-sage-dark);">
                            <?= format_rupiah($subtotal + 18000 - $discountAmount) ?>
                        </span>
                    </div>

                    <button type="submit" class="btn btn-sb-primary btn-lg w-100 py-3 shadow-sm mb-3">
                        <i class="bi bi-bag-check-fill me-1"></i> Buat Pesanan Sekarang
                    </button>

                    <div class="alert alert-light border small text-muted mb-0">
                        <i class="bi bi-lock-fill text-success me-1"></i> Data Anda dienkripsi dengan aman. Pesanan akan langsung dicatat ke sistem dan stok produk diamankan.
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
const baseSubtotal = <?= (float)$subtotal ?>;
const baseDiscount = <?= (float)$discountAmount ?>;

function updateSummaryShipping(cost) {
    const total = Math.max(0, baseSubtotal + cost - baseDiscount);
    document.getElementById('displayShippingCost').textContent = 'Rp ' + cost.toLocaleString('id-ID');
    document.getElementById('displayTotalPayment').textContent = 'Rp ' + total.toLocaleString('id-ID');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
