<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Response;
use App\Core\Session;
use App\Middleware\CsrfMiddleware;
use App\Services\AuthService;

if (Session::isLoggedIn()) {
    Response::redirect('my-bookings.php');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    CsrfMiddleware::verify();

    Session::setOldInput($_POST);
    $result = (new AuthService())->registerParticipant($_POST);

    if (!$result['ok']) {
        Session::flash('error', $result['message'] ?? 'Registrasi gagal. Periksa kembali isian Anda.');
        Response::redirect('register.php');
    }

    $intended = Session::pullIntendedUrl();
    Session::flash('success', 'Registrasi berhasil! Akun peserta Anda sudah aktif.');
    if ($intended && str_contains($intended, '.php') && !str_contains($intended, 'admin/')) {
        header('Location: ' . $intended, true, 302);
        exit;
    }
    Response::redirect('tickets.php');
}

$old = Session::pullOldInput();
$pageTitle = 'Daftar Peserta — CONVERA 2026';
require VIEWS_PATH . '/layouts/public_header.php';
?>

<section class="page-hero-curved">
    <div class="page-container-full">
        <div class="breadcrumb-micro">
            <a href="<?= e(base_url('index.php')) ?>">BERANDA</a> / REGISTRASI PESERTA
        </div>
        <h1 class="page-hero-title">
            <span class="page-hero-main" data-rb-blur="words" data-rb-trigger="load" data-rb-delay="75">BERGABUNG DI</span>
            <span class="page-hero-script page-hero-script--bottom" data-rb-blur="words" data-rb-trigger="load" data-rb-start-delay="160">CONVERA 2026</span>
        </h1>
    </div>
</section>

<section class="page-container-full">
    <div class="card-overlap card-overlap--medium">
        <div class="card-editorial-header">
            <h2 class="card-editorial-title">
                <span class="line-bold">LENGKAPI DATA PESERTA</span>
                <span class="line-light">UNTUK AKSES E-TICKET &amp; SERTIFIKAT RESMI</span>
            </h2>
        </div>

        <div class="card-reveal-body">
        <form method="post" action="<?= e(base_url('register.php')) ?>" class="js-validate-form form-editorial" novalidate>
            <?= csrf_field() ?>

            <div class="mb-4">
                <div class="form-label mb-2">Kategori Peserta *</div>
                <?php $selectedType = $old['participant_type'] ?? 'mahasiswa'; ?>
                <?php
                    $participantTypes = [
                        'mahasiswa'   => 'Mahasiswa',
                        'akademisi'   => 'Dosen / Peneliti',
                        'profesional' => 'Profesional / Engineer',
                        'umum'        => 'Umum',
                    ];
                ?>
                <div class="choice-pill-group">
                    <?php foreach ($participantTypes as $typeVal => $typeLabel): ?>
                        <?php $radioId = 'regType_' . $typeVal; ?>
                        <input type="radio"
                               id="<?= e($radioId) ?>"
                               name="participant_type"
                               value="<?= e($typeVal) ?>"
                               class="choice-pill-input"
                               <?= $selectedType === $typeVal ? 'checked' : '' ?>
                               required>
                        <label for="<?= e($radioId) ?>" class="choice-pill-label"><?= e($typeLabel) ?></label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-md-6">
                    <label for="regFullName" class="form-label">Nama Lengkap *</label>
                    <input type="text" id="regFullName" name="full_name" class="form-control"
                           value="<?= e($old['full_name'] ?? '') ?>" required minlength="3" placeholder="Nama lengkap sesuai identitas">
                    <div class="invalid-feedback">Nama minimal 3 karakter.</div>
                </div>

                <div class="col-md-6">
                    <label for="regEmail" class="form-label">Alamat Email *</label>
                    <input type="email" id="regEmail" name="email" class="form-control"
                           value="<?= e($old['email'] ?? '') ?>" required placeholder="nama@email.com">
                    <div class="invalid-feedback">Format email tidak valid.</div>
                </div>

                <div class="col-md-4">
                    <label for="regPhone" class="form-label">Nomor WhatsApp / HP *</label>
                    <input type="tel" id="regPhone" name="phone" data-rule="phone" class="form-control"
                           value="<?= e($old['phone'] ?? '') ?>" required placeholder="081234567890">
                    <div class="invalid-feedback">Masukkan nomor HP Indonesia yang valid (08xx).</div>
                </div>

                <div class="col-md-5">
                    <label for="regInstitution" class="form-label">Instansi / Kampus / Perusahaan</label>
                    <input type="text" id="regInstitution" name="institution" class="form-control"
                           value="<?= e($old['institution'] ?? '') ?>" placeholder="Universitas Pamulang / Perusahaan">
                </div>

                <div class="col-md-3">
                    <label for="regCity" class="form-label">Kota Domisili</label>
                    <input type="text" id="regCity" name="city" class="form-control"
                           value="<?= e($old['city'] ?? '') ?>" placeholder="Tangerang Selatan">
                </div>

                <div class="col-md-6">
                    <label for="regPassword" class="form-label">Kata Sandi (Min. 8 Karakter) *</label>
                    <div class="input-group">
                        <input type="password" id="regPassword" name="password" class="form-control" required minlength="8" placeholder="Minimal 8 karakter">
                        <button type="button" data-toggle-password="regPassword" aria-label="Tampilkan sandi">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    <div class="invalid-feedback">Kata sandi minimal 8 karakter.</div>
                </div>

                <div class="col-md-6">
                    <label for="regPasswordConfirm" class="form-label">Konfirmasi Kata Sandi *</label>
                    <div class="input-group">
                        <input type="password" id="regPasswordConfirm" name="password_confirmation" class="form-control" required minlength="8" placeholder="Ulangi kata sandi">
                        <button type="button" data-toggle-password="regPasswordConfirm" aria-label="Tampilkan konfirmasi">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mt-4 pt-2">
                <button type="submit" class="btn-primary-indigo px-4 py-3">
                    DAFTAR &amp; LANJUTKAN <i class="bi bi-arrow-right"></i>
                </button>
                <div class="small text-ink-600">
                    Sudah memiliki akun? <a href="<?= e(base_url('login.php')) ?>" class="fw-bold">Masuk di sini</a>
                </div>
            </div>
        </form>

        <div class="meta-inline-strip justify-content-center small text-ink-400 mt-4 pt-4 border-top">
            <span><i class="bi bi-check-circle-fill text-primary me-1"></i>Tiket Mahasiswa, Regular &amp; VIP</span>
            <span><i class="bi bi-check-circle-fill text-primary me-1"></i>E-Ticket QR Resmi</span>
            <span><i class="bi bi-check-circle-fill text-primary me-1"></i>Riwayat Transaksi Terpadu</span>
        </div>
        </div>
    </div>
</section>

<?php require VIEWS_PATH . '/layouts/public_footer.php'; ?>
