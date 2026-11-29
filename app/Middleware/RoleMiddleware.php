<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Response;
use App\Core\Session;

final class RoleMiddleware
{
    public static function handle(string $requiredRole, bool $json = false): void
    {
        AuthMiddleware::handle($json);

        if (Session::hasRole($requiredRole)) {
            return;
        }

        if ($json) {
            Response::json(false, 'Anda tidak memiliki izin akses untuk tindakan ini.', null, [], 403);
        }

        Response::abort(403, 'Akses Ditolak', 'Anda tidak memiliki hak akses untuk membuka halaman tersebut.');
    }
}
