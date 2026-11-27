<?php
/**
 * SerbaBed - Cetak Laporan Penjualan (Print View)
 * File: admin/print-report.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();

$startDate = sanitize($_GET['start_date'] ?? date('Y-m-01'));
$endDate   = sanitize($_GET['end_date'] ?? date('Y-m-d'));

$sql = "
    SELECT * FROM orders 
    WHERE DATE(created_at) >= ? AND DATE(created_at) <= ?
    ORDER BY id ASC
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$startDate, $endDate]);
$orders = $stmt->fetchAll();

$totalRevenue = 0;
$validCount = 0;
foreach ($orders as $o) {
    if ($o['status'] !== 'dibatalkan') {
        $totalRevenue += (float)$o['total_amount'];
        $validCount++;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penjualan SerbaBed (<?= e($startDate) ?> - <?= e($endDate) ?>)</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: #333;
            margin: 40px;
            font-size: 13px;
        }
        .header {
            border-bottom: 2px solid #5B7F64;
            padding-bottom: 15px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
        }
        .brand {
            font-size: 24px;
            font-weight: 700;
            color: #3F5C46;
        }
        .report-title {
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 5px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px 10px;
            text-align: left;
        }
        th {
            background-color: #f7f9f7;
            font-weight: 700;
            color: #2c3e50;
        }
        .text-right {
            text-align: right;
        }
        .summary-box {
            background-color: #FAF8F5;
            border: 1px solid #E8E0D7;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 30px;
            width: 320px;
            margin-left: auto;
        }
        .signatures {
            display: flex;
            justify-content: space-between;
            margin-top: 60px;
            padding: 0 40px;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                margin: 20px;
            }
        }
    </style>
</head>
<body>

<div class="no-print" style="margin-bottom: 20px;">
    <button onclick="window.print()" style="padding: 8px 18px; background: #5B7F64; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: bold;">
        🖨️ Cetak Dokumen / Simpan PDF
    </button>
    <button onclick="window.close()" style="padding: 8px 14px; background: #eee; border: 1px solid #ccc; border-radius: 6px; cursor: pointer; margin-left: 8px;">
        Tutup
    </button>
</div>

<div class="header">
    <div>
        <div class="brand">SerbaBed</div>
        <div style="font-size: 11px; color: #666;"><?= e(STORE_ADDRESS) ?> | Telp: <?= e(STORE_PHONE) ?></div>
    </div>
    <div style="text-align: right;">
        <div class="report-title">LAPORAN PENJUALAN TOKO</div>
        <div style="font-size: 12px; color: #666;">
            Periode: <?= date('d/m/Y', strtotime($startDate)) ?> s/d <?= date('d/m/Y', strtotime($endDate)) ?>
        </div>
    </div>
</div>

<table>
    <thead>
        <tr>
            <th style="width: 40px;">No</th>
            <th>No. Pesanan</th>
            <th>Tanggal</th>
            <th>Nama Pelanggan</th>
            <th>Kota</th>
            <th>Metode</th>
            <th>Status</th>
            <th class="text-right">Total Transaksi</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($orders)): ?>
            <tr>
                <td colspan="8" style="text-align: center; padding: 20px;">Tidak ada transaksi pada periode ini.</td>
            </tr>
        <?php else: ?>
            <?php 
            $no = 1;
            foreach ($orders as $o): 
            ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><strong><?= e($o['order_number']) ?></strong></td>
                    <td><?= date('d/m/Y H:i', strtotime($o['created_at'])) ?></td>
                    <td><?= e($o['customer_name']) ?></td>
                    <td><?= e($o['city']) ?></td>
                    <td style="text-transform: uppercase; font-size: 11px;"><?= str_replace('_', ' ', e($o['payment_method'])) ?></td>
                    <td><?= ucfirst(e($o['status'])) ?></td>
                    <td class="text-right fw-bold"><?= format_rupiah($o['total_amount']) ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<div class="summary-box">
    <div style="display: flex; justify-content: space-between; margin-bottom: 6px;">
        <span>Total Pesanan:</span>
        <strong><?= count($orders) ?> Transaksi</strong>
    </div>
    <div style="display: flex; justify-content: space-between; margin-bottom: 6px;">
        <span>Pesanan Berhasil:</span>
        <strong><?= $validCount ?> Transaksi</strong>
    </div>
    <div style="display: flex; justify-content: space-between; border-top: 1px solid #ddd; padding-top: 6px; font-size: 15px;">
        <span>Total Pendapatan:</span>
        <strong style="color: #3F5C46;"><?= format_rupiah($totalRevenue) ?></strong>
    </div>
</div>

<div class="signatures">
    <div style="text-align: center;">
        <div>Dibuat Oleh,</div>
        <div style="margin-top: 60px; font-weight: bold; border-top: 1px solid #aaa; padding-top: 5px;">
            <?= e($_SESSION['admin']['name'] ?? 'Administrator') ?>
        </div>
        <div style="font-size: 11px; color: #666;">Staff Admin SerbaBed</div>
    </div>
    <div style="text-align: center;">
        <div>Mengetahui,</div>
        <div style="margin-top: 60px; font-weight: bold; border-top: 1px solid #aaa; padding-top: 5px;">
            Finance &amp; Operations
        </div>
        <div style="font-size: 11px; color: #666;">PT SerbaBed Indonesia</div>
    </div>
</div>

</body>
</html>
