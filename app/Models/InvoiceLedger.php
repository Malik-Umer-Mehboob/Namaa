<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Invoice ledger: the company's share of every issued invoice of a salesman.
 * Company share = subtotal after discount x subtotal % + VAT x VAT % + grand total x total %;
 * the salesman's share is the rest. Credit notes count negative.
 */
final class InvoiceLedger
{
    /**
     * All salesmen with their invoice rule. With $withDeleted (ledger pages), a deleted salesman who
     * still has invoices stays listed, so his record is never lost.
     */
    public static function rules(int $organizationId, string $search = '', bool $withDeleted = false): array
    {
        $sql = "SELECT s.id, s.code, s.name, s.deleted_at, s.is_active, s.inv_subtotal_pct, s.inv_vat_pct, s.inv_total_pct, s.inv_rule_updated_at,
                       (SELECT COUNT(*) FROM invoices i WHERE i.salesman_id = s.id AND i.organization_id = s.organization_id
                          AND i.deleted_at IS NULL AND i.status IN ('issued', 'draft') AND i.document_type = 'invoice') AS invoices
                FROM salesmen s WHERE s.organization_id = ? AND (s.deleted_at IS NULL"
            . ($withDeleted ? " OR EXISTS (SELECT 1 FROM invoices x WHERE x.salesman_id = s.id AND x.deleted_at IS NULL)" : '') . ')';
        $params = [$organizationId];
        if ($search !== '') {
            $sql .= ' AND (s.name LIKE ? OR s.code LIKE ?)';
            $like = '%' . addcslashes($search, '%_\\') . '%';
            array_push($params, $like, $like);
        }
        $stmt = Database::pdo()->prepare($sql . ' ORDER BY s.name');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function hasRule(array $s): bool
    {
        return $s['inv_subtotal_pct'] !== null || $s['inv_vat_pct'] !== null || $s['inv_total_pct'] !== null;
    }

    public static function ruleText(?float $sub, ?float $vat, ?float $total): string
    {
        $parts = [];
        foreach (['Subtotal' => $sub, 'VAT' => $vat, 'Total' => $total] as $k => $v) {
            if ($v !== null && $v > 0) {
                $parts[] = $k . ' ' . rtrim(rtrim(number_format($v, 3, '.', ''), '0'), '.') . '%';
            }
        }
        return $parts ? implode(' + ', $parts) : 'none';
    }

    /** Saves a salesman's rule (percentages, 0–100) and keeps the old one in the history. */
    public static function setRule(int $organizationId, int $salesmanId, float $sub, float $vat, float $total, int $userId): bool
    {
        return (bool) Database::transaction(static function (\PDO $pdo) use ($organizationId, $salesmanId, $sub, $vat, $total, $userId): bool {
            $stmt = $pdo->prepare('SELECT inv_subtotal_pct, inv_vat_pct, inv_total_pct FROM salesmen WHERE id = ? AND organization_id = ? AND deleted_at IS NULL FOR UPDATE');
            $stmt->execute([$salesmanId, $organizationId]);
            $row = $stmt->fetch();
            if (!$row) {
                return false;
            }
            $old = self::hasRule($row) ? self::ruleText((float) $row['inv_subtotal_pct'], (float) $row['inv_vat_pct'], (float) $row['inv_total_pct']) : null;
            $new = self::ruleText($sub, $vat, $total);
            if ($old === $new) {
                return true;
            }
            $pdo->prepare('UPDATE salesmen SET inv_subtotal_pct = ?, inv_vat_pct = ?, inv_total_pct = ?, inv_rule_updated_at = NOW() WHERE id = ? AND organization_id = ?')
                ->execute([$sub, $vat, $total, $salesmanId, $organizationId]);
            $pdo->prepare('INSERT INTO salesman_rule_history (organization_id, salesman_id, old_rule, new_rule, changed_by, created_at) VALUES (?, ?, ?, ?, ?, NOW())')
                ->execute([$organizationId, $salesmanId, $old, $new, $userId]);
            return true;
        });
    }

    /** Company share of one invoice for a rule (percentages). Credit notes are negative. */
    public static function share(array $inv, ?float $sub, ?float $vat, ?float $total): float
    {
        $taxable = (float) $inv['subtotal'] - (float) ($inv['discount_amount'] ?? 0);
        $value = $taxable * (float) $sub / 100 + (float) $inv['vat_total'] * (float) $vat / 100 + (float) $inv['total'] * (float) $total / 100;
        $value = round($value, 2);
        return ($inv['document_type'] ?? 'invoice') === 'credit_note' ? -$value : $value;
    }

    public static function sign(array $inv): int
    {
        return ($inv['document_type'] ?? 'invoice') === 'credit_note' ? -1 : 1;
    }

    /**
     * Rule used for an invoice: the one locked at issue, otherwise the salesman's current rule.
     * @return array{0:?float,1:?float,2:?float,3:bool} sub, vat, total, has rule
     */
    public static function ruleOf(array $inv): array
    {
        $locked = $inv['rule_subtotal_pct'] !== null || $inv['rule_vat_pct'] !== null || $inv['rule_total_pct'] !== null;
        if ($locked || !empty($inv['rule_salesman_id'])) {
            // The rule kept on the invoice when it was made (a salesman without a rule then stays without).
            return [(float) $inv['rule_subtotal_pct'], (float) $inv['rule_vat_pct'], (float) $inv['rule_total_pct'], $locked];
        }
        $has = $inv['cur_sub'] !== null || $inv['cur_vat'] !== null || $inv['cur_total'] !== null;
        return [(float) $inv['cur_sub'], (float) $inv['cur_vat'], (float) $inv['cur_total'], $has];
    }

    /** Company share of a ledger row (locked value first), or null when the salesman has no rule. */
    public static function companyShare(array $inv): ?float
    {
        if ($inv['company_share'] !== null) {
            return (float) $inv['company_share'];
        }
        [$s, $v, $t, $has] = self::ruleOf($inv);
        return $has ? self::share($inv, $s, $v, $t) : null;
    }

    /**
     * Called on every save (draft or final): the salesman's rule at the time the invoice is first made
     * is kept on it, so changing a rule later only affects invoices made after the change. If the
     * salesman of a draft is changed, the new salesman's current rule is taken.
     */
    public static function lockRule(int $organizationId, int $invoiceId): void
    {
        $stmt = Database::pdo()->prepare(
            'SELECT i.status, i.salesman_id, i.rule_salesman_id, s.inv_subtotal_pct, s.inv_vat_pct, s.inv_total_pct
             FROM invoices i LEFT JOIN salesmen s ON s.id = i.salesman_id WHERE i.id = ? AND i.organization_id = ?'
        );
        $stmt->execute([$invoiceId, $organizationId]);
        $inv = $stmt->fetch();
        if (!$inv || $inv['status'] !== 'draft' && $inv['rule_salesman_id'] !== null) {
            return;
        }
        if ($inv['salesman_id'] === null) {
            Database::pdo()->prepare('UPDATE invoices SET rule_subtotal_pct = NULL, rule_vat_pct = NULL, rule_total_pct = NULL, rule_salesman_id = NULL WHERE id = ? AND organization_id = ?')
                ->execute([$invoiceId, $organizationId]);
            return;
        }
        if ((int) $inv['rule_salesman_id'] === (int) $inv['salesman_id']) {
            return;   // already locked for this salesman
        }
        $has = $inv['inv_subtotal_pct'] !== null || $inv['inv_vat_pct'] !== null || $inv['inv_total_pct'] !== null;
        Database::pdo()->prepare('UPDATE invoices SET rule_subtotal_pct = ?, rule_vat_pct = ?, rule_total_pct = ?, rule_salesman_id = ? WHERE id = ? AND organization_id = ?')
            ->execute($has ? [$inv['inv_subtotal_pct'] ?? 0, $inv['inv_vat_pct'] ?? 0, $inv['inv_total_pct'] ?? 0, $inv['salesman_id'], $invoiceId, $organizationId]
                : [null, null, null, $inv['salesman_id'], $invoiceId, $organizationId]);
    }

    /** Called when an invoice is issued: locks the company share, using the rule kept on the invoice. */
    public static function lockOnIssue(int $organizationId, int $invoiceId): void
    {
        self::lockRule($organizationId, $invoiceId);
        $stmt = Database::pdo()->prepare(
            'SELECT i.*, s.inv_subtotal_pct AS cur_sub, s.inv_vat_pct AS cur_vat, s.inv_total_pct AS cur_total
             FROM invoices i LEFT JOIN salesmen s ON s.id = i.salesman_id WHERE i.id = ? AND i.organization_id = ?'
        );
        $stmt->execute([$invoiceId, $organizationId]);
        $inv = $stmt->fetch();
        if (!$inv || $inv['salesman_id'] === null) {
            return;
        }
        [$sub, $vat, $tot, $has] = self::ruleOf($inv);
        if (!$has) {
            return;
        }
        $share = self::share($inv, $sub, $vat, $tot);
        Database::pdo()->prepare(
            'UPDATE invoices SET rule_subtotal_pct = ?, rule_vat_pct = ?, rule_total_pct = ?, company_share = ? WHERE id = ? AND organization_id = ?'
        )->execute([$sub, $vat, $tot, $share, $invoiceId, $organizationId]);
    }

    /** Issued invoices / notes of one salesman (optionally one month by invoice date). */
    public static function invoices(int $organizationId, int $salesmanId, string $month, string $status): array
    {
        // Drafts are listed too (marked "Draft"); their company share is an estimate until they are issued.
        $where = "i.organization_id = ? AND i.deleted_at IS NULL AND i.status IN ('issued', 'draft') AND i.salesman_id = ?";
        $params = [$organizationId, $salesmanId];
        if (preg_match('/^\d{4}-\d{2}$/', $month)) {
            $where .= ' AND i.invoice_date >= ? AND i.invoice_date < ?';
            array_push($params, $month . '-01', date('Y-m-d', strtotime($month . '-01 +1 month')));
        }
        if (in_array($status, ['paid', 'pending'], true)) {
            $where .= ' AND i.share_status = ?';
            $params[] = $status;
        }
        $stmt = Database::pdo()->prepare(
            "SELECT i.id, i.status, i.invoice_number, i.document_type, i.invoice_date, i.subtotal, i.discount_amount, i.vat_total, i.total,
                    i.rule_subtotal_pct, i.rule_vat_pct, i.rule_total_pct, i.rule_salesman_id, i.company_share, i.share_status, i.share_paid_at,
                    c.contact_name AS customer_name,
                    s.inv_subtotal_pct AS cur_sub, s.inv_vat_pct AS cur_vat, s.inv_total_pct AS cur_total
             FROM invoices i
             JOIN salesmen s ON s.id = i.salesman_id
             LEFT JOIN customers c ON c.id = i.customer_id
             WHERE $where ORDER BY i.invoice_date DESC, i.id DESC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function totals(array $rows): array
    {
        // Count invoices only; credit / debit notes change the amounts but are not extra invoices.
        $invoiceRows = array_filter($rows, static fn ($r) => ($r['document_type'] ?? 'invoice') === 'invoice');
        $t = ['count' => count($invoiceRows), 'notes' => count($rows) - count($invoiceRows), 'sales' => 0.0, 'company' => 0.0, 'salesman' => 0.0, 'paid' => 0.0, 'pending' => 0.0, 'norule' => 0];
        foreach ($rows as $r) {
            $sign = self::sign($r);
            $t['sales'] += $sign * (float) $r['total'];
            $share = self::companyShare($r);
            if ($share === null) {
                $t['norule']++;
                continue;
            }
            $t['company'] += $share;
            $t['salesman'] += $sign * (float) $r['total'] - $share;
            $r['share_status'] === 'paid' ? $t['paid'] += $share : $t['pending'] += $share;
        }
        return $t;
    }

    public static function summary(int $organizationId, string $month): array
    {
        $out = [];
        foreach (self::rules($organizationId, '', true) as $s) {
            $t = self::totals(self::invoices($organizationId, (int) $s['id'], $month, 'all'));
            $out[] = $s + ['t' => $t];
        }
        return $out;
    }

    /** Marks the company share of an issued invoice paid (locking the amount) or pending again. */
    public static function setPayment(int $organizationId, int $invoiceId, string $status): bool
    {
        $stmt = Database::pdo()->prepare(
            "SELECT i.*, s.inv_subtotal_pct AS cur_sub, s.inv_vat_pct AS cur_vat, s.inv_total_pct AS cur_total
             FROM invoices i JOIN salesmen s ON s.id = i.salesman_id
             WHERE i.id = ? AND i.organization_id = ? AND i.deleted_at IS NULL AND i.status IN ('issued', 'draft')"
        );
        $stmt->execute([$invoiceId, $organizationId]);
        $inv = $stmt->fetch();
        if (!$inv) {
            return false;
        }
        if ($status === 'paid') {
            $share = self::companyShare($inv);
            if ($share === null) {
                return false;
            }
            [$s, $v, $t] = self::ruleOf($inv);
            Database::pdo()->prepare(
                "UPDATE invoices SET share_status = 'paid', share_paid_at = NOW(), company_share = ?, rule_subtotal_pct = ?, rule_vat_pct = ?, rule_total_pct = ?
                 WHERE id = ? AND organization_id = ?"
            )->execute([$share, $s, $v, $t, $invoiceId, $organizationId]);
        } else {
            Database::pdo()->prepare("UPDATE invoices SET share_status = 'pending', share_paid_at = NULL WHERE id = ? AND organization_id = ?")
                ->execute([$invoiceId, $organizationId]);
        }
        return true;
    }
}
