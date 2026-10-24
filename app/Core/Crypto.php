<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Encrypts secrets at rest (ZATCA private key, CSID token and secret) with AES-256-GCM.
 * The key comes from APP_KEY in this installation's .env, so every client installation has its own key.
 * Keep the .env file out of the web root and backed up: without APP_KEY the stored secrets cannot be read.
 */
final class Crypto
{
    private const CIPHER = 'aes-256-gcm';

    public static function encrypt(string $plain): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plain, self::CIPHER, self::key(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($cipher === false) {
            throw new \RuntimeException('Encryption failed.');
        }
        return 'v1:' . base64_encode($iv . $tag . $cipher);
    }

    public static function decrypt(?string $stored): ?string
    {
        if ($stored === null || $stored === '') {
            return null;
        }
        if (!str_starts_with($stored, 'v1:')) {
            throw new \RuntimeException('Unknown secret format.');
        }
        $raw = base64_decode(substr($stored, 3), true);
        if ($raw === false || strlen($raw) < 29) {
            throw new \RuntimeException('Stored secret is damaged.');
        }
        $plain = openssl_decrypt(substr($raw, 28), self::CIPHER, self::key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
        if ($plain === false) {
            throw new \RuntimeException('Stored secret cannot be decrypted. Was APP_KEY in .env changed?');
        }
        return $plain;
    }

    private static function key(): string
    {
        $appKey = (string) Env::get('APP_KEY', '');
        if (strlen($appKey) < 16) {
            throw new \RuntimeException('APP_KEY is missing or too short in .env. Set a long random value before connecting to ZATCA.');
        }
        return hash('sha256', $appKey, true);
    }
}
