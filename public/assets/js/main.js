'use strict';

/**
 * CONVERA 2026 — Core UI Utilities (Vanilla JS ES6+)
 */
function formatRupiah(amount) {
    const number = Number(amount) || 0;
    return 'Rp ' + number.toLocaleString('id-ID');
}

function showSweetToast(type, message) {
    if (typeof Swal === 'undefined') {
        return;
    }

    let iconType = 'info';
    let titleText = 'Informasi';

    switch (type) {
        case 'success':
            iconType = 'success';
            titleText = 'Berhasil';
            break;
        case 'error':
        case 'danger':
            iconType = 'error';
            titleText = 'Terjadi Kendala';
            break;
        case 'warning':
            iconType = 'warning';
            titleText = 'Perhatian';
            break;
        default:
            iconType = 'info';
            titleText = 'Informasi';
            break;
    }

    Swal.fire({
        icon: iconType,
        title: titleText,
        text: message,
        confirmButtonText: 'Mengerti',
        confirmButtonColor: '#3F359A'
    });
}

function initFlashMessages() {
    const container = document.getElementById('flashDataContainer');
    if (!container) {
        return;
    }

    try {
        const flashes = JSON.parse(container.getAttribute('data-flashes') || '{}');
        const keys = Object.keys(flashes);
        if (keys.length > 0) {
            const firstType = keys[0];
            showSweetToast(firstType, flashes[firstType]);
        }
    } catch (err) {
        console.error('Failed parsing flash messages:', err);
    }
}

function initOverlayNavigation() {
    const overlay = document.getElementById('navOverlay');
    const toggleBtn = document.getElementById('btnMenuToggle');
    const navbar = document.getElementById('siteNavbar');

    if (!overlay || !toggleBtn) {
        return;
    }

    const labelMenu = toggleBtn.querySelector('.label-menu');
    const labelClose = toggleBtn.querySelector('.label-close');
    const prefersReducedMotion = window.matchMedia &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let closeTimer = 0;

    function syncButtonState(isOpen) {
        toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        toggleBtn.setAttribute('aria-label', isOpen ? 'Tutup Menu' : 'Buka Menu');
        if (labelMenu) {
            labelMenu.setAttribute('aria-hidden', isOpen ? 'true' : 'false');
        }
        if (labelClose) {
            labelClose.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
        }
        if (navbar) {
            navbar.classList.toggle('is-menu-open', isOpen);
        }
    }

    function openMenu() {
        if (closeTimer) {
            window.clearTimeout(closeTimer);
            closeTimer = 0;
        }
        overlay.classList.remove('is-closing');
        void overlay.offsetWidth;
        overlay.classList.add('is-open');
        overlay.setAttribute('aria-hidden', 'false');
        syncButtonState(true);
        document.body.style.overflow = 'hidden';
    }

    function closeMenu() {
        if (!overlay.classList.contains('is-open') && !overlay.classList.contains('is-closing')) {
            return;
        }
        if (closeTimer) {
            window.clearTimeout(closeTimer);
            closeTimer = 0;
        }

        overlay.classList.remove('is-open');
        overlay.setAttribute('aria-hidden', 'true');
        syncButtonState(false);

        if (prefersReducedMotion) {
            overlay.classList.remove('is-closing');
            document.body.style.overflow = '';
            return;
        }

        overlay.classList.add('is-closing');
        closeTimer = window.setTimeout(function () {
            overlay.classList.remove('is-closing');
            document.body.style.overflow = '';
            closeTimer = 0;
        }, 320);
    }

    toggleBtn.addEventListener('click', function () {
        if (overlay.classList.contains('is-open')) {
            closeMenu();
        } else {
            openMenu();
        }
    });

    overlay.querySelectorAll('a[href]').forEach(function (link) {
        link.addEventListener('click', function () {
            if (link.getAttribute('href').charAt(0) === '#') {
                closeMenu();
            }
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && overlay.classList.contains('is-open')) {
            closeMenu();
            toggleBtn.focus();
        }
    });
}

function initCopyButtons() {
    const buttons = document.querySelectorAll('[data-copy-text]');
    buttons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const text = btn.getAttribute('data-copy-text') || '';
            if (!text) {
                return;
            }
            navigator.clipboard.writeText(text).then(function () {
                const original = btn.innerHTML;
                btn.innerHTML = '<i class="bi bi-check2"></i> Tersalin';
                setTimeout(function () {
                    btn.innerHTML = original;
                }, 1800);
            });
        });
    });
}

function initPasswordToggles() {
    const toggles = document.querySelectorAll('[data-toggle-password]');
    toggles.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const targetId = btn.getAttribute('data-toggle-password');
            const input = document.getElementById(targetId);
            if (!input) {
                return;
            }
            if (input.type === 'password') {
                input.type = 'text';
                btn.innerHTML = '<i class="bi bi-eye-slash"></i>';
            } else {
                input.type = 'password';
                btn.innerHTML = '<i class="bi bi-eye"></i>';
            }
        });
    });
}

function initConfirmSubmitForms() {
    const forms = document.querySelectorAll('form[data-confirm-message]');
    forms.forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (form.dataset.confirmed === '1') {
                return;
            }
            event.preventDefault();
            const message = form.getAttribute('data-confirm-message') || 'Lanjutkan tindakan ini?';
            const confirmText = form.getAttribute('data-confirm-btn') || 'Ya, Lanjutkan';

            if (typeof Swal === 'undefined') {
                if (window.confirm(message)) {
                    form.dataset.confirmed = '1';
                    form.submit();
                }
                return;
            }

            Swal.fire({
                icon: 'question',
                title: 'Konfirmasi Tindakan',
                text: message,
                showCancelButton: true,
                confirmButtonText: confirmText,
                cancelButtonText: 'Batal',
                confirmButtonColor: '#3F359A',
                cancelButtonColor: '#64748B'
            }).then(function (res) {
                if (res.isConfirmed) {
                    form.dataset.confirmed = '1';
                    form.submit();
                }
            });
        });
    });
}

function initClientFormValidation() {
    const forms = document.querySelectorAll('form.js-validate-form');
    forms.forEach(function (form) {
        form.addEventListener('submit', function (event) {
            let valid = true;
            const fields = form.querySelectorAll('input[required], select[required], textarea[required]');

            fields.forEach(function (field) {
                const val = field.value.trim();
                let fieldValid = val !== '';

                if (fieldValid && field.type === 'email') {
                    fieldValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val);
                }
                if (fieldValid && field.dataset.rule === 'phone') {
                    const clean = val.replace(/[\s\-\(\)]+/g, '');
                    fieldValid = /^(?:\+62|62|0)8[1-9][0-9]{6,11}$/.test(clean);
                }
                if (fieldValid && field.minLength > 0 && val.length < field.minLength) {
                    fieldValid = false;
                }

                if (!fieldValid) {
                    field.classList.add('is-invalid');
                    valid = false;
                } else {
                    field.classList.remove('is-invalid');
                }
            });

            if (!valid) {
                event.preventDefault();
                showSweetToast('warning', 'Harap periksa kembali kolom formulir yang ditandai merah.');
            }
        });
    });
}

function initNavbarAdaptiveTheme() {
    const navbar = document.getElementById('siteNavbar');
    if (!navbar) {
        return;
    }

    const darkSections = document.querySelectorAll(
        '.hero-stage, #partnerLoopSection, .page-hero-curved, .site-footer, .error-watermark-bg, .artboard-navy, .artboard-charcoal, .card-violet-highlight, .price-tier-card--featured, [data-navbar-dark]'
    );
    if (!darkSections.length) {
        navbar.classList.add('is-over-light');
        return;
    }

    let rafPending = false;
    function syncContrast() {
        rafPending = false;
        const probeX = window.innerWidth * 0.5;
        const probeY = 38;
        let overDark = false;

        for (let i = 0; i < darkSections.length; i++) {
            const rect = darkSections[i].getBoundingClientRect();
            if (rect.top <= probeY && rect.bottom >= probeY && rect.left <= probeX && rect.right >= probeX) {
                overDark = true;
                break;
            }
        }

        navbar.classList.toggle('is-over-light', !overDark);
    }

    function requestSync() {
        if (!rafPending) {
            rafPending = true;
            window.requestAnimationFrame(syncContrast);
        }
    }

    window.addEventListener('scroll', requestSync, { passive: true });
    window.addEventListener('resize', requestSync, { passive: true });
    syncContrast();
}

function initInnerPageHeroMotion() {
    const hero = document.querySelector('.page-hero-curved');
    const primaryCard = document.querySelector('.card-overlap:not(.card-overlap--companion)');
    if (!hero || !primaryCard) {
        return;
    }

    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReduced) {
        return;
    }

    let currentP = 0;
    let targetP = 0;
    let rafId = null;

    function updateProgress() {
        const maxTravel = Math.max(260, hero.offsetHeight * 0.54);
        targetP = Math.max(0, Math.min(1, window.scrollY / maxTravel));
        primaryCard.classList.toggle('is-peeking', window.scrollY <= 36);
    }

    function tick() {
        currentP += (targetP - currentP) * 0.14;
        if (Math.abs(targetP - currentP) < 0.001) {
            currentP = targetP;
        }
        const val = currentP.toFixed(4);
        hero.style.setProperty('--hero-p', val);
        primaryCard.style.setProperty('--hero-p', val);

        if (Math.abs(targetP - currentP) >= 0.001) {
            rafId = window.requestAnimationFrame(tick);
        } else {
            rafId = null;
        }
    }

    function onScrollOrResize() {
        updateProgress();
        if (!rafId) {
            rafId = window.requestAnimationFrame(tick);
        }
    }

    const header = primaryCard.querySelector('.card-editorial-header');
    if (header) {
        header.addEventListener('click', function () {
            if (primaryCard.classList.contains('is-peeking')) {
                const targetTop = Math.max(240, Math.round(hero.offsetHeight * 0.5));
                window.scrollTo({ top: targetTop, behavior: 'smooth' });
            }
        });
    }

    window.addEventListener('scroll', onScrollOrResize, { passive: true });
    window.addEventListener('resize', onScrollOrResize, { passive: true });
    updateProgress();
    currentP = targetP;
    const initVal = currentP.toFixed(4);
    hero.style.setProperty('--hero-p', initVal);
    primaryCard.style.setProperty('--hero-p', initVal);
}

function initHeroCrowdScrollZoom() {
    const runway = document.getElementById('heroRunway');
    const stage = document.getElementById('heroStage');
    if (!runway || !stage) {
        return;
    }

    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReduced) {
        return;
    }

    let currentP = 0;
    let targetP = 0;
    let rafId = null;

    function updateTarget() {
        const runwayRect = runway.getBoundingClientRect();
        const maxScroll = Math.max(1, runway.offsetHeight - stage.offsetHeight);
        const scrolled = Math.max(0, -runwayRect.top);
        targetP = Math.max(0, Math.min(1, scrolled / maxScroll));
    }

    function tick() {
        currentP += (targetP - currentP) * 0.14;
        if (Math.abs(targetP - currentP) < 0.0008) {
            currentP = targetP;
        }
        stage.style.setProperty('--hero-zoom-p', currentP.toFixed(4));

        if (Math.abs(targetP - currentP) >= 0.0008) {
            rafId = window.requestAnimationFrame(tick);
        } else {
            rafId = null;
        }
    }

    function onScrollOrResize() {
        updateTarget();
        if (!rafId) {
            rafId = window.requestAnimationFrame(tick);
        }
    }

    window.addEventListener('scroll', onScrollOrResize, { passive: true });
    window.addEventListener('resize', onScrollOrResize, { passive: true });
    updateTarget();
    currentP = targetP;
    stage.style.setProperty('--hero-zoom-p', currentP.toFixed(4));
}

function initPriceListAccordions() {
    const items = document.querySelectorAll('.price-acc-item');
    if (!items.length) {
        return;
    }

    items.forEach(function (item) {
        const collapseEl = item.querySelector('.collapse');
        const triggers = item.querySelectorAll('[data-bs-toggle="collapse"]');
        if (!collapseEl) {
            return;
        }

        collapseEl.addEventListener('show.bs.collapse', function () {
            item.classList.add('is-open');
            triggers.forEach(function (el) {
                el.setAttribute('aria-expanded', 'true');
            });
        });

        collapseEl.addEventListener('hide.bs.collapse', function () {
            item.classList.remove('is-open');
            triggers.forEach(function (el) {
                el.setAttribute('aria-expanded', 'false');
            });
        });
    });
}

document.addEventListener('DOMContentLoaded', function () {
    initFlashMessages();
    initOverlayNavigation();
    initNavbarAdaptiveTheme();
    initHeroCrowdScrollZoom();
    initInnerPageHeroMotion();
    initPriceListAccordions();
    initCopyButtons();
    initPasswordToggles();
    initConfirmSubmitForms();
    initClientFormValidation();
});
