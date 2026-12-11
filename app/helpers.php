<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Env;
use App\Core\Session;

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    $base = rtrim((string) Env::get('APP_URL', 'http://localhost/Pos'), '/');
    // Links use the address the page was opened with (main domain or a client's subdomain), so the
    // software works on any domain without setting it; only the folder part comes from APP_URL.
    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
    if ($host !== '' && PHP_SAPI !== 'cli' && preg_match('/^[a-z0-9.\-]+(:\d+)?$/i', $host)) {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $base = ($https ? 'https' : 'http') . '://' . strtolower($host) . rtrim((string) parse_url($base, PHP_URL_PATH), '/');
    }
    $path = '/' . ltrim($path, '/');
    if ($path === '/') {
        return $base . '/';
    }
    return $base . $path;
}

function asset(string $path): string
{
    $path = ltrim($path, '/');
    $file = BASE_PATH . '/assets/' . $path;
    // ?v=<last modified time>: the browser fetches a fresh file whenever it changes.
    $version = is_file($file) ? '?v=' . filemtime($file) : '';
    return url('assets/' . $path) . $version;
}

function redirect(string $path, int $code = 302): never
{
    header('Location: ' . url($path), true, $code);
    exit;
}

function old(string $key, mixed $default = ''): mixed
{
    $old = Session::get('_old', []);
    return $old[$key] ?? $default;
}

function error(string $key): ?string
{
    $errors = Session::get('_errors', []);
    return $errors[$key] ?? null;
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
}

function method_field(string $method): string
{
    return '<input type="hidden" name="_method" value="' . e($method) . '">';
}

function flash_toasts(): array
{
    $toasts = Session::get('_toasts', []);
    Session::forget('_toasts');
    return $toasts;
}

function is_active_path(string $path, bool $exact = false): bool
{
    $current = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    if ($base && str_starts_with($current, $base)) {
        $current = substr($current, strlen($base)) ?: '/';
    }
    $current = '/' . ltrim($current, '/');
    $current = $current === '/' ? '/' : rtrim($current, '/');
    if ($path === '/dashboard') {
        return $current === '/dashboard' || $current === '/';
    }
    if ($exact) {
        return $current === $path;
    }
    return $current === $path || str_starts_with($current, rtrim($path, '/') . '/');
}

/**
 * Company name split into two display lines: Arabic first, English below.
 * Falls back to the sign-up company name when neither name is saved yet.
 *
 * @return array{ar:string,en:string}
 */
function org_name_lines(array $org): array
{
    $en = trim((string) ($org['company_name_en'] ?? ''));
    $ar = trim((string) ($org['company_name_ar'] ?? ''));

    if ($en === '' && $ar === '') {
        $signup = trim((string) ($org['signup_company_name'] ?? ''));
        if ($signup !== '') {
            if (preg_match('/\p{Arabic}/u', $signup)) {
                $ar = $signup;
            } else {
                $en = $signup;
            }
        }
    }

    return ['ar' => $ar, 'en' => $en];
}

function fmt_money(float|int|string|null $value): string
{
    return number_format((float) $value, 2, '.', ',');
}

/** 24.000 -> 24, 1.500 -> 1.5 */
function fmt_qty(float|int|string|null $value): string
{
    $text = rtrim(rtrim(number_format((float) $value, 3, '.', ''), '0'), '.');
    return $text === '' ? '0' : $text;
}

/**
 * Secret address of the super admin panel. ADMIN_PATH in .env overrides it; without that line
 * the built-in address below is used. Change both to your own secret value before going live.
 */
const DEFAULT_ADMIN_PATH = 'sa-7k2p9xq4m';

function admin_base(): string
{
    $value = trim((string) \App\Core\Env::get('ADMIN_PATH', ''), "/ \t");
    return $value !== '' ? $value : DEFAULT_ADMIN_PATH;
}

function admin_path(string $suffix = ''): string
{
    return '/' . admin_base() . $suffix;
}

function admin_enabled(): bool
{
    return (bool) preg_match('/^[A-Za-z0-9_-]{2,64}$/', admin_base());
}

/** Saudi Riyal currency symbol (U+20C1) in the riyal font, for printed documents. */
function riyal(): string
{
    return '<span class="riyal" aria-label="SAR">&#x20C1;</span>';
}

/** Item description for printed documents: first line bold (like Wafeq), the rest normal. */
function doc_desc(?string $text): string
{
    $lines = preg_split('/\r\n|\r|\n/', trim((string) $text)) ?: [''];
    $first = array_shift($lines);
    $out = '<span class="d-first">' . e((string) $first) . '</span>';
    foreach ($lines as $line) {
        $out .= '<br>' . e($line);
    }
    return $out;
}

/**
 * Link to a company image (logo, stamps, bank logo, footer QR) with a version taken from the
 * stored file name, so a newly uploaded image shows at once on every page instead of an old copy
 * kept by the browser.
 */
function media_url(string $kind, ?array $org = null): string
{
    static $columns = [
        'logo' => 'logo_path', 'stamp' => 'stamp_path', 'invoice-stamp' => 'invoice_stamp_path',
        'contract-stamp' => 'contract_stamp_path', 'bank-logo' => 'bank_logo_path', 'footer-qr' => 'footer_qr_path',
        'memo-stamp' => 'memo_stamp_path',
    ];
    if ($org === null) {
        try {
            $org = \App\Core\Auth::organization() ?: [];
        } catch (\Throwable) {
            $org = [];
        }
    }
    $path = (string) ($org[$columns[$kind] ?? ''] ?? '');
    return url('/media/' . $kind) . ($path !== '' ? '?v=' . substr(md5($path), 0, 10) : '');
}

/** A phone number for WhatsApp: digits only, Saudi 05… numbers get the 966 country code. Empty if not usable. */
function wa_number(?string $raw): string
{
    $d = preg_replace('/\D/', '', (string) $raw) ?? '';
    if (str_starts_with($d, '00')) {
        $d = substr($d, 2);
    }
    if (preg_match('/^05\d{8}$/', $d)) {
        $d = '966' . substr($d, 1);
    } elseif (preg_match('/^5\d{8}$/', $d)) {
        $d = '966' . $d;
    } elseif (preg_match('/^9660(5\d{8})$/', $d, $m)) {
        $d = '966' . $m[1];
    }
    return strlen($d) >= 8 && strlen($d) <= 15 ? $d : '';
}
