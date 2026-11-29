<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Response;
use App\Core\Session;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Repositories\EventRepository;
use App\Repositories\TicketRepository;
use App\Services\BookingService;

AuthMiddleware::handle();

if (Session::hasRole('admin')) {
    Session::flash('warning', 'Akun Administrator tidak digunakan untuk memesan tiket peserta. Gunakan akun peserta.');
    Response::redirect('admin/dashboard.php');
}

$bookingService = new BookingService();
$bookingService->releaseExpiredBookings();

$eventRepo = new EventRepository();
$ticketRepo = new TicketRepository();
$user = Session::user();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    CsrfMiddleware::verify();

    $eventId = (int) ($_POST['event_id'] ?? 0);
    $quantities = $_POST['qty'] ?? [];
    $attendees = $_POST['attendees'] ?? [];
    $notes = (string) ($_POST['notes'] ?? '');

    $res = $bookingService->createBooking(
        (int) $user['id'],
        $eventId,
        is_array($quantities) ? $quantities : [],
        is_array($attendees) ? $attendees : [],
        $notes
    );

    if (!$res['ok']) {
        Session::flash('error', $res['message']);
        Response::redirect('booking.php?event_id=' . $eventId);
    }

    Session::flash('success', 'Booking berhasil dibuat! Lanjutkan simulasi pembayaran sebelum batas waktu berakhir.');
    Response::redirect('payment.php?code=' . urlencode((string) $res['booking_code']));
}

$allEvents = $eventRepo->getPublishedEvents();
$flagship = $eventRepo->getFlagshipEvent();
$selectedEventId = (int) ($_GET['event_id'] ?? ($flagship['id'] ?? 1));
$selectedEvent = $eventRepo->findById($selectedEventId) ?: $flagship;
$selectedEventId = $selectedEvent ? (int) $selectedEvent['id'] : 1;

$preselectedTicketId = (int) ($_GET['ticket_id'] ?? 0);
$tickets = $ticketRepo->getActiveByEvent($selectedEventId);

$pageTitle = 'Pemesanan Tiket — CONVERA 2026';
$extraScripts = ['assets/js/booking.js'];
require VIEWS_PATH . '/layouts/public_header.php';
?>

<!-- Curved Header (Ref Booking Form) -->
<section class="page-hero-curved">
    <div class="page-container-full">
        <div class="breadcrumb-micro">
            <a href="<?= e(base_url('index.php')) ?>">BERANDA</a> / <a href="<?= e(base_url('tickets.php')) ?>">TIKET</a> / PEMESANAN
        </div>
        <h1 class="page-hero-title">
            <span class="page-hero-main" data-rb-blur="words" data-rb-trigger="load" data-rb-delay="75">AMANKAN KURSI</span>
            <span class="page-hero-script page-hero-script--bottom" data-rb-blur="words" data-rb-trigger="load" data-rb-start-delay="160">Anda</span>
        </h1>
    </div>
</section>

<section class="page-container-full">
    <div class="card-overlap">
        <div class="card-editorial-header">
            <h2 class="card-editorial-title">
                <span class="line-bold">FORMULIR PEMESANAN TIKET</span>
                <span class="line-light">LANGKAH 1 DARI 3 &mdash; PILIH KATEGORI &amp; DATA PESERTA</span>
            </h2>
        </div>
        <div class="card-reveal-body">
        <form id="bookingForm"
              method="post"
              action="<?= e(base_url('booking.php')) ?>"
              data-event-id="<?= e((string) $selectedEventId) ?>"
              data-owner-name="<?= e($user['full_name'] ?? '') ?>"
              data-owner-email="<?= e($user['email'] ?? '') ?>"
              novalidate>
            <?= csrf_field() ?>

            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="mb-4">
                        <label for="bookingEventId" class="form-label">Acara yang Dipilih</label>
                        <select id="bookingEventId" name="event_id" class="form-select">
                            <?php foreach ($allEvents as $ev): ?>
                                <option value="<?= e((string) $ev['id']) ?>" <?= (int) $ev['id'] === $selectedEventId ? 'selected' : '' ?>>
                                    <?= e($ev['title']) ?> (<?= e(format_tanggal_id((string) $ev['event_date'])) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <h2 class="h5 fw-800 mb-3">1. Pilih Kategori &amp; Jumlah Tiket</h2>
                    <?php if ($tickets === []): ?>
                        <div class="alert alert-warning rounded-4">Belum ada kategori tiket aktif untuk acara ini.</div>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-3 mb-4">
                            <?php foreach ($tickets as $tk): ?>
                                <?php
                                    $tkId = (int) $tk['id'];
                                    $avail = (int) $tk['available_quota'];
                                    $isDisabled = $avail <= 0 || $tk['status'] !== 'active';
                                    $initQty = (!$isDisabled && $preselectedTicketId === $tkId) ? 1 : 0;
                                ?>
                                <div class="p-3 rounded-4 border bg-white js-ticket-tier"
                                     data-ticket-id="<?= $tkId ?>"
                                     data-ticket-name="<?= e($tk['name']) ?>"
                                     data-tier-code="<?= e($tk['tier_code']) ?>"
                                     data-price="<?= e((string) $tk['price']) ?>"
                                     data-available="<?= $avail ?>"
                                     data-max-booking="<?= (int) $tk['max_per_booking'] ?>">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                                        <div>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="fw-800 text-uppercase"><?= e($tk['name']) ?></span>
                                                <span class="badge-pill <?= $avail > 0 ? 'badge-status-success' : 'badge-status-danger' ?>">
                                                    <?= $avail > 0 ? "Sisa {$avail}" : 'Sold Out' ?>
                                                </span>
                                            </div>
                                            <div class="small text-ink-600 mt-1"><?= e($tk['description']) ?></div>
                                            <div class="fw-800 font-mono text-primary mt-1"><?= e(format_rupiah($tk['price'])) ?></div>
                                        </div>

                                        <div class="d-flex align-items-center gap-2">
                                            <button type="button" class="btn btn-outline-secondary rounded-circle js-qty-minus"
                                                    data-ticket-id="<?= $tkId ?>" style="width: 38px; height: 38px;"
                                                    <?= $isDisabled ? 'disabled' : '' ?> aria-label="Kurangi jumlah <?= e($tk['name']) ?>">&minus;</button>
                                            <input type="number"
                                                   id="qtyInput_<?= $tkId ?>"
                                                   name="qty[<?= $tkId ?>]"
                                                   class="form-control text-center font-mono fw-bold js-qty-input"
                                                   value="<?= $initQty ?>"
                                                   min="0"
                                                   max="<?= min($avail, (int) $tk['max_per_booking']) ?>"
                                                   readonly
                                                   style="width: 64px;">
                                            <button type="button" class="btn btn-primary-indigo rounded-circle p-0 js-qty-plus"
                                                    data-ticket-id="<?= $tkId ?>" style="width: 38px; height: 38px;"
                                                    <?= $isDisabled ? 'disabled' : '' ?> aria-label="Tambah jumlah <?= e($tk['name']) ?>">&plus;</button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <h2 class="h5 fw-800 mb-3">2. Identitas Pemegang E-Ticket</h2>
                    <div id="attendeesContainer" class="mb-4"></div>

                    <div class="mb-3">
                        <label for="bookingNotes" class="form-label">Catatan Tambahan (Opsional)</label>
                        <input type="text" id="bookingNotes" name="notes" class="form-control" maxlength="255" placeholder="Misal: Kebutuhan aksesibilitas atau nama instansi">
                    </div>
                </div>

                <!-- Sticky Order Summary Sidebar -->
                <aside class="col-lg-5">
                    <div class="p-4 rounded-4 border bg-light sticky-lg-top" style="top: 24px;">
                        <div class="eyebrow-micro text-primary mb-1">RINGKASAN PESANAN</div>
                        <h3 class="h5 fw-800 mb-3"><?= e($selectedEvent['title'] ?? 'CONVERA 2026') ?></h3>

                        <div id="orderSummaryItems" class="mb-3"></div>

                        <div class="d-flex justify-content-between py-2 border-top small">
                            <span class="text-ink-600">Total Tiket</span>
                            <span id="summaryTotalQty" class="fw-bold">0 Tiket</span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-top align-items-center mb-3">
                            <span class="fw-bold">Total Pembayaran</span>
                            <span id="summaryGrandTotal" class="h4 fw-800 font-mono text-primary mb-0">Rp 0</span>
                        </div>

                        <button type="submit" id="btnSubmitBooking" class="btn-accent w-100 py-3" disabled>
                            LANJUT KE SIMULASI PEMBAYARAN <i class="bi bi-arrow-right"></i>
                        </button>

                        <p class="small text-ink-400 text-center mt-3 mb-0">
                            <i class="bi bi-shield-lock me-1"></i> Kuota dikunci atomik di server selama masa tunggu pembayaran.
                        </p>
                    </div>
                </aside>
            </div>
        </form>
        </div>
    </div>
</section>

<?php require VIEWS_PATH . '/layouts/public_footer.php'; ?>
