<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/app/bootstrap.php';

use App\Core\Response;
use App\Core\Session;
use App\Middleware\CsrfMiddleware;
use App\Middleware\RoleMiddleware;
use App\Repositories\IssuedTicketRepository;
use App\Services\TicketIssuerService;

RoleMiddleware::handle('admin', true);
CsrfMiddleware::verify(true);

$code = trim((string) ($_POST['ticket_code'] ?? ''));
$admin = Session::user();

$result = (new TicketIssuerService())->checkInByCode($code, (int) $admin['id']);
$recent = (new IssuedTicketRepository())->recentCheckIns(12);

$recentHtml = '';
foreach ($recent as $row) {
    $recentHtml .= '<tr>'
        . '<td class="font-mono fw-bold small">' . e($row['ticket_code']) . '</td>'
        . '<td><div class="fw-semibold">' . e($row['holder_name']) . '</div><div class="small text-ink-400">' . e($row['ticket_name']) . '</div></td>'
        . '<td class="small">' . e($row['event_title']) . '</td>'
        . '<td class="small font-mono">' . e(date('d M Y H:i', strtotime((string) $row['checked_in_at']))) . ' WIB</td>'
        . '</tr>';
}

Response::json($result['ok'], $result['message'], [
    'status'      => $result['status'],
    'ticket'      => $result['ticket'] ?? null,
    'recent_html' => $recentHtml,
]);
