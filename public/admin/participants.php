<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\Middleware\RoleMiddleware;
use App\Repositories\IssuedTicketRepository;
use App\Repositories\UserRepository;

RoleMiddleware::handle('admin');

$userRepo = new UserRepository();
$issuedRepo = new IssuedTicketRepository();

$search = trim((string) ($_GET['q'] ?? ''));
$tab = (string) ($_GET['tab'] ?? 'participants');

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $rows = $issuedRepo->listAllForAdmin($search);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="convera-issued-tickets-' . date('Ymd-His') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Kode Tiket', 'Booking Code', 'Nama Pemegang', 'Email', 'Acara', 'Kategori', 'Status', 'Waktu Check-In']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['ticket_code'],
            $r['booking_code'],
            $r['holder_name'],
            $r['holder_email'],
            $r['event_title'],
            $r['ticket_name'],
            $r['ticket_status'],
            $r['checked_in_at'] ?: '-',
        ]);
    }
    fclose($out);
    exit;
}

$participants = $userRepo->listAllParticipants($search);
$issuedTickets = $issuedRepo->listAllForAdmin($search);

$adminTitle = 'Direktori Peserta & Tiket Terbit';
$activeMenu = 'participants';
require VIEWS_PATH . '/layouts/admin_layout_top.php';
?>

<div class="card-surface p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div class="d-flex gap-2">
            <a href="<?= e(base_url('admin/participants.php?tab=participants')) ?>"
               class="<?= $tab === 'participants' ? 'btn-primary-indigo btn-sm' : 'btn-outline-slate btn-sm' ?>">
                Akun Peserta (<?= count($participants) ?>)
            </a>
            <a href="<?= e(base_url('admin/participants.php?tab=tickets')) ?>"
               class="<?= $tab === 'tickets' ? 'btn-primary-indigo btn-sm' : 'btn-outline-slate btn-sm' ?>">
                E-Ticket Terbit (<?= count($issuedTickets) ?>)
            </a>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <form method="get" action="<?= e(base_url('admin/participants.php')) ?>" class="d-flex gap-2">
                <input type="hidden" name="tab" value="<?= e($tab) ?>">
                <input type="search" name="q" class="form-control form-control-sm" value="<?= e($search) ?>" placeholder="Cari nama / email / kode...">
                <button type="submit" class="btn-accent btn-sm">Cari</button>
            </form>
            <a href="<?= e(base_url('admin/participants.php?export=csv' . ($search !== '' ? '&q=' . urlencode($search) : ''))) ?>" class="btn-outline-slate btn-sm">
                <i class="bi bi-download"></i> Export CSV
            </a>
        </div>
    </div>

    <?php if ($tab === 'tickets'): ?>
        <div class="table-responsive">
            <table class="table-editorial">
                <thead>
                    <tr>
                        <th>Kode Tiket</th>
                        <th>Pemegang Tiket</th>
                        <th>Acara &amp; Tier</th>
                        <th>Status</th>
                        <th class="text-end">E-Ticket</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($issuedTickets as $tk): ?>
                        <?php $tm = ticket_status_meta((string) $tk['ticket_status']); ?>
                        <tr>
                            <td>
                                <div class="font-mono fw-bold"><?= e($tk['ticket_code']) ?></div>
                                <div class="small text-ink-400"><?= e($tk['booking_code']) ?></div>
                            </td>
                            <td>
                                <div class="fw-bold"><?= e($tk['holder_name']) ?></div>
                                <div class="small text-ink-600"><?= e($tk['holder_email']) ?></div>
                            </td>
                            <td class="small">
                                <strong><?= e($tk['ticket_name']) ?></strong><br>
                                <span class="text-ink-400"><?= e($tk['event_title']) ?></span>
                            </td>
                            <td><span class="badge-pill <?= e($tm['class']) ?>"><?= e($tm['label']) ?></span></td>
                            <td class="text-end">
                                <a href="<?= e(base_url('eticket.php?code=' . urlencode((string) $tk['booking_code']))) ?>" class="btn-outline-slate btn-sm">Buka QR</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table-editorial">
                <thead>
                    <tr>
                        <th>Nama &amp; Email</th>
                        <th>WhatsApp</th>
                        <th>Instansi &amp; Kategori</th>
                        <th>Transaksi Lunas</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($participants as $p): ?>
                        <tr>
                            <td>
                                <div class="fw-bold"><?= e($p['full_name']) ?></div>
                                <div class="small text-ink-600"><?= e($p['email']) ?></div>
                            </td>
                            <td class="font-mono small"><?= e($p['phone'] ?: '-') ?></td>
                            <td class="small">
                                <div><?= e($p['institution'] ?: '-') ?></div>
                                <span class="badge-pill badge-status-info"><?= e(strtoupper((string) ($p['participant_type'] ?? 'umum'))) ?></span>
                            </td>
                            <td class="font-mono small fw-bold">
                                <?= (int) $p['confirmed_bookings'] ?> Booking (<?= (int) $p['total_tickets_bought'] ?> Tiket)
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require VIEWS_PATH . '/layouts/admin_layout_bottom.php'; ?>
