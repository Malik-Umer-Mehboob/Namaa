<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Installation-wide settings controlled by the super admin. */
final class AppSetting
{
    public static function get(string $key, string $default = ''): string
    {
        $stmt = Database::pdo()->prepare('SELECT setting_value FROM app_settings WHERE setting_key = ?');
        $stmt->execute([$key]);
        $value = $stmt->fetchColumn();
        return $value === false ? $default : (string) $value;
    }

    public static function set(string $key, string $value): void
    {
        Database::pdo()->prepare(
            'INSERT INTO app_settings (setting_key, setting_value, updated_at) VALUES (?, ?, NOW())
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()'
        )->execute([$key, $value]);
    }

    /** When on, a company that signs up must be approved by the super admin before it can sign in. */
    public static function signupRequiresApproval(): bool
    {
        return self::get('signup_requires_approval', '0') === '1';
    }
}
