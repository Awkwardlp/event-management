<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Middleware\CsrfMiddleware;
use App\Middleware\RoleMiddleware;
use App\Repositories\BookingRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\UserRepository;

RoleMiddleware::handle('admin');

$settingsRepo = new SettingsRepository();
$bookingRepo = new BookingRepository();
$userRepo = new UserRepository();
$adminUser = Session::user();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    CsrfMiddleware::verify();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_settings') {
        $expiryMinutes = (int) ($_POST['payment_expiry_minutes'] ?? 120);
        $allowInstant = isset($_POST['allow_instant_sim']) ? '1' : '0';

        if ($expiryMinutes < 5 || $expiryMinutes > 10080) {
            Session::flash('error', 'Batas waktu pembayaran harus antara 5 menit hingga 10080 menit (7 hari).');
            Response::redirect('admin/reports.php');
        }

        $settingsRepo->updateMany([
            'payment_expiry_minutes' => (string) $expiryMinutes,
            'allow_instant_sim'      => $allowInstant,
            'sim_va_bca'             => trim((string) ($_POST['sim_va_bca'] ?? '')),
            'sim_va_mandiri'         => trim((string) ($_POST['sim_va_mandiri'] ?? '')),
            'site_contact_email'     => trim((string) ($_POST['site_contact_email'] ?? '')),
            'site_contact_whatsapp'  => trim((string) ($_POST['site_contact_whatsapp'] ?? '')),
        ]);

        Session::flash('success', "Pengaturan sistem disimpan! Batas waktu bayar aktif: {$expiryMinutes} menit.");
        Response::redirect('admin/reports.php');
    }

    if ($action === 'change_admin_password') {
        $curr = (string) ($_POST['current_password'] ?? '');
        $newP = (string) ($_POST['new_password'] ?? '');
        $conf = (string) ($_POST['confirm_password'] ?? '');

        $dbAdmin = $userRepo->findById((int) $adminUser['id']);
        if (!$dbAdmin || !password_verify($curr, (string) $dbAdmin['password_hash'])) {
            Session::flash('error', 'Kata sandi saat ini tidak cocok.');
            Response::redirect('admin/reports.php');
        }

        $v = (new Validator())
            ->minLength('new_password', $newP, 8, 'Kata Sandi Baru')
            ->matches('confirm_password', $conf, $newP, 'Konfirmasi Sandi');

        if ($v->fails()) {
            Session::flash('error', $v->firstError() ?? 'Sandi baru tidak valid.');
            Response::redirect('admin/reports.php');
        }

        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
        $userRepo->updatePassword((int) $adminUser['id'], password_hash($newP, $algo));
        Session::flash('success', 'Kata sandi administrator diperbarui.');
        Response::redirect('admin/reports.php');
    }
}

$revenueRows = $bookingRepo->getRevenueByEventAndTier();
$stats = $bookingRepo->getDashboardStats();
$expiryMinutes = $settingsRepo->getPaymentExpiryMinutes();
$allowInstant = $settingsRepo->allowInstantSimulation();

$adminTitle = 'Laporan Penjualan & Pengaturan Sistem';
$activeMenu = 'reports';
require VIEWS_PATH . '/layouts/admin_layout_top.php';
?>

<div class="row g-4">
    <!-- Revenue Report -->
    <div class="col-12">
        <div class="card-surface p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 class="h5 fw-800 mb-0">Laporan Penjualan &amp; Okupansi per Kategori</h2>
                    <small class="text-ink-400">Hanya menghitung transaksi berstatus Confirmed / Terbayar.</small>
                </div>
                <span class="badge-pill badge-status-success fs-6">
                    Total Revenue: <?= e(format_rupiah($stats['total_revenue'])) ?>
                </span>
            </div>

            <div class="table-responsive">
                <table class="table-editorial">
                    <thead>
                        <tr>
                            <th>Acara</th>
                            <th>Kategori Tiket</th>
                            <th>Harga Satuan</th>
                            <th>Terjual / Ditahan / Kuota</th>
                            <th class="text-end">Pendapatan Terkonfirmasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($revenueRows as $r): ?>
                            <tr>
                                <td class="small fw-semibold"><?= e($r['event_title']) ?></td>
                                <td>
                                    <span class="fw-bold"><?= e($r['ticket_name']) ?></span>
                                    <span class="font-mono small text-ink-400 ms-1">(<?= e($r['tier_code']) ?>)</span>
                                </td>
                                <td class="font-mono small"><?= e(format_rupiah($r['price'])) ?></td>
                                <td class="font-mono small">
                                    <strong><?= (int) $r['quota_sold'] ?></strong> / <?= (int) $r['quota_reserved'] ?> / <?= (int) $r['quota_total'] ?>
                                </td>
                                <td class="text-end font-mono fw-bold text-primary"><?= e(format_rupiah($r['confirmed_revenue'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Configurable System Settings -->
    <div class="col-lg-7">
        <div class="card-surface p-4 h-100">
            <h2 class="h5 fw-800 mb-1">Pengaturan Sistem &amp; Simulasi Pembayaran</h2>
            <p class="small text-ink-600 mb-4">
                Durasi batas waktu pembayaran bersifat dinamis (default MVP <strong>120 menit / 2 jam</strong> agar mudah didemonstrasikan, dapat diubah menjadi <strong>1440 menit / 24 jam</strong>).
            </p>

            <form method="post" action="<?= e(base_url('admin/reports.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save_settings">

                <div class="mb-3">
                    <label for="expiryMinutesInput" class="form-label">Batas Waktu Pembayaran (Menit)</label>
                    <div class="input-group">
                        <input type="number" id="expiryMinutesInput" name="payment_expiry_minutes" class="form-control font-mono fw-bold"
                               min="5" max="10080" value="<?= $expiryMinutes ?>" required>
                        <button type="button" class="btn btn-outline-secondary" onclick="document.getElementById('expiryMinutesInput').value=120">2 Jam (MVP)</button>
                        <button type="button" class="btn btn-outline-secondary" onclick="document.getElementById('expiryMinutesInput').value=1440">24 Jam (Prod)</button>
                    </div>
                </div>

                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" id="allowInstantSwitch" name="allow_instant_sim" <?= $allowInstant ? 'checked' : '' ?>>
                    <label class="form-check-label fw-semibold" for="allowInstantSwitch">
                        Aktifkan Tombol "Simulasi Bayar Lunas Instan" di Halaman Pembayaran
                    </label>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label" for="simVaBca">VA BCA Simulasi</label>
                        <input type="text" id="simVaBca" name="sim_va_bca" class="form-control font-mono" value="<?= e($settingsRepo->get('sim_va_bca')) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="simVaMandiri">VA Mandiri Simulasi</label>
                        <input type="text" id="simVaMandiri" name="sim_va_mandiri" class="form-control font-mono" value="<?= e($settingsRepo->get('sim_va_mandiri')) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="contactEmail">Email Panitia</label>
                        <input type="email" id="contactEmail" name="site_contact_email" class="form-control" value="<?= e($settingsRepo->get('site_contact_email')) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="contactWa">WhatsApp Panitia</label>
                        <input type="text" id="contactWa" name="site_contact_whatsapp" class="form-control" value="<?= e($settingsRepo->get('site_contact_whatsapp')) ?>">
                    </div>
                </div>

                <button type="submit" class="btn-accent">Simpan Konfigurasi Sistem</button>
            </form>
        </div>
    </div>

    <!-- Admin Security Settings -->
    <div class="col-lg-5">
        <div class="card-surface p-4 h-100">
            <h2 class="h5 fw-800 mb-3">Keamanan Akun Administrator</h2>
            <form method="post" action="<?= e(base_url('admin/reports.php')) ?>" class="js-validate-form" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="change_admin_password">
                <div class="mb-3">
                    <label class="form-label" for="admCurr">Kata Sandi Saat Ini</label>
                    <input type="password" id="admCurr" name="current_password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="admNew">Kata Sandi Baru (Min. 8 Karakter)</label>
                    <input type="password" id="admNew" name="new_password" class="form-control" required minlength="8">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="admConf">Konfirmasi Kata Sandi Baru</label>
                    <input type="password" id="admConf" name="confirm_password" class="form-control" required minlength="8">
                </div>
                <button type="submit" class="btn-primary-indigo">Perbarui Kata Sandi Admin</button>
            </form>
        </div>
    </div>
</div>

<?php require VIEWS_PATH . '/layouts/admin_layout_bottom.php'; ?>
