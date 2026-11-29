<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Response;
use App\Core\Session;
use App\Middleware\AuthMiddleware;
use App\Repositories\PaymentRepository;

AuthMiddleware::handle();

$paymentId = (int) ($_GET['payment_id'] ?? 0);
$payment = (new PaymentRepository())->findById($paymentId);
$user = Session::user();

if (!$payment || empty($payment['proof_image_path'])) {
    Response::abort(404, 'Berkas Tidak Ditemukan', 'Lampiran bukti tidak tersedia.');
}

if (!Session::hasRole('admin') && (int) $payment['booking_user_id'] !== (int) $user['id']) {
    Response::abort(403, 'Akses Ditolak', 'Anda tidak memiliki izin mengakses berkas transaksi ini.');
}

$filename = basename((string) $payment['proof_image_path']);
$fullPath = UPLOAD_PROOF_PATH . DIRECTORY_SEPARATOR . $filename;

if (!is_file($fullPath)) {
    Response::abort(404, 'Berkas Tidak Ditemukan', 'File fisik tidak ditemukan di penyimpanan.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($fullPath) ?: 'application/octet-stream';

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($fullPath));
header('Content-Disposition: inline; filename="' . $filename . '"');
header('X-Content-Type-Options: nosniff');
readfile($fullPath);
exit;
