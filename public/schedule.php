<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Repositories\EventRepository;
use App\Repositories\ScheduleRepository;
use App\Repositories\SpeakerRepository;

$eventRepo = new EventRepository();
$scheduleRepo = new ScheduleRepository();
$speakerRepo = new SpeakerRepository();

$events = $eventRepo->getPublishedEvents();
$selectedEventId = (string) ($_GET['event_id'] ?? '');
$tracks = $scheduleRepo->getTracks($selectedEventId !== '' ? (int) $selectedEventId : null);
$initialSchedules = $scheduleRepo->filter(['event_id' => $selectedEventId]);
$speakers = $speakerRepo->all();

$pageTitle = 'Jadwal & Pembicara — CONVERA 2026';
$extraScripts = ['assets/js/schedule-filter.js'];
require VIEWS_PATH . '/layouts/public_header.php';
?>

<section class="page-hero-curved">
    <div class="page-container-full">
        <div class="breadcrumb-micro">
            <a href="<?= e(base_url('index.php')) ?>">BERANDA</a> / JADWAL &amp; PEMBICARA
        </div>
        <h1 class="page-hero-title">
            <span class="page-hero-main" data-rb-blur="words" data-rb-trigger="load" data-rb-delay="75">RUNDOWN ACARA</span>
            <span class="page-hero-script page-hero-script--bottom" data-rb-blur="words" data-rb-trigger="load" data-rb-start-delay="160">Interaktif</span>
        </h1>
    </div>
</section>

<section class="page-container-full">
    <div class="card-overlap card-overlap--wide mb-5">
        <div class="card-editorial-header">
            <h2 class="card-editorial-title">
                <span class="line-bold">JADWAL &amp; PEMBICARA</span>
                <span class="line-light">SARING SESI BERDASARKAN TRACK &amp; TOPIK</span>
            </h2>
        </div>
        <div class="card-reveal-body">
        <!-- jQuery Interactive Filter Bar -->
        <div class="row g-3 align-items-end mb-4 pb-4 border-bottom">
            <div class="col-md-4">
                <label for="filterEventId" class="form-label small">Filter Acara</label>
                <select id="filterEventId" class="form-select">
                    <option value="">Semua Acara CONVERA 2026</option>
                    <?php foreach ($events as $ev): ?>
                        <option value="<?= e((string) $ev['id']) ?>" <?= $selectedEventId === (string) $ev['id'] ? 'selected' : '' ?>>
                            <?= e($ev['title']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label for="filterSessionType" class="form-label small">Tipe Sesi</label>
                <select id="filterSessionType" class="form-select">
                    <option value="all">Semua Tipe Sesi</option>
                    <option value="keynote">Keynote</option>
                    <option value="panel">Panel Diskusi</option>
                    <option value="workshop">Workshop</option>
                    <option value="break">Registrasi &amp; Break</option>
                </select>
            </div>
            <div class="col-md-5">
                <label for="filterKeyword" class="form-label small">Cari Judul Sesi / Pembicara</label>
                <div class="input-group">
                    <input type="search" id="filterKeyword" class="form-control" placeholder="Ketik mis. AI, Security, Dr. Ardiansyah...">
                    <button type="button" id="btnResetScheduleFilter" class="btn btn-outline-secondary">Reset</button>
                </div>
            </div>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn-primary-indigo btn-sm js-track-tab" data-track="all">Semua Track</button>
                <?php foreach ($tracks as $trk): ?>
                    <button type="button" class="btn-outline-slate btn-sm js-track-tab" data-track="<?= e($trk) ?>">
                        <?= e($trk) ?>
                    </button>
                <?php endforeach; ?>
            </div>
            <span id="scheduleResultCount" class="badge-pill badge-status-info"><?= count($initialSchedules) ?> Sesi Ditemukan</span>
        </div>

        <div id="scheduleResults">
            <?php foreach ($initialSchedules as $sc): ?>
                <article class="price-list-row align-items-start">
                    <div class="me-3" style="min-width: 145px;">
                        <div class="font-mono fw-bold small text-primary">
                            <?= e(date('H:i', strtotime((string) $sc['start_time']))) ?> - <?= e(date('H:i', strtotime((string) $sc['end_time']))) ?> WIB
                        </div>
                        <div class="text-ink-400" style="font-size: 0.78rem;"><?= e(format_tanggal_id((string) $sc['session_date'])) ?></div>
                    </div>
                    <div class="flex-grow-1">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <span class="badge-pill badge-status-info"><?= e(strtoupper((string) $sc['session_type'])) ?></span>
                            <span class="badge-pill badge-status-muted"><?= e($sc['track_name']) ?></span>
                            <span class="small text-ink-400"><i class="bi bi-geo-alt me-1"></i><?= e($sc['room_location']) ?></span>
                        </div>
                        <h3 class="h6 fw-bold mb-1"><?= e($sc['session_title']) ?></h3>
                        <p class="small text-ink-600 mb-1"><?= e($sc['description']) ?></p>
                        <div class="small fw-semibold">
                            <i class="bi bi-mic me-1 text-primary"></i>
                            <?= $sc['speaker_name'] ? e($sc['speaker_name']) . ' — <span class="text-ink-400">' . e($sc['speaker_org']) . '</span>' : '<span class="text-ink-400">Tim Panitia CONVERA</span>' ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        </div>
    </div>

    <!-- Speakers Directory -->
    <div id="speakers" class="card-overlap card-overlap--wide card-overlap--companion">
        <div class="card-editorial-header">
            <div class="eyebrow-micro text-primary mb-1">NARASUMBER NASIONAL</div>
            <h2 class="card-editorial-title">
                <span class="line-bold">PROFIL PEMBICARA</span>
                <span class="line-light">PRAKTISI &amp; PEMIMPIN INDUSTRI</span>
            </h2>
        </div>

        <div class="row g-4">
            <?php foreach ($speakers as $sp): ?>
                <div class="col-md-6">
                    <article class="p-4 rounded-4 border bg-light bg-opacity-40 h-100 d-flex flex-column justify-content-between">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="speaker-avatar-ring ring-<?= e($sp['accent_color'] ?? 'gold') ?>">
                                <img src="<?= e(base_url($sp['photo_path'] ?: 'assets/images/speaker-1.png')) ?>" alt="<?= e($sp['name']) ?>">
                            </div>
                            <div>
                                <h3 class="h5 fw-800 mb-1"><?= e($sp['name']) ?></h3>
                                <div class="small text-ink-600"><?= e($sp['job_title']) ?></div>
                                <div class="small fw-bold text-primary"><?= e($sp['organization']) ?></div>
                            </div>
                        </div>
                        <p class="small text-ink-600 mb-3"><?= e($sp['bio']) ?></p>
                        <div>
                            <button type="button"
                                    class="btn-outline-slate btn-sm js-speaker-detail"
                                    data-name="<?= e($sp['name']) ?>"
                                    data-role="<?= e($sp['job_title']) ?>"
                                    data-org="<?= e($sp['organization']) ?>"
                                    data-bio="<?= e($sp['bio']) ?>"
                                    data-photo="<?= e(base_url($sp['photo_path'] ?: 'assets/images/speaker-1.png')) ?>">
                                Profil Lengkap <i class="bi bi-arrow-up-right"></i>
                            </button>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Speaker Bio Modal -->
<div class="modal fade" id="speakerBioModal" tabindex="-1" aria-labelledby="speakerModalName" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content p-3">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-800" id="speakerModalName">Nama Pembicara</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body pt-0">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <img id="speakerModalPhoto" src="<?= e(base_url('assets/images/speaker-1.png')) ?>" alt="Foto pembicara" class="rounded-circle" style="width: 72px; height: 72px; object-fit: contain; background: #fff;">
                    <div id="speakerModalRole" class="small fw-semibold text-primary"></div>
                </div>
                <p id="speakerModalBio" class="text-ink-600 mb-0"></p>
            </div>
        </div>
    </div>
</div>

<?php require VIEWS_PATH . '/layouts/public_footer.php'; ?>
