<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\Organization;
use App\Models\User;
use App\Services\OrganizationService;

final class Auth
{
    /** A shared document link: this request reads one company's document without a sign-in (nothing is stored). */
    private static ?array $shareAs = null;

    public static function shareAs(int $userId, int $organizationId): void
    {
        self::$shareAs = ['user' => $userId, 'org' => $organizationId];
    }

    public static function check(): bool
    {
        return self::id() !== null;
    }

    public static function id(): ?int
    {
        if (self::$shareAs !== null) {
            return self::$shareAs['user'];
        }
        $id = Session::get('user_id');
        return is_int($id) || (is_string($id) && ctype_digit($id)) ? (int) $id : null;
    }

    public static function user(): ?array
    {
        $id = self::id();
        return $id ? User::find($id) : null;
    }

    public static function organization(): ?array
    {
        if (self::$shareAs !== null) {
            return Organization::find(self::$shareAs['org']);
        }
        $orgId = Session::get('organization_id');
        if (is_int($orgId) || (is_string($orgId) && ctype_digit($orgId))) {
            $org = Organization::find((int) $orgId);
            if ($org && self::id() && Organization::userBelongs((int) $org['id'], (int) self::id())) {
                return $org;
            }
        }
        $userId = self::id();
        return $userId ? Organization::forUser($userId) : null;
    }

    /**
     * Signs the user in. The user stays signed in on this browser until he presses Sign out:
     * a long-lived "remember" token brings the session back whenever the short PHP session ends.
     */
    public static function login(array $user, int $organizationId, bool $remember = true): void
    {
        Session::regenerate();
        Session::put('user_id', (int) $user['id']);
        Session::put('organization_id', $organizationId);
        User::markLogin((int) $user['id']);

        if ($remember) {
            self::queueRememberToken((int) $user['id']);
        }
    }

    /** Days a sign-in is kept on a browser without any use; every visit starts the count again. */
    private const REMEMBER_DAYS = 365;

    /**
     * Forget the client sign-in on this address only (the browser's remember cookie here and the
     * session keys); other devices and a super admin session in the same browser stay signed in.
     * Used after handing the sign-in over to the company's own subdomain.
     */
    public static function forgetHere(): void
    {
        $raw = (string) ($_COOKIE['pos_remember'] ?? '');
        if ($raw !== '' && str_contains($raw, ':')) {
            Database::pdo()->prepare('DELETE FROM remember_tokens WHERE selector = ?')->execute([explode(':', $raw, 2)[0]]);
        }
        if ($raw !== '') {
            setcookie('pos_remember', '', time() - 3600, '/', '', false, true);
            unset($_COOKIE['pos_remember']);
        }
        Session::forget('user_id');
        Session::forget('organization_id');
    }

    public static function logout(): void
    {
        $userId = self::id();
        if ($userId) {
            $stmt = Database::pdo()->prepare('DELETE FROM remember_tokens WHERE user_id = ?');
            $stmt->execute([$userId]);
        }
        if (!empty($_COOKIE['pos_remember'])) {
            setcookie('pos_remember', '', time() - 3600, '/', '', false, true);
        }
        Session::destroy();
    }

    public static function requireUser(): array
    {
        $user = self::user();
        if (!$user) {
            // The session may point to a user that no longer exists (e.g. data was cleared): forget it,
            // otherwise /login and /dashboard would keep redirecting to each other.
            Session::forget('user_id');
            Session::forget('organization_id');
            Session::toast('error', 'Please sign in to continue.');
            redirect('/login');
        }
        return $user;
    }

    public static function requireOrganization(): array
    {
        $user = self::requireUser();
        $org = self::organization();
        if (!$org || !Organization::userBelongs((int) $org['id'], (int) $user['id'])) {
            Session::forget('user_id');
            Session::forget('organization_id');
            Session::toast('error', 'You do not have access to this organization.');
            redirect('/login');
        }
        // Blocked or expired accounts are signed out (a super admin looking inside is not affected).
        $state = \App\Models\AdminClients::state($org);
        if ($state === 'expired' && !AdminAuth::impersonating()) {
            // Expired subscription: only the subscription pages are open (the data stays safe).
            $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
            if (!str_contains($path, '/billing')) {
                Session::toast('error', 'Your subscription has ended. Renew it to continue; your data is safe.');
                redirect('/billing');
            }
            return $org;
        }
        if ($state !== 'active' && !AdminAuth::impersonating()) {
            Session::forget('user_id');
            Session::forget('organization_id');
            Session::toast('error', self::blockedMessage($state));
            redirect('/login');
        }
        return $org;
    }

    public static function blockedMessage(string $state): string
    {
        return match ($state) {
            'expired' => 'Your subscription has ended. Please contact your software provider.',
            'pending' => 'Your account is waiting for approval. You can sign in as soon as it is approved.',
            'rejected' => 'Your account was not approved. Please contact your software provider.',
            default => 'This account is blocked. Your data is safe and kept; please contact Namaa to activate it again.',
        };
    }

    public static function requireCompleteSetup(): array
    {
        $org = self::requireOrganization();
        if (!OrganizationService::isComplete($org)) {
            Session::toast('info', 'Complete your organization profile to continue.');
            redirect('/settings/organization');
        }
        return $org;
    }

    public static function attemptRemember(): void
    {
        if (self::check() || empty($_COOKIE['pos_remember'])) {
            return;
        }
        $raw = (string) $_COOKIE['pos_remember'];
        $parts = explode(':', $raw, 2);
        if (count($parts) !== 2) {
            return;
        }
        [$selector, $token] = $parts;
        $stmt = Database::pdo()->prepare(
            'SELECT * FROM remember_tokens WHERE selector = ? AND expires_at > NOW() LIMIT 1'
        );
        $stmt->execute([$selector]);
        $row = $stmt->fetch();
        if (!$row || !hash_equals($row['token_hash'], hash('sha256', $token))) {
            return;
        }
        $user = User::find((int) $row['user_id']);
        $org = $user ? Organization::forUser((int) $user['id']) : null;
        if (!$user || !$org) {
            return;
        }
        self::login($user, (int) $org['id'], false);
        // Sliding sign-in: each visit keeps the user signed in for another year on this browser.
        Database::pdo()->prepare('UPDATE remember_tokens SET expires_at = DATE_ADD(NOW(), INTERVAL ' . self::REMEMBER_DAYS . ' DAY) WHERE selector = ?')
            ->execute([$selector]);
        self::setRememberCookie($raw);
    }

    private static function setRememberCookie(string $value): void
    {
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        setcookie('pos_remember', $value, [
            'expires' => time() + 60 * 60 * 24 * self::REMEMBER_DAYS,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    public static function guestRedirectIfAuthenticated(): void
    {
        if (!self::check()) {
            return;
        }
        // A stale session (user deleted) is not a signed-in user: clear it and show the sign-in page.
        if (!self::user()) {
            Session::forget('user_id');
            Session::forget('organization_id');
            return;
        }
        $org = self::organization();
        if ($org && !OrganizationService::isComplete($org)) {
            redirect('/settings/organization');
        }
        redirect('/dashboard');
    }

    private static function queueRememberToken(int $userId): void
    {
        $selector = bin2hex(random_bytes(12));
        $token = bin2hex(random_bytes(32));
        $stmt = Database::pdo()->prepare(
            'INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at, created_at)
             VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL ' . self::REMEMBER_DAYS . ' DAY), NOW())'
        );
        $stmt->execute([$userId, $selector, hash('sha256', $token)]);
        self::setRememberCookie($selector . ':' . $token);
    }
}
