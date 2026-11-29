<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Signed links to one document (quotation, invoice, delivery note, cash voucher) that the customer
 * can open from WhatsApp without signing in. The link names the document and expires after 60 days.
 */
final class ShareLink
{
    public const TYPES = ['quotation', 'invoice', 'delivery', 'cash'];
    private const DAYS = 60;

    private static function key(): string
    {
        return (string) ($_ENV['APP_KEY'] ?? getenv('APP_KEY') ?: 'namaa-share');
    }

    public static function make(string $type, int $id, int $organizationId): string
    {
        $payload = rtrim(strtr(base64_encode(json_encode([$type, $id, $organizationId, time() + self::DAYS * 86400])), '+/', '-_'), '=');
        $sig = substr(hash_hmac('sha256', $payload, self::key()), 0, 32);
        return url('/share?t=' . $payload . '.' . $sig);
    }

    /** @return array{type:string,id:int,org:int}|null */
    public static function read(string $token): ?array
    {
        if (!preg_match('/^([A-Za-z0-9_-]+)\.([a-f0-9]{32})$/', $token, $m)) {
            return null;
        }
        if (!hash_equals(substr(hash_hmac('sha256', $m[1], self::key()), 0, 32), $m[2])) {
            return null;
        }
        $data = json_decode((string) base64_decode(strtr($m[1], '-_', '+/')), true);
        if (!is_array($data) || count($data) !== 4 || !in_array($data[0], self::TYPES, true) || (int) $data[3] < time()) {
            return null;
        }
        return ['type' => (string) $data[0], 'id' => (int) $data[1], 'org' => (int) $data[2]];
    }
}
