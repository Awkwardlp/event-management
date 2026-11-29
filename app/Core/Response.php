<?php

declare(strict_types=1);

namespace App\Core;

final class Response
{
    public static function redirect(string $path): never
    {
        $target = str_starts_with($path, 'http://') || str_starts_with($path, 'https://')
            ? $path
            : base_url($path);

        header('Location: ' . $target, true, 302);
        exit;
    }

    public static function json(bool $success, string $message, mixed $data = null, array $errors = [], int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');

        echo json_encode([
            'success' => $success,
            'message' => $message,
            'data'    => $data,
            'errors'  => $errors,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function abort(int $status = 404, string $title = 'Halaman Tidak Ditemukan', string $message = 'Halaman yang Anda cari tidak tersedia atau telah dipindahkan.'): never
    {
        http_response_code($status);
        $errorCode = $status;
        $errorTitle = $title;
        $errorMessage = $message;
        require VIEWS_PATH . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'error.php';
        exit;
    }
}
