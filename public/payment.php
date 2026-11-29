<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Response;
use App\Core\Session;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Repositories\BookingRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\SettingsRepository;
use App\Services\BookingService;
use App\Services\PaymentService;

AuthMiddleware::handle();

$bookingService = new BookingService();
$bookingService->releaseExpiredBookings();

$bookingRepo = new BookingRepository();
$paymentRepo = new PaymentRepository();
$settingsRepo = new SettingsRepository();
$paymentService = new PaymentService();

$user = Session::user();
$code = trim((string) ($_GET['code'] ?? $_POST['booking_code'] ?? ''));

$booking = $bookingRepo->findByCode($code);
if (!$booking || ((int) $booking['user_id'] !== (int) $user['id'] && !Session::hasRole('admin'))) {
    Response::abort(404, 'Booking Tidak Ditemukan', 'Kode booking tidak ditemukan atau Anda tidak memiliki izin melihat transaksi ini.');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    CsrfMiddleware::verify();
    $action = (string) ($_POST['action'] ?? 'submit_sim');

    if ($action === 'cancel_booking') {
        $res = $bookingService->cancelBookingByOwner((string) $booking['booking_code'], (int) $user['id']);
        Session::flash($res['ok'] ? 'success' : 'error', $res['message']);
        Response::redirect('my-bookings.php');
    }

    $res = $paymentService->submitSimulationPayment(
        (string) $booking['booking_code'],
        (int) $user['id'],
        $_POST,
        $_FILES['proof_file'] ?? null
    );

    if (!$res['ok']) {
        Session::flash('error', $res['message']);
        Response::redirect('payment.php?code=' . urlencode((string) $booking['booking_code']));
    }

    Session::flash('success', $res['message']);
    if (!empty($res['instant'])) {
        Response::redirect('eticket.php?code=' . urlencode((string) $booking['booking_code']));
    }
    Response::redirect('payment.php?code=' . urlencode((string) $booking['booking_code']));
}

$items = $bookingRepo->getItems((int) $booking['id']);
$latestPayment = $paymentRepo->getLatestByBooking((int) $booking['id']);
$statusMeta = booking_status_meta((string) $booking['booking_status']);
$allowInstant = $settingsRepo->allowInstantSimulation();
$simVaBca = $settingsRepo->get('sim_va_bca', '88010-2026-0001');
$simVaMandiri = $settingsRepo->get('sim_va_mandiri', '89020-2026-0001');
$simQris = $settingsRepo->get('sim_qris_label', 'QRIS Simulasi CONVERA 2026');

$pageTitle = 'Simulasi Pembayaran ' . $booking['booking_code'] . ' — CONVERA 2026';
$extraScripts = ['assets/js/payment.js'];
require VIEWS_PATH . '/layouts/public_header.php';
?>

<section class="page-hero-curved">
    <div class="page-container-full">
        <div class="breadcrumb-micro">
            <a href="<?= e(base_url('index.php')) ?>">BERANDA</a> / <a href="<?= e(base_url('my-bookings.php')) ?>">RIWAYAT</a> / PEMBAYARAN
        </div>
        <h1 class="page-hero-title">
            <span class="page-hero-main" data-rb-blur="words" data-rb-trigger="load" data-rb-delay="75">SIMULASI</span>
            <span class="page-hero-script page-hero-script--bottom" data-rb-blur="words" data-rb-trigger="load" data-rb-start-delay="160">Pembayaran</span>
        </h1>
        <p class="text-white text-opacity-75 mb-0 small">
            Kode Booking: <strong class="font-mono text-warning"><?= e($booking['booking_code']) ?></strong>
        </p>
    </div>
</section>

<section class="page-container-full">
    <div class="card-overlap card-overlap--medium">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pb-3 mb-4 border-bottom">
            <div>
                <div class="eyebrow-micro text-ink-400">STATUS TRANSAKSI</div>
                <span class="badge-pill <?= e($statusMeta['class']) ?> mt-1 fs-6"><?= e($statusMeta['label']) ?></span>
            </div>

            <?php if ($booking['booking_status'] === 'pending_payment'): ?>
                <div class="text-md-end">
                    <div class="eyebrow-micro text-ink-400">BATAS WAKTU PEMBAYARAN</div>
                    <div id="paymentCountdown"
                         class="h4 fw-800 font-mono text-warning mb-0"
                         data-expires-ts="<?= e((string) strtotime((string) $booking['expires_at'])) ?>">
                        --:--:--
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($latestPayment && $latestPayment['payment_status'] === 'rejected'): ?>
            <div class="alert alert-danger rounded-4 mb-4">
                <strong><i class="bi bi-exclamation-triangle-fill me-1"></i> Konfirmasi Sebelumnya Ditolak Admin:</strong>
                <?= e($latestPayment['admin_notes'] ?: 'Silakan periksa kembali detail simulasi Anda dan ajukan ulang.') ?>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Left Column: Order Summary & Instructions -->
            <div class="col-lg-5">
                <div class="p-4 rounded-4 bg-light border mb-3">
                    <div class="eyebrow-micro text-primary mb-2">RINCIAN TAGIHAN</div>
                    <h2 class="h6 fw-800 mb-3"><?= e($booking['event_title']) ?></h2>

                    <?php foreach ($items as $it): ?>
                        <div class="d-flex justify-content-between small py-1">
                            <span><?= e($it['ticket_name']) ?> &times; <?= (int) $it['quantity'] ?></span>
                            <span class="font-mono fw-semibold"><?= e(format_rupiah($it['subtotal'])) ?></span>
                        </div>
                    <?php endforeach; ?>

                    <hr>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold">Total Tagihan</span>
                        <div class="d-flex align-items-center gap-2">
                            <span class="h4 fw-800 font-mono text-primary mb-0"><?= e(format_rupiah($booking['total_amount'])) ?></span>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-copy-text="<?= (int) $booking['total_amount'] ?>">Salin</button>
                        </div>
                    </div>
                </div>

                <div class="p-4 rounded-4 border bg-white">
                    <div class="eyebrow-micro text-primary mb-2">KANAL SIMULASI TERSEDIA</div>
                    <div class="small d-grid gap-2">
                        <div class="p-2 rounded-3 bg-light d-flex justify-content-between align-items-center">
                            <div><strong>Simulasi VA BCA</strong><br><span class="font-mono"><?= e($simVaBca) ?></span></div>
                            <button type="button" class="btn btn-sm btn-outline-primary" data-copy-text="<?= e($simVaBca) ?>">Salin</button>
                        </div>
                        <div class="p-2 rounded-3 bg-light d-flex justify-content-between align-items-center">
                            <div><strong>Simulasi VA Mandiri</strong><br><span class="font-mono"><?= e($simVaMandiri) ?></span></div>
                            <button type="button" class="btn btn-sm btn-outline-primary" data-copy-text="<?= e($simVaMandiri) ?>">Salin</button>
                        </div>
                        <div class="p-2 rounded-3 bg-light">
                            <strong><?= e($simQris) ?></strong><br>
                            <span class="text-ink-600">Kode Referensi: <span class="font-mono"><?= e($booking['booking_code']) ?></span></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Simulation Action Panel -->
            <div class="col-lg-7">
                <?php if ($booking['booking_status'] === 'pending_payment'): ?>
                    <div class="p-4 rounded-4 border bg-white">
                        <h3 class="h5 fw-800 mb-1">Konfirmasi Simulasi Pembayaran</h3>
                        <p class="small text-ink-600 mb-4">
                            Sistem menggunakan mode simulasi pembayaran. Pilih kanal simulasi, lalu tentukan apakah ingin
                            <strong>simulasi lunas instan</strong> atau <strong>masuk antrean verifikasi Admin</strong>.
                        </p>

                        <form id="paymentSimulationForm" method="post" action="<?= e(base_url('payment.php')) ?>" enctype="multipart/form-data">
                            <?= csrf_field() ?>
                            <input type="hidden" name="booking_code" value="<?= e($booking['booking_code']) ?>">
                            <input type="hidden" name="action" value="submit_sim">
                            <input type="hidden" id="simulationModeField" name="simulation_mode" value="verify">

                            <div class="mb-3">
                                <label for="simChannelSelect" class="form-label">Kanal Pembayaran Simulasi</label>
                                <select id="simChannelSelect" name="sender_bank" class="form-select" required>
                                    <option value="Simulasi QRIS Nasional">Simulasi QRIS Nasional CONVERA</option>
                                    <option value="Simulasi VA BCA">Simulasi Virtual Account BCA</option>
                                    <option value="Simulasi VA Mandiri">Simulasi Virtual Account Mandiri</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="senderNameInput" class="form-label">Nama Pengirim / Pemilik Akun</label>
                                <input type="text" id="senderNameInput" name="sender_name" class="form-control"
                                       value="<?= e($booking['user_name']) ?>" required>
                            </div>

                            <div class="mb-4">
                                <label for="proofFileInput" class="form-label">Lampiran Bukti Simulasi (Opsional — JPG/PNG/PDF maks 2MB)</label>
                                <input type="file" id="proofFileInput" name="proof_file" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                                <div class="form-text">Kosongkan bila hanya ingin menjalankan simulasi tanpa berkas struk.</div>
                            </div>

                            <div class="d-grid gap-2">
                                <?php if ($allowInstant): ?>
                                    <button type="button" class="btn-accent py-3 js-sim-submit" data-mode="instant">
                                        <i class="bi bi-lightning-charge-fill"></i> Simulasi Bayar Lunas Instan &amp; Terbitkan E-Ticket
                                    </button>
                                <?php endif; ?>
                                <button type="button" class="btn-primary-indigo py-3 js-sim-submit" data-mode="verify">
                                    <i class="bi bi-send-check"></i> Ajukan Konfirmasi (Uji Verifikasi Admin)
                                </button>
                            </div>
                        </form>

                        <hr class="my-4">

                        <form method="post" action="<?= e(base_url('payment.php')) ?>"
                              data-confirm-message="Yakin membatalkan pesanan ini? Kuota tiket akan langsung dilepas kembali."
                              data-confirm-btn="Ya, Batalkan Pesanan">
                            <?= csrf_field() ?>
                            <input type="hidden" name="booking_code" value="<?= e($booking['booking_code']) ?>">
                            <input type="hidden" name="action" value="cancel_booking">
                            <button type="submit" class="btn btn-outline-danger rounded-pill btn-sm px-3">
                                <i class="bi bi-x-circle"></i> Batalkan Pesanan Ini
                            </button>
                        </form>
                    </div>
                <?php elseif ($booking['booking_status'] === 'waiting_verification'): ?>
                    <div class="p-4 rounded-4 border bg-light text-center">
                        <i class="bi bi-hourglass-split fs-1 text-primary"></i>
                        <h3 class="h5 fw-800 mt-3">Menunggu Verifikasi Administrator</h3>
                        <p class="small text-ink-600 mb-4">
                            Konfirmasi simulasi Anda melalui <strong><?= e($latestPayment['sender_bank'] ?? 'Simulasi') ?></strong>
                            a.n. <strong><?= e($latestPayment['sender_name'] ?? '-') ?></strong> telah diterima.
                            E-Ticket QR akan otomatis terbit segera setelah Admin menyetujui transaksi ini.
                        </p>
                        <a href="<?= e(base_url('my-bookings.php')) ?>" class="btn-primary-indigo">Lihat Riwayat Booking</a>
                    </div>
                <?php elseif ($booking['booking_status'] === 'confirmed'): ?>
                    <div class="p-4 rounded-4 border bg-success bg-opacity-10 text-center">
                        <i class="bi bi-patch-check-fill fs-1 text-success"></i>
                        <h3 class="h5 fw-800 mt-3">Pembayaran Terkonfirmasi!</h3>
                        <p class="small text-ink-600 mb-4">Seluruh E-Ticket QR Anda sudah terbit dan siap digunakan saat hari acara.</p>
                        <a href="<?= e(base_url('eticket.php?code=' . urlencode((string) $booking['booking_code']))) ?>" class="btn-accent px-4 py-3">
                            <i class="bi bi-qr-code"></i> BUKA E-TICKET QR SAYA
                        </a>
                    </div>
                <?php else: ?>
                    <div class="p-4 rounded-4 border bg-light text-center">
                        <i class="bi bi-slash-circle fs-1 text-danger"></i>
                        <h3 class="h5 fw-800 mt-3">Transaksi <?= e($statusMeta['label']) ?></h3>
                        <p class="small text-ink-600 mb-4">Pesanan ini sudah tidak aktif. Silakan buat pemesanan baru apabila masih tersedia kuota.</p>
                        <a href="<?= e(base_url('tickets.php')) ?>" class="btn-accent">Pesan Tiket Baru</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require VIEWS_PATH . '/layouts/public_footer.php'; ?>
