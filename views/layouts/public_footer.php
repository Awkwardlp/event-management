</main>

<footer class="site-footer no-print">
    <div class="page-container-full">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-4 pb-5 border-bottom border-white border-opacity-10">
            <div>
                <h2 class="h2 fw-800 text-white text-uppercase mb-0" style="line-height: 1.02;" data-rb-blur="words">
                    SIAP BERGABUNG DI CONVERA 2026?
                </h2>
                <div class="font-script script-accent-gold" style="font-size: 2.8rem; margin-top: -0.22em;" data-rb-blur="words" data-rb-start-delay="180">amankan kursimu</div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-3">
                <a href="<?= e(base_url('tickets.php')) ?>" class="btn-accent px-4 py-3" data-rb-magnet>
                    PESAN TIKET SEKARANG <i class="bi bi-arrow-right"></i>
                </a>
                <a href="<?= e(base_url('contact.php')) ?>" class="btn-surface-pill px-4 py-3" data-rb-magnet>
                    HUBUNGI PANITIA
                </a>
            </div>
        </div>

        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-4 pt-4">
            <div class="d-flex flex-wrap align-items-center gap-3">
                <div class="brand-wordmark">
                    <svg width="22" height="22" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                        <path d="M16 2L28 9v14l-12 7L4 23V9l12-7z" stroke="currentColor" stroke-width="3.2" stroke-linejoin="round"/>
                        <path d="M21 12.5L16 9.5l-5 3v7l5 3 5-3" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span>CONVERA</span>
                    <span class="brand-badge">2026</span>
                </div>
                <div class="meta-inline-strip small text-white-50">
                    <span>12 Desember 2026</span>
                    <span>Auditorium Universitas Pamulang</span>
                </div>
            </div>

            <nav aria-label="Navigasi Footer" class="d-flex flex-wrap gap-4 small fw-semibold">
                <a href="<?= e(base_url('events.php')) ?>">Acara &amp; Tracks</a>
                <a href="<?= e(base_url('schedule.php')) ?>">Jadwal &amp; Pembicara</a>
                <a href="<?= e(base_url('tickets.php')) ?>">Katalog Tiket</a>
                <a href="<?= e(base_url('my-bookings.php')) ?>">Portal Peserta</a>
                <a href="<?= e(base_url('login.php')) ?>">Masuk / Admin</a>
            </nav>
        </div>

        <div class="pt-4 mt-3 border-top border-white border-opacity-10 d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 small text-white-50">
            <span>&copy; 2026 CONVERA — Seminar Nasional Teknologi</span>
            <span>Event &amp; Ticket Management Platform</span>
        </div>
    </div>
</footer>

<script>
    window.APP_BASE_URL = <?= json_encode(base_url(), JSON_UNESCAPED_SLASHES) ?>;
    window.CSRF_TOKEN = <?= json_encode(\App\Core\Session::csrfToken()) ?>;
</script>
<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="<?= e(base_url('assets/js/main.js')) ?>"></script>
<script src="<?= e(base_url('assets/js/motion.js')) ?>"></script>
<?php if (!empty($extraScripts) && is_array($extraScripts)): ?>
    <?php foreach ($extraScripts as $scriptPath): ?>
        <script src="<?= e(base_url($scriptPath)) ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
