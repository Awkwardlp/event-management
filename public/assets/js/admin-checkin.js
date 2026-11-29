'use strict';

/**
 * CONVERA 2026 Admin — Instant QR / Ticket Code Check-In Validator (jQuery AJAX)
 */
$(function () {
    const $form = $('#checkinForm');
    if ($form.length === 0) {
        return;
    }

    const $input = $('#checkinCodeInput');
    const $resultBox = $('#checkinResultCard');

    function escapeHtml(text) {
        return $('<div>').text(text || '').html();
    }

    function submitCheckin(codeVal) {
        const endpoint = (window.APP_BASE_URL || '') + '/admin/api/checkin-verify.php';
        $.ajax({
            url: endpoint,
            method: 'POST',
            dataType: 'json',
            data: {
                _csrf_token: window.CSRF_TOKEN || '',
                ticket_code: codeVal
            }
        }).done(function (res) {
            const t = res.data && res.data.ticket ? res.data.ticket : null;
            const alertClass = res.success ? 'border-success bg-success bg-opacity-10' : 'border-danger bg-danger bg-opacity-10';
            const iconHtml = res.success
                ? '<i class="bi bi-check-circle-fill text-success fs-1"></i>'
                : '<i class="bi bi-x-octagon-fill text-danger fs-1"></i>';

            let detailHtml = '';
            if (t) {
                detailHtml =
                    '<div class="mt-3 pt-3 border-top row g-2 small text-start">' +
                    '  <div class="col-sm-6"><strong>Pemegang:</strong> ' + escapeHtml(t.holder_name) + '</div>' +
                    '  <div class="col-sm-6"><strong>Kategori:</strong> ' + escapeHtml(t.ticket_name) + '</div>' +
                    '  <div class="col-sm-6"><strong>Kode Tiket:</strong> <span class="font-mono">' + escapeHtml(t.ticket_code) + '</span></div>' +
                    '  <div class="col-sm-6"><strong>Acara:</strong> ' + escapeHtml(t.event_title) + '</div>' +
                    '</div>';
            }

            $resultBox.html(
                '<div class="p-4 rounded-4 border ' + alertClass + ' text-center">' +
                iconHtml +
                '<h3 class="h5 fw-800 mt-2 mb-1">' + escapeHtml(res.message) + '</h3>' +
                detailHtml +
                '</div>'
            );

            if (res.success) {
                $input.val('').focus();
                if (res.data && res.data.recent_html) {
                    $('#recentCheckinsBody').html(res.data.recent_html);
                }
            }
        }).fail(function (xhr) {
            const msg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Gagal memproses check-in.';
            showSweetToast('error', msg);
        });
    }

    $form.on('submit', function (e) {
        e.preventDefault();
        const code = ($input.val() || '').trim();
        if (!code) {
            showSweetToast('warning', 'Masukkan kode tiket atau token QR terlebih dahulu.');
            return;
        }
        submitCheckin(code);
    });

    $(document).on('click', '.js-quick-fill-code', function () {
        $input.val($(this).data('code')).focus();
    });
});
