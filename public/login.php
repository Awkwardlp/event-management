<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Config\Env;
use App\Core\Response;
use App\Core\Session;
use App\Middleware\CsrfMiddleware;
use App\Services\AuthService;

if (Session::isLoggedIn()) {
    Response::redirect(Session::hasRole('admin') ? 'admin/dashboard.php' : 'my-bookings.php');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    CsrfMiddleware::verify();

    $email = (string) ($_POST['email'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    Session::setOldInput(['email' => $email]);

    $result = (new AuthService())->attemptLogin($email, $password);
    if (!$result['ok']) {
        Session::flash('error', $result['message']);
        Response::redirect('login.php');
    }

    $user = $result['user'];
    if ($user['role_slug'] === 'admin') {
        Session::pullIntendedUrl();
        Session::flash('success', 'Selamat datang di Admin Console CONVERA 2026.');
        Response::redirect('admin/dashboard.php');
    }

    $intended = Session::pullIntendedUrl();
    Session::flash('success', 'Berhasil masuk! Selamat datang, ' . $user['full_name'] . '.');
    if ($intended && str_contains($intended, '.php') && !str_contains($intended, 'admin/')) {
        header('Location: ' . $intended, true, 302);
        exit;
    }
    Response::redirect('my-bookings.php');
}

$old = Session::pullOldInput();
$pageTitle = 'Masuk Akun — CONVERA 2026';
require VIEWS_PATH . '/layouts/public_header.php';
?>

<section class="page-hero-curved">
    <div class="page-container-full">
        <div class="breadcrumb-micro">
            <a href="<?= e(base_url('index.php')) ?>">BERANDA</a> / MASUK AKUN
        </div>
        <h1 class="page-hero-title">
            <span class="page-hero-main" data-rb-blur="words" data-rb-trigger="load" data-rb-delay="75">MASUK KE</span>
            <span class="page-hero-script page-hero-script--bottom" data-rb-blur="words" data-rb-trigger="load" data-rb-start-delay="160">Portal CONVERA</span>
        </h1>
    </div>
</section>

<section class="page-container-full">
    <div class="card-overlap card-overlap--narrow">
        <div class="card-editorial-header">
            <h2 class="card-editorial-title">
                <span class="line-bold">MASUK KE AKUN ANDA</span>
                <span class="line-light">AKSES E-TICKET &amp; PEMESANAN</span>
            </h2>
            <p class="small text-ink-600 mt-2 mb-0">
                Gunakan email peserta atau administrator yang terdaftar di CONVERA 2026.
            </p>
        </div>

        <div class="card-reveal-body">
        <form method="post" action="<?= e(base_url('login.php')) ?>" class="js-validate-form form-editorial" novalidate>
            <?= csrf_field() ?>

            <div class="row g-4 mb-4">
                <div class="col-md-6">
                    <label for="loginEmail" class="form-label">Alamat Email *</label>
                    <input type="email" id="loginEmail" name="email" class="form-control"
                           value="<?= e($old['email'] ?? '') ?>" required placeholder="nama@email.com">
                    <div class="invalid-feedback">Masukkan alamat email yang valid.</div>
                </div>

                <div class="col-md-6">
                    <label for="loginPassword" class="form-label">Kata Sandi *</label>
                    <div class="input-group">
                        <input type="password" id="loginPassword" name="password" class="form-control" required minlength="6" placeholder="Masukkan kata sandi">
                        <button type="button" data-toggle-password="loginPassword" aria-label="Tampilkan sandi">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    <div class="invalid-feedback">Kata sandi wajib diisi.</div>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pt-2">
                <button type="submit" class="btn-primary-indigo px-4 py-3">
                    MASUK SEKARANG <i class="bi bi-arrow-right"></i>
                </button>
                <div class="small text-ink-600">
                    Belum punya akun?
                    <a href="<?= e(base_url('register.php')) ?>" class="fw-bold">Daftar Peserta Baru</a>
                </div>
            </div>
        </form>

        <?php if (Env::get('APP_ENV', 'local') === 'local'): ?>
            <div class="mt-4 pt-4 border-top">
                <div class="eyebrow-micro text-ink-400 mb-2">AKUN DEMO PENGUJIAN (LOCAL ENV)</div>
                <div class="d-flex flex-wrap gap-3 small text-ink-600">
                    <div><strong>Peserta:</strong> <span class="font-mono text-ink-900">peserta@convera.id</span> / <span class="font-mono">Peserta!2026</span></div>
                    <div><strong>Admin:</strong> <span class="font-mono text-ink-900">admin@convera.id</span> / <span class="font-mono">AdminConvera!2026</span></div>
                </div>
            </div>
        <?php endif; ?>
        </div>
    </div>
</section>

<?php require VIEWS_PATH . '/layouts/public_footer.php'; ?>
