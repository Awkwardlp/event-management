<?php

declare(strict_types=1);

$errorCode = $errorCode ?? 404;
$errorTitle = $errorTitle ?? 'Halaman Tidak Ditemukan';
$errorMessage = $errorMessage ?? 'Halaman yang Anda cari tidak tersedia atau telah dipindahkan.';
$pageTitle = "{$errorCode} — CONVERA 2026";
require VIEWS_PATH . '/layouts/public_header.php';
?>
<section class="page-hero-curved error-watermark-bg" style="min-height: 54vh; display: flex; align-items: center; justify-content: center;">
    <div class="error-watermark-pattern" aria-hidden="true">
        <span><?= e((string) $errorCode) ?></span><span><?= e((string) $errorCode) ?></span><span><?= e((string) $errorCode) ?></span>
        <span><?= e((string) $errorCode) ?></span><span><?= e((string) $errorCode) ?></span><span><?= e((string) $errorCode) ?></span>
    </div>
    <div class="position-relative" style="z-index: 2;">
        <div class="font-script script-accent-gold" style="font-size: clamp(5.5rem, 14vw, 9rem); line-height: 0.9;">
            <?= e((string) $errorCode) ?>
        </div>
    </div>
</section>

<section class="page-container-full" style="max-width: 860px;">
    <div class="card-overlap text-center">
        <h1 class="h4 fw-800 mb-2"><?= e($errorTitle) ?></h1>
        <p class="text-ink-600 mb-4"><?= e($errorMessage) ?></p>
        <a href="<?= e(base_url('index.php')) ?>" class="btn-outline-slate text-uppercase fw-bold">
            <i class="bi bi-arrow-left"></i> Kembali ke Beranda
        </a>
    </div>
</section>
<?php require VIEWS_PATH . '/layouts/public_footer.php'; ?>
