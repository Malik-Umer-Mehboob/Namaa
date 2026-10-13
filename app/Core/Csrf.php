<?php

declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    public static function token(): string
    {
        $token = Session::get('_csrf_token');
        if (!is_string($token) || strlen($token) < 32) {
            $token = bin2hex(random_bytes(32));
            Session::put('_csrf_token', $token);
        }
        return $token;
    }

    public static function verify(?string $token): bool
    {
        $session = Session::get('_csrf_token');
        if (!is_string($session) || !is_string($token) || $token === '') {
            return false;
        }
        return hash_equals($session, $token);
    }

    public static function assert(): void
    {
        $token = $_POST['_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        if (!self::verify(is_string($token) ? $token : null)) {
            http_response_code(419);
            Session::toast('error', 'Your session expired. Please try again.');
            $referer = $_SERVER['HTTP_REFERER'] ?? url('/login');
            header('Location: ' . $referer);
            exit;
        }
    }
}
