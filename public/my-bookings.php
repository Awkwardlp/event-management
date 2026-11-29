<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Repositories\BookingRepository;
use App\Repositories\UserRepository;
use App\Services\BookingService;

AuthMiddleware::handle();

if (Session::hasRole('admin')) {
    Response::redirect('admin/dashboard.php');
}

(new BookingService())->releaseExpiredBookings();

$sessionUser = Session::user();
$userId = (int) $sessionUser['id'];
$userRepo = new UserRepository();
$bookingRepo = new BookingRepository();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    CsrfMiddleware::verify();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'update_profile') {
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $institution = trim((string) ($_POST['institution'] ?? ''));
        $type = (string) ($_POST['participant_type'] ?? 'umum');
        $city = trim((string) ($_POST['city'] ?? ''));

        $v = (new Validator())
            ->required('full_name', $fullName, 'Nama Lengkap')
            ->minLength('full_name', $fullName, 3, 'Nama Lengkap')
            ->required('phone', $phone, 'Nomor WhatsApp/HP')
            ->indonesianPhone('phone', $phone, 'Nomor WhatsApp/HP')
            ->inArray('participant_type', $type, ['mahasiswa', 'akademisi', 'profesional', 'umum'], 'Kategori');

        if ($v->fails()) {
            Session::flash('error', $v->firstError() ?? 'Data profil tidak valid.');
            Response::redirect('my-bookings.php#profileTab');
        }

        $userRepo->updateProfile($userId, [
            'full_name'        => $fullName,
            'phone'            => $phone,
            'institution'      => $institution,
            'participant_type' => $type,
            'city'             => $city,
        ]);

        $updated = $userRepo->findById($userId);
        if ($updated) {
            Session::setUser($updated);
        }

        Session::flash('success', 'Profil peserta berhasil diperbarui.');
        Response::redirect('my-bookings.php');
    }

    if ($action === 'update_password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $newPass = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        $dbUser = $userRepo->findById($userId);
        if (!$dbUser || !password_verify($current, (string) $dbUser['password_hash'])) {
            Session::flash('error', 'Kata sandi saat ini tidak sesuai.');
            Response::redirect('my-bookings.php');
        }

        $v = (new Validator())
            ->minLength('new_password', $newPass, 8, 'Kata Sandi Baru')
            ->matches('confirm_password', $confirm, $newPass, 'Konfirmasi Kata Sandi');

        if ($v->fails()) {
            Session::flash('error', $v->firstError() ?? 'Kata sandi baru tidak valid.');
            Response::redirect('my-bookings.php');
        }

        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
        $userRepo->updatePassword($userId, password_hash($newPass, $algo));
        Session::flash('success', 'Kata sandi berhasil diperbarui.');
        Response::redirect('my-bookings.php');
    }
}

$profile = $userRepo->findById($userId);
$myBookings = $bookingRepo->getByUser($userId);

$pageTitle = 'Portal & Riwayat Tiket Saya — CONVERA 2026';
require VIEWS_PATH . '/layouts/public_header.php';
?>

<section class="page-hero-curved">
    <div class="page-container-full">
        <div class="breadcrumb-micro">
            <a href="<?= e(base_url('index.php')) ?>">BERANDA</a> / PORTAL PESERTA
        </div>
        <h1 class="page-hero-title">
            <span class="page-hero-main" data-rb-blur="words" data-rb-trigger="load" data-rb-delay="75">HALO,</span>
            <span class="page-hero-script page-hero-script--bottom" data-rb-blur="words" data-rb-trigger="load" data-rb-start-delay="160"><?= e(explode(' ', (string) ($profile['full_name'] ?? 'Peserta'))[0]) ?></span>
        </h1>
    </div>
</section>

<section class="page-container-full">
    <div class="card-overlap card-overlap--wide">
        <ul class="nav nav-pills gap-2 mb-4 pb-3 border-bottom" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="btn-primary-indigo" data-bs-toggle="pill" data-bs-target="#bookingsPane" type="button">
                    <i class="bi bi-ticket-perforated"></i> Riwayat Pemesanan (<?= count($myBookings) ?>)
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="btn-outline-slate" data-bs-toggle="pill" data-bs-target="#profilePane" type="button">
                    <i class="bi bi-person-gear"></i> Profil &amp; Keamanan
                </button>
            </li>
            <li class="ms-auto">
                <a href="<?= e(base_url('booking.php')) ?>" class="btn-accent">
                    <i class="bi bi-plus-circle"></i> Pesan Tiket Baru
                </a>
            </li>
        </ul>

        <div class="tab-content">
            <!-- Bookings List -->
            <div class="tab-pane fade show active" id="bookingsPane">
                <?php if ($myBookings === []): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-ticket-detailed fs-1 text-ink-400"></i>
                        <h2 class="h5 fw-800 mt-3">Belum Ada Pemesanan Tiket</h2>
                        <p class="small text-ink-600 mb-4">Pilih kategori tiket CONVERA 2026 atau workshop teknis untuk memulai.</p>
                        <a href="<?= e(base_url('tickets.php')) ?>" class="btn-accent">Jelajahi Katalog Tiket</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table-editorial">
                            <thead>
                                <tr>
                                    <th>Kode Booking</th>
                                    <th>Acara</th>
                                    <th>Qty &amp; Total</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($myBookings as $b): ?>
                                    <?php $meta = booking_status_meta((string) $b['booking_status']); ?>
                                    <tr>
                                        <td>
                                            <div class="font-mono fw-bold"><?= e($b['booking_code']) ?></div>
                                            <div class="small text-ink-400"><?= e(date('d M Y H:i', strtotime((string) $b['created_at']))) ?></div>
                                        </td>
                                        <td>
                                            <div class="fw-bold"><?= e($b['event_title']) ?></div>
                                            <div class="meta-inline-strip small text-ink-600">
                                                <span><?= e(format_tanggal_id((string) $b['event_date'])) ?></span>
                                                <span><?= e($b['venue_name']) ?></span>
                                            </div>
                                            <?php if ($b['latest_payment_status'] === 'rejected' && !empty($b['latest_admin_notes'])): ?>
                                                <div class="small text-danger mt-1">
                                                    <i class="bi bi-exclamation-circle"></i> Ditolak: <?= e($b['latest_admin_notes']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="fw-bold"><?= (int) $b['total_tickets'] ?> Tiket</div>
                                            <div class="font-mono small text-primary fw-bold"><?= e(format_rupiah($b['total_amount'])) ?></div>
                                        </td>
                                        <td>
                                            <span class="badge-pill <?= e($meta['class']) ?>"><?= e($meta['label']) ?></span>
                                        </td>
                                        <td class="text-end">
                                            <?php if ($b['booking_status'] === 'confirmed'): ?>
                                                <a href="<?= e(base_url('eticket.php?code=' . urlencode((string) $b['booking_code']))) ?>" class="btn-primary-indigo btn-sm">
                                                    <i class="bi bi-qr-code"></i> E-Ticket
                                                </a>
                                            <?php else: ?>
                                                <a href="<?= e(base_url('payment.php?code=' . urlencode((string) $b['booking_code']))) ?>" class="btn-primary-indigo btn-sm">
                                                    <?= $b['booking_status'] === 'pending_payment' ? 'Bayar / Simulasi' : 'Lihat Status' ?>
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Profile Tab -->
            <div class="tab-pane fade" id="profilePane">
                <div class="row g-4">
                    <div class="col-lg-7">
                        <h3 class="h5 fw-800 mb-3">Edit Informasi Peserta</h3>
                        <form method="post" action="<?= e(base_url('my-bookings.php')) ?>" class="js-validate-form" novalidate>
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="update_profile">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="profName" class="form-label">Nama Lengkap</label>
                                    <input type="text" id="profName" name="full_name" class="form-control" value="<?= e($profile['full_name'] ?? '') ?>" required minlength="3">
                                </div>
                                <div class="col-md-6">
                                    <label for="profEmail" class="form-label">Email (Tetap)</label>
                                    <input type="email" id="profEmail" class="form-control bg-light" value="<?= e($profile['email'] ?? '') ?>" disabled>
                                </div>
                                <div class="col-md-6">
                                    <label for="profPhone" class="form-label">Nomor WhatsApp/HP</label>
                                    <input type="tel" id="profPhone" name="phone" data-rule="phone" class="form-control" value="<?= e($profile['phone'] ?? '') ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="profType" class="form-label">Kategori</label>
                                    <select id="profType" name="participant_type" class="form-select">
                                        <?php $pt = $profile['participant_type'] ?? 'umum'; ?>
                                        <option value="mahasiswa" <?= $pt === 'mahasiswa' ? 'selected' : '' ?>>Mahasiswa</option>
                                        <option value="akademisi" <?= $pt === 'akademisi' ? 'selected' : '' ?>>Akademisi</option>
                                        <option value="profesional" <?= $pt === 'profesional' ? 'selected' : '' ?>>Profesional</option>
                                        <option value="umum" <?= $pt === 'umum' ? 'selected' : '' ?>>Umum</option>
                                    </select>
                                </div>
                                <div class="col-md-7">
                                    <label for="profInst" class="form-label">Instansi / Kampus</label>
                                    <input type="text" id="profInst" name="institution" class="form-control" value="<?= e($profile['institution'] ?? '') ?>">
                                </div>
                                <div class="col-md-5">
                                    <label for="profCity" class="form-label">Kota</label>
                                    <input type="text" id="profCity" name="city" class="form-control" value="<?= e($profile['city'] ?? '') ?>">
                                </div>
                            </div>
                            <button type="submit" class="btn-primary-indigo mt-3">Simpan Profil</button>
                        </form>
                    </div>

                    <div class="col-lg-5">
                        <h3 class="h5 fw-800 mb-3">Ubah Kata Sandi</h3>
                        <form method="post" action="<?= e(base_url('my-bookings.php')) ?>" class="js-validate-form" novalidate>
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="update_password">
                            <div class="mb-3">
                                <label for="currPass" class="form-label">Kata Sandi Saat Ini</label>
                                <input type="password" id="currPass" name="current_password" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label for="newPass" class="form-label">Kata Sandi Baru</label>
                                <input type="password" id="newPass" name="new_password" class="form-control" required minlength="8">
                            </div>
                            <div class="mb-3">
                                <label for="confPass" class="form-label">Konfirmasi Kata Sandi Baru</label>
                                <input type="password" id="confPass" name="confirm_password" class="form-control" required minlength="8">
                            </div>
                            <button type="submit" class="btn-outline-slate">Perbarui Kata Sandi</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require VIEWS_PATH . '/layouts/public_footer.php'; ?>
