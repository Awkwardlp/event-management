<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/app/bootstrap.php';

use App\Core\Response;
use App\Middleware\RoleMiddleware;
use App\Repositories\BookingRepository;
use App\Repositories\PaymentRepository;

RoleMiddleware::handle('admin', true);

$code = trim((string) ($_GET['code'] ?? ''));
$bookingRepo = new BookingRepository();
$paymentRepo = new PaymentRepository();

$booking = $bookingRepo->findByCode($code);
if (!$booking) {
    Response::json(false, 'Booking tidak ditemukan.', null, [], 404);
}

$items = $bookingRepo->getItems((int) $booking['id']);
$payment = $paymentRepo->getLatestByBooking((int) $booking['id']);
if ($payment && !empty($payment['proof_image_path'])) {
    $payment['proof_url'] = base_url('file-proof.php?payment_id=' . (int) $payment['id']);
}

Response::json(true, 'Detail booking dimuat.', [
    'booking'        => $booking,
    'items'          => $items,
    'latest_payment' => $payment,
]);
