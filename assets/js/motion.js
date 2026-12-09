'use strict';

/**
 * CONVERA 2026 — ReactBits-inspired Vanilla Motion Runtime
 * Ports: BlurText, FadeContent, SpotlightCard, Magnet, CountUp
 */
(function () {
    const prefersReducedMotion = window.matchMedia &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function createScrollReveal(options) {
        const pending = new Map();
        const threshold = (options && options.threshold) || 0.08;
        const rootMargin = (options && options.rootMargin) || '0px 0px -24px 0px';

        function isVisibleInLayout(el) {
            return el.getClientRects().length > 0;
        }

        function trigger(el, revealFn) {
            pending.delete(el);
            if (observer) {
                observer.unobserve(el);
            }
            revealFn(el);
        }

        function checkPassed() {
            const limitY = window.innerHeight * 0.96;
            pending.forEach(function (revealFn, el) {
                if (isVisibleInLayout(el) && el.getBoundingClientRect().top <= limitY) {
                    trigger(el, revealFn);
                }
            });
        }

        const observer = !prefersReducedMotion && 'IntersectionObserver' in window
            ? new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (!entry.isIntersecting) {
                        return;
                    }
                    const revealFn = pending.get(entry.target);
                    if (revealFn) {
                        trigger(entry.target, revealFn);
                    }
                });
            }, { threshold: threshold, rootMargin: rootMargin })
            : null;

        let scrollTicking = false;
        function scheduleCheck() {
            if (scrollTicking || pending.size === 0) {
                return;
            }
            scrollTicking = true;
            requestAnimationFrame(function () {
                scrollTicking = false;
                checkPassed();
            });
        }

        window.addEventListener('scroll', scheduleCheck, { passive: true });
        window.addEventListener('resize', scheduleCheck, { passive: true });
        window.addEventListener('load', checkPassed, { once: true });

        return {
            observe: function (el, revealFn) {
                if (prefersReducedMotion || !observer) {
                    revealFn(el);
                    return;
                }
                if (isVisibleInLayout(el) && el.getBoundingClientRect().top <= window.innerHeight * 0.96) {
                    revealFn(el);
                    return;
                }
                pending.set(el, revealFn);
                observer.observe(el);
            }
        };
    }

    function initBlurText(scrollReveal) {
        const targets = document.querySelectorAll('[data-rb-blur]');
        if (!targets.length) {
            return;
        }

        function triggerBlurElement(el) {
            el.querySelectorAll('.rb-blur-word').forEach(function (span) {
                span.classList.add('is-in');
            });
        }

        targets.forEach(function (el) {
            if (el.dataset.rbBlurReady === '1') {
                return;
            }
            el.dataset.rbBlurReady = '1';

            const rawText = el.textContent.replace(/\s+/g, ' ').trim();
            if (!rawText || prefersReducedMotion) {
                return;
            }

            const delayStep = Number(el.dataset.rbDelay || 90);
            const startDelay = Number(el.dataset.rbStartDelay || 0);
            const duration = el.dataset.rbDuration || '0.7s';
            const direction = el.dataset.rbDirection || 'top';
            const trigger = el.dataset.rbTrigger || 'view';

            const fromY = direction === 'bottom' ? '26px' : '-26px';
            const overshootY = direction === 'bottom' ? '-3px' : '3px';

            const words = rawText.split(' ');
            el.setAttribute('aria-label', rawText);
            el.textContent = '';

            words.forEach(function (word, idx) {
                const span = document.createElement('span');
                span.className = 'rb-blur-word';
                span.setAttribute('aria-hidden', 'true');
                span.textContent = word;
                span.style.setProperty('--rb-delay', (startDelay + idx * delayStep) + 'ms');
                span.style.setProperty('--rb-duration', duration);
                span.style.setProperty('--rb-from-y', fromY);
                span.style.setProperty('--rb-overshoot-y', overshootY);
                el.appendChild(span);

                if (idx < words.length - 1) {
                    el.appendChild(document.createTextNode(' '));
                }
            });

            if (trigger === 'load') {
                requestAnimationFrame(function () {
                    triggerBlurElement(el);
                });
            } else {
                scrollReveal.observe(el, triggerBlurElement);
            }
        });
    }

    function initFadeContent(scrollReveal) {
        const items = document.querySelectorAll('[data-rb-fade]');
        if (!items.length) {
            return;
        }

        items.forEach(function (el) {
            if (el.dataset.rbFadeDelay) {
                el.style.setProperty('--rb-fade-delay', el.dataset.rbFadeDelay + 'ms');
            }
            if (el.dataset.rbFadeDuration) {
                el.style.setProperty('--rb-fade-dur', el.dataset.rbFadeDuration);
            }
            scrollReveal.observe(el, function (target) {
                target.classList.add('is-visible');
            });
        });
    }

    function initSpotlightCards() {
        if (prefersReducedMotion) {
            return;
        }
        const cards = document.querySelectorAll('[data-rb-spotlight]');
        cards.forEach(function (card) {
            if (card.querySelector('.rb-spotlight-layer')) {
                return;
            }
            const layer = document.createElement('span');
            layer.className = 'rb-spotlight-layer';
            layer.setAttribute('aria-hidden', 'true');
            card.insertBefore(layer, card.firstChild);

            const color = card.dataset.rbSpotlightColor || 'rgba(78, 55, 206, 0.10)';
            const size = Number(card.dataset.rbSpotlightSize || 260);
            let targetX = 0;
            let targetY = 0;
            let currentX = 0;
            let currentY = 0;
            let hovering = false;
            let rafId = 0;

            function tick() {
                rafId = 0;
                currentX += (targetX - currentX) * 0.18;
                currentY += (targetY - currentY) * 0.18;
                layer.style.background =
                    'radial-gradient(circle ' + size + 'px at ' +
                    currentX.toFixed(1) + 'px ' + currentY.toFixed(1) + 'px, ' +
                    color + ' 0%, transparent 72%)';

                if (hovering && (Math.abs(targetX - currentX) > 0.4 || Math.abs(targetY - currentY) > 0.4)) {
                    rafId = requestAnimationFrame(tick);
                }
            }

            card.addEventListener('pointerenter', function (e) {
                const rect = card.getBoundingClientRect();
                currentX = targetX = e.clientX - rect.left;
                currentY = targetY = e.clientY - rect.top;
                hovering = true;
                layer.style.opacity = '1';
                if (!rafId) {
                    rafId = requestAnimationFrame(tick);
                }
            });

            card.addEventListener('pointermove', function (e) {
                const rect = card.getBoundingClientRect();
                targetX = e.clientX - rect.left;
                targetY = e.clientY - rect.top;
                if (!rafId) {
                    rafId = requestAnimationFrame(tick);
                }
            });

            card.addEventListener('pointerleave', function () {
                hovering = false;
                layer.style.opacity = '0';
            });
        });
    }

    function initMagnetElements() {
        if (prefersReducedMotion || window.matchMedia('(pointer: coarse)').matches) {
            return;
        }
        const magnets = document.querySelectorAll('[data-rb-magnet]');
        magnets.forEach(function (el) {
            const strength = Number(el.dataset.rbMagnetStrength || 6);
            const maxOffset = Number(el.dataset.rbMagnetMax || 8);

            el.addEventListener('pointermove', function (e) {
                const rect = el.getBoundingClientRect();
                const dx = e.clientX - (rect.left + rect.width / 2);
                const dy = e.clientY - (rect.top + rect.height / 2);
                let tx = dx / strength;
                let ty = dy / strength;
                const dist = Math.hypot(tx, ty);
                if (dist > maxOffset) {
                    tx *= maxOffset / dist;
                    ty *= maxOffset / dist;
                }
                el.style.transition = 'transform 0.12s ease-out';
                el.style.transform = 'translate3d(' + tx.toFixed(2) + 'px, ' + ty.toFixed(2) + 'px, 0)';
            });

            el.addEventListener('pointerleave', function () {
                el.style.transition = 'transform 0.35s cubic-bezier(0.22, 1, 0.36, 1)';
                el.style.transform = 'translate3d(0, 0, 0)';
            });
        });
    }

    function initCountUp(scrollReveal) {
        const counters = document.querySelectorAll('[data-rb-count]');
        if (!counters.length) {
            return;
        }

        function formatCounter(val, el) {
            const prefix = el.dataset.rbPrefix || '';
            const suffix = el.dataset.rbSuffix || '';
            const formatted = Math.round(val).toLocaleString('id-ID');
            return prefix + formatted + suffix;
        }

        function runCounter(el) {
            if (el.dataset.rbCountDone === '1') {
                return;
            }
            el.dataset.rbCountDone = '1';

            const target = Number(el.dataset.rbCount || 0);
            const duration = Number(el.dataset.rbCountDuration || 1100);
            if (prefersReducedMotion || duration <= 0) {
                el.textContent = formatCounter(target, el);
                return;
            }

            const start = performance.now();
            function step(now) {
                const elapsed = Math.max(0, now - start);
                const t = Math.min(1, elapsed / duration);
                // Expo ease-out matching ReactBits CountUp
                const eased = t >= 1 ? 1 : (1 - Math.pow(2, -10 * t)) / (1 - Math.pow(2, -10));
                el.textContent = formatCounter(target * eased, el);
                if (t < 1) {
                    requestAnimationFrame(step);
                } else {
                    el.textContent = formatCounter(target, el);
                }
            }
            requestAnimationFrame(step);
        }

        counters.forEach(function (el) {
            scrollReveal.observe(el, runCounter);
        });
    }

    function initLogoLoops() {
        const loops = document.querySelectorAll('[data-rb-logoloop]');
        if (!loops.length || prefersReducedMotion) {
            return;
        }

        const SMOOTH_TAU = 0.25;
        const COPY_HEADROOM = 2;

        loops.forEach(function (container) {
            const track = container.querySelector('.rb-logoloop__track');
            const baseList = container.querySelector('.rb-logoloop__list');
            if (!track || !baseList) {
                return;
            }

            const baseSpeed = Math.abs(Number(container.dataset.speed || 55));
            const hoverSpeed = container.dataset.hoverSpeed !== undefined
                ? Math.abs(Number(container.dataset.hoverSpeed))
                : 0;
            const directionSign = container.dataset.direction === 'right' ? -1 : 1;

            let seqWidth = 0;
            let offset = 0;
            let velocity = baseSpeed * directionSign;
            let hovering = false;
            let inView = true;
            let lastTime = 0;
            let rafId = 0;

            function syncCopies() {
                const containerW = container.clientWidth;
                const measured = baseList.getBoundingClientRect().width;
                if (containerW <= 0 || measured <= 0) {
                    return;
                }
                seqWidth = measured;
                const needed = Math.max(2, Math.ceil(containerW / seqWidth) + COPY_HEADROOM);
                const currentClones = track.querySelectorAll('.rb-logoloop__clone');
                const desiredClones = needed - 1;

                if (currentClones.length !== desiredClones) {
                    currentClones.forEach(function (node) {
                        node.remove();
                    });
                    for (let i = 0; i < desiredClones; i++) {
                        const clone = baseList.cloneNode(true);
                        clone.classList.add('rb-logoloop__clone');
                        clone.setAttribute('aria-hidden', 'true');
                        track.appendChild(clone);
                    }
                }
                offset = ((offset % seqWidth) + seqWidth) % seqWidth;
            }

            function step(now) {
                if (!inView) {
                    rafId = 0;
                    return;
                }
                if (!lastTime) {
                    lastTime = now;
                }
                const dt = Math.min(0.05, Math.max(0, (now - lastTime) / 1000));
                lastTime = now;

                if (seqWidth > 0) {
                    const targetSpeed = (hovering ? hoverSpeed : baseSpeed) * directionSign;
                    const easing = 1 - Math.exp(-dt / SMOOTH_TAU);
                    velocity += (targetSpeed - velocity) * easing;
                    offset = ((offset + velocity * dt) % seqWidth + seqWidth) % seqWidth;
                    track.style.transform = 'translate3d(' + (-offset).toFixed(2) + 'px, 0, 0)';
                }

                rafId = requestAnimationFrame(step);
            }

            function startLoop() {
                if (!rafId && inView) {
                    lastTime = 0;
                    rafId = requestAnimationFrame(step);
                }
            }

            container.addEventListener('pointerenter', function () {
                hovering = true;
            });

            container.addEventListener('pointerleave', function () {
                hovering = false;
            });

            if ('ResizeObserver' in window) {
                const ro = new ResizeObserver(syncCopies);
                ro.observe(container);
                ro.observe(baseList);
            } else {
                window.addEventListener('resize', syncCopies, { passive: true });
            }

            if ('IntersectionObserver' in window) {
                const io = new IntersectionObserver(function (entries) {
                    inView = entries[0].isIntersecting;
                    if (inView) {
                        startLoop();
                    }
                }, { threshold: 0.01 });
                io.observe(container);
            }

            syncCopies();
            startLoop();
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        const scrollReveal = createScrollReveal({
            threshold: 0.08,
            rootMargin: '0px 0px -24px 0px'
        });
        initBlurText(scrollReveal);
        initFadeContent(scrollReveal);
        initSpotlightCards();
        initMagnetElements();
        initCountUp(scrollReveal);
        initLogoLoops();
    });
})();
