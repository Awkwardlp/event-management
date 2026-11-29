<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\Core\Response;
use App\Repositories\TicketRepository;
use App\Services\BookingService;

(new BookingService())->releaseExpiredBookings();

$eventId = (int) ($_GET['event_id'] ?? 1);
$tickets = (new TicketRepository())->getActiveByEvent($eventId);

$payload = array_map(static function (array $t): array {
    return [
        'id'              => (int) $t['id'],
        'name'            => $t['name'],
        'tier_code'       => $t['tier_code'],
        'price'           => (float) $t['price'],
        'available_quota' => (int) $t['available_quota'],
        'status'          => $t['status'],
    ];
}, $tickets);

Response::json(true, 'Ketersediaan kuota diperbarui.', $payload);
