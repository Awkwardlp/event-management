<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Repositories\SettingsRepository;

$settings = new SettingsRepository();
$email = $settings->get('site_contact_email', 'hello@convera2026.id');
$wa = $settings->get('site_contact_whatsapp', '+62 811-2026-8899');
$tg = $settings->get('site_contact_telegram', '@convera2026_helpdesk');

$pageTitle = 'Kontak & Venue — CONVERA 2026';
require VIEWS_PATH . '/layouts/public_header.php';
?>

<!-- Curved Hero Banner (Ref Contacts) -->
<section class="page-hero-curved">
    <div class="page-container-full">
        <div class="breadcrumb-micro">
            <a href="<?= e(base_url('index.php')) ?>">BERANDA</a> / KONTAK &amp; VENUE
        </div>
        <h1 class="page-hero-title">
            <span class="page-hero-main" data-rb-blur="words" data-rb-trigger="load" data-rb-delay="75">HUBUNGI</span>
            <span class="page-hero-script page-hero-script--bottom" data-rb-blur="words" data-rb-trigger="load" data-rb-start-delay="160">Panitia</span>
        </h1>
    </div>
</section>

<section class="page-container-full">
    <div class="card-overlap card-overlap--narrow text-center">
        <div class="card-editorial-header">
            <h2 class="card-editorial-title">
                <span class="line-bold">MESSENGERS</span>
                <span class="line-light">DAN KANAL LAYANAN RESMI</span>
            </h2>
        </div>

        <div class="card-reveal-body">
        <div class="contact-channel-grid mb-5">
            <div class="contact-channel-item">
                <button type="button" class="circle-contact-btn border-0" data-copy-text="<?= e($wa) ?>" title="Salin WhatsApp">
                    <i class="bi bi-whatsapp"></i>
                </button>
                <div class="small fw-bold mt-2">WhatsApp</div>
                <div class="text-ink-400 contact-channel-meta"><?= e($wa) ?></div>
            </div>

            <div class="contact-channel-item">
                <button type="button" class="circle-contact-btn border-0" data-copy-text="<?= e($tg) ?>" title="Salin Telegram">
                    <i class="bi bi-telegram"></i>
                </button>
                <div class="small fw-bold mt-2">Telegram</div>
                <div class="text-ink-400 contact-channel-meta"><?= e($tg) ?></div>
            </div>

            <div class="contact-channel-item">
                <a href="mailto:<?= e($email) ?>" class="circle-contact-btn">
                    <i class="bi bi-envelope-fill"></i>
                </a>
                <div class="small fw-bold mt-2">Email</div>
                <div class="text-ink-400 contact-channel-meta">Kirim Pesan</div>
            </div>

            <div class="contact-channel-item">
                <a href="<?= e(base_url('my-bookings.php')) ?>" class="circle-contact-btn">
                    <i class="bi bi-ticket-detailed-fill"></i>
                </a>
                <div class="small fw-bold mt-2">Portal Tiket</div>
                <div class="text-ink-400 contact-channel-meta">Cek Status Order</div>
            </div>
        </div>

        <div class="mb-5">
            <div class="small text-ink-600 mb-1">Email Resmi Panitia</div>
            <a href="mailto:<?= e($email) ?>" class="contact-email-display">
                <?= e(strtoupper($email)) ?>
            </a>
        </div>

        <div class="pt-4 border-top text-start">
            <div class="row g-3 align-items-center">
                <div class="col-md-8">
                    <div class="eyebrow-micro text-primary mb-1">LOKASI VENUE UTAMA</div>
                    <h3 class="h5 fw-800 mb-1">Auditorium Universitas Pamulang</h3>
                    <p class="small text-ink-600 mb-0">
                        Jl. Surya Kencana No. 1, Pamulang Barat, Kota Tangerang Selatan, Banten &mdash; 12 Desember 2026 pukul 08.00–16.00 WIB (Format Hybrid).
                    </p>
                </div>
                <div class="col-md-4 text-md-end">
                    <a href="<?= e(base_url('tickets.php')) ?>" class="btn-primary-indigo">Pesan Tiket</a>
                </div>
            </div>
        </div>
        </div>
    </div>
</section>

<?php require VIEWS_PATH . '/layouts/public_footer.php'; ?>
