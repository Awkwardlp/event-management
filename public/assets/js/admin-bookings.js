'use strict';

/**
 * CONVERA 2026 Admin — Booking Detail Inspector & Payment Verification (jQuery)
 */
$(function () {
    const $modalEl = $('#bookingDetailModal');
    if ($modalEl.length === 0) {
        return;
    }

    const modal = new bootstrap.Modal($modalEl[0]);

    function escapeHtml(text) {
        return $('<div>').text(text || '').html();
    }

    $(document).on('click', '.js-inspect-booking', function () {
        const bookingCode = $(this).data('code');
        const endpoint = (window.APP_BASE_URL || '') + '/admin/api/booking-detail.php';

        $('#modalBookingBody').html('<div class="text-center py-4"><div class="spinner-border text-primary"></div></div>');
        modal.show();

        $.getJSON(endpoint, { code: bookingCode })
            .done(function (res) {
                if (!res || !res.success || !res.data) {
                    $('#modalBookingBody').html('<div class="alert alert-danger">Gagal memuat detail booking.</div>');
                    return;
                }

                const b = res.data.booking;
                const items = res.data.items || [];
                const payment = res.data.latest_payment;

                let itemsHtml = '<ul class="list-group list-group-flush mb-3">';
                $.each(items, function (_, it) {
                    itemsHtml +=
                        '<li class="list-group-item d-flex justify-content-between px-0">' +
                        '  <span>' + escapeHtml(it.ticket_name) + ' &times; ' + it.quantity + '</span>' +
                        '  <strong class="font-mono">' + formatRupiah(it.subtotal) + '</strong>' +
                        '</li>';
                });
                itemsHtml += '</ul>';

                let paymentHtml = '<p class="small text-ink-400">Belum ada pengajuan simulasi pembayaran.</p>';
                if (payment) {
                    const proofPreview = payment.proof_url
                        ? '<div class="mt-2"><a href="' + escapeHtml(payment.proof_url) + '" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill">Buka Lampiran Bukti</a></div>'
                        : '<div class="small text-ink-400 mt-1">Simulasi tanpa lampiran gambar.</div>';

                    paymentHtml =
                        '<div class="p-3 rounded-4 bg-light border small">' +
                        '  <div><strong>Kanal:</strong> ' + escapeHtml(payment.sender_bank) + '</div>' +
                        '  <div><strong>Pengirim:</strong> ' + escapeHtml(payment.sender_name) + '</div>' +
                        '  <div><strong>Status Bayar:</strong> ' + escapeHtml(payment.payment_status) + '</div>' +
                        '  <div><strong>Catatan:</strong> ' + escapeHtml(payment.admin_notes || '-') + '</div>' +
                        proofPreview +
                        '</div>';
                }

                let actionArea = '';
                if (b.booking_status === 'waiting_verification') {
                    actionArea =
                        '<hr><form method="post" action="' + escapeHtml((window.APP_BASE_URL || '') + '/admin/bookings.php') + '" id="adminVerifyForm">' +
                        '  <input type="hidden" name="_csrf_token" value="' + escapeHtml(window.CSRF_TOKEN || '') + '">' +
                        '  <input type="hidden" name="action" value="verify_payment">' +
                        '  <input type="hidden" name="booking_code" value="' + escapeHtml(b.booking_code) + '">' +
                        '  <input type="hidden" name="decision" id="verifyDecisionField" value="approve">' +
                        '  <div class="mb-3">' +
                        '    <label class="form-label small" for="adminVerifyNotes">Catatan Verifikasi / Alasan Penolakan</label>' +
                        '    <input type="text" id="adminVerifyNotes" name="admin_notes" class="form-control" placeholder="Wajib diisi jika menolak pembayaran">' +
                        '  </div>' +
                        '  <div class="d-flex flex-wrap gap-2">' +
                        '    <button type="button" class="btn-accent js-verify-btn" data-decision="approve"><i class="bi bi-check-circle-fill"></i> Setujui &amp; Terbitkan E-Ticket</button>' +
                        '    <button type="button" class="btn btn-outline-danger rounded-pill px-3 js-verify-btn" data-decision="reject"><i class="bi bi-x-circle"></i> Tolak Pembayaran</button>' +
                        '  </div>' +
                        '</form>';
                } else if (b.booking_status === 'confirmed') {
                    actionArea =
                        '<div class="mt-3"><a href="' + escapeHtml((window.APP_BASE_URL || '') + '/eticket.php?code=' + encodeURIComponent(b.booking_code)) + '" class="btn-primary-indigo btn-sm"><i class="bi bi-qr-code"></i> Lihat E-Ticket Terbit</a></div>';
                }

                $('#modalBookingBody').html(
                    '<div class="mb-3">' +
                    '  <div class="eyebrow-micro text-ink-400">BOOKING CODE</div>' +
                    '  <div class="h5 font-mono fw-800 mb-1">' + escapeHtml(b.booking_code) + '</div>' +
                    '  <div class="small"><strong>Peserta:</strong> ' + escapeHtml(b.user_name) + ' (' + escapeHtml(b.user_email) + ')</div>' +
                    '  <div class="small"><strong>Acara:</strong> ' + escapeHtml(b.event_title) + '</div>' +
                    '</div>' +
                    itemsHtml +
                    '<div class="d-flex justify-content-between align-items-center mb-3">' +
                    '  <span class="fw-bold">Total Tagihan</span>' +
                    '  <span class="h5 font-mono fw-800 text-primary mb-0">' + formatRupiah(b.total_amount) + '</span>' +
                    '</div>' +
                    paymentHtml +
                    actionArea
                );
            })
            .fail(function () {
                $('#modalBookingBody').html('<div class="alert alert-danger">Koneksi gagal saat memuat detail booking.</div>');
            });
    });

    $(document).on('click', '.js-verify-btn', function () {
        const decision = $(this).data('decision');
        const notes = ($('#adminVerifyNotes').val() || '').trim();
        if (decision === 'reject' && notes === '') {
            $('#adminVerifyNotes').addClass('is-invalid');
            showSweetToast('warning', 'Harap tuliskan alasan penolakan pembayaran.');
            return;
        }
        $('#verifyDecisionField').val(decision);
        Swal.fire({
            icon: decision === 'approve' ? 'question' : 'warning',
            title: decision === 'approve' ? 'Setujui Pembayaran?' : 'Tolak Pembayaran?',
            text: decision === 'approve'
                ? 'Sistem akan langsung menerbitkan QR E-Ticket untuk seluruh unit tiket.'
                : 'Pesanan akan dikembalikan ke peserta dengan catatan penolakan.',
            showCancelButton: true,
            confirmButtonText: decision === 'approve' ? 'Ya, Setujui' : 'Ya, Tolak',
            cancelButtonText: 'Batal',
            confirmButtonColor: decision === 'approve' ? '#3F359A' : '#EF4444'
        }).then(function (r) {
            if (r.isConfirmed) {
                $('#adminVerifyForm').submit();
            }
        });
    });
});
