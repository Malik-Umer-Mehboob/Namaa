<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Env;

/**
 * Moyasar (Saudi payment gateway): card payments with mada, Visa and Mastercard.
 * The card form runs on Moyasar's own script, so card numbers never reach this server;
 * this class only asks Moyasar for a payment's real status before anything is activated.
 *
 * .env: MOYASAR_PUBLISHABLE_KEY=pk_test_…  MOYASAR_SECRET_KEY=sk_test_…  MOYASAR_WEBHOOK_SECRET=…
 */
final class Moyasar
{
    public static function publishableKey(): string
    {
        return trim((string) Env::get('MOYASAR_PUBLISHABLE_KEY', ''));
    }

    public static function configured(): bool
    {
        return self::publishableKey() !== '' && trim((string) Env::get('MOYASAR_SECRET_KEY', '')) !== '';
    }

    public static function isTest(): bool
    {
        return str_starts_with(self::publishableKey(), 'pk_test_');
    }

    /** Fetches a payment from Moyasar's API. @return array<string,mixed>|null */
    public static function fetchPayment(string $id): ?array
    {
        if (!preg_match('/^[A-Za-z0-9_-]{8,64}$/', $id)) {
            return null;
        }
        $base = rtrim((string) (Env::get('MOYASAR_API_BASE', 'https://api.moyasar.com/v1') ?: 'https://api.moyasar.com/v1'), '/');
        $ch = curl_init($base . '/payments/' . rawurlencode($id));
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERPWD => trim((string) Env::get('MOYASAR_SECRET_KEY', '')) . ':',
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($body === false || $code !== 200) {
            return null;
        }
        $data = json_decode((string) $body, true);
        return is_array($data) ? $data : null;
    }

    private static function base(): string
    {
        return rtrim((string) (Env::get('MOYASAR_API_BASE', 'https://api.moyasar.com/v1') ?: 'https://api.moyasar.com/v1'), '/');
    }

    /** POST to Moyasar with the secret key. @return array{code:int, data:?array} */
    private static function post(string $path, array $body): array
    {
        $ch = curl_init(self::base() . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_USERPWD => trim((string) Env::get('MOYASAR_SECRET_KEY', '')) . ':',
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => ['Accept: application/json', 'Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($body),
        ]);
        $res = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $data = is_string($res) ? json_decode($res, true) : null;
        return ['code' => $code, 'data' => is_array($data) ? $data : null];
    }

    /** Charges a saved card (token) without the customer present (automatic renewal). */
    public static function chargeToken(string $token, int $halalas, string $description, array $metadata, string $callbackUrl): ?array
    {
        $r = self::post('/payments', [
            'amount' => $halalas,
            'currency' => 'SAR',
            'description' => $description,
            'callback_url' => $callbackUrl,
            'source' => ['type' => 'token', 'token' => $token],
            'metadata' => $metadata,
        ]);
        return $r['data'];
    }

    /** Refunds a payment in full (used for the small card-check payment when a card is changed). */
    public static function refund(string $id): bool
    {
        if (!preg_match('/^[A-Za-z0-9_-]{8,64}$/', $id)) {
            return false;
        }
        $r = self::post('/payments/' . rawurlencode($id) . '/refund', []);
        return $r['code'] >= 200 && $r['code'] < 300;
    }
}
