<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\Middleware\RoleMiddleware;
use App\Repositories\IssuedTicketRepository;

RoleMiddleware::handle('admin');

$issuedRepo = new IssuedTicketRepository();
$recentCheckins = $issuedRepo->recentCheckIns(12);
$validSamples = $issuedRepo->listAllForAdmin('', 'valid');

$adminTitle = 'Check-In & Validasi QR E-Ticket';
$activeMenu = 'checkin';
$extraScripts = ['assets/js/admin-checkin.js'];
require VIEWS_PATH . '/layouts/admin_layout_top.php';
?>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card-surface p-4">
            <div class="eyebrow-micro text-primary mb-1">GERBANG MASUK ACARA</div>
            <h2 class="h5 fw-800 mb-2">Validasi Kode Tiket / QR Token</h2>
            <p class="small text-ink-600 mb-4">
                Pindai QR atau ketik kode tiket unik (mis. <span class="font-mono">TKT-CNV26-...</span>). Setiap tiket hanya dapat digunakan satu kali masuk.
            </p>

            <form id="checkinForm" class="mb-3">
                <div class="mb-3">
                    <label for="checkinCodeInput" class="form-label">Kode Tiket atau QR Token</label>
                    <input type="text" id="checkinCodeInput" class="form-control font-mono fw-bold"
                           placeholder="TKT-CNV26-MHS001" autofocus required>
                </div>
                <button type="submit" class="btn-accent w-100 py-3">
                    <i class="bi bi-qr-code-scan"></i> VALIDASI &amp; CHECK-IN SEKARANG
                </button>
            </form>

            <?php if ($validSamples !== []): ?>
                <div class="p-3 rounded-4 bg-light border small mt-3">
                    <div class="eyebrow-micro text-ink-400 mb-2">TIKET VALID SIAP UJI CHECK-IN:</div>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach (array_slice($validSamples, 0, 4) as $vs): ?>
                            <button type="button" class="btn btn-sm btn-outline-primary font-mono js-quick-fill-code"
                                    data-code="<?= e($vs['ticket_code']) ?>">
                                <?= e($vs['ticket_code']) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div id="checkinResultCard" class="mt-4"></div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card-surface p-4 h-100">
            <h2 class="h5 fw-800 mb-3">Riwayat Check-In Terbaru</h2>
            <div class="table-responsive">
                <table class="table-editorial">
                    <thead>
                        <tr>
                            <th>Kode Tiket</th>
                            <th>Peserta</th>
                            <th>Acara</th>
                            <th>Waktu Masuk</th>
                        </tr>
                    </thead>
                    <tbody id="recentCheckinsBody">
                        <?php if ($recentCheckins === []): ?>
                            <tr><td colspan="4" class="text-center py-4 text-ink-400">Belum ada peserta yang check-in.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($recentCheckins as $rc): ?>
                            <tr>
                                <td class="font-mono fw-bold small"><?= e($rc['ticket_code']) ?></td>
                                <td>
                                    <div class="fw-semibold"><?= e($rc['holder_name']) ?></div>
                                    <div class="small text-ink-400"><?= e($rc['ticket_name']) ?></div>
                                </td>
                                <td class="small"><?= e($rc['event_title']) ?></td>
                                <td class="small font-mono"><?= e(date('d M Y H:i', strtotime((string) $rc['checked_in_at']))) ?> WIB</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require VIEWS_PATH . '/layouts/admin_layout_bottom.php'; ?>
