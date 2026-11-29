<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Env;
use App\Services\Moyasar;

/** Plans, payments and the subscription period of a client company. */
final class Billing
{
    public const PERIODS = ['monthly', 'yearly'];

    public static function plans(bool $activeOnly = true): array
    {
        return Database::pdo()->query('SELECT * FROM subscription_plans' . ($activeOnly ? ' WHERE is_active = 1' : '') . ' ORDER BY sort_order, id')->fetchAll();
    }

    public static function plan(int|string $idOrCode): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM subscription_plans WHERE ' . (is_int($idOrCode) ? 'id' : 'code') . ' = ?');
        $stmt->execute([$idOrCode]);
        return $stmt->fetch() ?: null;
    }

    public static function price(array $plan, string $period): float
    {
        return (float) ($period === 'yearly' ? $plan['price_yearly'] : $plan['price_monthly']);
    }

    /**
     * Lines on a package card: the core, the monthly invoice limit, the package's features
     * (from the super admin's toggles), then any extra lines typed for the website.
     */
    public static function features(array $plan, bool $arabic): array
    {
        $lines = [];
        if (array_key_exists('feature_keys', $plan) && $plan['feature_keys'] !== null) {
            $limit = $plan['invoice_limit'] ?? null;
            $lines[] = $arabic ? 'العملاء والمندوبون والأصناف (بدون حد)' : 'Customers, salesmen and items (unlimited)';
            $lines[] = $arabic ? 'عروض الأسعار بدون حد' : 'Unlimited quotations';
            $lines[] = $limit !== null
                ? ($arabic ? $limit . ' فاتورة شهرياً مع زاتكا' : $limit . ' ZATCA invoices a month')
                : ($arabic ? 'فواتير زاتكا بدون حد' : 'Unlimited ZATCA invoices');
            $lines = array_merge($lines, \App\Services\Features::labels((array) json_decode((string) $plan['feature_keys'], true), $arabic));
        }
        $text = (string) ($arabic && !empty($plan['features_ar']) ? $plan['features_ar'] : $plan['features_en']);
        return array_values(array_unique(array_merge($lines, array_filter(array_map('trim', explode("\n", $text))))));
    }

    /** Free trial days for new sign-ups (TRIAL_DAYS in .env, default 14; 0 = no trial). */
    public static function trialDays(): int
    {
        // Super Admin → Website can override TRIAL_DAYS from .env.
        $site = SiteSettings::get('trial_days');
        $v = $site !== '' ? $site : Env::get('TRIAL_DAYS', '14');
        return max(0, (int) ($v === '' || $v === null ? 14 : $v));
    }

    /** Starts a payment record; its reference is sent to Moyasar and checked when the payment returns. */
    /** Amount of the small card check when a card is changed (refunded at once). */
    public const CARD_CHECK_AMOUNT = 1.00;

    /**
     * Starts a payment record; its reference is sent to Moyasar and checked when the payment returns.
     * purpose: subscription (customer pays now) · renewal (automatic) · card_update (card check, refunded).
     */
    public static function startPayment(int $organizationId, array $plan, string $period, string $purpose = 'subscription'): array
    {
        $ref = 'NM-' . strtoupper(bin2hex(random_bytes(6)));
        $amount = $purpose === 'card_update' ? self::CARD_CHECK_AMOUNT : self::price($plan, $period);
        Database::pdo()->prepare(
            'INSERT INTO payments (organization_id, plan_id, period, purpose, reference, amount, currency, status, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
        )->execute([$organizationId, (int) $plan['id'], $period, $purpose, $ref, $amount, 'SAR', 'initiated']);
        return ['reference' => $ref, 'amount' => $amount];
    }

    /** Days after the end date during which the client can still work (then access stops; data is kept). */
    public static function graceDays(): int
    {
        $v = Env::get('SUBSCRIPTION_GRACE_DAYS', '1');
        return max(0, (int) ($v === '' || $v === null ? 1 : $v));
    }

    /** Saves the card token Moyasar returned (encrypted), with brand and last 4 digits for display. */
    public static function saveCard(int $organizationId, string $token, ?string $brand, ?string $last4): void
    {
        Database::pdo()->prepare('UPDATE organizations SET card_token = ?, card_brand = ?, card_last4 = ?, card_updated_at = NOW() WHERE id = ?')
            ->execute([\App\Core\Crypto::encrypt($token), $brand, $last4, $organizationId]);
    }

    /**
     * The client removes the card or stops the subscription: automatic renewal stops and access ends
     * after the relief day(s); nothing is deleted. Paying again with a card opens the account again.
     */
    public static function stop(int $organizationId, bool $removeCard): void
    {
        $end = date('Y-m-d', strtotime('-' . self::graceDays() . ' days'));
        Database::pdo()->prepare('UPDATE organizations SET auto_renew = 0, subscription_ends_at = LEAST(COALESCE(subscription_ends_at, ?), ?)'
            . ($removeCard ? ', card_token = NULL, card_brand = NULL, card_last4 = NULL, card_updated_at = NOW()' : '') . ' WHERE id = ?')
            ->execute([$end, $end, $organizationId]);
    }

    public static function setAutoRenew(int $organizationId, bool $on): void
    {
        Database::pdo()->prepare('UPDATE organizations SET auto_renew = ? WHERE id = ?')->execute([$on ? 1 : 0, $organizationId]);
    }

    public static function acceptTerms(int $organizationId): void
    {
        Database::pdo()->prepare('UPDATE organizations SET terms_accepted_at = COALESCE(terms_accepted_at, NOW()) WHERE id = ?')->execute([$organizationId]);
    }

    public static function payment(string $reference): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM payments WHERE reference = ?');
        $stmt->execute([$reference]);
        return $stmt->fetch() ?: null;
    }

    public static function paymentById(int $organizationId, int $id): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT p.*, s.name_en, s.name_ar FROM payments p JOIN subscription_plans s ON s.id = p.plan_id WHERE p.id = ? AND p.organization_id = ?'
        );
        $stmt->execute([$id, $organizationId]);
        return $stmt->fetch() ?: null;
    }

    public static function history(?int $organizationId, int $limit = 50): array
    {
        $sql = 'SELECT p.*, s.name_en, o.id AS org_id, o.company_name_en, o.company_name_ar, o.signup_company_name
                FROM payments p JOIN subscription_plans s ON s.id = p.plan_id JOIN organizations o ON o.id = p.organization_id';
        $params = [];
        if ($organizationId !== null) {
            $sql .= ' WHERE p.organization_id = ?';
            $params[] = $organizationId;
        } else {
            $sql .= " WHERE p.status <> 'initiated'";
        }
        $stmt = Database::pdo()->prepare($sql . ' ORDER BY p.id DESC LIMIT ' . $limit);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Checks a Moyasar payment with Moyasar itself and, when it is paid with the right amount for our
     * reference, activates the subscription once. Used by the return page and by the webhook.
     * @return array{ok:bool, message:string, payment:?array}
     */
    public static function confirm(string $moyasarId): array
    {
        $remote = Moyasar::fetchPayment($moyasarId);
        if (!$remote) {
            return ['ok' => false, 'message' => 'The payment could not be checked with Moyasar. Please try again in a minute.', 'payment' => null];
        }
        $ref = (string) ($remote['metadata']['payment_ref'] ?? '');
        $local = $ref !== '' ? self::payment($ref) : null;
        if (!$local) {
            return ['ok' => false, 'message' => 'This payment does not belong to a Mash POS subscription.', 'payment' => null];
        }
        $expected = (int) round((float) $local['amount'] * 100);
        $status = (string) ($remote['status'] ?? '');
        $card = is_array($remote['source'] ?? null) ? $remote['source'] : [];
        $brand = mb_substr((string) ($card['company'] ?? ''), 0, 20) ?: null;
        $last4 = preg_match('/(\d{4})$/', (string) ($card['number'] ?? ''), $m) ? $m[1] : null;
        $message = mb_substr((string) ($card['message'] ?? ''), 0, 255) ?: null;

        if ($status !== 'paid' || (int) ($remote['amount'] ?? 0) !== $expected || strtoupper((string) ($remote['currency'] ?? '')) !== 'SAR') {
            if ($local['status'] !== 'paid') {
                Database::pdo()->prepare('UPDATE payments SET status = ?, provider_payment_id = ?, card_brand = ?, card_last4 = ?, message = ?, updated_at = NOW() WHERE id = ?')
                    ->execute([$status === 'paid' ? 'mismatch' : ($status ?: 'failed'), $moyasarId, $brand, $last4, $message, $local['id']]);
            }
            return ['ok' => false, 'message' => 'The payment was not completed' . ($message ? ': ' . $message : '.'), 'payment' => self::payment($ref)];
        }
        if ($local['status'] === 'paid') {
            return ['ok' => true, 'message' => 'Payment already received.', 'payment' => $local];
        }
        // Card saved for automatic renewal (Moyasar returns a token when save_card is on).
        $token = (string) ($card['token'] ?? '');
        if ($token !== '') {
            self::saveCard((int) $local['organization_id'], $token, $brand, $last4);
        }
        // Card change: the small check payment is refunded at once; the subscription is not changed.
        if (($local['purpose'] ?? '') === 'card_update') {
            $refunded = Moyasar::refund($moyasarId);
            Database::pdo()->prepare("UPDATE payments SET status = 'paid', provider_payment_id = ?, card_brand = ?, card_last4 = ?, paid_at = NOW(),
                    refunded_at = ?, updated_at = NOW() WHERE id = ? AND status <> 'paid'")
                ->execute([$moyasarId, $brand, $last4, $refunded ? date('Y-m-d H:i:s') : null, $local['id']]);
            return ['ok' => true, 'message' => $token !== '' ? 'Card saved for automatic renewal.' : 'The card could not be saved. Please try again.', 'payment' => self::payment($ref)];
        }

        Database::transaction(static function (\PDO $pdo) use ($local, $moyasarId, $brand, $last4): void {
            $org = $pdo->prepare('SELECT subscription_ends_at FROM organizations WHERE id = ? FOR UPDATE');
            $org->execute([$local['organization_id']]);
            $current = (string) ($org->fetchColumn() ?: '');
            // A new period starts today, or the day after the current one ends if it is still running.
            $start = $current !== '' && $current >= date('Y-m-d') ? date('Y-m-d', strtotime($current . ' +1 day')) : date('Y-m-d');
            $end = date('Y-m-d', strtotime($start . ($local['period'] === 'yearly' ? ' +1 year' : ' +1 month') . ' -1 day'));
            $next = (int) $pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'paid'")->fetchColumn() + 1;
            $pdo->prepare("UPDATE payments SET status = 'paid', provider_payment_id = ?, card_brand = ?, card_last4 = ?, receipt_number = ?,
                           period_start = ?, period_end = ?, paid_at = NOW(), updated_at = NOW() WHERE id = ? AND status <> 'paid'")
                ->execute([$moyasarId, $brand, $last4, 'RCP-' . str_pad((string) $next, 6, '0', STR_PAD_LEFT), $start, $end, $local['id']]);
            $pdo->prepare('UPDATE organizations SET subscription_ends_at = ?, plan_id = ?, plan_period = ?,
                    subscription_started_at = COALESCE(subscription_started_at, ?), renew_attempts = 0, renew_last_error = NULL WHERE id = ?')
                ->execute([$end, $local['plan_id'], $local['period'], $start, $local['organization_id']]);
        });
        return ['ok' => true, 'message' => 'Payment received. Your subscription is active.', 'payment' => self::payment($ref)];
    }

    /** Days left in the subscription (null = no end date). */
    public static function daysLeft(array $org): ?int
    {
        if (empty($org['subscription_ends_at'])) {
            return null;
        }
        return (int) floor((strtotime((string) $org['subscription_ends_at']) - strtotime(date('Y-m-d'))) / 86400);
    }

    /** Seller of the software (the subscription receipt and the website footer). */
    public static function seller(): array
    {
        // Super Admin → Website first, then .env, then placeholders.
        $g = static fn (string $site, string $env, string $d = ''): string => SiteSettings::get($site) !== '' ? SiteSettings::get($site) : trim((string) (Env::get($env, $d) ?: $d));
        return [
            'name_en' => $g('company_name_en', 'SELLER_NAME_EN', 'Namaa'),
            'name_ar' => $g('company_name_ar', 'SELLER_NAME_AR', 'نماء'),
            'cr' => $g('company_cr', 'SELLER_CR'),
            'vat' => $g('company_vat', 'SELLER_VAT'),
            'address' => $g('address_en', 'SELLER_ADDRESS', 'Riyadh, Kingdom of Saudi Arabia'),
            'email' => $g('email', 'SELLER_EMAIL', 'info@example.com'),
            'phone' => $g('phone', 'SELLER_PHONE', '+966 5X XXX XXXX'),
            'whatsapp' => preg_replace('/\D/', '', $g('whatsapp', 'SELLER_WHATSAPP', '')) ?? '',
        ];
    }

    /**
     * Automatic renewal: charges the saved card of every client whose plan ends today or within a day
     * and has auto renewal on. Called once a day by cron/billing_renew.php. Returns a short log.
     */
    public static function renewDue(string $callbackUrl): array
    {
        $pdo = Database::pdo();
        $rows = $pdo->query("SELECT * FROM organizations WHERE auto_renew = 1 AND card_token IS NOT NULL AND plan_id IS NOT NULL
            AND subscription_ends_at IS NOT NULL AND subscription_ends_at <= DATE_ADD(CURDATE(), INTERVAL 1 DAY)
            AND subscription_ends_at >= DATE_SUB(CURDATE(), INTERVAL " . (self::graceDays() + 7) . " DAY)
            AND (renew_last_try_at IS NULL OR renew_last_try_at < CURDATE())")->fetchAll();
        $log = [];
        foreach ($rows as $org) {
            $plan = self::plan((int) $org['plan_id']);
            $token = \App\Core\Crypto::decrypt((string) $org['card_token']);
            if (!$plan || !$token) {
                continue;
            }
            $period = $org['plan_period'] === 'yearly' ? 'yearly' : 'monthly';
            $pay = self::startPayment((int) $org['id'], $plan, $period, 'renewal');
            $res = Moyasar::chargeToken($token, (int) round($pay['amount'] * 100),
                'Namaa ' . $plan['name_en'] . ' (' . $period . ') renewal - ' . $pay['reference'], ['payment_ref' => $pay['reference']], $callbackUrl);
            $ok = false;
            $msg = 'No answer from Moyasar';
            if ($res && !empty($res['id'])) {
                $r = self::confirm((string) $res['id']);
                $ok = $r['ok'];
                $msg = $r['message'];
            }
            $pdo->prepare('UPDATE organizations SET renew_last_try_at = NOW(), renew_attempts = ' . ($ok ? '0' : 'renew_attempts + 1') . ', renew_last_error = ? WHERE id = ?')
                ->execute([$ok ? null : mb_substr($msg, 0, 255), $org['id']]);
            $log[] = sprintf('%s #%d %s: %s', $ok ? 'OK ' : 'ERR', $org['id'], (string) ($org['company_name_en'] ?: $org['signup_company_name']), $msg);
        }
        return $log;
    }

    /** Subscriptions for the super admin: every client with plan, card, renewal and status. */
    public static function subscriptions(string $filter = ''): array
    {
        $rows = Database::pdo()->query(
            "SELECT o.id, o.company_name_en, o.company_name_ar, o.signup_company_name, o.subscription_ends_at, o.subscription_started_at,
                    o.plan_period, o.auto_renew, o.card_brand, o.card_last4, o.card_token IS NOT NULL AS has_card, o.renew_last_error, o.renew_attempts,
                    o.is_active, o.terms_accepted_at, s.name_en AS plan_name,
                    (SELECT COUNT(*) FROM payments p WHERE p.organization_id = o.id AND p.status = 'paid' AND p.purpose <> 'card_update') AS paid_count,
                    (SELECT COALESCE(SUM(amount),0) FROM payments p WHERE p.organization_id = o.id AND p.status = 'paid' AND p.purpose <> 'card_update') AS paid_total,
                    (SELECT MAX(paid_at) FROM payments p WHERE p.organization_id = o.id AND p.status = 'paid' AND p.purpose <> 'card_update') AS last_paid
             FROM organizations o LEFT JOIN subscription_plans s ON s.id = o.plan_id
             ORDER BY o.subscription_ends_at IS NULL, o.subscription_ends_at ASC"
        )->fetchAll();
        $grace = self::graceDays();
        $today = date('Y-m-d');
        foreach ($rows as &$r) {
            $left = self::daysLeft($r);
            $r['days_left'] = $left;
            $r['months_paying'] = $r['subscription_started_at'] ? max(1, (int) round((strtotime($today) - strtotime((string) $r['subscription_started_at'])) / 2629800) + 1) : 0;
            $r['status'] = match (true) {
                $left === null => 'no_end',
                $left < -$grace => 'expired',
                $left < 0 => 'grace',
                $left <= 7 && (int) $r['auto_renew'] === 1 && (int) $r['has_card'] === 1 => 'renewing',
                $left <= 7 => 'expiring',
                default => 'active',
            };
        }
        unset($r);
        if ($filter !== '') {
            $rows = array_values(array_filter($rows, static fn ($r) => $r['status'] === $filter));
        }
        return $rows;
    }

    /** Revenue for the super admin dashboard: totals, 12 months, recent payments with card details. */
    public static function revenue(): array
    {
        $pdo = Database::pdo();
        $paid = "p.status = 'paid' AND p.purpose <> 'card_update'";
        $sum = static function (string $where) use ($pdo, $paid): array {
            $r = $pdo->query("SELECT COUNT(*) n, COALESCE(SUM(p.amount),0) t FROM payments p WHERE $paid AND $where")->fetch();
            return ['n' => (int) $r['n'], 't' => (float) $r['t']];
        };
        $m0 = date('Y-m-01');
        $lm0 = date('Y-m-01', strtotime('first day of last month'));
        $months = [];
        for ($k = 11; $k >= 0; $k--) {
            $months[date('Y-m', strtotime("first day of -$k month"))] = 0.0;
        }
        foreach ($pdo->query("SELECT DATE_FORMAT(p.paid_at, '%Y-%m') ym, SUM(p.amount) t FROM payments p WHERE $paid AND p.paid_at >= '" . array_key_first($months) . "-01' GROUP BY ym")->fetchAll() as $r) {
            if (isset($months[$r['ym']])) {
                $months[$r['ym']] = (float) $r['t'];
            }
        }
        // Monthly recurring revenue: paying clients whose plan is running (yearly counted as 1/12).
        $mrr = (float) $pdo->query("SELECT COALESCE(SUM(CASE WHEN o.plan_period = 'yearly' THEN s.price_yearly / 12 ELSE s.price_monthly END),0)
            FROM organizations o JOIN subscription_plans s ON s.id = o.plan_id WHERE o.subscription_ends_at >= CURDATE() AND o.is_active = 1")->fetchColumn();
        $renewSoon = $pdo->query("SELECT COUNT(*) n, COALESCE(SUM(CASE WHEN o.plan_period = 'yearly' THEN s.price_yearly ELSE s.price_monthly END),0) t
            FROM organizations o JOIN subscription_plans s ON s.id = o.plan_id
            WHERE o.auto_renew = 1 AND o.card_token IS NOT NULL AND o.subscription_ends_at BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)")->fetch();
        $recent = $pdo->query("SELECT p.*, s.name_en AS plan_name, o.company_name_en, o.signup_company_name
            FROM payments p JOIN subscription_plans s ON s.id = p.plan_id JOIN organizations o ON o.id = p.organization_id
            WHERE p.status <> 'initiated' ORDER BY COALESCE(p.paid_at, p.updated_at) DESC LIMIT 12")->fetchAll();
        $cards = $pdo->query("SELECT COUNT(*) FROM organizations WHERE card_token IS NOT NULL")->fetchColumn();
        $failed = $pdo->query("SELECT COUNT(*) FROM organizations WHERE renew_last_error IS NOT NULL")->fetchColumn();
        $payingClients = $pdo->query("SELECT COUNT(DISTINCT organization_id) FROM payments p WHERE $paid")->fetchColumn();
        return [
            'all' => $sum('1 = 1'),
            'month' => $sum("p.paid_at >= '$m0'"),
            'lastMonth' => $sum("p.paid_at >= '$lm0' AND p.paid_at < '$m0'"),
            'today' => $sum('DATE(p.paid_at) = CURDATE()'),
            'mrr' => $mrr,
            'renewSoon' => ['n' => (int) $renewSoon['n'], 't' => (float) $renewSoon['t']],
            'cards' => (int) $cards,
            'failed' => (int) $failed,
            'payingClients' => (int) $payingClients,
            'months' => $months,
            'recent' => $recent,
        ];
    }
}
