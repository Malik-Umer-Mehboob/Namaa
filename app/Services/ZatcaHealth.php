<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Env;

/**
 * Checks that an installation is ready for ZATCA and stays healthy:
 * PHP and extensions, key support, APP_KEY, the background retry job, certificate expiry
 * and documents that are close to ZATCA's 24-hour reporting limit.
 */
final class ZatcaHealth
{
    public const HEARTBEAT_FILE = '/zatca_retry_last_run.txt';

    /** Written by cron/zatca_retry.php on every run. */
    public static function heartbeat(): void
    {
        @file_put_contents(STORAGE_PATH . self::HEARTBEAT_FILE, date('Y-m-d H:i:s'));
    }

    public static function lastRetryRun(): ?string
    {
        $file = STORAGE_PATH . self::HEARTBEAT_FILE;
        return is_file($file) ? trim((string) file_get_contents($file)) : null;
    }

    /** Documents still not accepted by ZATCA, with the oldest one's age in hours. */
    public static function waiting(int $organizationId): array
    {
        $stmt = Database::pdo()->prepare(
            "SELECT COUNT(*) AS n, MIN(created_at) AS oldest FROM zatca_documents
             WHERE organization_id = ? AND status IN ('PENDING', 'RETRY_REQUIRED', 'FAILED')"
        );
        $stmt->execute([$organizationId]);
        $row = $stmt->fetch();
        $hours = $row['oldest'] ? (time() - strtotime((string) $row['oldest'])) / 3600 : 0.0;
        return ['count' => (int) $row['n'], 'oldest_hours' => round($hours, 1)];
    }

    /**
     * @return array<int,array{label:string,state:string,detail:string}> state: ok | warn | bad
     */
    public static function checks(int $organizationId, ?array $device, bool $https): array
    {
        $out = [];
        $add = static function (string $label, string $state, string $detail) use (&$out): void {
            $out[] = ['label' => $label, 'state' => $state, 'detail' => $detail];
        };

        $add('PHP version', version_compare(PHP_VERSION, '8.1.0', '>=') ? 'ok' : 'bad', PHP_VERSION . ' (8.1 or newer needed)');
        foreach (['openssl' => 'keys, signing, encryption', 'curl' => 'talking to ZATCA', 'dom' => 'XML hashing', 'mbstring' => 'Arabic text', 'json' => 'API data'] as $ext => $why) {
            $add('PHP extension: ' . $ext, extension_loaded($ext) ? 'ok' : 'bad', extension_loaded($ext) ? 'Enabled' : 'Missing (needed for ' . $why . '). Enable it in php.ini.');
        }
        $add('OpenSSL version', 'ok', OPENSSL_VERSION_TEXT);
        $add('secp256k1 keys', self::canMakeKeys() ? 'ok' : 'bad', self::canMakeKeys() ? 'Supported' : 'This OpenSSL cannot create the key type ZATCA requires.');

        $appKey = (string) Env::get('APP_KEY', '');
        $add('APP_KEY in .env', strlen($appKey) >= 32 ? 'ok' : (strlen($appKey) >= 16 ? 'warn' : 'bad'),
            strlen($appKey) >= 32 ? 'Set (keep it secret and never change it)' : 'Use a random value of at least 32 characters; secrets are encrypted with it.');
        $add('Server time zone', date_default_timezone_get() === 'Asia/Riyadh' ? 'ok' : 'warn', date_default_timezone_get() . ', now ' . date('Y-m-d H:i'));

        if ($device && $device['environment'] === 'production') {
            $add('HTTPS', $https ? 'ok' : 'warn', $https ? 'This page is served over HTTPS' : 'Serve the application over HTTPS in production.');
        }

        $last = self::lastRetryRun();
        $age = $last ? (time() - strtotime($last)) / 60 : null;
        $add('Background retry job', $age !== null && $age <= 30 ? 'ok' : 'warn',
            $last ? 'Last run ' . $last . ($age > 30 ? ' (more than 30 minutes ago)' : '') : 'Never ran. Schedule cron/zatca_retry.php every 10–15 minutes.');

        if ($device && !empty($device['certificate_expires_at'])) {
            $days = (strtotime((string) $device['certificate_expires_at']) - time()) / 86400;
            $add('Certificate expiry', $days > 30 ? 'ok' : ($days > 0 ? 'warn' : 'bad'),
                $device['certificate_expires_at'] . ($days > 0 ? ' (' . (int) $days . ' days left)' : ' (expired: onboard again)'));
        }

        $w = self::waiting($organizationId);
        if ($w['count'] > 0) {
            $add('Documents waiting for ZATCA', $w['oldest_hours'] >= 20 ? 'bad' : 'warn',
                $w['count'] . ' waiting, oldest ' . $w['oldest_hours'] . ' h. Simplified documents must reach ZATCA within 24 hours.');
        } else {
            $add('Documents waiting for ZATCA', 'ok', 'None');
        }
        return $out;
    }

    private static function canMakeKeys(): bool
    {
        static $result = null;
        if ($result !== null) {
            return $result;
        }
        $cfg = tempnam(sys_get_temp_dir(), 'zchk');
        file_put_contents($cfg, "[req]\ndefault_bits = 2048\ndistinguished_name = dn\n[dn]\n");
        $key = @openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'secp256k1', 'config' => $cfg]);
        @unlink($cfg);
        while (openssl_error_string() !== false) {
        }
        return $result = $key !== false;
    }
}
