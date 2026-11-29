'use strict';

/**
 * CONVERA 2026 — Interactive Schedule Filtering & Live Search (jQuery 3.7)
 * Memenuhi persyaratan akademik penggunaan jQuery pada fitur interaktif nyata via AJAX.
 */
$(function () {
    const $grid = $('#scheduleResults');
    if ($grid.length === 0) {
        return;
    }

    const $eventSelect = $('#filterEventId');
    const $typeSelect = $('#filterSessionType');
    const $searchInput = $('#filterKeyword');
    const $countLabel = $('#scheduleResultCount');
    let selectedTrack = 'all';
    let debounceTimer = null;

    function badgeClassForType(type) {
        switch (type) {
            case 'keynote':
                return 'badge-status-info';
            case 'workshop':
                return 'badge-status-warning';
            case 'panel':
                return 'badge-status-success';
            default:
                return 'badge-status-muted';
        }
    }

    function escapeHtml(text) {
        return $('<div>').text(text || '').html();
    }

    function renderScheduleRows(items) {
        $countLabel.text(items.length + ' Sesi Ditemukan');

        if (!items || items.length === 0) {
            $grid.fadeOut(120, function () {
                $grid.html(
                    '<div class="text-center py-5">' +
                    '  <i class="bi bi-calendar-x fs-1 text-ink-400"></i>' +
                    '  <h3 class="h6 mt-3">Tidak ada sesi yang cocok dengan filter</h3>' +
                    '  <p class="small text-ink-600 mb-0">Coba ubah track, tipe sesi, atau kata kunci pencarian Anda.</p>' +
                    '</div>'
                ).fadeIn(160);
            });
            return;
        }

        let html = '';
        $.each(items, function (_, row) {
            const speakerText = row.speaker_name
                ? escapeHtml(row.speaker_name) + ' — <span class="text-ink-400">' + escapeHtml(row.speaker_org || '') + '</span>'
                : '<span class="text-ink-400">Tim Panitia CONVERA</span>';

            html +=
                '<article class="price-list-row align-items-start">' +
                '  <div class="me-3" style="min-width: 145px;">' +
                '    <div class="font-mono fw-bold small text-primary">' + escapeHtml(row.start_formatted) + ' - ' + escapeHtml(row.end_formatted) + '</div>' +
                '    <div class="text-ink-400" style="font-size: 0.78rem;">' + escapeHtml(row.date_formatted) + '</div>' +
                '  </div>' +
                '  <div class="flex-grow-1">' +
                '    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">' +
                '      <span class="badge-pill ' + badgeClassForType(row.session_type) + '">' + escapeHtml(String(row.session_type).toUpperCase()) + '</span>' +
                '      <span class="badge-pill badge-status-muted">' + escapeHtml(row.track_name) + '</span>' +
                '      <span class="small text-ink-400"><i class="bi bi-geo-alt me-1"></i>' + escapeHtml(row.room_location) + '</span>' +
                '    </div>' +
                '    <h3 class="h6 fw-bold mb-1">' + escapeHtml(row.session_title) + '</h3>' +
                '    <p class="small text-ink-600 mb-1">' + escapeHtml(row.description || '') + '</p>' +
                '    <div class="small fw-semibold"><i class="bi bi-mic me-1 text-primary"></i>' + speakerText + '</div>' +
                '  </div>' +
                '</article>';
        });

        $grid.fadeOut(120, function () {
            $grid.html(html).fadeIn(180);
        });
    }

    function fetchFilteredSchedules() {
        const endpoint = (window.APP_BASE_URL || '') + '/api/schedule.php';
        $.ajax({
            url: endpoint,
            method: 'GET',
            dataType: 'json',
            data: {
                event_id: $eventSelect.val() || '',
                track: selectedTrack,
                type: $typeSelect.val() || 'all',
                q: $searchInput.val() || ''
            }
        }).done(function (response) {
            if (response && response.success) {
                renderScheduleRows(response.data || []);
            }
        }).fail(function () {
            showSweetToast('error', 'Gagal memuat jadwal sesi dari server.');
        });
    }

    $('.js-track-tab').on('click', function () {
        $('.js-track-tab').removeClass('btn-primary-indigo').addClass('btn-outline-slate');
        $(this).removeClass('btn-outline-slate').addClass('btn-primary-indigo');
        selectedTrack = $(this).data('track') || 'all';
        fetchFilteredSchedules();
    });

    $eventSelect.on('change', fetchFilteredSchedules);
    $typeSelect.on('change', fetchFilteredSchedules);

    $searchInput.on('input', function () {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(fetchFilteredSchedules, 260);
    });

    $('#btnResetScheduleFilter').on('click', function () {
        selectedTrack = 'all';
        $eventSelect.val('');
        $typeSelect.val('all');
        $searchInput.val('');
        $('.js-track-tab').removeClass('btn-primary-indigo').addClass('btn-outline-slate');
        $('.js-track-tab[data-track="all"]').removeClass('btn-outline-slate').addClass('btn-primary-indigo');
        fetchFilteredSchedules();
    });

    // Speaker Bio Modal via jQuery
    $(document).on('click', '.js-speaker-detail', function () {
        const $btn = $(this);
        $('#speakerModalName').text($btn.data('name'));
        const speakerRole = $btn.data('org')
            ? ($btn.data('role') + ' di ' + $btn.data('org'))
            : $btn.data('role');
        $('#speakerModalRole').text(speakerRole);
        $('#speakerModalBio').text($btn.data('bio'));
        $('#speakerModalPhoto').attr('src', $btn.data('photo'));
        const modal = new bootstrap.Modal(document.getElementById('speakerBioModal'));
        modal.show();
    });
});
