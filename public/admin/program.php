<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Middleware\CsrfMiddleware;
use App\Middleware\RoleMiddleware;
use App\Repositories\EventRepository;
use App\Repositories\ScheduleRepository;
use App\Repositories\SpeakerRepository;

RoleMiddleware::handle('admin');

$eventRepo = new EventRepository();
$scheduleRepo = new ScheduleRepository();
$speakerRepo = new SpeakerRepository();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    CsrfMiddleware::verify();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_schedule') {
        $id = (int) ($_POST['schedule_id'] ?? 0);
        $title = trim((string) ($_POST['session_title'] ?? ''));
        $track = trim((string) ($_POST['track_name'] ?? ''));
        $start = (string) ($_POST['start_time'] ?? '');
        $end = (string) ($_POST['end_time'] ?? '');

        $v = (new Validator())
            ->required('session_title', $title, 'Judul Sesi')
            ->required('track_name', $track, 'Track')
            ->required('session_date', $_POST['session_date'] ?? '', 'Tanggal Sesi');

        if ($start >= $end) {
            $v->addError('end_time', 'Jam selesai harus lebih besar dari jam mulai.');
        }

        if ($v->fails()) {
            Session::flash('error', $v->firstError() ?? 'Data jadwal tidak valid.');
            Response::redirect('admin/program.php');
        }

        $payload = [
            'event_id'      => (int) $_POST['event_id'],
            'speaker_id'    => $_POST['speaker_id'] ?? null,
            'session_title' => $title,
            'track_name'    => $track,
            'session_type'  => (string) ($_POST['session_type'] ?? 'keynote'),
            'description'   => trim((string) ($_POST['description'] ?? '')),
            'session_date'  => (string) $_POST['session_date'],
            'start_time'    => $start,
            'end_time'      => $end,
            'room_location' => trim((string) ($_POST['room_location'] ?? 'Main Ballroom')),
            'sort_order'    => (int) ($_POST['sort_order'] ?? 1),
        ];

        if ($id > 0) {
            $scheduleRepo->update($id, $payload);
            Session::flash('success', 'Sesi jadwal berhasil diperbarui.');
        } else {
            $scheduleRepo->create($payload);
            Session::flash('success', 'Sesi jadwal baru ditambahkan.');
        }
        Response::redirect('admin/program.php');
    }

    if ($action === 'delete_schedule') {
        $scheduleRepo->delete((int) ($_POST['schedule_id'] ?? 0));
        Session::flash('success', 'Sesi jadwal dihapus.');
        Response::redirect('admin/program.php');
    }

    if ($action === 'save_speaker') {
        $id = (int) ($_POST['speaker_id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $job = trim((string) ($_POST['job_title'] ?? ''));
        $org = trim((string) ($_POST['organization'] ?? ''));

        $v = (new Validator())
            ->required('name', $name, 'Nama Pembicara')
            ->required('job_title', $job, 'Jabatan')
            ->required('organization', $org, 'Organisasi/Perusahaan');

        if ($v->fails()) {
            Session::flash('error', $v->firstError() ?? 'Data pembicara belum lengkap.');
            Response::redirect('admin/program.php');
        }

        $payload = [
            'name'         => $name,
            'job_title'    => $job,
            'organization' => $org,
            'bio'          => trim((string) ($_POST['bio'] ?? '')),
            'accent_color' => (string) ($_POST['accent_color'] ?? 'gold'),
            'photo_path'   => 'assets/images/speaker-' . ((($id ?: random_int(1, 4)) % 4) + 1) . '.png',
        ];

        if ($id > 0) {
            $speakerRepo->update($id, $payload);
            if (!empty($_POST['event_id'])) {
                $speakerRepo->assignToEvent((int) $_POST['event_id'], $id, (string) ($_POST['speaker_role'] ?? 'keynote'));
            }
            Session::flash('success', 'Data pembicara diperbarui.');
        } else {
            $speakerRepo->create(
                $payload,
                !empty($_POST['event_id']) ? (int) $_POST['event_id'] : null,
                (string) ($_POST['speaker_role'] ?? 'keynote')
            );
            Session::flash('success', 'Pembicara baru ditambahkan.');
        }
        Response::redirect('admin/program.php');
    }

    if ($action === 'delete_speaker') {
        $speakerRepo->delete((int) ($_POST['speaker_id'] ?? 0));
        Session::flash('success', 'Pembicara dihapus.');
        Response::redirect('admin/program.php');
    }
}

$events = $eventRepo->allForAdmin();
$schedules = $scheduleRepo->allForAdmin();
$speakers = $speakerRepo->all();

$adminTitle = 'Manajemen Jadwal & Pembicara';
$activeMenu = 'program';
require VIEWS_PATH . '/layouts/admin_layout_top.php';
?>

<div class="row g-4">
    <!-- Schedules Section -->
    <div class="col-12">
        <div class="card-surface p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 fw-800 mb-0">Jadwal Sesi Seminar &amp; Workshop</h2>
                <button type="button" class="btn-accent btn-sm js-new-schedule" data-bs-toggle="modal" data-bs-target="#scheduleModal">
                    <i class="bi bi-plus-lg"></i> Tambah Sesi Jadwal
                </button>
            </div>
            <div class="table-responsive">
                <table class="table-editorial">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Judul Sesi &amp; Pembicara</th>
                            <th>Track &amp; Tipe</th>
                            <th>Lokasi</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($schedules as $sc): ?>
                            <tr>
                                <td class="font-mono small">
                                    <strong><?= e(date('H:i', strtotime((string) $sc['start_time']))) ?> - <?= e(date('H:i', strtotime((string) $sc['end_time']))) ?></strong><br>
                                    <span class="text-ink-400"><?= e(format_tanggal_id((string) $sc['session_date'])) ?></span>
                                </td>
                                <td>
                                    <div class="fw-bold"><?= e($sc['session_title']) ?></div>
                                    <div class="meta-inline-strip small text-ink-600">
                                        <span><?= e($sc['speaker_name'] ?: 'Panitia CONVERA') ?></span>
                                        <span><?= e($sc['event_title']) ?></span>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge-pill badge-status-info"><?= e(strtoupper((string) $sc['session_type'])) ?></span>
                                    <span class="badge-pill badge-status-muted"><?= e($sc['track_name']) ?></span>
                                </td>
                                <td class="small"><?= e($sc['room_location']) ?></td>
                                <td class="text-end">
                                    <button type="button" class="btn-outline-slate btn-sm js-edit-schedule"
                                            data-schedule="<?= e(json_encode($sc, JSON_UNESCAPED_UNICODE)) ?>"
                                            data-bs-toggle="modal" data-bs-target="#scheduleModal">Edit</button>
                                    <form method="post" action="<?= e(base_url('admin/program.php')) ?>" class="d-inline" data-confirm-message="Hapus sesi ini?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_schedule">
                                        <input type="hidden" name="schedule_id" value="<?= (int) $sc['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Speakers Section -->
    <div class="col-12">
        <div class="card-surface p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 fw-800 mb-0">Direktori Pembicara</h2>
                <button type="button" class="btn-primary-indigo btn-sm js-new-speaker" data-bs-toggle="modal" data-bs-target="#speakerModal">
                    <i class="bi bi-plus-lg"></i> Tambah Pembicara
                </button>
            </div>
            <div class="table-responsive">
                <table class="table-editorial">
                    <thead>
                        <tr>
                            <th>Nama &amp; Peran</th>
                            <th>Organisasi</th>
                            <th>Ditugaskan pada Event</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($speakers as $sp): ?>
                            <tr>
                                <td>
                                    <div class="fw-bold"><?= e($sp['name']) ?></div>
                                    <div class="small text-ink-600"><?= e($sp['job_title']) ?></div>
                                </td>
                                <td class="small fw-semibold"><?= e($sp['organization']) ?></td>
                                <td class="small text-ink-600"><?= e($sp['event_titles'] ?: '-') ?></td>
                                <td class="text-end">
                                    <button type="button" class="btn-outline-slate btn-sm js-edit-speaker"
                                            data-speaker="<?= e(json_encode($sp, JSON_UNESCAPED_UNICODE)) ?>"
                                            data-bs-toggle="modal" data-bs-target="#speakerModal">Edit</button>
                                    <form method="post" action="<?= e(base_url('admin/program.php')) ?>" class="d-inline" data-confirm-message="Hapus pembicara <?= e($sp['name']) ?>?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_speaker">
                                        <input type="hidden" name="speaker_id" value="<?= (int) $sp['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Schedule Modal -->
<div class="modal fade" id="scheduleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="post" action="<?= e(base_url('admin/program.php')) ?>" class="modal-content p-3">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_schedule">
            <input type="hidden" name="schedule_id" id="scId" value="0">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-800">Tambah / Edit Sesi Jadwal</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="scEvent">Event</label>
                    <select id="scEvent" name="event_id" class="form-select" required>
                        <?php foreach ($events as $ev): ?>
                            <option value="<?= (int) $ev['id'] ?>"><?= e($ev['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="scSpeaker">Pembicara</label>
                    <select id="scSpeaker" name="speaker_id" class="form-select">
                        <option value="">-- Panitia / Tanpa Pembicara --</option>
                        <?php foreach ($speakers as $sp): ?>
                            <option value="<?= (int) $sp['id'] ?>"><?= e($sp['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="scTitle">Judul Sesi</label>
                    <input type="text" id="scTitle" name="session_title" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="scTrack">Nama Track</label>
                    <input type="text" id="scTrack" name="track_name" class="form-control" required placeholder="AI & Data / Cloud & Security">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="scType">Tipe Sesi</label>
                    <select id="scType" name="session_type" class="form-select">
                        <option value="keynote">Keynote</option>
                        <option value="panel">Panel</option>
                        <option value="workshop">Workshop</option>
                        <option value="break">Break / Registrasi</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="scRoom">Ruangan</label>
                    <input type="text" id="scRoom" name="room_location" class="form-control" required value="Auditorium Utama">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="scDate">Tanggal</label>
                    <input type="date" id="scDate" name="session_date" class="form-control" required value="2026-12-12">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="scStart">Jam Mulai</label>
                    <input type="time" id="scStart" name="start_time" class="form-control" required value="09:00">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="scEnd">Jam Selesai</label>
                    <input type="time" id="scEnd" name="end_time" class="form-control" required value="10:30">
                </div>
                <div class="col-12">
                    <label class="form-label" for="scDesc">Ringkasan Materi</label>
                    <textarea id="scDesc" name="description" rows="2" class="form-control"></textarea>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="submit" class="btn-accent">Simpan Jadwal</button>
            </div>
        </form>
    </div>
</div>

<!-- Speaker Modal -->
<div class="modal fade" id="speakerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" action="<?= e(base_url('admin/program.php')) ?>" class="modal-content p-3">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_speaker">
            <input type="hidden" name="speaker_id" id="spId" value="0">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-800">Tambah / Edit Pembicara</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-12">
                    <label class="form-label" for="spName">Nama Lengkap &amp; Gelar</label>
                    <input type="text" id="spName" name="name" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="spJob">Jabatan</label>
                    <input type="text" id="spJob" name="job_title" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="spOrg">Organisasi</label>
                    <input type="text" id="spOrg" name="organization" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="spEvent">Tautkan ke Event</label>
                    <select id="spEvent" name="event_id" class="form-select">
                        <?php foreach ($events as $ev): ?>
                            <option value="<?= (int) $ev['id'] ?>"><?= e($ev['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="spColor">Warna Aksen Avatar</label>
                    <select id="spColor" name="accent_color" class="form-select">
                        <option value="gold">Canary Gold</option>
                        <option value="lilac">Periwinkle Lilac</option>
                        <option value="indigo">Royal Indigo</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="spBio">Biografi Singkat</label>
                    <textarea id="spBio" name="bio" rows="3" class="form-control"></textarea>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="submit" class="btn-primary-indigo">Simpan Pembicara</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelector('.js-new-schedule')?.addEventListener('click', function () {
        document.getElementById('scId').value = '0';
        document.getElementById('scTitle').value = '';
        document.getElementById('scDesc').value = '';
    });
    document.querySelectorAll('.js-edit-schedule').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const d = JSON.parse(btn.dataset.schedule);
            document.getElementById('scId').value = d.id;
            document.getElementById('scEvent').value = d.event_id;
            document.getElementById('scSpeaker').value = d.speaker_id || '';
            document.getElementById('scTitle').value = d.session_title;
            document.getElementById('scTrack').value = d.track_name;
            document.getElementById('scType').value = d.session_type;
            document.getElementById('scRoom').value = d.room_location;
            document.getElementById('scDate').value = d.session_date;
            document.getElementById('scStart').value = String(d.start_time).slice(0, 5);
            document.getElementById('scEnd').value = String(d.end_time).slice(0, 5);
            document.getElementById('scDesc').value = d.description || '';
        });
    });

    document.querySelector('.js-new-speaker')?.addEventListener('click', function () {
        document.getElementById('spId').value = '0';
        document.getElementById('spName').value = '';
        document.getElementById('spJob').value = '';
        document.getElementById('spOrg').value = '';
        document.getElementById('spBio').value = '';
    });
    document.querySelectorAll('.js-edit-speaker').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const d = JSON.parse(btn.dataset.speaker);
            document.getElementById('spId').value = d.id;
            document.getElementById('spName').value = d.name;
            document.getElementById('spJob').value = d.job_title;
            document.getElementById('spOrg').value = d.organization;
            document.getElementById('spColor').value = d.accent_color || 'gold';
            document.getElementById('spBio').value = d.bio || '';
        });
    });
});
</script>

<?php require VIEWS_PATH . '/layouts/admin_layout_bottom.php'; ?>
