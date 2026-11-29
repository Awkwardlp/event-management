<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\Middleware\RoleMiddleware;
use App\Repositories\BookingRepository;
use App\Repositories\IssuedTicketRepository;
use App\Repositories\TicketRepository;
use App\Services\BookingService;

RoleMiddleware::handle('admin');
(new BookingService())->releaseExpiredBookings();

$bookingRepo = new BookingRepository();
$ticketRepo = new TicketRepository();
$issuedRepo = new IssuedTicketRepository();

$stats = $bookingRepo->getDashboardStats();
$waitingBookings = $bookingRepo->listForAdmin('waiting_verification');
$tickets = $ticketRepo->allForAdmin();
$recentCheckins = $issuedRepo->recentCheckIns(5);

$adminTitle = 'Dashboard Overview';
$activeMenu = 'dashboard';
require VIEWS_PATH . '/layouts/admin_layout_top.php';
?>

<?php
$waitingCount = (int) $stats['waiting_verify'];
$checkedInCount = (int) $stats['checked_in_count'];
$totalIssued = (int) $stats['total_issued'];
$checkinRate = $totalIssued > 0 ? (int) round(($checkedInCount / $totalIssued) * 100) : 0;
?>

<!-- KPI Row -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card" data-rb-spotlight data-rb-spotlight-color="rgba(78, 55, 206, 0.06)">
            <div>
                <div class="kpi-card-head mb-2">
                    <span class="kpi-label">Pendapatan Terverifikasi</span>
                    <span class="kpi-glyph" aria-hidden="true">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 17l6-6 4 4 8-8"/><path d="M17 7h4v4"/>
                        </svg>
                    </span>
                </div>
                <div class="kpi-value" data-rb-count="<?= (int) $stats['total_revenue'] ?>" data-rb-prefix="Rp "><?= e(format_rupiah($stats['total_revenue'])) ?></div>
            </div>
            <div class="kpi-meta">
                <span>Akumulasi order lunas</span>
                <span class="kpi-tag">IDR</span>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card" data-rb-spotlight data-rb-spotlight-color="rgba(78, 55, 206, 0.06)">
            <div>
                <div class="kpi-card-head mb-2">
                    <span class="kpi-label">Tiket Terjual</span>
                    <span class="kpi-glyph" aria-hidden="true">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 7a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v3a2 2 0 0 0 0 4v3a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-3a2 2 0 0 0 0-4V7z"/>
                            <path d="M14 5v14" stroke-dasharray="2 3"/>
                        </svg>
                    </span>
                </div>
                <div class="kpi-value">
                    <span data-rb-count="<?= (int) $stats['tickets_sold'] ?>"><?= (int) $stats['tickets_sold'] ?></span>
                    <span class="kpi-unit">Tiket</span>
                </div>
            </div>
            <div class="kpi-meta">
                <span>E-Ticket diterbitkan</span>
                <span class="kpi-tag"><?= $totalIssued ?> Pass</span>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card" data-rb-spotlight data-rb-spotlight-color="rgba(78, 55, 206, 0.06)">
            <div>
                <div class="kpi-card-head mb-2">
                    <span class="kpi-label">Antrean Verifikasi</span>
                    <span class="kpi-tag <?= $waitingCount > 0 ? 'kpi-tag--attention' : 'kpi-tag--ok' ?>">
                        <span class="kpi-dot" aria-hidden="true"></span>
                        <?= $waitingCount > 0 ? 'Perlu Cek' : 'Bersih' ?>
                    </span>
                </div>
                <div class="kpi-value">
                    <span data-rb-count="<?= $waitingCount ?>"><?= $waitingCount ?></span>
                    <span class="kpi-unit">Order</span>
                </div>
            </div>
            <div class="kpi-meta">
                <span>Konfirmasi pembayaran</span>
                <a href="<?= e(base_url('admin/bookings.php?status=waiting_verification')) ?>" class="fw-semibold text-decoration-none">Tinjau <i class="bi bi-arrow-up-right"></i></a>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card" data-rb-spotlight data-rb-spotlight-color="rgba(78, 55, 206, 0.06)">
            <div>
                <div class="kpi-card-head mb-2">
                    <span class="kpi-label">Peserta Check-In</span>
                    <span class="kpi-tag <?= $checkedInCount > 0 ? 'kpi-tag--ok' : '' ?>"><?= $checkinRate ?>%</span>
                </div>
                <div class="kpi-value">
                    <span data-rb-count="<?= $checkedInCount ?>"><?= $checkedInCount ?></span>
                    <span class="kpi-unit">/ <?= $totalIssued ?></span>
                </div>
            </div>
            <div class="kpi-meta flex-column align-items-stretch gap-0">
                <div class="d-flex justify-content-between">
                    <span>Kehadiran di gate</span>
                    <a href="<?= e(base_url('admin/checkin.php')) ?>" class="fw-semibold text-decoration-none">Scanner <i class="bi bi-arrow-up-right"></i></a>
                </div>
                <div class="kpi-meter" aria-hidden="true">
                    <div class="kpi-meter-fill" style="width: <?= $checkinRate ?>%;"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Antrean Verifikasi Cepat -->
    <div class="col-lg-7">
        <div class="card-surface p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-800 mb-0">Menunggu Verifikasi Pembayaran</h2>
                <a href="<?= e(base_url('admin/bookings.php?status=waiting_verification')) ?>" class="btn-outline-slate btn-sm">Kelola Semua</a>
            </div>

            <?php if ($waitingBookings === []): ?>
                <div class="text-center py-4 text-ink-400 small">
                    <i class="bi bi-check2-circle fs-2 d-block mb-2 text-success"></i>
                    Tidak ada transaksi yang menunggu verifikasi saat ini.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table-editorial">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Peserta</th>
                                <th>Total</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($waitingBookings, 0, 5) as $wb): ?>
                                <tr>
                                    <td class="font-mono fw-bold small"><?= e($wb['booking_code']) ?></td>
                                    <td>
                                        <div class="fw-bold small"><?= e($wb['user_name']) ?></div>
                                        <div class="text-ink-400" style="font-size: 0.78rem;"><?= e($wb['event_title']) ?></div>
                                    </td>
                                    <td class="font-mono fw-bold small"><?= e(format_rupiah($wb['total_amount'])) ?></td>
                                    <td class="text-end">
                                        <a href="<?= e(base_url('admin/bookings.php?status=waiting_verification')) ?>" class="btn-accent btn-sm">Verifikasi</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Okupansi Kuota Tiket -->
    <div class="col-lg-5">
        <div class="card-surface p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-800 mb-0">Okupansi Kuota Tiket</h2>
                <a href="<?= e(base_url('admin/events.php')) ?>" class="btn-outline-slate btn-sm">Atur Kuota</a>
            </div>

            <div class="d-flex flex-column gap-3">
                <?php foreach (array_slice($tickets, 0, 5) as $tk): ?>
                    <?php
                        $used = (int) $tk['quota_sold'] + (int) $tk['quota_reserved'];
                        $total = max(1, (int) $tk['quota_total']);
                        $pct = min(100, (int) round(($used / $total) * 100));
                    ?>
                    <div>
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="fw-bold"><?= e($tk['name']) ?> <span class="text-ink-400 fw-normal">(<?= e($tk['tier_code']) ?>)</span></span>
                            <span class="font-mono"><?= (int) $tk['quota_sold'] ?> terjual / <?= (int) $tk['quota_reserved'] ?> tahan / <?= (int) $tk['quota_total'] ?></span>
                        </div>
                        <div class="progress" style="height: 8px; border-radius: 99px;">
                            <div class="progress-bar" role="progressbar" style="width: <?= $pct ?>%; background-color: var(--color-indigo-700);"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php require VIEWS_PATH . '/layouts/admin_layout_bottom.php'; ?>
