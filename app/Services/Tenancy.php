<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\SiteSettings;

/**
 * Client subdomains: one code folder and one database for every client; each company opens the
 * software at its own address (ali.<main domain>), made from the username chosen at sign-up and
 * never changed. The main domain is whatever domain the files are uploaded to; nothing to set.
 * Switched on in Super Admin → Settings once the wildcard subdomain (*) points at this folder.
 */
final class Tenancy
{
    public const RESERVED = ['www', 'admin', 'sa', 'api', 'app', 'mail', 'email', 'smtp', 'ftp', 'cpanel', 'webmail', 'login', 'register', 'support', 'help',
        'billing', 'static', 'assets', 'cdn', 'dev', 'test', 'staging', 'demo', 'namaa', 'nama', 'root', 'ns1', 'ns2'];

    private static ?array $tenant = null;
    private static bool $resolved = false;

    public static function enabled(): bool
    {
        if (SiteSettings::get('tenant_subdomains') !== '1') {
            return false;
        }
        $host = self::host();
        // Subdomains need a real domain (not localhost or an IP address).
        return $host !== '' && str_contains($host, '.') && !filter_var($host, FILTER_VALIDATE_IP) && !str_ends_with($host, 'localhost');
    }

    public static function host(): string
    {
        return strtolower((string) preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
    }

    /** A username that can be a web address: a–z, 0–9 and dashes, 3 to 30 characters. */
    public static function validSlug(string $slug): bool
    {
        return (bool) preg_match('/^[a-z0-9](?:[a-z0-9-]{1,28})[a-z0-9]$/', $slug) && !in_array($slug, self::RESERVED, true) && !str_contains($slug, '--');
    }

    public static function slugTaken(string $slug, int $exceptOrg = 0): bool
    {
        $st = Database::pdo()->prepare('SELECT id FROM organizations WHERE subdomain = ? AND id <> ? LIMIT 1');
        $st->execute([$slug, $exceptOrg]);
        return (bool) $st->fetchColumn();
    }

    /** The company of the subdomain this page was opened on (null on the main domain). */
    public static function tenant(): ?array
    {
        if (self::$resolved) {
            return self::$tenant;
        }
        self::$resolved = true;
        if (!self::enabled()) {
            return null;
        }
        $first = explode('.', self::host())[0];
        if ($first === '' || $first === 'www' || substr_count(self::host(), '.') < 1) {
            return null;
        }
        $st = Database::pdo()->prepare('SELECT * FROM organizations WHERE subdomain = ? LIMIT 1');
        $st->execute([$first]);
        self::$tenant = $st->fetch() ?: null;
        return self::$tenant;
    }

    /** Main domain: this host without the client part (or without "www."). */
    public static function mainHost(): string
    {
        $host = self::host();
        if (self::tenant() !== null) {
            return substr($host, strpos($host, '.') + 1);
        }
        return str_starts_with($host, 'www.') ? substr($host, 4) : $host;
    }

    private static function scheme(): string
    {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        return $https ? 'https' : 'http';
    }

    private static function basePath(): string
    {
        return rtrim((string) parse_url((string) \App\Core\Env::get('APP_URL', ''), PHP_URL_PATH), '/');
    }

    /** Full address of a company's page, e.g. https://ali.example.com/dashboard */
    public static function companyUrl(array $org, string $path = '/dashboard'): string
    {
        $slug = self::slugFor($org);
        $port = preg_match('/:(\d+)$/', (string) ($_SERVER['HTTP_HOST'] ?? ''), $m) ? ':' . $m[1] : '';
        return self::scheme() . '://' . $slug . '.' . self::mainHost() . $port . self::basePath() . '/' . ltrim($path, '/');
    }

    public static function mainUrl(string $path = '/'): string
    {
        $port = preg_match('/:(\d+)$/', (string) ($_SERVER['HTTP_HOST'] ?? ''), $m) ? ':' . $m[1] : '';
        return self::scheme() . '://' . self::mainHost() . $port . self::basePath() . '/' . ltrim($path, '/');
    }

    /**
     * The company's subdomain. Made once (from the owner's username, else the company name) and then
     * never changed. Companies made before this feature get theirs the first time it is needed.
     */
    public static function slugFor(array $org): string
    {
        if (!empty($org['subdomain'])) {
            return (string) $org['subdomain'];
        }
        $pdo = Database::pdo();
        $u = $pdo->prepare('SELECT u.username FROM users u JOIN organization_users ou ON ou.user_id = u.id WHERE ou.organization_id = ? ORDER BY ou.id LIMIT 1');
        $u->execute([(int) $org['id']]);
        $candidates = [(string) $u->fetchColumn(), (string) ($org['company_name_en'] ?? ''), (string) ($org['signup_company_name'] ?? '')];
        $base = '';
        foreach ($candidates as $c) {
            $s = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $c) ?: '')), '-');
            $s = substr((string) preg_replace('/-+/', '-', $s), 0, 30);
            if (strlen($s) >= 3) {
                $base = trim($s, '-');
                break;
            }
        }
        if ($base === '' || !self::validSlug($base)) {
            $base = 'client-' . (int) $org['id'];
        }
        $slug = $base;
        for ($i = 2; self::slugTaken($slug, (int) $org['id']) || !self::validSlug($slug); $i++) {
            $slug = substr($base, 0, 26) . '-' . $i;
        }
        $pdo->prepare('UPDATE organizations SET subdomain = ? WHERE id = ? AND subdomain IS NULL')->execute([$slug, (int) $org['id']]);
        return $slug;
    }

    /** One-time sign-in hand-over from the main domain to the company's own address. */
    public static function handoffUrl(int $userId, array $org, string $next = '/dashboard'): string
    {
        $token = bin2hex(random_bytes(32));
        Database::pdo()->prepare('INSERT INTO login_handoffs (token, user_id, organization_id, next_path, expires_at) VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 2 MINUTE))')
            ->execute([hash('sha256', $token), $userId, (int) $org['id'], self::safePath($next)]);
        return self::companyUrl($org, '/auth/handoff?t=' . $token);
    }

    /** @return array{user_id:int, next:string}|null */
    public static function takeHandoff(string $token, int $orgId): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        $pdo = Database::pdo();
        $st = $pdo->prepare('SELECT * FROM login_handoffs WHERE token = ? AND organization_id = ? AND used_at IS NULL AND expires_at > NOW()');
        $st->execute([hash('sha256', $token), $orgId]);
        $row = $st->fetch();
        if (!$row) {
            return null;
        }
        $pdo->prepare('UPDATE login_handoffs SET used_at = NOW() WHERE id = ?')->execute([(int) $row['id']]);
        $pdo->exec('DELETE FROM login_handoffs WHERE expires_at < DATE_SUB(NOW(), INTERVAL 1 DAY)');
        return ['user_id' => (int) $row['user_id'], 'next' => self::safePath((string) $row['next_path'])];
    }

    public static function safePath(string $p): string
    {
        return preg_match('#^/[A-Za-z0-9/_\-?=&.%]*$#', $p) && !str_starts_with($p, '//') ? $p : '/dashboard';
    }
}
