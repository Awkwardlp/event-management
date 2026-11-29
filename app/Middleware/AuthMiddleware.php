<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Response;
use App\Core\Session;

final class AuthMiddleware
{
    public static function handle(bool $json = false): void
    {
        if (Session::isLoggedIn()) {
            return;
        }

        if ($json) {
            Response::json(false, 'Autentikasi diperlukan. Silakan masuk terlebih dahulu.', null, [], 401);
        }

        $requestUri = $_SERVER['REQUEST_URI'] ?? '';
        if ($requestUri !== '') {
            Session::setIntendedUrl($requestUri);
        }

        Session::flash('warning', 'Silakan masuk terlebih dahulu untuk melanjutkan.');
        Response::redirect('login.php');
    }
}
