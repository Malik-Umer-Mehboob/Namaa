<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Env;
use App\Core\Mailer;
use App\Core\RateLimiter;
use App\Core\Session;
use App\Core\Validator;
use App\Models\AuditLog;
use App\Models\Organization;
use App\Models\User;
use PDOException;

final class AuthService
{
    public static function validateRegistration(array $input): Validator
    {
        $v = Validator::make($input);
        $v->required('company_name', 'Company name')
            ->min('company_name', 2, 'Company name')
            ->max('company_name', 191, 'Company name')
            ->companyName('company_name', 'Company name')
            ->required('contact_person_name', 'Contact person name')
            ->min('contact_person_name', 2, 'Contact person name')
            ->max('contact_person_name', 150, 'Contact person name')
            ->personName('contact_person_name')
            ->required('email', 'Email address')
            ->email('email')
            ->max('email', 191, 'Email address')
            ->required('mobile_number', 'Mobile number')
            ->required('password', 'Password')
            ->password('password')
            ->required('password_confirmation', 'Password confirmation')
            ->confirmed('password', 'password_confirmation')
            ->accepted('terms');

        $mobile = PhoneNormalizer::normalize((string) ($input['mobile_number'] ?? ''));
        if (($input['mobile_number'] ?? '') !== '' && $mobile === null) {
            $v->fail('mobile_number', 'Enter a valid Saudi mobile number (+9665XXXXXXXX).');
        }

        $email = strtolower(trim((string) ($input['email'] ?? '')));
        if ($email !== '' && User::emailExists($email)) {
            $v->fail('email', 'An account with this email already exists.');
        }

        // Username: used to sign in and as the company's own web address (username.yourdomain), never changed.
        $username = strtolower(trim((string) ($input['username'] ?? '')));
        if ($username === '') {
            $v->fail('username', 'Choose a username.');
        } elseif (!\App\Services\Tenancy::validSlug($username)) {
            $v->fail('username', in_array($username, \App\Services\Tenancy::RESERVED, true)
                ? 'This username is reserved. Choose another one.'
                : 'Username: 3 to 30 small letters (a–z), digits or dashes, starting and ending with a letter or digit.');
        } elseif (User::findByUsername($username) || \App\Services\Tenancy::slugTaken($username)) {
            $v->fail('username', 'This username is already taken. Choose another one.');
        }

        return $v;
    }

    /** @return array{ok:true, user:array, organization:array}|array{ok:false, errors:array} */
    public static function register(array $input, string $ip): array
    {
        $v = self::validateRegistration($input);
        if ($v->fails()) {
            return ['ok' => false, 'errors' => $v->errors()];
        }

        $mobile = PhoneNormalizer::normalize((string) $input['mobile_number']);
        $email = strtolower(trim((string) $input['email']));
        $local = explode('@', $email)[0] ?? 'user';

        $pdo = Database::pdo();
        try {
            $pdo->beginTransaction();
            $userId = User::create([
                'contact_person_name' => trim((string) $input['contact_person_name']),
                'username' => strtolower(trim((string) $input['username'])),
                'email' => $email,
                'mobile_number' => $mobile,
                'password_hash' => password_hash((string) $input['password'], PASSWORD_DEFAULT),
            ]);
            $orgId = Organization::create([
                'owner_user_id' => $userId,
                'signup_company_name' => trim((string) $input['company_name']),
                'country_code' => 'SA',
            ]);
            Organization::attachUser($orgId, $userId, 'owner');
            // The company's own address comes from the username chosen here and is never changed.
            $pdo->prepare('UPDATE organizations SET subdomain = ? WHERE id = ?')->execute([strtolower(trim((string) $input['username'])), $orgId]);
            // Free trial (TRIAL_DAYS in .env, 0 = none), then the company subscribes on the Subscription page.
            $trial = \App\Models\Billing::trialDays();
            if ($trial > 0) {
                $pdo->prepare('UPDATE organizations SET subscription_ends_at = ? WHERE id = ?')
                    ->execute([date('Y-m-d', strtotime('+' . $trial . ' days')), $orgId]);
            }
            // The agreement was ticked on the sign-up form.
            $pdo->prepare('UPDATE organizations SET terms_accepted_at = NOW() WHERE id = ?')->execute([$orgId]);
            // With approval switched on, the new company waits for the super admin.
            $needsApproval = \App\Models\AppSetting::signupRequiresApproval();
            if ($needsApproval) {
                $pdo->prepare("UPDATE organizations SET approval_status = 'pending' WHERE id = ?")->execute([$orgId]);
            }
            AuditLog::record($orgId, $userId, 'organization.created', ['source' => 'signup', 'pending' => $needsApproval], $ip);
            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ((int) $e->errorInfo[1] === 1062) {
                $which = str_contains((string) $e->getMessage(), 'username') || str_contains((string) $e->getMessage(), 'subdomain') ? 'username' : 'email';
                return ['ok' => false, 'errors' => [$which => $which === 'username' ? 'This username is already taken. Choose another one.' : 'An account with this email already exists.']];
            }
            return ['ok' => false, 'errors' => ['_form' => 'Registration could not be completed. Please try again.']];
        }

        $user = User::find($userId);
        $org = Organization::find($orgId);
        if ($needsApproval) {
            return ['ok' => true, 'pending' => true, 'user' => $user, 'organization' => $org];
        }
        Auth::login($user, $orgId, true);   // stays signed in until Sign out
        // Welcome e-mail to the new client (only when an e-mail account is set in Super Admin → Emails).
        try {
            if (\App\Core\Mailer::config()['host'] !== '') {
                \App\Services\EmailTemplates::send($orgId, 'welcome', '', '');
            }
        } catch (\Throwable) {
            // Sign-up never fails because of e-mail.
        }

        return ['ok' => true, 'pending' => false, 'user' => $user, 'organization' => $org];
    }

    /** @return array{ok:true}|array{ok:false, message:string} */
    public static function login(string $login, string $password, bool $remember, string $ip): array
    {
        $identifier = mb_strtolower(trim($login));
        if (RateLimiter::tooManyAttempts($ip, $identifier)) {
            return ['ok' => false, 'message' => 'Too many sign-in attempts. Please wait 15 minutes and try again.'];
        }

        $user = User::findByLogin($login);
        $valid = $user && password_verify($password, $user['password_hash']);
        RateLimiter::hit($ip, $identifier, $valid);

        if (!$valid) {
            return ['ok' => false, 'message' => 'Invalid credentials.'];
        }

        RateLimiter::clear($ip, $identifier);
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            User::updatePassword((int) $user['id'], password_hash($password, PASSWORD_DEFAULT));
        }

        $org = Organization::forUser((int) $user['id']);
        if (!$org) {
            return ['ok' => false, 'message' => 'Invalid credentials.'];
        }
        // On a company's own address only that company's users can sign in.
        $here = \App\Services\Tenancy::tenant();
        if ($here !== null && (int) $here['id'] !== (int) $org['id']) {
            return ['ok' => false, 'message' => 'This account belongs to another company. Sign in at your company\'s own address.'];
        }
        $state = \App\Models\AdminClients::state($org);
        // An expired subscription may still sign in: it only reaches the subscription page to renew.
        if ($state !== 'active' && $state !== 'expired') {
            return ['ok' => false, 'message' => Auth::blockedMessage($state)];
        }

        Auth::login($user, (int) $org['id'], $remember);
        return ['ok' => true];
    }

    public static function sendResetLink(string $email): void
    {
        $email = strtolower(trim($email));
        $user = User::findByEmail($email);
        if (!$user) {
            return;
        }

        $token = bin2hex(random_bytes(32));
        $stmt = Database::pdo()->prepare(
            'REPLACE INTO password_resets (email, token_hash, created_at) VALUES (?, ?, NOW())'
        );
        $stmt->execute([$email, hash('sha256', $token)]);

        $link = url('/reset-password?token=' . urlencode($token) . '&email=' . urlencode($email));
        $body = "You requested a password reset for your Namaa account.\n\n"
            . "Open this link within 60 minutes:\n{$link}\n\n"
            . "If you did not request this, you can ignore this email.";
        Mailer::send($email, 'Reset your Namaa password', $body);

    }

    public static function resetPassword(string $email, string $token, string $password): bool
    {
        $email = strtolower(trim($email));
        $stmt = Database::pdo()->prepare('SELECT * FROM password_resets WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $row = $stmt->fetch();
        if (!$row) {
            return false;
        }
        $created = strtotime((string) $row['created_at']) ?: 0;
        if (time() - $created > 3600) {
            return false;
        }
        if (!hash_equals($row['token_hash'], hash('sha256', $token))) {
            return false;
        }
        $user = User::findByEmail($email);
        if (!$user) {
            return false;
        }
        User::updatePassword((int) $user['id'], password_hash($password, PASSWORD_DEFAULT));
        $del = Database::pdo()->prepare('DELETE FROM password_resets WHERE email = ?');
        $del->execute([$email]);
        $forget = Database::pdo()->prepare('DELETE FROM remember_tokens WHERE user_id = ?');
        $forget->execute([(int) $user['id']]);
        return true;
    }
}
