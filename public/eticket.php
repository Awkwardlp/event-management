<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Response;
use App\Core\Session;
use App\Middleware\AuthMiddleware;
use App\Repositories\BookingRepository;
use App\Repositories\IssuedTicketRepository;
use App\Services\TicketIssuerService;

AuthMiddleware::handle();

$user = Session::user();
$code = trim((string) ($_GET['code'] ?? ''));

$bookingRepo = new BookingRepository();
$issuedRepo = new IssuedTicketRepository();
$issuer = new TicketIssuerService();

$booking = $bookingRepo->findByCode($code);
if (!$booking || ((int) $booking['user_id'] !== (int) $user['id'] && !Session::hasRole('admin'))) {
    Response::abort(404, 'E-Ticket Tidak Ditemukan', 'Tiket digital tidak ditemukan atau Anda tidak memiliki akses.');
}

if ($booking['booking_status'] !== 'confirmed') {
    Session::flash('warning', 'E-Ticket baru tersedia setelah status booking terkonfirmasi lunas.');
    Response::redirect('payment.php?code=' . urlencode((string) $booking['booking_code']));
}

$ticketsIssued = $issuedRepo->getByBooking((int) $booking['id']);
if ($ticketsIssued === []) {
    $items = $bookingRepo->getItems((int) $booking['id']);
    $ticketsIssued = $issuer->issueForBooking($booking, $items, (string) $booking['user_name'], (string) $booking['user_email']);
}

$pageTitle = 'E-Ticket ' . $booking['booking_code'] . ' — CONVERA 2026';
require VIEWS_PATH . '/layouts/public_header.php';
?>

<section class="page-hero-curved no-print">
    <div class="page-container-full">
        <div class="breadcrumb-micro">
            <a href="<?= e(base_url('index.php')) ?>">BERANDA</a> / <a href="<?= e(base_url('my-bookings.php')) ?>">PORTAL</a> / E-TICKET
        </div>
        <h1 class="page-hero-title">
            <span class="page-hero-main" data-rb-blur="words" data-rb-trigger="load" data-rb-delay="75">DIGITAL</span>
            <span class="page-hero-script page-hero-script--bottom" data-rb-blur="words" data-rb-trigger="load" data-rb-start-delay="160">E-Ticket</span>
        </h1>
    </div>
</section>

<section class="page-container-full">
    <div class="card-overlap card-overlap--medium">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 no-print">
            <div>
                <span class="eyebrow-micro text-ink-400">BOOKING REF</span>
                <div class="font-mono fw-bold fs-5"><?= e($booking['booking_code']) ?></div>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= e(base_url(Session::hasRole('admin') ? 'admin/bookings.php' : 'my-bookings.php')) ?>" class="btn-outline-slate">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
                <button type="button" onclick="window.print()" class="btn-accent">
                    <i class="bi bi-printer-fill"></i> Cetak / Simpan PDF
                </button>
            </div>
        </div>

        <div class="d-flex flex-column gap-4">
            <?php foreach ($ticketsIssued as $idx => $tkt): ?>
                <?php
                    $tStatus = ticket_status_meta((string) $tkt['ticket_status']);
                    $svgQr = $issuer->getQrSvg($tkt);
                ?>
                <article class="eticket-shell">
                    <div class="eticket-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <div class="eyebrow-micro text-warning">CONVERA PASS #<?= $idx + 1 ?></div>
                            <h2 class="h5 fw-800 text-white mb-0"><?= e($tkt['event_title']) ?></h2>
                        </div>
                        <span class="badge-pill <?= e($tStatus['class']) ?>"><?= e($tStatus['label']) ?></span>
                    </div>

                    <div class="p-4">
                        <div class="row g-4 align-items-center">
                            <div class="col-md-8">
                                <div class="row g-3">
                                    <div class="col-sm-6">
                                        <div class="eyebrow-micro text-ink-400">PEMEGANG TIKET</div>
                                        <div class="fw-800 fs-5"><?= e($tkt['holder_name']) ?></div>
                                        <div class="small text-ink-600"><?= e($tkt['holder_email']) ?></div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="eyebrow-micro text-ink-400">KATEGORI TIKET</div>
                                        <div class="fw-800 text-primary fs-5"><?= e($tkt['ticket_name']) ?></div>
                                        <div class="small font-mono text-ink-600">Tier: <?= e($tkt['tier_code']) ?></div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="eyebrow-micro text-ink-400">JADWAL ACARA</div>
                                        <div class="fw-bold small"><?= e(format_tanggal_id((string) $tkt['event_date'])) ?></div>
                                        <div class="small text-ink-600"><?= e(format_waktu((string) $tkt['start_time'])) ?> - <?= e(format_waktu((string) $tkt['end_time'])) ?></div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="eyebrow-micro text-ink-400">LOKASI VENUE</div>
                                        <div class="fw-bold small"><?= e($tkt['venue_name']) ?></div>
                                        <div class="small text-ink-600"><?= e($tkt['venue_address']) ?></div>
                                    </div>
                                </div>

                                <div class="eticket-tear-divider"></div>

                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <div>
                                        <span class="eyebrow-micro text-ink-400 d-block">KODE TIKET UNIK</span>
                                        <span class="font-mono fw-800 fs-5 text-dark"><?= e($tkt['ticket_code']) ?></span>
                                    </div>
                                    <?php if ($tkt['ticket_status'] === 'checked_in' && !empty($tkt['checked_in_at'])): ?>
                                        <div class="small text-primary fw-semibold">
                                            <i class="bi bi-check2-all"></i> Check-In: <?= e(date('d M Y H:i', strtotime((string) $tkt['checked_in_at']))) ?> WIB
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="col-md-4 text-center">
                                <div class="eticket-qr-box" aria-label="QR Code Tiket <?= e($tkt['ticket_code']) ?>">
                                    <?= $svgQr ?>
                                </div>
                                <div class="small text-ink-400 mt-2">Validasi Lokal CONVERA</div>
                            </div>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require VIEWS_PATH . '/layouts/public_footer.php'; ?>
