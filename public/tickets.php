<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Repositories\EventRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\TicketRepository;
use App\Services\BookingService;

(new BookingService())->releaseExpiredBookings();

$eventRepo = new EventRepository();
$ticketRepo = new TicketRepository();
$settingsRepo = new SettingsRepository();

$events = $eventRepo->getPublishedEvents();
$expiryMinutes = $settingsRepo->getPaymentExpiryMinutes();

$pageTitle = 'Katalog & Harga Tiket — CONVERA 2026';
require VIEWS_PATH . '/layouts/public_header.php';
?>

<!-- Curved Hero Banner (Ref Pricing Stacked Heading) -->
<section class="page-hero-curved">
    <div class="page-container-full">
        <div class="breadcrumb-micro">
            <a href="<?= e(base_url('index.php')) ?>">BERANDA</a> / KATALOG TIKET
        </div>
        <h1 class="page-hero-title">
            <span class="page-hero-script page-hero-script--top" data-rb-blur="words" data-rb-trigger="load" data-rb-delay="75">Pilih akses</span>
            <span class="page-hero-main" data-rb-blur="words" data-rb-trigger="load" data-rb-start-delay="170" data-rb-delay="85">SESUAI KEBUTUHANMU</span>
        </h1>
    </div>
</section>

<section class="page-container-full">
    <?php foreach ($events as $evIdx => $ev): ?>
        <?php $evTickets = $ticketRepo->getActiveByEvent((int) $ev['id']); ?>
        <?php if ($evTickets === []) continue; ?>

        <div class="<?= $evIdx === 0 ? 'card-overlap mb-5' : 'card-overlap card-overlap--companion mb-5' ?>">
            <div class="card-editorial-header">
                <h2 class="card-editorial-title">
                    <span class="line-bold">PRICE LIST</span>
                    <span class="line-light"><?= e($ev['title']) ?></span>
                </h2>
                <div class="meta-inline-strip justify-content-center small text-ink-600 mt-2">
                    <span><?= e(format_tanggal_id((string) $ev['event_date'])) ?></span>
                    <span><?= e($ev['venue_name']) ?></span>
                    <span>E-Ticket QR &mdash; Kunci kuota <?= e((string) $expiryMinutes) ?> menit</span>
                </div>
            </div>

            <div class="<?= $evIdx === 0 ? 'card-reveal-body' : '' ?>">
            <div class="price-acc-list" id="ticketAccordion_<?= (int) $ev['id'] ?>">
                <?php foreach ($evTickets as $tkIdx => $tk): ?>
                    <?php
                        $avail = (int) $tk['available_quota'];
                        $totalQuota = (int) $tk['quota_total'];
                        $benefits = json_decode((string) ($tk['benefits'] ?? '[]'), true);
                        if (!is_array($benefits)) {
                            $benefits = [];
                        }
                        $collapseId = 'benefitCollapse_' . (int) $tk['id'];
                        $isDefaultOpen = ($evIdx === 0 && $tkIdx === 0);
                        $canOrder = ($avail > 0 && $tk['status'] === 'active');
                    ?>
                    <article class="price-acc-item <?= $isDefaultOpen ? 'is-open' : '' ?>">
                        <button class="price-acc-toggle"
                                type="button"
                                data-bs-toggle="collapse"
                                data-bs-target="#<?= e($collapseId) ?>"
                                aria-expanded="<?= $isDefaultOpen ? 'true' : 'false' ?>"
                                aria-controls="<?= e($collapseId) ?>"
                                aria-label="Detail paket <?= e($tk['name']) ?>">
                            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                                <path d="M8 2.5v11M2.5 8h11"/>
                            </svg>
                        </button>

                        <div class="price-acc-compact"
                             role="button"
                             tabindex="0"
                             data-bs-toggle="collapse"
                             data-bs-target="#<?= e($collapseId) ?>"
                             aria-expanded="<?= $isDefaultOpen ? 'true' : 'false' ?>"
                             aria-controls="<?= e($collapseId) ?>">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="price-acc-compact-title"><?= e($tk['name']) ?></span>
                                <span class="badge-pill <?= $avail > 0 ? 'badge-status-success' : 'badge-status-danger' ?>">
                                    <?= $avail > 0 ? "Tersedia {$avail} / {$totalQuota}" : 'Habis' ?>
                                </span>
                            </div>
                            <span class="price-acc-compact-price font-mono"><?= e(format_rupiah($tk['price'])) ?></span>
                        </div>

                        <div id="<?= e($collapseId) ?>"
                             class="collapse <?= $isDefaultOpen ? 'show' : '' ?>"
                             data-bs-parent="#ticketAccordion_<?= (int) $ev['id'] ?>">
                            <div class="price-acc-detail">
                                <div class="row g-4 align-items-stretch">
                                    <div class="col-lg-5 d-flex flex-column justify-content-between">
                                        <div>
                                            <h3 class="price-acc-heading"><?= e($tk['name']) ?></h3>
                                            <p class="price-acc-desc"><?= e($tk['description']) ?></p>
                                        </div>
                                        <div class="d-flex flex-wrap align-items-center gap-3 pt-2">
                                            <?php if ($canOrder): ?>
                                                <a href="<?= e(base_url('booking.php?event_id=' . (int) $ev['id'] . '&ticket_id=' . (int) $tk['id'])) ?>" class="btn-primary-indigo px-4">
                                                    Pesan Tiket <i class="bi bi-arrow-right"></i>
                                                </a>
                                            <?php else: ?>
                                                <button type="button" class="btn-outline-slate" disabled>Kuota Habis</button>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="col-lg-7">
                                        <div class="price-acc-bigprice font-mono"><?= e(format_rupiah($tk['price'])) ?></div>
                                        <div class="price-acc-spec">
                                            <strong>Kuota &amp; Ketentuan:</strong>
                                            <?= $avail > 0 ? "Tersisa {$avail} dari {$totalQuota} kursi" : 'Kuota habis' ?> &mdash; Kunci otomatis <?= e((string) $expiryMinutes) ?> menit
                                        </div>

                                        <?php if ($benefits !== []): ?>
                                            <div class="price-benefit-label">Fasilitas yang didapat</div>
                                            <div class="price-benefit-pills">
                                                <?php foreach ($benefits as $bf): ?>
                                                    <span class="price-benefit-pill">
                                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                            <path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm4.3 7.7-5.1 5.2a1 1 0 0 1-1.4 0l-2.3-2.3a1 1 0 1 1 1.4-1.4l1.6 1.6 4.4-4.5a1 1 0 0 1 1.4 1.4Z"/>
                                                        </svg>
                                                        <span><?= e((string) $bf) ?></span>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            </div>
        </div>
    <?php endforeach; ?>
</section>

<?php require VIEWS_PATH . '/layouts/public_footer.php'; ?>
