<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Response;
use App\Core\Session;

final class CsrfMiddleware
{
    public static function verify(bool $json = false): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return;
        }

        $token = $_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (Session::verifyCsrf(is_string($token) ? $token : null)) {
            return;
        }

        if ($json) {
            Response::json(false, 'Token keamanan (CSRF) tidak valid atau sesi kedaluwarsa. Muat ulang halaman.', null, [], 403);
        }

        Response::abort(403, 'Permintaan Tidak Valid', 'Token keamanan formulir tidak cocok atau sesi Anda sudah berakhir. Silakan kembali dan muat ulang halaman.');
    }
}
