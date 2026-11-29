<?php

declare(strict_types=1);

use App\Core\Session;

$adminTitle = $adminTitle ?? 'Dashboard Admin';
$activeMenu = $activeMenu ?? 'dashboard';
$authUser = Session::user();
$flashes = Session::pullFlashes();
$csrfToken = Session::csrfToken();

$navItems = [
    ['key' => 'dashboard',    'label' => 'Overview',          'icon' => 'bi-grid-1x2-fill',         'href' => 'admin/dashboard.php'],
    ['key' => 'events',       'label' => 'Event & Tiket',     'icon' => 'bi-calendar-event-fill',   'href' => 'admin/events.php'],
    ['key' => 'program',      'label' => 'Jadwal & Pembicara','icon' => 'bi-mic-fill',              'href' => 'admin/program.php'],
    ['key' => 'bookings',     'label' => 'Booking & Verifikasi','icon'=> 'bi-receipt-cutoff',        'href' => 'admin/bookings.php'],
    ['key' => 'participants', 'label' => 'Peserta & Tiket',   'icon' => 'bi-people-fill',           'href' => 'admin/participants.php'],
    ['key' => 'checkin',      'label' => 'Check-In QR',       'icon' => 'bi-qr-code-scan',          'href' => 'admin/checkin.php'],
    ['key' => 'reports',      'label' => 'Laporan & Setting', 'icon' => 'bi-sliders',               'href' => 'admin/reports.php'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e($csrfToken) ?>">
    <title><?= e($adminTitle) ?> — CONVERA Admin</title>
    <link rel="icon" type="image/svg+xml" href="<?= e(base_url('assets/images/favicon.svg')) ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">

    <link rel="stylesheet" href="<?= e(base_url('assets/css/tokens.css')) ?>">
    <link rel="stylesheet" href="<?= e(base_url('assets/css/base.css')) ?>">
    <link rel="stylesheet" href="<?= e(base_url('assets/css/components.css')) ?>">
    <link rel="stylesheet" href="<?= e(base_url('assets/css/admin.css')) ?>">
    <link rel="stylesheet" href="<?= e(base_url('assets/css/motion.css')) ?>">
</head>
<body>
<div class="admin-shell">
    <!-- Desktop Sidebar -->
    <aside class="admin-sidebar" aria-label="Menu Administrator">
        <a href="<?= e(base_url('index.php')) ?>" class="brand-wordmark px-2">
            <svg width="22" height="22" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                <path d="M16 2L28 9v14l-12 7L4 23V9l12-7z" stroke="currentColor" stroke-width="3.2" stroke-linejoin="round"/>
                <path d="M21 12.5L16 9.5l-5 3v7l5 3 5-3" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span>CONVERA</span>
            <span class="brand-badge">ADMIN</span>
        </a>

        <ul class="admin-nav-list">
            <?php foreach ($navItems as $item): ?>
                <li>
                    <a href="<?= e(base_url($item['href'])) ?>"
                       class="admin-nav-link <?= $activeMenu === $item['key'] ? 'is-active' : '' ?>">
                        <i class="bi <?= e($item['icon']) ?>"></i>
                        <span><?= e($item['label']) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>

        <div class="mt-auto pt-3 border-top border-white border-opacity-10">
            <a href="<?= e(base_url('index.php')) ?>" class="admin-nav-link mb-2">
                <i class="bi bi-box-arrow-up-right"></i>
                <span>Lihat Website Publik</span>
            </a>
            <form method="post" action="<?= e(base_url('logout.php')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="admin-nav-link w-100 border-0 bg-transparent text-start text-warning">
                    <i class="bi bi-box-arrow-left"></i>
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Mobile Offcanvas Sidebar -->
    <div class="offcanvas offcanvas-start text-bg-dark" tabindex="-1" id="adminOffcanvas" style="background-color: var(--color-indigo-900) !important;">
        <div class="offcanvas-header">
            <span class="brand-wordmark">CONVERA <span class="brand-badge">ADMIN</span></span>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
        </div>
        <div class="offcanvas-body">
            <ul class="admin-nav-list mt-0">
                <?php foreach ($navItems as $item): ?>
                    <li>
                        <a href="<?= e(base_url($item['href'])) ?>"
                           class="admin-nav-link <?= $activeMenu === $item['key'] ? 'is-active' : '' ?>">
                            <i class="bi <?= e($item['icon']) ?>"></i>
                            <span><?= e($item['label']) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <hr class="border-white border-opacity-10">
            <a href="<?= e(base_url('index.php')) ?>" class="admin-nav-link">
                <i class="bi bi-box-arrow-up-right"></i>
                <span>Website Publik</span>
            </a>
        </div>
    </div>

    <div class="admin-main">
        <header class="admin-topbar">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-surface-pill d-lg-none px-3 py-2" data-bs-toggle="offcanvas" data-bs-target="#adminOffcanvas" aria-label="Buka Menu Admin">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h1 class="h5 mb-0 fw-800"><?= e($adminTitle) ?></h1>
                    <small class="text-ink-400">CONVERA 2026 Management Console</small>
                </div>
            </div>
            <div class="d-flex align-items-center">
                <div class="text-end d-none d-sm-block">
                    <div class="fw-bold small"><?= e($authUser['full_name'] ?? 'Administrator') ?></div>
                    <div class="text-ink-400" style="font-size: 0.75rem;"><?= e($authUser['email'] ?? '') ?></div>
                </div>
            </div>
        </header>

        <?php if ($flashes !== []): ?>
            <div id="flashDataContainer" class="d-none"
                 data-flashes="<?= e(json_encode($flashes, JSON_UNESCAPED_UNICODE)) ?>"></div>
        <?php endif; ?>

        <main class="admin-content">
