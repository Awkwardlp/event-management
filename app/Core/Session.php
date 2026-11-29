<?php

declare(strict_types=1);

namespace App\Core;

use App\Config\Env;

final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $secure = Env::bool('COOKIE_SECURE', false);
        $lifetime = Env::int('SESSION_LIFETIME', 7200);
        $sessName = Env::get('SESSION_NAME', 'CONVERA_SESSID') ?? 'CONVERA_SESSID';

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');

        session_name($sessName);
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();

        // Enforce idle timeout
        if (isset($_SESSION['_last_activity']) && (time() - (int) $_SESSION['_last_activity']) > $lifetime) {
            self::destroy();
            session_start();
            self::flash('warning', 'Sesi Anda telah berakhir karena tidak ada aktivitas. Silakan masuk kembali.');
        }

        $_SESSION['_last_activity'] = time();

        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    public static function csrfToken(): string
    {
        self::start();
        return (string) ($_SESSION['_csrf_token'] ?? '');
    }

    public static function verifyCsrf(?string $token): bool
    {
        self::start();
        $sessionToken = (string) ($_SESSION['_csrf_token'] ?? '');
        return $token !== null && $sessionToken !== '' && hash_equals($sessionToken, $token);
    }

    public static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function setUser(array $user): void
    {
        self::regenerate();
        $_SESSION['auth_user'] = [
            'id'        => (int) $user['id'],
            'email'     => (string) $user['email'],
            'full_name' => (string) $user['full_name'],
            'role_slug' => (string) $user['role_slug'],
            'role_name' => (string) $user['role_name'],
        ];
    }

    public static function user(): ?array
    {
        return $_SESSION['auth_user'] ?? null;
    }

    public static function isLoggedIn(): bool
    {
        return !empty($_SESSION['auth_user']['id']);
    }

    public static function hasRole(string $roleSlug): bool
    {
        return self::isLoggedIn() && (($_SESSION['auth_user']['role_slug'] ?? '') === $roleSlug);
    }

    public static function flash(string $type, string $message): void
    {
        $_SESSION['_flash'][$type] = $message;
    }

    public static function pullFlashes(): array
    {
        $flashes = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $flashes;
    }

    public static function setOldInput(array $data): void
    {
        unset($data['password'], $data['password_confirmation'], $data['current_password'], $data['_csrf_token']);
        $_SESSION['_old_input'] = $data;
    }

    public static function pullOldInput(): array
    {
        $old = $_SESSION['_old_input'] ?? [];
        unset($_SESSION['_old_input']);
        return $old;
    }

    public static function setIntendedUrl(string $url): void
    {
        $_SESSION['_intended_url'] = $url;
    }

    public static function pullIntendedUrl(?string $default = null): ?string
    {
        $url = $_SESSION['_intended_url'] ?? $default;
        unset($_SESSION['_intended_url']);
        return $url;
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }
}
