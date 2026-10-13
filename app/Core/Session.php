<?php

declare(strict_types=1);

namespace App\Core;

final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443');

        $lifetimeMinutes = (int) Env::get('SESSION_LIFETIME', '120');

        session_name('pos_session');
        session_set_cookie_params([
            'lifetime' => $lifetimeMinutes * 60,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_start();
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function flashErrors(array $errors, array $old = []): void
    {
        unset($old['password'], $old['password_confirmation'], $old['current_password'], $old['new_password']);
        self::put('_errors', $errors);
        self::put('_old', $old);
    }

    public static function clearFormState(): void
    {
        self::forget('_errors');
        self::forget('_old');
    }

    public static function toast(string $type, string $message): void
    {
        $toasts = self::get('_toasts', []);
        $toasts[] = ['type' => $type, 'message' => $message];
        self::put('_toasts', $toasts);
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', $params['secure'], $params['httponly']);
        }
        session_destroy();
    }
}
