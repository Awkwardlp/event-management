<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Repositories\EventRepository;
use App\Repositories\SpeakerRepository;
use App\Repositories\TicketRepository;
use App\Services\BookingService;

(new BookingService())->releaseExpiredBookings();

$eventRepo = new EventRepository();
$ticketRepo = new TicketRepository();
$speakerRepo = new SpeakerRepository();

$slug = trim((string) ($_GET['slug'] ?? ''));
$selectedEvent = $slug !== '' ? $eventRepo->findBySlug($slug) : null;
$allEvents = $eventRepo->getPublishedEvents();

$pageTitle = ($selectedEvent ? $selectedEvent['title'] : 'Acara, Workshops & Tracks') . ' — CONVERA 2026';
require VIEWS_PATH . '/layouts/public_header.php';
?>

<section class="page-hero-curved">
    <div class="page-container-full">
        <div class="breadcrumb-micro">
            <a href="<?= e(base_url('index.php')) ?>">BERANDA</a> / ACARA &amp; TRACKS
        </div>
        <h1 class="page-hero-title">
            <?php if (!$selectedEvent): ?>
                <span class="page-hero-main" data-rb-blur="words" data-rb-trigger="load" data-rb-delay="75">EKOSISTEM ACARA</span>
                <span class="page-hero-script page-hero-script--bottom" data-rb-blur="words" data-rb-trigger="load" data-rb-start-delay="160">CONVERA 2026</span>
            <?php else: ?>
                <span class="page-hero-script page-hero-script--top" data-rb-blur="words" data-rb-trigger="load" data-rb-delay="75"><?= e(ucfirst((string) ($selectedEvent['event_category'] ?? 'Detail'))) ?></span>
                <span class="page-hero-main" data-rb-blur="words" data-rb-trigger="load" data-rb-start-delay="170"><?= e($selectedEvent['title']) ?></span>
            <?php endif; ?>
        </h1>
    </div>
</section>

<section class="page-container-full">
    <?php if ($selectedEvent): ?>
        <?php
            $evTickets = $ticketRepo->getActiveByEvent((int) $selectedEvent['id']);
            $evSpeakers = $speakerRepo->getByEvent((int) $selectedEvent['id']);
        ?>
        <div class="card-overlap mb-5">
            <div class="card-editorial-header">
                <h2 class="card-editorial-title">
                    <span class="line-bold">INFORMASI PROGRAM &amp; TIKET</span>
                    <span class="line-light"><?= e($selectedEvent['title']) ?></span>
                </h2>
            </div>

            <div class="card-reveal-body">
            <div class="row g-4 align-items-center">
                <div class="col-md-5 col-lg-4">
                    <div class="showcase-media">
                        <img src="<?= e(base_url($selectedEvent['banner_image'] ?: 'assets/images/poster-1.png')) ?>" alt="<?= e($selectedEvent['title']) ?>">
                    </div>
                </div>
                <div class="col-md-7 col-lg-8">
                    <span class="badge-pill badge-status-info mb-2"><?= e(strtoupper((string) $selectedEvent['event_category'])) ?></span>
                    <h2 class="h3 fw-800 mb-2"><?= e($selectedEvent['title']) ?></h2>
                    <p class="text-ink-600 mb-3"><?= e($selectedEvent['description']) ?></p>

                    <div class="row g-2 small mb-4">
                        <div class="col-sm-6">
                            <div class="p-2 rounded-3 bg-light border">
                                <i class="bi bi-calendar3 text-primary me-1"></i>
                                <strong><?= e(format_tanggal_id((string) $selectedEvent['event_date'])) ?></strong><br>
                                <span class="text-ink-600"><?= e(format_waktu((string) $selectedEvent['start_time'])) ?> - <?= e(format_waktu((string) $selectedEvent['end_time'])) ?></span>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="p-2 rounded-3 bg-light border">
                                <i class="bi bi-geo-alt-fill text-primary me-1"></i>
                                <strong><?= e($selectedEvent['venue_name']) ?></strong><br>
                                <span class="text-ink-600"><?= e($selectedEvent['venue_address']) ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <a href="<?= e(base_url('booking.php?event_id=' . (int) $selectedEvent['id'])) ?>" class="btn-accent">
                            <i class="bi bi-ticket-perforated-fill"></i> Pesan Tiket Acara Ini
                        </a>
                        <a href="<?= e(base_url('schedule.php?event_id=' . (int) $selectedEvent['id'])) ?>" class="btn-outline-slate">
                            Lihat Jadwal Sesi
                        </a>
                        <a href="<?= e(base_url('events.php')) ?>" class="btn-outline-slate">Semua Acara</a>
                    </div>
                </div>
            </div>

            <?php if ($evTickets !== []): ?>
                <hr class="my-4">
                <h3 class="h5 fw-800 mb-3">Kategori Tiket Tersedia</h3>
                <?php foreach ($evTickets as $tk): ?>
                    <div class="price-list-row">
                        <div>
                            <div class="fw-bold"><?= e($tk['name']) ?></div>
                            <div class="small text-ink-600"><?= e($tk['description']) ?></div>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <span class="badge-pill <?= $tk['available_quota'] > 0 ? 'badge-status-success' : 'badge-status-danger' ?>">
                                Sisa <?= e((string) $tk['available_quota']) ?>
                            </span>
                            <span class="fw-800 font-mono"><?= e(format_rupiah($tk['price'])) ?></span>
                            <a href="<?= e(base_url('booking.php?event_id=' . (int) $selectedEvent['id'] . '&ticket_id=' . (int) $tk['id'])) ?>" class="btn-accent btn-sm">Pilih</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <?php if ($evSpeakers !== []): ?>
                <hr class="my-4">
                <h3 class="h5 fw-800 mb-3">Pembicara Acara</h3>
                <div class="row g-3">
                    <?php foreach ($evSpeakers as $sp): ?>
                        <div class="col-md-6">
                            <div class="p-3 rounded-4 border d-flex align-items-center gap-3">
                                <div class="speaker-avatar-ring ring-<?= e($sp['accent_color'] ?? 'gold') ?>">
                                    <img src="<?= e(base_url($sp['photo_path'] ?: 'assets/images/speaker-1.png')) ?>" alt="<?= e($sp['name']) ?>">
                                </div>
                                <div>
                                    <div class="fw-bold"><?= e($sp['name']) ?></div>
                                    <div class="small text-ink-600"><?= e($sp['job_title']) ?> di <?= e($sp['organization']) ?></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="card-overlap card-overlap--wide">
            <div class="card-editorial-header">
                <h2 class="card-editorial-title">
                    <span class="line-bold">PILIH PROGRAM &amp; SESI</span>
                    <span class="line-light">SEMINAR UTAMA, WORKSHOP &amp; TECH EXPO</span>
                </h2>
            </div>

            <div class="card-reveal-body">
            <div class="row g-4">
                <?php foreach ($allEvents as $ev): ?>
                    <div class="col-lg-6">
                        <article class="card-surface p-3 h-100">
                            <div class="row g-3 align-items-center h-100">
                                <div class="col-sm-5">
                                    <div class="showcase-media">
                                        <img src="<?= e(base_url($ev['banner_image'] ?: 'assets/images/poster-1.png')) ?>" alt="<?= e($ev['title']) ?>">
                                    </div>
                                </div>
                                <div class="col-sm-7 d-flex flex-column justify-content-between h-100 py-1">
                                    <div>
                                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                            <span class="badge-pill badge-status-info"><?= e(strtoupper((string) $ev['event_category'])) ?></span>
                                            <span class="small fw-semibold text-ink-400 text-uppercase"><?= e((string) $ev['venue_type']) ?></span>
                                        </div>
                                        <div class="meta-inline-strip small text-primary fw-bold mb-1">
                                            <span><?= e(format_tanggal_id((string) $ev['event_date'])) ?></span>
                                            <span><?= e(date('H.i', strtotime((string) $ev['start_time']))) ?>–<?= e(date('H.i', strtotime((string) $ev['end_time']))) ?> WIB</span>
                                        </div>
                                        <h2 class="h5 fw-800 mb-2"><?= e($ev['title']) ?></h2>
                                        <p class="small text-ink-600 mb-3"><?= e($ev['subtitle'] ?: $ev['description']) ?></p>
                                    </div>
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3 border-top">
                                        <div class="font-mono fw-bold small text-nowrap">
                                            <?= $ev['min_price'] !== null ? 'Mulai ' . e(format_rupiah($ev['min_price'])) : 'Tiket Segera' ?>
                                        </div>
                                        <div class="d-flex gap-2 flex-shrink-0">
                                            <a href="<?= e(base_url('events.php?slug=' . urlencode((string) $ev['slug']))) ?>" class="btn-outline-slate btn-sm">Detail</a>
                                            <a href="<?= e(base_url('booking.php?event_id=' . (int) $ev['id'])) ?>" class="btn-accent btn-sm">Pesan</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
            </div>
        </div>
    <?php endif; ?>
</section>

<?php require VIEWS_PATH . '/layouts/public_footer.php'; ?>
