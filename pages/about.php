<?php
/**
 * SerbaBed - Tentang Kami
 * File: pages/about.php
 */

declare(strict_types=1);

$pageTitle = 'Tentang SerbaBed - Cerita & Filosofi Kenyamanan Tidur';
$pageDesc = 'Mengenal SerbaBed, toko perlengkapan tidur terpercaya yang berkomitmen menghadirkan kualitas sprei terbaik untuk keluarga Indonesia.';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="py-5 border-bottom" style="background: linear-gradient(135deg, #F9F6F0 0%, #EFE8DE 100%);">
    <div class="container text-center py-4">
        <span class="text-uppercase small fw-bold" style="color: var(--sb-brown); letter-spacing: 2px;">Filosofi &amp; Cerita Kami</span>
        <h1 class="display-5 font-serif mt-2 mb-3">Tidur Nyaman, Rumah Lebih Indah</h1>
        <p class="text-muted mx-auto lead" style="max-width: 650px;">
            Kami percaya bahwa sepertiga hidup kita dihabiskan di atas tempat tidur. Kualitas tidur malam menentukan energi, produktivitas, dan kebahagiaan esok hari.
        </p>
    </div>
</div>

<div class="container py-5">
    <div class="row align-items-center g-5 mb-5">
        <div class="col-lg-6">
            <img src="<?= BASE_URL ?>/assets/images/products/prod-1.jpg" alt="Tentang SerbaBed" class="img-fluid rounded-4 shadow-lg">
        </div>
        <div class="col-lg-6">
            <span class="badge bg-light text-uppercase fw-bold px-3 py-2 mb-2" style="color: var(--sb-sage-dark);">Perjalanan SerbaBed</span>
            <h2 class="font-serif display-6 mb-4">Menghadirkan Kemewahan Kasur Hotel Bintang 5 ke Rumah Anda</h2>
            <p class="text-muted" style="line-height: 1.8;">
                Berdiri dengan semangat menghadirkan perlengkapan tidur berkualitas tinggi dengan harga yang jujur dan transparan, 
                <strong>SerbaBed</strong> menyeleksi serat kain terbaik dunia seperti Katun Jepang Combed murni, Tencel Organik 60S dari Austria, 
                serta teknologi sprei waterproof breathable yang menahan cairan tanpa membuat tidur terasa gerah.
            </p>
            <p class="text-muted" style="line-height: 1.8;">
                Setiap helai sprei kami dijahit dengan detail karet 4 sudut keliling ekstra kencang setinggi 30–35 cm, memastikan sprei tidak mudah bergeser meski Anda sering bergerak di tempat tidur.
            </p>
        </div>
    </div>

    <!-- 3 Core Pillars -->
    <div class="row g-4 mt-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white text-center">
                <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center mb-3 mx-auto" style="width: 64px; height: 64px;">
                    <i class="bi bi-feather fs-3" style="color: var(--sb-sage);"></i>
                </div>
                <h5 class="fw-bold font-serif mb-2">Bahan Alami &amp; Sejuk</h5>
                <p class="small text-muted mb-0">Hipoalergenik dan ramah bagi kulit sensitif berkat sirkulasi udara optimal yang dirancang untuk iklim tropis Indonesia.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white text-center">
                <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center mb-3 mx-auto" style="width: 64px; height: 64px;">
                    <i class="bi bi-scissors fs-3" style="color: var(--sb-brown);"></i>
                </div>
                <h5 class="fw-bold font-serif mb-2">Presisi Jahitan Tailor</h5>
                <p class="small text-muted mb-0">Tiap produk diproduksi dengan kontrol kualitas ketat, jahitan rapi kuat, dan resleting serta tali guling berdaya tahan tinggi.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white text-center">
                <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center mb-3 mx-auto" style="width: 64px; height: 64px;">
                    <i class="bi bi-shield-check fs-3" style="color: var(--sb-sage-dark);"></i>
                </div>
                <h5 class="fw-bold font-serif mb-2">Jaminan Kualitas 100%</h5>
                <p class="small text-muted mb-0">Garansi penukaran produk jika ditemukan cacat produksi. Kepuasan istirahat Anda adalah prioritas utama kami.</p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
