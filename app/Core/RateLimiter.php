<?php

declare(strict_types=1);

namespace App\Core;

final class RateLimiter
{
    public static function tooManyAttempts(string $ip, string $identifier): bool
    {
        $max = (int) Env::get('LOGIN_MAX_ATTEMPTS', '5');
        $decay = (int) Env::get('LOGIN_DECAY_MINUTES', '15');

        $stmt = Database::pdo()->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE ip_address = ? AND identifier = ? AND success = 0
               AND created_at >= (NOW() - INTERVAL ? MINUTE)'
        );
        $stmt->execute([$ip, mb_strtolower($identifier), $decay]);
        return (int) $stmt->fetchColumn() >= $max;
    }

    public static function hit(string $ip, string $identifier, bool $success): void
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO login_attempts (ip_address, identifier, success, created_at)
             VALUES (?, ?, ?, NOW())'
        );
        $stmt->execute([$ip, mb_strtolower($identifier), $success ? 1 : 0]);
    }

    public static function clear(string $ip, string $identifier): void
    {
        $stmt = Database::pdo()->prepare(
            'DELETE FROM login_attempts WHERE ip_address = ? AND identifier = ?'
        );
        $stmt->execute([$ip, mb_strtolower($identifier)]);
    }
}
