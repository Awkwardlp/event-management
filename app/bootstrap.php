<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once __DIR__ . '/Config/Env.php';
require_once __DIR__ . '/Config/app.php';
require_once __DIR__ . '/Helpers/format_helper.php';
require_once __DIR__ . '/Helpers/upload_helper.php';

use App\Config\Env;
use App\Core\Session;

if (Env::bool('APP_DEBUG', false)) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

Session::start();
