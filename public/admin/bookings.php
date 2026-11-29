<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\Core\Response;
use App\Core\Session;
use App\Middleware\CsrfMiddleware;
use App\Middleware\RoleMiddleware;
use App\Repositories\BookingRepository;
use App\Services\BookingService;
use App\Services\PaymentService;

RoleMiddleware::handle('admin');

$bookingService = new BookingService();
$bookingService->releaseExpiredBookings();

$adminUser = Session::user();
$bookingRepo = new BookingRepository();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    CsrfMiddleware::verify();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'verify_payment') {
        $code = (string) ($_POST['booking_code'] ?? '');
        $decision = (string) ($_POST['decision'] ?? '');
        $notes = (string) ($_POST['admin_notes'] ?? '');

        $res = (new PaymentService())->verifyByAdmin($code, (int) $adminUser['id'], $decision, $notes);
        Session::flash($res['ok'] ? 'success' : 'error', $res['message']);
        Response::redirect('admin/bookings.php?status=' . urlencode((string) ($_GET['status'] ?? 'all')));
    }
}

$statusFilter = (string) ($_GET['status'] ?? 'all');
$search = trim((string) ($_GET['q'] ?? ''));
$bookings = $bookingRepo->listForAdmin($statusFilter, $search);

$adminTitle = 'Manajemen Booking & Verifikasi Pembayaran';
$activeMenu = 'bookings';
$extraScripts = ['assets/js/admin-bookings.js'];
require VIEWS_PATH . '/layouts/admin_layout_top.php';
?>

<div class="card-surface p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div class="d-flex flex-wrap gap-2">
            <?php
                $tabs = [
                    'all'                  => 'Semua',
                    'waiting_verification' => 'Menunggu Verifikasi',
                    'pending_payment'      => 'Belum Bayar',
                    'confirmed'            => 'Lunas / Terbit',
                    'cancelled'            => 'Dibatalkan',
                    'expired'              => 'Kedaluwarsa',
                ];
            ?>
            <?php foreach ($tabs as $key => $label): ?>
                <a href="<?= e(base_url('admin/bookings.php?status=' . $key . ($search !== '' ? '&q=' . urlencode($search) : ''))) ?>"
                   class="<?= $statusFilter === $key ? 'btn-primary-indigo btn-sm' : 'btn-outline-slate btn-sm' ?>">
                    <?= e($label) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <form method="get" action="<?= e(base_url('admin/bookings.php')) ?>" class="d-flex gap-2">
            <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
            <input type="search" name="q" class="form-control form-control-sm" value="<?= e($search) ?>" placeholder="Cari kode / nama / email...">
            <button type="submit" class="btn-accent btn-sm">Cari</button>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table-editorial">
            <thead>
                <tr>
                    <th>Kode Booking</th>
                    <th>Peserta</th>
                    <th>Acara</th>
                    <th>Qty &amp; Nominal</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($bookings === []): ?>
                    <tr><td colspan="6" class="text-center py-4 text-ink-400">Tidak ada data booking pada filter ini.</td></tr>
                <?php endif; ?>
                <?php foreach ($bookings as $b): ?>
                    <?php $meta = booking_status_meta((string) $b['booking_status']); ?>
                    <tr>
                        <td>
                            <div class="font-mono fw-bold"><?= e($b['booking_code']) ?></div>
                            <div class="small text-ink-400"><?= e(date('d M Y H:i', strtotime((string) $b['created_at']))) ?></div>
                        </td>
                        <td>
                            <div class="fw-bold"><?= e($b['user_name']) ?></div>
                            <div class="small text-ink-600"><?= e($b['user_email']) ?></div>
                        </td>
                        <td class="small"><?= e($b['event_title']) ?></td>
                        <td>
                            <div class="fw-bold"><?= (int) $b['total_tickets'] ?> Tiket</div>
                            <div class="font-mono small text-primary fw-bold"><?= e(format_rupiah($b['total_amount'])) ?></div>
                        </td>
                        <td>
                            <span class="badge-pill <?= e($meta['class']) ?>"><?= e($meta['label']) ?></span>
                        </td>
                        <td class="text-end">
                            <button type="button"
                                    class="<?= $b['booking_status'] === 'waiting_verification' ? 'btn-accent btn-sm' : 'btn-outline-slate btn-sm' ?> js-inspect-booking"
                                    data-code="<?= e($b['booking_code']) ?>">
                                <i class="bi bi-eye"></i>
                                <?= $b['booking_status'] === 'waiting_verification' ? 'Periksa &amp; Verifikasi' : 'Detail' ?>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Booking & Payment Inspection Modal -->
<div class="modal fade" id="bookingDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content p-3">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-800">Inspeksi Transaksi &amp; Verifikasi Pembayaran</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body pt-0" id="modalBookingBody"></div>
        </div>
    </div>
</div>

<?php require VIEWS_PATH . '/layouts/admin_layout_bottom.php'; ?>
