'use strict';

/**
 * CONVERA 2026 — Interactive Booking & Attendee Generator (Vanilla JS)
 * Demonstrates: Functions, Selection (if/else/switch), Loops, Objects, Arrays, DOM & EventListener, Validation.
 */
(function () {
    const bookingForm = document.getElementById('bookingForm');
    if (!bookingForm) {
        return;
    }

    const eventSelect = document.getElementById('bookingEventId');
    const summaryListEl = document.getElementById('orderSummaryItems');
    const totalQtyEl = document.getElementById('summaryTotalQty');
    const grandTotalEl = document.getElementById('summaryGrandTotal');
    const attendeesSection = document.getElementById('attendeesContainer');
    const submitBtn = document.getElementById('btnSubmitBooking');

    const defaultOwner = {
        name: bookingForm.dataset.ownerName || '',
        email: bookingForm.dataset.ownerEmail || ''
    };

    // State Object
    const BookingState = {
        eventId: Number(bookingForm.dataset.eventId || 1),
        tiers: [],
        selectedQty: {},
        totalQty: 0,
        grandTotal: 0
    };

    const DRAFT_STORAGE_KEY = 'convera_booking_draft_' + BookingState.eventId;

    function collectTierCards() {
        BookingState.tiers = [];
        const cards = document.querySelectorAll('.js-ticket-tier');
        cards.forEach(function (card) {
            const id = Number(card.dataset.ticketId);
            const tierObj = {
                id: id,
                name: card.dataset.ticketName || 'Tiket',
                code: card.dataset.tierCode || 'REG',
                price: Number(card.dataset.price || 0),
                available: Number(card.dataset.available || 0),
                maxPerBooking: Number(card.dataset.maxBooking || 5)
            };
            BookingState.tiers.push(tierObj);

            const qtyInput = card.querySelector('.js-qty-input');
            const initialQty = qtyInput ? Number(qtyInput.value || 0) : 0;
            BookingState.selectedQty[id] = initialQty;
        });
    }

    function getTierBenefitHint(tierCode) {
        switch (tierCode) {
            case 'MHS':
                return 'Siapkan Kartu Tanda Mahasiswa saat registrasi ulang.';
            case 'VIP':
                return 'Termasuk Front-Row Seating & Speaker Networking Lounge.';
            default:
                return 'Akses penuh sesi utama & E-Sertifikat terverifikasi.';
        }
    }

    function saveDraftToLocalStorage() {
        try {
            localStorage.setItem(DRAFT_STORAGE_KEY, JSON.stringify(BookingState.selectedQty));
        } catch (err) {
            // Ignore quota errors
        }
    }

    function restoreDraftIfEmpty() {
        let hasPreselected = false;
        Object.keys(BookingState.selectedQty).forEach(function (key) {
            if (BookingState.selectedQty[key] > 0) {
                hasPreselected = true;
            }
        });
        if (hasPreselected) {
            return;
        }
        try {
            const raw = localStorage.getItem(DRAFT_STORAGE_KEY);
            if (!raw) {
                return;
            }
            const parsed = JSON.parse(raw);
            BookingState.tiers.forEach(function (tier) {
                const draftQty = Number(parsed[tier.id] || 0);
                const maxAllowed = Math.min(tier.available, tier.maxPerBooking);
                if (draftQty > 0 && maxAllowed > 0) {
                    const validQty = Math.min(draftQty, maxAllowed);
                    BookingState.selectedQty[tier.id] = validQty;
                    const input = document.getElementById('qtyInput_' + tier.id);
                    if (input) {
                        input.value = String(validQty);
                    }
                }
            });
        } catch (err) {
            // Ignore malformed storage
        }
    }

    function renderSummaryAndAttendees() {
        let totalQty = 0;
        let grandTotal = 0;
        let summaryHtml = '';
        let attendeeHtml = '';

        // Preserve any values already typed by the user
        const cachedInputs = {};
        attendeesSection.querySelectorAll('input[data-holder-key]').forEach(function (inp) {
            cachedInputs[inp.dataset.holderKey] = inp.value;
        });

        let globalSlotIndex = 0;

        BookingState.tiers.forEach(function (tier) {
            const qty = BookingState.selectedQty[tier.id] || 0;
            if (qty <= 0) {
                return;
            }

            const subtotal = qty * tier.price;
            totalQty += qty;
            grandTotal += subtotal;

            summaryHtml +=
                '<div class="d-flex justify-content-between align-items-start py-2 border-bottom">' +
                '  <div>' +
                '    <div class="fw-bold small">' + escapeHtml(tier.name) + ' &times; ' + qty + '</div>' +
                '    <div class="text-ink-400" style="font-size: 0.78rem;">' + escapeHtml(getTierBenefitHint(tier.code)) + '</div>' +
                '  </div>' +
                '  <div class="fw-bold font-mono small">' + formatRupiah(subtotal) + '</div>' +
                '</div>';

            // Looping to generate dynamic attendee holder input rows
            for (let i = 0; i < qty; i++) {
                const nameKey = tier.id + '_' + i + '_name';
                const emailKey = tier.id + '_' + i + '_email';

                let defaultName = cachedInputs[nameKey];
                let defaultEmail = cachedInputs[emailKey];
                if (defaultName === undefined) {
                    defaultName = globalSlotIndex === 0 ? defaultOwner.name : '';
                }
                if (defaultEmail === undefined) {
                    defaultEmail = globalSlotIndex === 0 ? defaultOwner.email : '';
                }

                attendeeHtml +=
                    '<div class="p-3 rounded-4 border bg-light bg-opacity-50 mb-3">' +
                    '  <div class="d-flex justify-content-between align-items-center mb-2">' +
                    '    <span class="badge-pill badge-status-info">' + escapeHtml(tier.name) + ' — Pemegang Tiket #' + (i + 1) + '</span>' +
                    '    <span class="text-ink-400 small">E-Ticket QR individu</span>' +
                    '  </div>' +
                    '  <div class="row g-2">' +
                    '    <div class="col-md-6">' +
                    '      <label class="form-label small" for="att_name_' + nameKey + '">Nama Lengkap (untuk Sertifikat &amp; QR)</label>' +
                    '      <input type="text" class="form-control js-attendee-name" id="att_name_' + nameKey + '"' +
                    '             data-holder-key="' + nameKey + '"' +
                    '             name="attendees[' + tier.id + '][' + i + '][name]"' +
                    '             value="' + escapeHtml(defaultName) + '" required minlength="3" placeholder="Nama lengkap pemegang tiket">' +
                    '    </div>' +
                    '    <div class="col-md-6">' +
                    '      <label class="form-label small" for="att_email_' + emailKey + '">Email Pemegang Tiket</label>' +
                    '      <input type="email" class="form-control js-attendee-email" id="att_email_' + emailKey + '"' +
                    '             data-holder-key="' + emailKey + '"' +
                    '             name="attendees[' + tier.id + '][' + i + '][email]"' +
                    '             value="' + escapeHtml(defaultEmail) + '" required placeholder="nama@email.com">' +
                    '    </div>' +
                    '  </div>' +
                    '</div>';

                globalSlotIndex++;
            }
        });

        BookingState.totalQty = totalQty;
        BookingState.grandTotal = grandTotal;

        if (totalQty === 0) {
            summaryListEl.innerHTML = '<p class="text-ink-400 small mb-0">Belum ada kategori tiket dipilih. Gunakan tombol <strong>+</strong> di samping untuk memilih tiket.</p>';
            attendeesSection.innerHTML = '<div class="alert alert-light border rounded-4 small text-ink-600 mb-0"><i class="bi bi-info-circle me-1"></i> Pilih jumlah tiket terlebih dahulu untuk mengisi nama &amp; email pemegang E-Ticket.</div>';
            if (submitBtn) {
                submitBtn.disabled = true;
            }
        } else {
            summaryListEl.innerHTML = summaryHtml;
            attendeesSection.innerHTML = attendeeHtml;
            if (submitBtn) {
                submitBtn.disabled = false;
            }
        }

        totalQtyEl.textContent = String(totalQty) + ' Tiket';
        grandTotalEl.textContent = formatRupiah(grandTotal);
        saveDraftToLocalStorage();
    }

    function updateTicketQuantity(ticketId, delta) {
        const tier = BookingState.tiers.find(function (item) {
            return item.id === ticketId;
        });
        if (!tier) {
            return;
        }

        const current = BookingState.selectedQty[ticketId] || 0;
        const maxAllowed = Math.min(tier.available, tier.maxPerBooking);
        let next = current + delta;

        if (next < 0) {
            next = 0;
        } else if (next > maxAllowed) {
            next = maxAllowed;
            showSweetToast('warning', 'Maksimal pembelian untuk kategori ' + tier.name + ' saat ini adalah ' + maxAllowed + ' tiket.');
        }

        BookingState.selectedQty[ticketId] = next;
        const input = document.getElementById('qtyInput_' + ticketId);
        if (input) {
            input.value = String(next);
        }
        renderSummaryAndAttendees();
    }

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    // Event listeners
    document.querySelectorAll('.js-qty-plus').forEach(function (btn) {
        btn.addEventListener('click', function () {
            updateTicketQuantity(Number(btn.dataset.ticketId), 1);
        });
    });

    document.querySelectorAll('.js-qty-minus').forEach(function (btn) {
        btn.addEventListener('click', function () {
            updateTicketQuantity(Number(btn.dataset.ticketId), -1);
        });
    });

    if (eventSelect) {
        eventSelect.addEventListener('change', function () {
            window.location.href = (window.APP_BASE_URL || '') + '/booking.php?event_id=' + encodeURIComponent(eventSelect.value);
        });
    }

    bookingForm.addEventListener('submit', function (event) {
        if (BookingState.totalQty <= 0) {
            event.preventDefault();
            showSweetToast('warning', 'Pilih minimal 1 kategori tiket sebelum melanjutkan.');
            return;
        }

        let allValid = true;
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        attendeesSection.querySelectorAll('.js-attendee-name').forEach(function (inp) {
            if (inp.value.trim().length < 3) {
                inp.classList.add('is-invalid');
                allValid = false;
            } else {
                inp.classList.remove('is-invalid');
            }
        });

        attendeesSection.querySelectorAll('.js-attendee-email').forEach(function (inp) {
            if (!emailRegex.test(inp.value.trim())) {
                inp.classList.add('is-invalid');
                allValid = false;
            } else {
                inp.classList.remove('is-invalid');
            }
        });

        if (!allValid) {
            event.preventDefault();
            showSweetToast('warning', 'Pastikan seluruh nama dan format email pemegang tiket sudah terisi dengan benar.');
            return;
        }

        try {
            localStorage.removeItem(DRAFT_STORAGE_KEY);
        } catch (err) {
            // ignore
        }
    });

    collectTierCards();
    restoreDraftIfEmpty();
    renderSummaryAndAttendees();
})();
