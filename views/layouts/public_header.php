<?php

declare(strict_types=1);

use App\Core\Session;

$pageTitle = $pageTitle ?? 'CONVERA 2026 — Seminar Nasional Teknologi';
$pageDescription = $pageDescription ?? 'Platform resmi pengelolaan acara, pemesanan tiket, jadwal seminar, dan E-Ticket QR CONVERA 2026.';
$authUser = Session::user();
$flashes = Session::pullFlashes();
$csrfToken = Session::csrfToken();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e($pageDescription) ?>">
    <meta name="csrf-token" content="<?= e($csrfToken) ?>">
    <title><?= e($pageTitle) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e(base_url('assets/images/favicon.svg')) ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Covered+By+Your+Grace&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">

    <link rel="stylesheet" href="<?= e(base_url('assets/css/tokens.css')) ?>">
    <link rel="stylesheet" href="<?= e(base_url('assets/css/base.css')) ?>">
    <link rel="stylesheet" href="<?= e(base_url('assets/css/components.css')) ?>">
    <link rel="stylesheet" href="<?= e(base_url('assets/css/public.css')) ?>">
    <link rel="stylesheet" href="<?= e(base_url('assets/css/motion.css')) ?>">
</head>
<body>
<a href="#main-content" class="skip-link">Lewati ke konten utama</a>

<header class="site-navbar no-print" id="siteNavbar">
    <div class="site-navbar-blur" aria-hidden="true">
        <span class="blur-slice blur-slice-1"></span>
        <span class="blur-slice blur-slice-2"></span>
        <span class="blur-slice blur-slice-3"></span>
        <span class="blur-slice blur-slice-4"></span>
        <span class="blur-slice blur-slice-5"></span>
        <span class="blur-slice blur-slice-6"></span>
    </div>
    <div class="site-navbar-inner">
        <div class="nav-left-cluster">
            <button type="button" class="btn-surface-pill btn-menu-toggle" id="btnMenuToggle" aria-expanded="false" aria-controls="navOverlay" aria-label="Buka Menu">
                <span class="menu-toggle-lines" aria-hidden="true">
                    <span class="line line-1"></span>
                    <span class="line line-2"></span>
                    <span class="line line-3"></span>
                </span>
                <span class="menu-toggle-text">
                    <span class="label-menu">MENU</span>
                    <span class="label-close" aria-hidden="true">CLOSE</span>
                </span>
            </button>

            <div class="nav-auth-inline">
                <?php if ($authUser): ?>
                    <form method="post" action="<?= e(base_url('logout.php')) ?>" class="m-0">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn-surface-pill btn-nav-auth btn-nav-auth--logout">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M10 3a1 1 0 0 0-1 1v3h2V5h7v14h-7v-2H9v3a1 1 0 0 0 1 1h9a1 1 0 0 0 1-1V4a1 1 0 0 0-1-1h-9Zm-1.7 5.3-3.3 3a1 1 0 0 0 0 1.4l3.3 3 1.4-1.4L8.2 13H15v-2H8.2l1.5-1.3-1.4-1.4Z"/>
                            </svg>
                            <span>KELUAR</span>
                        </button>
                    </form>
                <?php else: ?>
                    <a href="<?= e(base_url('login.php')) ?>" class="btn-surface-pill btn-nav-auth">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M12 2a5 5 0 1 1 0 10 5 5 0 0 1 0-10Zm-7.5 18.25C4.5 16.91 7.86 15 12 15s7.5 1.91 7.5 5.25V22h-15v-1.75Z"/>
                        </svg>
                        <span>MASUK / DAFTAR</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <a href="<?= e(base_url('index.php')) ?>" class="brand-wordmark" aria-label="CONVERA 2026 Beranda">
            <svg width="24" height="24" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                <path d="M16 2L28 9v14l-12 7L4 23V9l12-7z" stroke="currentColor" stroke-width="3.2" stroke-linejoin="round"/>
                <path d="M21 12.5L16 9.5l-5 3v7l5 3 5-3" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span>CONVERA</span>
            <span class="brand-badge">2026</span>
        </a>

        <div class="d-flex align-items-center">
            <?php if ($authUser): ?>
                <?php if ($authUser['role_slug'] === 'admin'): ?>
                    <a href="<?= e(base_url('admin/dashboard.php')) ?>" class="btn-accent" data-rb-magnet>
                        ADMIN PANEL
                    </a>
                <?php else: ?>
                    <a href="<?= e(base_url('my-bookings.php')) ?>" class="btn-accent" data-rb-magnet>
                        TIKET SAYA
                    </a>
                <?php endif; ?>
            <?php else: ?>
                <a href="<?= e(base_url('tickets.php')) ?>" class="btn-accent" data-rb-magnet>
                    PESAN TIKET
                </a>
            <?php endif; ?>
        </div>
    </div>
</header>

<!-- Fullscreen Navigation Overlay (Ref 2 — Uses Unified Navbar Above) -->
<nav class="nav-overlay no-print" id="navOverlay" aria-label="Navigasi Utama" aria-hidden="true">

    <div class="nav-overlay-body page-container-full">
        <div class="row align-items-center g-4 w-100 mx-0">
            <div class="col-md-6 col-lg-5 offset-lg-1">
                <ul class="nav-overlay-list">
                    <li style="--nav-i: 0;">
                        <a href="<?= e(base_url('index.php')) ?>" class="nav-overlay-link">
                            <span class="nav-link-icon" aria-hidden="true">
                                <svg width="28" height="28" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M12.71 2.29a1 1 0 0 0-1.42 0l-9 9A1 1 0 0 0 3 13h1v7a2 2 0 0 0 2 2h4v-6h4v6h4a2 2 0 0 0 2-2v-7h1a1 1 0 0 0 .71-1.71l-9-9Z"/>
                                </svg>
                            </span>
                            <span class="nav-link-label">Beranda</span>
                        </a>
                    </li>
                    <li style="--nav-i: 1;">
                        <a href="<?= e(base_url('events.php')) ?>" class="nav-overlay-link">
                            <span class="nav-link-icon" aria-hidden="true">
                                <svg width="28" height="28" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M3 5a2 2 0 0 1 2-2h4.17a2 2 0 0 1 1.42.59l1.41 1.41H19a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5Z"/>
                                </svg>
                            </span>
                            <span class="nav-link-label">Acara &amp; Tracks</span>
                        </a>
                    </li>
                    <li style="--nav-i: 2;">
                        <a href="<?= e(base_url('tickets.php')) ?>" class="nav-overlay-link">
                            <span class="nav-link-icon" aria-hidden="true">
                                <svg width="28" height="28" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M4 3a1 1 0 0 0-1 1v16l2.5-1.5L8 20l2.5-1.5L13 20l2.5-1.5L18 20l3 1V4a1 1 0 0 0-1-1H4Zm4 4h8v2H8V7Zm0 4h8v2H8v-2Zm0 4h5v2H8v-2Z"/>
                                </svg>
                            </span>
                            <span class="nav-link-label">Katalog Tiket</span>
                        </a>
                    </li>
                    <li style="--nav-i: 3;">
                        <a href="<?= e(base_url('schedule.php')) ?>" class="nav-overlay-link">
                            <span class="nav-link-icon" aria-hidden="true">
                                <svg width="28" height="28" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M4 4a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h3v3l4.5-3H20a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2H4Zm3 5h10v2H7V9Zm0 4h7v2H7v-2Z"/>
                                </svg>
                            </span>
                            <span class="nav-link-label">Jadwal &amp; Pembicara</span>
                        </a>
                    </li>
                    <li style="--nav-i: 4;">
                        <?php if ($authUser && $authUser['role_slug'] === 'admin'): ?>
                            <a href="<?= e(base_url('admin/dashboard.php')) ?>" class="nav-overlay-link">
                                <span class="nav-link-icon" aria-hidden="true">
                                    <svg width="28" height="28" viewBox="0 0 24 24" fill="currentColor">
                                        <path d="M12 2 4 5v6.09c0 5.05 3.41 9.76 8 10.91 4.59-1.15 8-5.86 8-10.91V5l-8-3Z"/>
                                    </svg>
                                </span>
                                <span class="nav-link-label">Admin Dashboard</span>
                            </a>
                        <?php else: ?>
                            <a href="<?= e(base_url('my-bookings.php')) ?>" class="nav-overlay-link">
                                <span class="nav-link-icon" aria-hidden="true">
                                    <svg width="28" height="28" viewBox="0 0 24 24" fill="currentColor">
                                        <path d="M2 7a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v3a2 2 0 1 0 0 4v3a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-3a2 2 0 1 0 0-4V7Z"/>
                                    </svg>
                                </span>
                                <span class="nav-link-label"><?= $authUser ? 'Tiket Saya' : 'Cek E-Tiket' ?></span>
                            </a>
                        <?php endif; ?>
                    </li>
                    <li style="--nav-i: 5;">
                        <a href="<?= e(base_url('contact.php')) ?>" class="nav-overlay-link">
                            <span class="nav-link-icon" aria-hidden="true">
                                <svg width="28" height="28" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M6 2a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H6Zm6 5a3 3 0 1 1 0 6 3 3 0 0 1 0-6Zm-4.5 9.75c0-1.66 2.02-2.75 4.5-2.75s4.5 1.09 4.5 2.75V18h-9v-1.25Z"/>
                                </svg>
                            </span>
                            <span class="nav-link-label">Kontak &amp; Venue</span>
                        </a>
                    </li>
                </ul>
            </div>

            <div class="col-md-6 col-lg-6 d-none d-md-flex justify-content-end align-items-end">
                <div class="nav-overlay-visual">
                    <img src="<?= e(base_url('assets/images/menu-guest.png')) ?>" alt="Ilustrasi peserta memesan tiket CONVERA 2026" class="nav-overlay-guest-img">
                </div>
            </div>
        </div>
    </div>
</nav>

<?php if ($flashes !== []): ?>
    <div id="flashDataContainer" class="d-none"
         data-flashes="<?= e(json_encode($flashes, JSON_UNESCAPED_UNICODE)) ?>"></div>
<?php endif; ?>

<main id="main-content">
