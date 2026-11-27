<?php
/**
 * SerbaBed - Cetak Invoice Resmi / Faktur Pembelian (Print-Ready & PDF)
 * File: pages/print-invoice.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';

// Get order parameter (by order_number or by id)
$orderNumber = sanitize($_GET['order'] ?? '');
$orderId = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$orderNumber && $orderId <= 0) {
    header('Location: ' . BASE_URL . '/pages/orders.php');
    exit;
}

// Query Order
if ($orderNumber !== '') {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_number = ? LIMIT 1");
    $stmt->execute([$orderNumber]);
} else {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? LIMIT 1");
    $stmt->execute([$orderId]);
}
$order = $stmt->fetch();

if (!$order) {
    die("
    <div style='font-family: sans-serif; text-align: center; margin-top: 50px;'>
        <h2>⚠️ Pesanan Tidak Ditemukan</h2>
        <p>Data pesanan tidak ditemukan di sistem SerbaBed.</p>
        <a href='" . BASE_URL . "/pages/orders.php'>Kembali ke Riwayat Pesanan</a>
    </div>
    ");
}

// Authorization check: Admin, or Owner of the Order, or guest with exact order number
$currentUser = current_user();
if (!is_admin_logged_in() && $order['user_id'] !== null) {
    if (!$currentUser || (int)$currentUser['id'] !== (int)$order['user_id']) {
        die("
        <div style='font-family: sans-serif; text-align: center; margin-top: 50px;'>
            <h2>⛔ Akses Ditolak</h2>
            <p>Anda tidak memiliki otorisasi untuk mencetak invoice pesanan ini.</p>
            <a href='" . BASE_URL . "/pages/orders.php'>Kembali ke Riwayat Pesanan</a>
        </div>
        ");
    }
}

// Fetch Order Items
$stmtItems = $pdo->prepare("
    SELECT oi.*, p.main_image, p.slug 
    FROM order_items oi 
    LEFT JOIN products p ON oi.product_id = p.id 
    WHERE oi.order_id = ?
");
$stmtItems->execute([$order['id']]);
$items = $stmtItems->fetchAll();

// Fetch Payment Info
$stmtPay = $pdo->prepare("SELECT * FROM payments WHERE order_id = ? LIMIT 1");
$stmtPay->execute([$order['id']]);
$payment = $stmtPay->fetch();

// Determine invoice status & badge
$isPaid = false;
if ($payment && $payment['payment_status'] === 'verified') {
    $isPaid = true;
} elseif ($order['status'] === 'selesai' || $order['status'] === 'dikirim' || $order['status'] === 'diproses') {
    if ($order['payment_method'] !== 'cod') {
        $isPaid = true;
    }
}

$statusLabel = 'BELUM LUNAS';
$statusClass = 'status-unpaid';
$stampText   = 'MENUNGGU PEMBAYARAN';

if ($order['status'] === 'dibatalkan') {
    $statusLabel = 'DIBATALKAN';
    $statusClass = 'status-cancelled';
    $stampText   = 'DIBATALKAN / VOID';
} elseif ($isPaid) {
    $statusLabel = 'LUNAS / VERIFIED';
    $statusClass = 'status-paid';
    $stampText   = 'LUNAS / PAID';
} elseif ($order['payment_method'] === 'cod') {
    $statusLabel = 'COD (BAYAR DI TEMPAT)';
    $statusClass = 'status-cod';
    $stampText   = 'COD / BAYAR DI TEMPAT';
}

$invoiceNumber = 'INV/' . date('Ymd', strtotime($order['created_at'])) . '/' . $order['order_number'];
$terbilangTotal = terbilang_rupiah($order['total_amount']);

// Back link detection (Admin or Customer)
$backUrl = is_admin_logged_in() 
    ? BASE_URL . '/admin/order-detail.php?id=' . $order['id'] 
    : BASE_URL . '/pages/order-detail.php?order=' . urlencode($order['order_number']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice <?= e($order['order_number']) ?> - SerbaBed</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,400&display=swap" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <style>
        :root {
            --sb-forest: #2D3B36;
            --sb-sage: #5B7F64;
            --sb-sage-light: #EBF1ED;
            --sb-beige: #E8E0D7;
            --sb-beige-light: #FAF8F5;
            --sb-caramel: #C89B68;
            --sb-text: #2C3E35;
            --sb-muted: #6C7A72;
            --sb-border: #E0E7E2;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: #F3F4F6;
            color: var(--sb-text);
            font-size: 13.5px;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        /* Top Action Bar (Screen Only) */
        .print-toolbar {
            position: sticky;
            top: 0;
            z-index: 999;
            background: #FFFFFF;
            border-bottom: 1px solid #E5E7EB;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            padding: 12px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
        }

        .toolbar-info {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
            color: #4B5563;
        }

        .toolbar-info i {
            color: var(--sb-sage);
            font-size: 16px;
        }

        .toolbar-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 8px 18px;
            font-size: 13px;
            font-weight: 600;
            border-radius: 8px;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s ease;
            border: 1px solid transparent;
        }

        .btn-primary {
            background-color: var(--sb-forest);
            color: #FFFFFF;
            border-color: var(--sb-forest);
        }

        .btn-primary:hover {
            background-color: #1F2A26;
            color: #FFFFFF;
            box-shadow: 0 4px 10px rgba(45, 59, 54, 0.25);
        }

        .btn-outline {
            background-color: #FFFFFF;
            color: #374151;
            border-color: #D1D5DB;
        }

        .btn-outline:hover {
            background-color: #F9FAFB;
            border-color: #9CA3AF;
        }

        /* Invoice Sheet Container */
        .invoice-wrapper {
            max-width: 860px;
            margin: 30px auto 50px auto;
            padding: 0 15px;
        }

        .invoice-card {
            background: #FFFFFF;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.06);
            border: 1px solid var(--sb-border);
            padding: 45px 50px;
            position: relative;
            overflow: hidden;
        }

        /* Top Watermark / Status Stamp */
        .status-stamp {
            position: absolute;
            top: 35px;
            right: 45px;
            border: 2.5px solid;
            padding: 7px 18px;
            font-size: 13px;
            font-weight: 800;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            border-radius: 8px;
            transform: rotate(-3deg);
            opacity: 0.92;
        }

        .status-paid {
            color: #15803D;
            border-color: #15803D;
            background: rgba(240, 253, 244, 0.9);
        }

        .status-unpaid {
            color: #B45309;
            border-color: #B45309;
            background: rgba(254, 243, 199, 0.9);
        }

        .status-cod {
            color: #1D4ED8;
            border-color: #1D4ED8;
            background: rgba(239, 246, 255, 0.9);
        }

        .status-cancelled {
            color: #B91C1C;
            border-color: #B91C1C;
            background: rgba(254, 242, 242, 0.9);
        }

        /* Header Section */
        .invoice-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding-bottom: 25px;
            border-bottom: 2px solid var(--sb-beige-light);
            margin-bottom: 30px;
        }

        .brand-logo {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
        }

        .brand-logo-icon {
            width: 44px;
            height: 44px;
            background: linear-gradient(135deg, var(--sb-forest), var(--sb-sage));
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #FFFFFF;
            font-size: 22px;
        }

        .brand-name {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 26px;
            font-weight: 700;
            color: var(--sb-forest);
            letter-spacing: -0.5px;
            line-height: 1.1;
        }

        .brand-tagline {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1.8px;
            color: var(--sb-caramel);
            font-weight: 600;
        }

        .company-meta {
            font-size: 12px;
            color: var(--sb-muted);
            line-height: 1.6;
            max-width: 320px;
        }

        .invoice-title-block {
            text-align: right;
            margin-top: 55px; /* space for stamp */
        }

        .invoice-title {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 24px;
            font-weight: 700;
            color: var(--sb-forest);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 5px;
        }

        .invoice-num {
            font-family: monospace;
            font-size: 13px;
            font-weight: 600;
            color: var(--sb-sage);
        }

        .invoice-date {
            font-size: 12px;
            color: var(--sb-muted);
            margin-top: 3px;
        }

        /* 2-Column Info Grid */
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            padding: 20px;
            background: var(--sb-beige-light);
            border: 1px solid var(--sb-border);
            border-radius: 10px;
            margin-bottom: 30px;
        }

        .info-col-title {
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--sb-sage);
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .info-content {
            font-size: 12.5px;
            color: var(--sb-text);
            line-height: 1.6;
        }

        .info-content strong {
            color: #111827;
            font-weight: 600;
        }

        /* Items Table */
        .table-wrapper {
            margin-bottom: 25px;
        }

        .invoice-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        .invoice-table th {
            background-color: #F8FAF9;
            color: var(--sb-forest);
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            padding: 12px 14px;
            border-top: 1px solid var(--sb-border);
            border-bottom: 2px solid var(--sb-border);
        }

        .invoice-table td {
            padding: 14px;
            border-bottom: 1px solid var(--sb-border);
            vertical-align: middle;
            font-size: 13px;
        }

        .col-no { width: 35px; text-align: center; }
        .col-item { }
        .col-price { width: 130px; text-align: right; }
        .col-qty { width: 70px; text-align: center; }
        .col-total { width: 140px; text-align: right; }

        .item-name {
            font-weight: 600;
            color: #1F2937;
            font-size: 13.5px;
            margin-bottom: 3px;
        }

        .item-variant {
            font-size: 12px;
            color: var(--sb-muted);
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .item-badge {
            display: inline-block;
            background: #FFFFFF;
            border: 1px solid #D1D5DB;
            padding: 2px 7px;
            border-radius: 4px;
            font-size: 11px;
            color: #4B5563;
        }

        /* Calculation & Terbilang Section */
        .bottom-section {
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 25px;
            margin-bottom: 35px;
        }

        .notes-and-terbilang {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .terbilang-box {
            background: #FDFBF7;
            border: 1px dashed var(--sb-caramel);
            padding: 14px 16px;
            border-radius: 8px;
        }

        .terbilang-title {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            color: var(--sb-caramel);
            letter-spacing: 0.8px;
            margin-bottom: 4px;
        }

        .terbilang-text {
            font-style: italic;
            font-size: 12.5px;
            font-weight: 500;
            color: #374151;
            line-height: 1.5;
        }

        .payment-account-box {
            background: var(--sb-sage-light);
            border: 1px solid #D6E3DA;
            padding: 14px 16px;
            border-radius: 8px;
            font-size: 12px;
        }

        .payment-account-title {
            font-weight: 700;
            color: var(--sb-forest);
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        /* Summary Table */
        .summary-card {
            background: #FAFAFA;
            border: 1px solid var(--sb-border);
            border-radius: 8px;
            padding: 16px 20px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 6px 0;
            font-size: 13px;
            color: #4B5563;
        }

        .summary-row.total-row {
            border-top: 2px solid var(--sb-border);
            margin-top: 8px;
            padding-top: 12px;
            font-size: 16px;
            font-weight: 700;
            color: var(--sb-forest);
        }

        .discount-text {
            color: #DC2626;
            font-weight: 600;
        }

        /* Footer & Signatures */
        .invoice-footer {
            border-top: 1px solid var(--sb-border);
            padding-top: 25px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            align-items: flex-end;
            gap: 20px;
        }

        .qr-section {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .qr-image {
            width: 78px;
            height: 78px;
            border: 1px solid #E5E7EB;
            padding: 3px;
            border-radius: 6px;
            background: #FFFFFF;
        }

        .qr-desc {
            font-size: 11.5px;
            color: var(--sb-muted);
            line-height: 1.5;
        }

        .signature-box {
            text-align: right;
        }

        .sign-date {
            font-size: 12px;
            color: var(--sb-muted);
            margin-bottom: 10px;
        }

        .digital-signature-seal {
            display: inline-flex;
            flex-direction: column;
            align-items: flex-end;
            padding-right: 5px;
        }

        .sign-name {
            font-weight: 700;
            font-size: 13.5px;
            color: var(--sb-forest);
            text-decoration: underline;
        }

        .sign-title {
            font-size: 11.5px;
            color: var(--sb-muted);
        }

        .terms-note {
            margin-top: 25px;
            padding-top: 15px;
            border-top: 1px dashed #E5E7EB;
            font-size: 11px;
            color: #9CA3AF;
            text-align: center;
            line-height: 1.6;
        }

        /* Print Media Styles */
        @media print {
            body {
                background-color: #FFFFFF !important;
                color: #000000 !important;
                font-size: 11.5pt;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .print-toolbar {
                display: none !important;
            }

            .invoice-wrapper {
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            .invoice-card {
                box-shadow: none !important;
                border: none !important;
                padding: 10px !important;
            }

            @page {
                size: A4 portrait;
                margin: 12mm 15mm 12mm 15mm;
            }

            .btn, button {
                display: none !important;
            }
        }
    </style>
</head>
<body>

    <!-- Screen Toolbar -->
    <div class="print-toolbar">
        <div class="toolbar-info">
            <i class="bi bi-file-earmark-check-fill"></i>
            <span><strong>Faktur Resmi SerbaBed</strong> (No. Pesanan: <?= e($order['order_number']) ?>)</span>
            <span style="color: #9CA3AF;">•</span>
            <span style="color: #6B7280;">Gunakan tombol <strong>Cetak / Simpan PDF</strong> untuk arsip pembayaran.</span>
        </div>
        <div class="toolbar-actions">
            <a href="<?= $backUrl ?>" class="btn btn-outline">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
            <button onclick="window.print()" class="btn btn-primary">
                <i class="bi bi-printer-fill"></i> Cetak / Simpan PDF
            </button>
        </div>
    </div>

    <!-- Invoice Sheet -->
    <div class="invoice-wrapper">
        <div class="invoice-card">
            
            <!-- Official Stamp -->
            <div class="status-stamp <?= $statusClass ?>">
                <?= $stampText ?>
            </div>

            <!-- Header Section -->
            <div class="invoice-header">
                <div>
                    <div class="brand-logo">
                        <div class="brand-logo-icon">
                            <i class="bi bi-moon-stars-fill"></i>
                        </div>
                        <div>
                            <div class="brand-name">SerbaBed</div>
                            <div class="brand-tagline">Comfort &amp; Luxury Living</div>
                        </div>
                    </div>
                    <div class="company-meta">
                        <strong>PT SerbaBed Indonesia</strong><br>
                        <?= e(STORE_ADDRESS) ?><br>
                        Telp / WA: <?= e(STORE_PHONE) ?> • Email: <?= e(STORE_EMAIL) ?><br>
                        Website: <code>www.serbabed.com</code>
                    </div>
                </div>

                <div class="invoice-title-block">
                    <div class="invoice-title">INVOICE</div>
                    <div class="invoice-num"><?= e($invoiceNumber) ?></div>
                    <div class="invoice-date">
                        Tanggal: <strong><?= date('d F Y', strtotime($order['created_at'])) ?></strong> (<?= date('H:i', strtotime($order['created_at'])) ?> WIB)
                    </div>
                </div>
            </div>

            <!-- Customer & Logistics Grid -->
            <div class="info-grid">
                <div>
                    <div class="info-col-title">
                        <i class="bi bi-person-fill"></i> Tagihan &amp; Pengiriman Kepada
                    </div>
                    <div class="info-content">
                        <strong><?= e($order['customer_name']) ?></strong><br>
                        No. HP: <?= e($order['customer_phone']) ?><br>
                        Email: <?= e($order['customer_email']) ?><br>
                        Alamat: <?= e($order['shipping_address']) ?><br>
                        Kecamatan <?= e($order['district']) ?>, Kota <?= e($order['city']) ?><br>
                        Provinsi <?= e($order['province']) ?> - <?= e($order['postal_code']) ?><br>
                        <?php if (!empty($order['notes'])): ?>
                            <div style="margin-top: 5px; font-style: italic; color: #4B5563;">
                                <strong>Catatan:</strong> "<?= e($order['notes']) ?>"
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div>
                    <div class="info-col-title">
                        <i class="bi bi-truck"></i> Pengiriman &amp; Pembayaran
                    </div>
                    <div class="info-content">
                        Kurir Ekspedisi: <strong><?= e($order['courier_name']) ?></strong><br>
                        No. Resi Pengiriman: <strong><?= e($order['tracking_number'] ?: '(Menunggu penjemputan paket oleh kurir)') ?></strong><br>
                        Metode Pembayaran: <strong><?= strtoupper(str_replace('_', ' ', $order['payment_method'])) ?></strong><br>
                        Status Pembayaran: <strong><?= e($statusLabel) ?></strong><br>
                        <?php if (!empty($payment['paid_at'])): ?>
                            Tanggal Bayar: <?= date('d M Y, H:i', strtotime($payment['paid_at'])) ?> WIB<br>
                        <?php endif; ?>
                        <?php if (!empty($payment['sender_name'])): ?>
                            Pengirim: <?= e($payment['sender_name']) ?> (<?= e($payment['sender_bank']) ?>)<br>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Items Table -->
            <div class="table-wrapper">
                <table class="invoice-table">
                    <thead>
                        <tr>
                            <th class="col-no">No</th>
                            <th class="col-item">Rincian Produk &amp; Spesifikasi</th>
                            <th class="col-price">Harga Satuan</th>
                            <th class="col-qty">Jumlah</th>
                            <th class="col-total">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no = 1;
                        foreach ($items as $item): 
                        ?>
                            <tr>
                                <td class="col-no text-muted"><?= $no++ ?></td>
                                <td class="col-item">
                                    <div class="item-name"><?= e($item['product_name']) ?></div>
                                    <div class="item-variant">
                                        <?php if (!empty($item['size'])): ?>
                                            <span class="item-badge"><i class="bi bi-aspect-ratio"></i> <?= e($item['size']) ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($item['color'])): ?>
                                            <span class="item-badge"><i class="bi bi-palette"></i> <?= e($item['color']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="col-price"><?= format_rupiah($item['price']) ?></td>
                                <td class="col-qty"><?= (int)$item['quantity'] ?></td>
                                <td class="col-total" style="font-weight: 600; color: var(--sb-forest);">
                                    <?= format_rupiah($item['subtotal']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Bottom Section: Terbilang & Summary -->
            <div class="bottom-section">
                <div class="notes-and-terbilang">
                    <!-- Terbilang Box -->
                    <div class="terbilang-box">
                        <div class="terbilang-title">Jumlah Terbilang:</div>
                        <div class="terbilang-text">"# <?= e($terbilangTotal) ?> #"</div>
                    </div>

                    <!-- Payment Instruction Box if Bank Transfer -->
                    <?php if (str_starts_with($order['payment_method'], 'transfer_')): ?>
                        <?php
                        $bKey = match ($order['payment_method']) {
                            'transfer_bca'     => 'BCA',
                            'transfer_mandiri' => 'MANDIRI',
                            'transfer_bri'     => 'BRI',
                            default            => 'BCA'
                        };
                        $bankDetail = BANK_ACCOUNTS[$bKey] ?? null;
                        ?>
                        <?php if ($bankDetail): ?>
                            <div class="payment-account-box">
                                <div class="payment-account-title">
                                    <i class="bi bi-credit-card-2-front"></i> Rekening Resmi Pembayaran:
                                </div>
                                <div>
                                    <strong><?= e($bankDetail['bank']) ?></strong><br>
                                    No. Rekening: <strong style="font-family: monospace; font-size: 13.5px;"><?= e($bankDetail['number']) ?></strong><br>
                                    Atas Nama: <strong><?= e($bankDetail['holder']) ?></strong>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($order['payment_method'] === 'cod'): ?>
                        <div class="payment-account-box" style="background: #EFF6FF; border-color: #BFDBFE;">
                            <div class="payment-account-title" style="color: #1E40AF;">
                                <i class="bi bi-cash-stack"></i> Petunjuk Pembayaran COD (Bayar di Tempat):
                            </div>
                            <div style="color: #1E3A8A;">
                                Siapkan uang tunai sebesar nominal tagihan kepada kurir saat pesanan tiba di alamat tujuan.
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Calculation Summary -->
                <div class="summary-card">
                    <div class="summary-row">
                        <span>Subtotal Produk:</span>
                        <span><?= format_rupiah($order['subtotal']) ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Ongkos Kirim (<?= e($order['courier_name']) ?>):</span>
                        <span><?= format_rupiah($order['shipping_cost']) ?></span>
                    </div>
                    <?php if ((float)$order['discount_amount'] > 0): ?>
                        <div class="summary-row">
                            <span class="discount-text">
                                Diskon Kupon <?= e($order['coupon_code'] ? '(' . $order['coupon_code'] . ')' : '') ?>:
                            </span>
                            <span class="discount-text">- <?= format_rupiah($order['discount_amount']) ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="summary-row total-row">
                        <span>Total Tagihan:</span>
                        <span style="color: #15803D;"><?= format_rupiah($order['total_amount']) ?></span>
                    </div>
                </div>
            </div>

            <!-- Footer Signatures & QR Code -->
            <div class="invoice-footer">
                <div class="qr-section">
                    <?php
                    // Dynamic verification QR code URL (SVG / PNG)
                    $verifyData = urlencode(BASE_URL . '/pages/print-invoice.php?order=' . $order['order_number']);
                    $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=' . $verifyData;
                    ?>
                    <img src="<?= $qrUrl ?>" alt="QR Code Verifikasi" class="qr-image" onerror="this.style.display='none'">
                    <div class="qr-desc">
                        <strong>Verifikasi Dokumen Elektronik</strong><br>
                        Scan QR Code untuk memeriksa keaslian dan status faktur resmi di sistem pusat SerbaBed.
                    </div>
                </div>

                <div class="signature-box">
                    <div class="sign-date">Jakarta, <?= date('d F Y', strtotime($order['created_at'])) ?></div>
                    <div class="digital-signature-seal">
                        <div style="height: 48px; display: flex; align-items: center; justify-content: flex-end;">
                            <span style="font-family: 'Playfair Display', cursive; font-size: 22px; color: var(--sb-forest); font-style: italic; opacity: 0.85;">
                                SerbaBed Official
                            </span>
                        </div>
                        <div class="sign-name">Divisi Logistik &amp; Keuangan</div>
                        <div class="sign-title">PT SerbaBed Indonesia</div>
                    </div>
                </div>
            </div>

            <!-- Terms & Conditions Note -->
            <div class="terms-note">
                Faktur ini merupakan bukti transaksi yang sah yang diterbitkan oleh sistem komputer SerbaBed.<br>
                Garansi retur / tukar baru berlaku 7 hari sejak produk diterima jika terdapat cacat produksi atau kesalahan varian.<br>
                Terima kasih telah mempercayakan kenyamanan tidur istirahat Anda bersama SerbaBed.
            </div>

        </div>
    </div>

</body>
</html>
