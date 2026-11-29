<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Middleware\CsrfMiddleware;
use App\Middleware\RoleMiddleware;
use App\Repositories\EventRepository;
use App\Repositories\TicketRepository;

RoleMiddleware::handle('admin');

$eventRepo = new EventRepository();
$ticketRepo = new TicketRepository();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    CsrfMiddleware::verify();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_event') {
        $id = (int) ($_POST['event_id'] ?? 0);
        $title = trim((string) ($_POST['title'] ?? ''));
        $date = (string) ($_POST['event_date'] ?? '');
        $startTime = (string) ($_POST['start_time'] ?? '08:30');
        $endTime = (string) ($_POST['end_time'] ?? '17:00');
        $venueName = trim((string) ($_POST['venue_name'] ?? ''));
        $venueAddress = trim((string) ($_POST['venue_address'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $category = (string) ($_POST['event_category'] ?? 'workshop');
        $status = (string) ($_POST['status'] ?? 'published');

        $v = (new Validator())
            ->required('title', $title, 'Judul Event')
            ->required('event_date', $date, 'Tanggal Event')
            ->required('venue_name', $venueName, 'Nama Lokasi')
            ->required('description', $description, 'Deskripsi Event');

        if ($v->fails()) {
            Session::flash('error', $v->firstError() ?? 'Data event belum lengkap.');
            Response::redirect('admin/events.php');
        }

        $bannerByCategory = match ($category) {
            'flagship' => 'assets/images/poster-1.png',
            'track'    => 'assets/images/poster-3.png',
            'related'  => 'assets/images/poster-4.png',
            default    => 'assets/images/poster-2.png',
        };

        $payload = [
            'slug'           => slugify($title) . ($id === 0 ? '-' . substr(bin2hex(random_bytes(2)), 0, 4) : ''),
            'title'          => $title,
            'subtitle'       => trim((string) ($_POST['subtitle'] ?? '')),
            'description'    => $description,
            'event_category' => $category,
            'event_date'     => $date,
            'start_time'     => $startTime,
            'end_time'       => $endTime,
            'venue_name'     => $venueName,
            'venue_address'  => $venueAddress,
            'venue_type'     => (string) ($_POST['venue_type'] ?? 'offline'),
            'banner_image'   => $bannerByCategory,
            'status'         => $status,
            'is_featured'    => isset($_POST['is_featured']) ? 1 : 0,
        ];

        if ($id > 0) {
            $eventRepo->update($id, $payload);
            Session::flash('success', 'Data acara berhasil diperbarui.');
        } else {
            $eventRepo->create($payload);
            Session::flash('success', 'Acara baru berhasil ditambahkan.');
        }
        Response::redirect('admin/events.php');
    }

    if ($action === 'delete_event') {
        $id = (int) ($_POST['event_id'] ?? 0);
        if ($eventRepo->hasBookings($id)) {
            Session::flash('error', 'Acara tidak dapat dihapus karena sudah memiliki riwayat transaksi booking.');
        } else {
            $eventRepo->delete($id);
            Session::flash('success', 'Acara berhasil dihapus.');
        }
        Response::redirect('admin/events.php');
    }

    if ($action === 'save_ticket') {
        $ticketId = (int) ($_POST['ticket_id'] ?? 0);
        $eventId = (int) ($_POST['event_id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $tierCode = strtoupper(trim((string) ($_POST['tier_code'] ?? '')));
        $price = (float) ($_POST['price'] ?? 0);
        $quotaTotal = (int) ($_POST['quota_total'] ?? 0);
        $maxBooking = (int) ($_POST['max_per_booking'] ?? 5);
        $benefitsRaw = trim((string) ($_POST['benefits_lines'] ?? ''));

        $v = (new Validator())
            ->required('name', $name, 'Nama Tiket')
            ->required('tier_code', $tierCode, 'Kode Tier')
            ->numericRange('price', $price, 0, 100000000, 'Harga Tiket')
            ->numericRange('quota_total', $quotaTotal, 1, 100000, 'Kuota Total');

        if ($v->fails()) {
            Session::flash('error', $v->firstError() ?? 'Data kategori tiket tidak valid.');
            Response::redirect('admin/events.php');
        }

        if ($ticketId > 0) {
            $existing = $ticketRepo->findById($ticketId);
            if ($existing && $quotaTotal < ((int) $existing['quota_sold'] + (int) $existing['quota_reserved'])) {
                Session::flash('error', 'Kuota total tidak boleh lebih kecil dari jumlah tiket yang sudah terjual dan ditahan.');
                Response::redirect('admin/events.php');
            }
        }

        $benefitsLines = array_values(array_filter(array_map('trim', explode("\n", $benefitsRaw))));
        $payload = [
            'event_id'        => $eventId,
            'name'            => $name,
            'tier_code'       => $tierCode,
            'description'     => trim((string) ($_POST['description'] ?? '')),
            'benefits'        => json_encode($benefitsLines, JSON_UNESCAPED_UNICODE),
            'price'           => $price,
            'quota_total'     => $quotaTotal,
            'max_per_booking' => $maxBooking,
            'status'          => (string) ($_POST['status'] ?? 'active'),
        ];

        if ($ticketId > 0) {
            $ticketRepo->update($ticketId, $payload);
            Session::flash('success', 'Kategori tiket berhasil diperbarui.');
        } else {
            $ticketRepo->create($payload);
            Session::flash('success', 'Kategori tiket baru berhasil ditambahkan.');
        }
        Response::redirect('admin/events.php');
    }

    if ($action === 'delete_ticket') {
        $ticketId = (int) ($_POST['ticket_id'] ?? 0);
        if ($ticketRepo->hasBookingItems($ticketId)) {
            Session::flash('error', 'Kategori tiket sudah dipakai pada transaksi peserta. Ubah status menjadi Hidden jika ingin menonaktifkan.');
        } else {
            $ticketRepo->delete($ticketId);
            Session::flash('success', 'Kategori tiket dihapus.');
        }
        Response::redirect('admin/events.php');
    }
}

$events = $eventRepo->allForAdmin();
$tickets = $ticketRepo->allForAdmin();

$adminTitle = 'Manajemen Multi-Event & Kategori Tiket';
$activeMenu = 'events';
require VIEWS_PATH . '/layouts/admin_layout_top.php';
?>

<div class="row g-4">
    <!-- Events Panel -->
    <div class="col-12">
        <div class="card-surface p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h2 class="h5 fw-800 mb-0">Daftar Acara (Flagship &amp; Multi-Event)</h2>
                    <small class="text-ink-400">Kelola acara seminar utama, workshop teknis, summit track, dan related events.</small>
                </div>
                <button type="button" class="btn-accent btn-sm js-new-event" data-bs-toggle="modal" data-bs-target="#eventModal">
                    <i class="bi bi-plus-lg"></i> Tambah Event
                </button>
            </div>

            <div class="table-responsive">
                <table class="table-editorial">
                    <thead>
                        <tr>
                            <th>Judul Acara</th>
                            <th>Kategori</th>
                            <th>Tanggal &amp; Lokasi</th>
                            <th>Terjual / Kuota</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($events as $ev): ?>
                            <tr>
                                <td>
                                    <div class="fw-bold"><?= e($ev['title']) ?></div>
                                    <div class="small text-ink-400"><?= e($ev['subtitle']) ?></div>
                                </td>
                                <td><span class="badge-pill badge-status-info"><?= e(strtoupper((string) $ev['event_category'])) ?></span></td>
                                <td class="small">
                                    <strong><?= e(format_tanggal_id((string) $ev['event_date'])) ?></strong><br>
                                    <span class="text-ink-600"><?= e($ev['venue_name']) ?></span>
                                </td>
                                <td class="font-mono fw-bold small"><?= (int) $ev['total_sold'] ?> / <?= (int) $ev['total_quota'] ?></td>
                                <td>
                                    <span class="badge-pill <?= $ev['status'] === 'published' ? 'badge-status-success' : 'badge-status-muted' ?>">
                                        <?= e(strtoupper((string) $ev['status'])) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <button type="button" class="btn-outline-slate btn-sm js-edit-event"
                                            data-event="<?= e(json_encode($ev, JSON_UNESCAPED_UNICODE)) ?>"
                                            data-bs-toggle="modal" data-bs-target="#eventModal">Edit</button>
                                    <form method="post" action="<?= e(base_url('admin/events.php')) ?>" class="d-inline"
                                          data-confirm-message="Hapus acara <?= e($ev['title']) ?>?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_event">
                                        <input type="hidden" name="event_id" value="<?= (int) $ev['id'] ?>">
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

    <!-- Tickets Panel -->
    <div class="col-12">
        <div class="card-surface p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h2 class="h5 fw-800 mb-0">Kategori &amp; Kuota Tiket</h2>
                    <small class="text-ink-400">Atur harga IDR, kuota total, batas per transaksi, dan benefit tiap tier.</small>
                </div>
                <button type="button" class="btn-primary-indigo btn-sm js-new-ticket" data-bs-toggle="modal" data-bs-target="#ticketModal">
                    <i class="bi bi-plus-lg"></i> Tambah Kategori Tiket
                </button>
            </div>

            <div class="table-responsive">
                <table class="table-editorial">
                    <thead>
                        <tr>
                            <th>Nama Tiket &amp; Tier</th>
                            <th>Acara</th>
                            <th>Harga</th>
                            <th>Terjual / Ditahan / Total</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tickets as $tk): ?>
                            <tr>
                                <td>
                                    <div class="fw-bold"><?= e($tk['name']) ?></div>
                                    <div class="font-mono small text-ink-400"><?= e($tk['tier_code']) ?></div>
                                </td>
                                <td class="small"><?= e($tk['event_title']) ?></td>
                                <td class="font-mono fw-bold"><?= e(format_rupiah($tk['price'])) ?></td>
                                <td class="font-mono small">
                                    <strong><?= (int) $tk['quota_sold'] ?></strong> /
                                    <span class="text-warning"><?= (int) $tk['quota_reserved'] ?></span> /
                                    <?= (int) $tk['quota_total'] ?>
                                    <span class="text-success ms-1">(Sisa <?= (int) $tk['available_quota'] ?>)</span>
                                </td>
                                <td><span class="badge-pill badge-status-info"><?= e(strtoupper((string) $tk['status'])) ?></span></td>
                                <td class="text-end">
                                    <button type="button" class="btn-outline-slate btn-sm js-edit-ticket"
                                            data-ticket="<?= e(json_encode($tk, JSON_UNESCAPED_UNICODE)) ?>"
                                            data-bs-toggle="modal" data-bs-target="#ticketModal">Edit</button>
                                    <form method="post" action="<?= e(base_url('admin/events.php')) ?>" class="d-inline"
                                          data-confirm-message="Hapus kategori tiket <?= e($tk['name']) ?>?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_ticket">
                                        <input type="hidden" name="ticket_id" value="<?= (int) $tk['id'] ?>">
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

<!-- Event Modal -->
<div class="modal fade" id="eventModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="post" action="<?= e(base_url('admin/events.php')) ?>" class="modal-content p-3">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_event">
            <input type="hidden" name="event_id" id="evId" value="0">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-800" id="evModalTitle">Tambah / Edit Acara</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-md-8">
                    <label class="form-label" for="evTitle">Judul Acara</label>
                    <input type="text" id="evTitle" name="title" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="evCat">Kategori</label>
                    <select id="evCat" name="event_category" class="form-select">
                        <option value="flagship">Flagship</option>
                        <option value="workshop">Workshop</option>
                        <option value="track">Summit Track</option>
                        <option value="related">Related Event</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="evSub">Subjudul / Tagline</label>
                    <input type="text" id="evSub" name="subtitle" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="evDate">Tanggal</label>
                    <input type="date" id="evDate" name="event_date" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="evStart">Jam Mulai</label>
                    <input type="time" id="evStart" name="start_time" class="form-control" value="08:30" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="evEnd">Jam Selesai</label>
                    <input type="time" id="evEnd" name="end_time" class="form-control" value="17:00" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="evVenue">Nama Venue</label>
                    <input type="text" id="evVenue" name="venue_name" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="evVenueType">Format Acara</label>
                    <select id="evVenueType" name="venue_type" class="form-select">
                        <option value="offline">Offline</option>
                        <option value="hybrid">Hybrid</option>
                        <option value="online">Online</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="evAddr">Alamat Lengkap</label>
                    <input type="text" id="evAddr" name="venue_address" class="form-control" required>
                </div>
                <div class="col-12">
                    <label class="form-label" for="evDesc">Deskripsi</label>
                    <textarea id="evDesc" name="description" rows="3" class="form-control" required></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="evStatus">Status Publikasi</label>
                    <select id="evStatus" name="status" class="form-select">
                        <option value="published">Published</option>
                        <option value="draft">Draft</option>
                        <option value="ongoing">Ongoing</option>
                        <option value="completed">Completed</option>
                    </select>
                </div>
                <div class="col-md-6 d-flex align-items-end">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="evFeat" name="is_featured" checked>
                        <label class="form-check-label fw-semibold" for="evFeat">Tampilkan di Landing Page</label>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="submit" class="btn-accent">Simpan Acara</button>
            </div>
        </form>
    </div>
</div>

<!-- Ticket Modal -->
<div class="modal fade" id="ticketModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="post" action="<?= e(base_url('admin/events.php')) ?>" class="modal-content p-3">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_ticket">
            <input type="hidden" name="ticket_id" id="tkId" value="0">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-800">Tambah / Edit Kategori Tiket</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-12">
                    <label class="form-label" for="tkEventId">Acara Terkait</label>
                    <select id="tkEventId" name="event_id" class="form-select" required>
                        <?php foreach ($events as $ev): ?>
                            <option value="<?= (int) $ev['id'] ?>"><?= e($ev['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-8">
                    <label class="form-label" for="tkName">Nama Kategori Tiket</label>
                    <input type="text" id="tkName" name="name" class="form-control" required placeholder="Misal: Mahasiswa / Regular / VIP">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="tkCode">Kode Tier</label>
                    <input type="text" id="tkCode" name="tier_code" class="form-control font-mono" required placeholder="MHS / REG / VIP">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="tkPrice">Harga (IDR)</label>
                    <input type="number" id="tkPrice" name="price" class="form-control" min="0" step="1000" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="tkQuota">Kuota Total</label>
                    <input type="number" id="tkQuota" name="quota_total" class="form-control" min="1" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="tkMax">Maks / Transaksi</label>
                    <input type="number" id="tkMax" name="max_per_booking" class="form-control" min="1" max="20" value="5" required>
                </div>
                <div class="col-md-8">
                    <label class="form-label" for="tkDesc">Deskripsi Singkat</label>
                    <input type="text" id="tkDesc" name="description" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="tkStatus">Status</label>
                    <select id="tkStatus" name="status" class="form-select">
                        <option value="active">Active</option>
                        <option value="sold_out">Sold Out</option>
                        <option value="hidden">Hidden</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="tkBenefits">Daftar Benefit (1 poin per baris)</label>
                    <textarea id="tkBenefits" name="benefits_lines" rows="3" class="form-control" placeholder="Akses seluruh sesi utama&#10;E-Sertifikat terverifikasi"></textarea>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="submit" class="btn-primary-indigo">Simpan Tiket</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelector('.js-new-event')?.addEventListener('click', function () {
        document.getElementById('evId').value = '0';
        document.getElementById('evTitle').value = '';
        document.getElementById('evSub').value = '';
        document.getElementById('evDesc').value = '';
    });
    document.querySelectorAll('.js-edit-event').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const d = JSON.parse(btn.dataset.event);
            document.getElementById('evId').value = d.id;
            document.getElementById('evTitle').value = d.title;
            document.getElementById('evSub').value = d.subtitle || '';
            document.getElementById('evCat').value = d.event_category;
            document.getElementById('evDate').value = d.event_date;
            document.getElementById('evStart').value = String(d.start_time).slice(0, 5);
            document.getElementById('evEnd').value = String(d.end_time).slice(0, 5);
            document.getElementById('evVenue').value = d.venue_name;
            document.getElementById('evVenueType').value = d.venue_type;
            document.getElementById('evAddr').value = d.venue_address;
            document.getElementById('evDesc').value = d.description;
            document.getElementById('evStatus').value = d.status;
            document.getElementById('evFeat').checked = Number(d.is_featured) === 1;
        });
    });

    document.querySelector('.js-new-ticket')?.addEventListener('click', function () {
        document.getElementById('tkId').value = '0';
        document.getElementById('tkName').value = '';
        document.getElementById('tkCode').value = '';
        document.getElementById('tkBenefits').value = '';
    });
    document.querySelectorAll('.js-edit-ticket').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const d = JSON.parse(btn.dataset.ticket);
            document.getElementById('tkId').value = d.id;
            document.getElementById('tkEventId').value = d.event_id;
            document.getElementById('tkName').value = d.name;
            document.getElementById('tkCode').value = d.tier_code;
            document.getElementById('tkPrice').value = d.price;
            document.getElementById('tkQuota').value = d.quota_total;
            document.getElementById('tkMax').value = d.max_per_booking;
            document.getElementById('tkDesc').value = d.description || '';
            document.getElementById('tkStatus').value = d.status;
            try {
                const arr = JSON.parse(d.benefits || '[]');
                document.getElementById('tkBenefits').value = Array.isArray(arr) ? arr.join('\n') : '';
            } catch (e) {
                document.getElementById('tkBenefits').value = '';
            }
        });
    });
});
</script>

<?php require VIEWS_PATH . '/layouts/admin_layout_bottom.php'; ?>
