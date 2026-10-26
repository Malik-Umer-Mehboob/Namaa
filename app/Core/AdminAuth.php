<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\SuperAdmin;

/**
 * Super admin session. Kept apart from client logins (its own session key), so a super admin
 * can open a client's workspace ("login as client") and come back without signing in again.
 */
final class AdminAuth
{
    private const KEY = 'super_admin_id';

    public static function id(): ?int
    {
        $id = Session::get(self::KEY);
        return is_int($id) || (is_string($id) && ctype_digit($id)) ? (int) $id : null;
    }

    public static function admin(): ?array
    {
        $id = self::id();
        return $id ? SuperAdmin::find($id) : null;
    }

    /**
     * The panel answers only on its secret address and, when ADMIN_ALLOWED_IPS is set, only to those IPs.
     * Anyone else gets the normal "Page not found", so the panel's existence is not revealed.
     */
    public static function gate(): void
    {
        $allowed = array_filter(array_map('trim', explode(',', (string) Env::get('ADMIN_ALLOWED_IPS', ''))));
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        if (!admin_enabled() || ($allowed !== [] && !in_array($ip, $allowed, true))) {
            http_response_code(404);
            View::render('errors/404', ['title' => 'Page not found'], 'layouts/auth');
            exit;
        }
    }

    /** For admin pages: signed in, and the first-login password already changed. */
    public static function require(bool $allowPasswordChange = false): array
    {
        self::gate();
        $admin = self::admin();
        if (!$admin) {
            Session::toast('error', 'Please sign in as super admin.');
            redirect(admin_path('/login'));
        }
        if (!$allowPasswordChange && (int) $admin['must_change_password'] === 1) {
            Session::toast('info', 'Choose a new password before continuing.');
            redirect(admin_path('/password'));
        }
        return $admin;
    }

    public static function login(array $admin): void
    {
        Session::regenerate();
        Session::put(self::KEY, (int) $admin['id']);
        SuperAdmin::markLogin((int) $admin['id']);
    }

    /** Ends the super admin session (and a client view opened from it); a separate client login stays. */
    public static function logout(): void
    {
        if (self::impersonating()) {
            Session::forget('user_id');
            Session::forget('organization_id');
        }
        Session::forget('impersonating');
        Session::forget(self::KEY);
        Session::regenerate();
    }

    /** True while a super admin is looking at a client's workspace. */
    public static function impersonating(): bool
    {
        return self::id() !== null && Session::get('impersonating') === true;
    }
}
