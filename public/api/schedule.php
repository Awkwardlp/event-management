<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\Core\Response;
use App\Repositories\ScheduleRepository;

$repo = new ScheduleRepository();
$rows = $repo->filter([
    'event_id' => $_GET['event_id'] ?? '',
    'track'    => $_GET['track'] ?? 'all',
    'type'     => $_GET['type'] ?? 'all',
    'q'        => $_GET['q'] ?? '',
]);

$formatted = array_map(static function (array $row): array {
    $row['date_formatted'] = format_tanggal_id((string) $row['session_date']);
    $row['start_formatted'] = date('H:i', strtotime((string) $row['start_time']));
    $row['end_formatted'] = date('H:i', strtotime((string) $row['end_time'])) . ' WIB';
    return $row;
}, $rows);

Response::json(true, 'Daftar jadwal berhasil dimuat.', $formatted);
