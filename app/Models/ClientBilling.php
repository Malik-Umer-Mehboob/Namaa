<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Client payments kept by hand in the super admin: what each client has to pay (charges) and what
 * he paid (payments by cash or bank). Balance = charges − payments. A client with a balance is unpaid.
 */
final class ClientBilling
{
    public const METHODS = ['cash' => 'Cash', 'bank' => 'Bank transfer', 'card' => 'Card', 'other' => 'Other'];

    /** Every client with his totals, newest balance first. */
    public static function summary(): array
    {
        $rows = Database::pdo()->query(
            "SELECT o.id, COALESCE(NULLIF(o.company_name_en, ''), o.company_name_ar, o.signup_company_name) AS company,
                    u.contact_person_name AS name, u.email, p.name_en AS plan_name, o.plan_period,
                    COALESCE(SUM(CASE WHEN b.kind = 'charge' THEN b.amount END), 0) AS charged,
                    COALESCE(SUM(CASE WHEN b.kind = 'payment' THEN b.amount END), 0) AS paid,
                    MAX(CASE WHEN b.kind = 'payment' THEN b.entry_date END) AS last_paid,
                    MAX(CASE WHEN b.kind = 'charge' THEN COALESCE(b.due_date, b.entry_date) END) AS last_due,
                    COUNT(b.id) AS entries, o.billing_auto
             FROM organizations o
             LEFT JOIN users u ON u.id = (SELECT ou.user_id FROM organization_users ou WHERE ou.organization_id = o.id ORDER BY ou.id LIMIT 1)
             LEFT JOIN subscription_plans p ON p.id = o.plan_id
             LEFT JOIN client_billing b ON b.organization_id = o.id
             GROUP BY o.id, company, u.contact_person_name, u.email, p.name_en, o.plan_period, o.billing_auto
             ORDER BY company"
        )->fetchAll();
        $method = self::lastMethods();
        $today = date('Y-m-d');
        foreach ($rows as &$r) {
            $r['charged'] = (float) $r['charged'];
            $r['paid'] = (float) $r['paid'];
            $r['balance'] = round($r['charged'] - $r['paid'], 2);
            $r['last_method'] = $method[(int) $r['id']] ?? null;
            $r['status'] = self::status($r['balance'], (int) $r['entries'], $r['last_due'], $today);
        }
        unset($r);
        usort($rows, static fn ($a, $b) => [$b['balance'] > 0, $b['balance']] <=> [$a['balance'] > 0, $a['balance']] ?: strcmp((string) $a['company'], (string) $b['company']));
        return $rows;
    }

    public static function status(float $balance, int $entries, ?string $lastDue, ?string $today = null): string
    {
        if ($entries === 0) {
            return 'none';
        }
        if ($balance > 0.004) {
            return $lastDue !== null && $lastDue < ($today ?? date('Y-m-d')) ? 'overdue' : 'unpaid';
        }
        return $balance < -0.004 ? 'credit' : 'paid';
    }

    /** Cash / bank of each client's last payment. */
    private static function lastMethods(): array
    {
        $out = [];
        $rows = Database::pdo()->query(
            "SELECT b.organization_id, b.method FROM client_billing b
             JOIN (SELECT organization_id, MAX(id) id FROM client_billing WHERE kind = 'payment' GROUP BY organization_id) l ON l.id = b.id"
        )->fetchAll();
        foreach ($rows as $r) {
            $out[(int) $r['organization_id']] = $r['method'];
        }
        return $out;
    }

    /** Numbers for the tiles (dashboard and payments page). */
    public static function totals(?array $summary = null): array
    {
        $summary ??= self::summary();
        $t = ['unpaid' => 0, 'overdue' => 0, 'paid' => 0, 'none' => 0, 'outstanding' => 0.0, 'monthCash' => 0.0, 'monthBank' => 0.0, 'monthOther' => 0.0, 'monthCount' => 0];
        foreach ($summary as $r) {
            if (in_array($r['status'], ['unpaid', 'overdue'], true)) {
                $t['unpaid']++;
                $t['outstanding'] += $r['balance'];
            }
            if ($r['status'] === 'overdue') {
                $t['overdue']++;
            }
            if (in_array($r['status'], ['paid', 'credit'], true)) {
                $t['paid']++;
            }
            if ($r['status'] === 'none') {
                $t['none']++;
            }
        }
        $st = Database::pdo()->prepare("SELECT method, COUNT(*) n, COALESCE(SUM(amount),0) t FROM client_billing WHERE kind = 'payment' AND entry_date >= ? GROUP BY method");
        $st->execute([date('Y-m-01')]);
        foreach ($st->fetchAll() as $r) {
            $key = $r['method'] === 'cash' ? 'monthCash' : ($r['method'] === 'bank' ? 'monthBank' : 'monthOther');
            $t[$key] += (float) $r['t'];
            $t['monthCount'] += (int) $r['n'];
        }
        return $t;
    }

    /** One client's entries, oldest first, with the running balance. */
    public static function entries(int $orgId): array
    {
        $st = Database::pdo()->prepare('SELECT b.*, a.email AS admin_email FROM client_billing b LEFT JOIN super_admins a ON a.id = b.created_by
            WHERE b.organization_id = ? ORDER BY b.entry_date, b.id');
        $st->execute([$orgId]);
        $rows = $st->fetchAll();
        $bal = 0.0;
        foreach ($rows as &$r) {
            $bal += $r['kind'] === 'charge' ? (float) $r['amount'] : -(float) $r['amount'];
            $r['balance'] = round($bal, 2);
        }
        unset($r);
        return $rows;
    }

    /** The open charges (newest first) that are not covered by payments yet: for the reminder text. */
    public static function openCharges(int $orgId): array
    {
        $rows = self::entries($orgId);
        $paid = 0.0;
        foreach ($rows as $r) {
            if ($r['kind'] === 'payment') {
                $paid += (float) $r['amount'];
            }
        }
        $open = [];
        foreach ($rows as $r) {
            if ($r['kind'] !== 'charge') {
                continue;
            }
            $amt = (float) $r['amount'];
            $use = min($amt, $paid);
            $paid -= $use;
            if ($amt - $use > 0.004) {
                $r['open'] = round($amt - $use, 2);
                $open[] = $r;
            }
        }
        return array_reverse($open);
    }

    public static function add(int $orgId, string $kind, string $date, float $amount, ?string $method, string $description, ?string $dueDate, int $adminId): int
    {
        $pdo = Database::pdo();
        $pdo->prepare('INSERT INTO client_billing (organization_id, kind, entry_date, due_date, amount, method, description, created_by, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())')
            ->execute([$orgId, $kind, $date, $kind === 'charge' ? $dueDate : null, round($amount, 2), $kind === 'payment' ? $method : null, $description !== '' ? $description : null, $adminId]);
        return (int) $pdo->lastInsertId();
    }

    public static function find(int $id): ?array
    {
        $st = Database::pdo()->prepare('SELECT * FROM client_billing WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public static function delete(int $id): void
    {
        Database::pdo()->prepare('DELETE FROM client_billing WHERE id = ?')->execute([$id]);
    }

    /** Automatic charge settings of one client (with the plan price as the default amount). */
    public static function autoSettings(int $orgId): array
    {
        $st = Database::pdo()->prepare('SELECT o.billing_auto, o.billing_amount, o.billing_every, o.billing_day, o.billing_next, o.plan_period,
                p.name_en AS plan_name, p.price_monthly, p.price_yearly
            FROM organizations o LEFT JOIN subscription_plans p ON p.id = o.plan_id WHERE o.id = ?');
        $st->execute([$orgId]);
        $r = $st->fetch() ?: [];
        $every = ($r['billing_every'] ?? '') === 'year' ? 'year' : 'month';
        $planPrice = $every === 'year' ? (float) ($r['price_yearly'] ?? 0) : (float) ($r['price_monthly'] ?? 0);
        return [
            'on' => (int) ($r['billing_auto'] ?? 0) === 1,
            'amount' => $r['billing_amount'] !== null && $r['billing_amount'] !== '' ? (float) $r['billing_amount'] : null,
            'plan_price' => $planPrice,
            'plan_name' => (string) ($r['plan_name'] ?? ''),
            'plan_period' => (string) ($r['plan_period'] ?? ''),
            'every' => $every,
            'day' => max(1, min(28, (int) ($r['billing_day'] ?? 1))),
            'next' => $r['billing_next'] ?? null,
        ];
    }

    public static function saveAuto(int $orgId, bool $on, ?float $amount, string $every, int $day, string $startMonth): void
    {
        $every = $every === 'year' ? 'year' : 'month';
        $day = max(1, min(28, $day));
        $next = $on ? (preg_match('/^\d{4}-\d{2}$/', $startMonth) ? $startMonth : date('Y-m')) . '-01' : null;
        $st = Database::pdo()->prepare('UPDATE organizations SET billing_auto = ?, billing_amount = ?, billing_every = ?, billing_day = ?, billing_next = COALESCE(?, billing_next) WHERE id = ?');
        $st->execute([$on ? 1 : 0, $amount, $every, $day, $next, $orgId]);
    }

    /**
     * Adds the automatic charges that are due (also the months that were missed while nobody opened the panel).
     * Safe to call on every page: a month is charged once, then billing_next moves on.
     */
    public static function runAuto(): int
    {
        $pdo = Database::pdo();
        try {
            $rows = $pdo->query("SELECT o.id, o.billing_amount, o.billing_every, o.billing_day, o.billing_next, p.name_en AS plan_name, p.price_monthly, p.price_yearly
                FROM organizations o LEFT JOIN subscription_plans p ON p.id = o.plan_id
                WHERE o.billing_auto = 1 AND o.billing_next IS NOT NULL AND o.billing_next <= CURDATE()")->fetchAll();
        } catch (\Throwable) {
            return 0; // migration 054 not run yet
        }
        $today = date('Y-m-d');
        $added = 0;
        foreach ($rows as $r) {
            $every = $r['billing_every'] === 'year' ? 'year' : 'month';
            $day = max(1, min(28, (int) $r['billing_day']));
            $amount = $r['billing_amount'] !== null ? (float) $r['billing_amount'] : (float) ($every === 'year' ? $r['price_yearly'] : $r['price_monthly']);
            $next = (string) $r['billing_next'];
            $guard = 0;
            while ($guard++ < 36) {
                $chargeDay = substr($next, 0, 8) . str_pad((string) $day, 2, '0', STR_PAD_LEFT);
                if ($chargeDay > $today) {
                    break;
                }
                if ($amount > 0) {
                    $label = ($r['plan_name'] ? $r['plan_name'] . ' plan' : 'Namaa subscription') . ', ' . ($every === 'year' ? date('Y', strtotime($chargeDay)) : date('F Y', strtotime($chargeDay)));
                    $pdo->prepare('INSERT INTO client_billing (organization_id, kind, entry_date, due_date, amount, method, description, is_auto, created_by, created_at, updated_at)
                        VALUES (?, \'charge\', ?, ?, ?, NULL, ?, 1, NULL, NOW(), NOW())')
                        ->execute([(int) $r['id'], $chargeDay, date('Y-m-d', strtotime($chargeDay . ' +7 days')), round($amount, 2), $label]);
                    $added++;
                }
                $next = date('Y-m-01', strtotime(substr($next, 0, 7) . '-01 +' . ($every === 'year' ? '12' : '1') . ' month'));
            }
            $pdo->prepare('UPDATE organizations SET billing_next = ? WHERE id = ?')->execute([$next, (int) $r['id']]);
        }
        return $added;
    }
}
