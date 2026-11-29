<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Response;
use App\Core\Session;
use App\Middleware\CsrfMiddleware;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    Response::redirect('index.php');
}

CsrfMiddleware::verify();
Session::destroy();
Session::start();
Session::flash('success', 'Anda telah berhasil keluar dari sesi.');
Response::redirect('index.php');
