<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Response;

Response::abort(404, 'Halaman Tidak Ditemukan', 'Halaman yang Anda cari tidak tersedia atau telah dipindahkan.');
