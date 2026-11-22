<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Texts and contact details of the public website, edited in Super Admin → Website. */
final class SiteSettings
{
    /** Editable fields: key => [label, multiline?]. */
    public const FIELDS = [
        'hero_title_en' => ['Main heading (English)', false],
        'hero_title_ar' => ['Main heading (Arabic)', false],
        'hero_lead_en' => ['Short text under the heading (English)', true],
        'hero_lead_ar' => ['Short text under the heading (Arabic)', true],
        'trial_days' => ['Free trial days shown on the website', false],
        'company_name_en' => ['Company name (English)', false],
        'company_name_ar' => ['Company name (Arabic)', false],
        'company_cr' => ['CR number', false],
        'company_vat' => ['VAT number', false],
        'address_en' => ['Address (English)', false],
        'address_ar' => ['Address (Arabic)', false],
        'email' => ['Email', false],
        'phone' => ['Phone', false],
        'whatsapp' => ['WhatsApp number (digits, e.g. 9665XXXXXXXX)', false],
        'support_whatsapp' => ['Support WhatsApp number shown inside the software (e.g. +966 57 020 7438)', false],
    ];

    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            try {
                foreach (Database::pdo()->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll() as $r) {
                    self::$cache[$r['setting_key']] = (string) $r['setting_value'];
                }
            } catch (\Throwable) {
                self::$cache = []; // table not created yet
            }
        }
        return self::$cache;
    }

    public static function get(string $key, string $default = ''): string
    {
        $v = self::all()[$key] ?? '';
        return $v !== '' ? $v : $default;
    }

    public static function save(array $values): void
    {
        $stmt = Database::pdo()->prepare('INSERT INTO site_settings (setting_key, setting_value, updated_at) VALUES (?, ?, NOW())
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()');
        foreach (self::FIELDS as $key => $_) {
            if (array_key_exists($key, $values)) {
                $stmt->execute([$key, mb_substr(trim((string) $values[$key]), 0, 2000)]);
            }
        }
        self::$cache = null;
    }
}
