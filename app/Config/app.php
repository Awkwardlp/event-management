<?php

declare(strict_types=1);

use App\Config\Env;

define('ROOT_PATH', dirname(__DIR__, 2));
define('APP_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'app');
define('PUBLIC_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'public');
define('VIEWS_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'views');
define('STORAGE_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'storage');
define('UPLOAD_PROOF_PATH', STORAGE_PATH . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'payment_proofs');
define('QRCODE_PATH', STORAGE_PATH . DIRECTORY_SEPARATOR . 'qrcodes');
define('LOG_PATH', STORAGE_PATH . DIRECTORY_SEPARATOR . 'logs');

Env::load(ROOT_PATH . DIRECTORY_SEPARATOR . '.env');

date_default_timezone_set(Env::get('APP_TIMEZONE', 'Asia/Jakarta') ?? 'Asia/Jakarta');

/**
 * Resolve dynamic base URL so app works seamlessly across php -S, XAMPP subfolder, or root domain.
 */
function base_url(string $path = ''): string
{
    static $resolvedBase = null;

    if ($resolvedBase === null) {
        $configured = trim((string) Env::get('APP_BASE_URL', ''));
        if ($configured !== '' && strtolower($configured) !== 'auto' && PHP_SAPI === 'cli') {
            $resolvedBase = rtrim($configured, '/');
        } elseif (!empty($_SERVER['HTTP_HOST'])) {
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['SERVER_PORT'] ?? null) == 443)
                || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
            $scheme = $isHttps ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'];

            $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
            $baseDir = '';
            $publicPos = strpos($scriptName, '/public/');
            if ($publicPos !== false) {
                $baseDir = substr($scriptName, 0, $publicPos + 7);
            } else {
                // Built-in server with -t public or VirtualHost pointing directly to public/
                $baseDir = '';
            }
            $resolvedBase = $scheme . '://' . $host . rtrim($baseDir, '/');
        } else {
            $resolvedBase = rtrim($configured, '/');
        }
    }

    $cleanPath = ltrim($path, '/');
    return $cleanPath === '' ? $resolvedBase : $resolvedBase . '/' . $cleanPath;
}

function app_log(string $level, string $message, array $context = []): void
{
    if (!is_dir(LOG_PATH)) {
        @mkdir(LOG_PATH, 0755, true);
    }
    $date = date('Y-m-d H:i:s');
    $ctx = $context !== [] ? ' ' . json_encode($context, JSON_UNESCAPED_UNICODE) : '';
    $line = "[{$date}] [{$level}] {$message}{$ctx}" . PHP_EOL;
    @file_put_contents(LOG_PATH . DIRECTORY_SEPARATOR . 'app_error.log', $line, FILE_APPEND);
}
