<?php
/**
 * SerbaBed - Hubungi Kami & FAQ
 * File: pages/contact.php
 */

declare(strict_types=1);

$pageTitle = 'Hubungi Kami & Layanan Pelanggan';
$pageDesc = 'Hubungi tim SerbaBed untuk pertanyaan seputar ukuran sprei, konsultasi bahan katun, atau bantuan konfirmasi pembayaran.';

$sent = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../includes/functions.php';
    if (validate_csrf($_POST['csrf_token'] ?? '')) {
        $sent = true;
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="py-4 border-bottom bg-white">
    <div class="container">
        <h1 class="h3 font-serif mb-1">Hubungi Tim SerbaBed</h1>
        <p class="text-muted small mb-0">Kami siap membantu menjawab segala pertanyaan Anda dengan senang hati.</p>
    </div>
</div>

<div class="container py-5">
    <div class="row g-5">
        <!-- Contact Form -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
                <h4 class="font-serif fw-bold mb-3">Kirimkan Pesan Anda</h4>
                <p class="text-muted small mb-4">Silakan tinggalkan pesan, masukan, atau konsultasi ukuran kasur Anda melalui formulir di bawah ini.</p>

                <?php if ($sent): ?>
                    <div class="alert alert-success d-flex align-items-center gap-2 mb-4">
                        <i class="bi bi-check-circle-fill fs-4"></i>
                        <div>Terima kasih! Pesan Anda telah kami terima. Tim konsultan SerbaBed akan segera merespons via email atau WhatsApp.</div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?= BASE_URL ?>/pages/contact.php">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="Nama Anda" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Alamat Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" placeholder="nama@email.com" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Nomor WhatsApp <span class="text-danger">*</span></label>
                            <input type="tel" name="phone" class="form-control" placeholder="081234567890" required>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-bold">Pesan atau Pertanyaan <span class="text-danger">*</span></label>
                        <textarea name="message" rows="4" class="form-control" placeholder="Tuliskan pertanyaan seputar sprei, ukuran kasur, atau metode pembayaran..." required></textarea>
                    </div>

                    <button type="submit" class="btn btn-sb-primary btn-lg w-100 py-3">
                        <i class="bi bi-send me-1"></i> Kirim Pesan Sekarang
                    </button>
                </form>
            </div>
        </div>

        <!-- Contact Information & FAQ -->
        <div class="col-lg-6">
            <!-- Contact Box -->
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                <h5 class="fw-bold font-serif mb-3 pb-2 border-bottom">Informasi Layanan Pelanggan</h5>
                
                <div class="d-flex flex-column gap-3 small text-muted">
                    <div class="d-flex align-items-start gap-3">
                        <div class="rounded-circle bg-light d-flex align-items-center justify-content-center text-success" style="width: 40px; height: 40px;">
                            <i class="bi bi-whatsapp fs-5"></i>
                        </div>
                        <div>
                            <span class="d-block fw-bold text-dark">Layanan WhatsApp Cepat (Fast Response)</span>
                            <span><?= e(STORE_PHONE) ?></span>
                            <div class="mt-1">
                                <a href="https://wa.me/<?= STORE_WHATSAPP ?>" target="_blank" class="btn btn-sm btn-outline-success">
                                    <i class="bi bi-chat-dots me-1"></i> Buka Chat WhatsApp
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-start gap-3 border-top pt-3">
                        <div class="rounded-circle bg-light d-flex align-items-center justify-content-center text-primary" style="width: 40px; height: 40px;">
                            <i class="bi bi-envelope fs-5"></i>
                        </div>
                        <div>
                            <span class="d-block fw-bold text-dark">Email Resmi</span>
                            <span><?= e(STORE_EMAIL) ?></span>
                        </div>
                    </div>

                    <div class="d-flex align-items-start gap-3 border-top pt-3">
                        <div class="rounded-circle bg-light d-flex align-items-center justify-content-center text-warning" style="width: 40px; height: 40px;">
                            <i class="bi bi-geo-alt fs-5"></i>
                        </div>
                        <div>
                            <span class="d-block fw-bold text-dark">Kantor &amp; Gallery Showroom</span>
                            <span><?= e(STORE_ADDRESS) ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- FAQ Accordion -->
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                <h5 class="fw-bold font-serif mb-3 pb-2 border-bottom">Pertanyaan Sering Diajukan (FAQ)</h5>

                <div class="accordion accordion-flush" id="faqAccordion">
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed fw-semibold small" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                Berapa tinggi kasur yang cocok untuk sprei SerbaBed?
                            </button>
                        </h2>
                        <div id="faq1" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body small text-muted">
                                Sprei kami memiliki standar tinggi fitted 30 cm hingga 35 cm dengan karet ekstra kencang di 4 sudut keliling, sehingga pas untuk kasur springbed tebal maupun busa tanpa mudah terlepas.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed fw-semibold small" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                Apakah sprei waterproof bersuara kresek-kresek plastik?
                            </button>
                        </h2>
                        <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body small text-muted">
                                Tidak sama sekali! Kami menggunakan membran TPU breathable teknologi nano yang tetap sejuk, bersirkulasi udara baik, dan senyap tanpa bunyi gemerisik plastik.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed fw-semibold small" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                Bagaimana cara konfirmasi pembayaran transfer bank?
                            </button>
                        </h2>
                        <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body small text-muted">
                                Setelah mentransfer ke rekening resmi (BCA, Mandiri, atau BRI), buka menu <strong>Riwayat Pesanan</strong> lalu klik <strong>Upload Bukti Bayar</strong>. Admin akan memverifikasi pesanan Anda dalam kurun waktu 15–30 menit kerja.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
