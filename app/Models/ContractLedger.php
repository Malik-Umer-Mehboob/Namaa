<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Contract Paper Ledger: what each salesman owes for the contracts made in his name.
 * Amount of a contract = the salesman's one-year price (locked when the contract was made) x its years.
 */
final class ContractLedger
{
    /** All salesmen with their one-year contract price. */
    public static function priceList(int $organizationId, string $search = '', bool $withDeleted = false): array
    {
        // With $withDeleted (ledger page), a deleted salesman who still has contracts stays listed.
        $sql = 'SELECT s.id, s.code, s.name, s.deleted_at, s.is_active, s.contract_price, s.contract_price_updated_at,
                       (SELECT COUNT(*) FROM contracts c WHERE c.salesman_id = s.id AND c.organization_id = s.organization_id AND c.deleted_at IS NULL) AS contracts
                FROM salesmen s WHERE s.organization_id = ? AND (s.deleted_at IS NULL'
            . ($withDeleted ? ' OR EXISTS (SELECT 1 FROM contracts x WHERE x.salesman_id = s.id AND x.deleted_at IS NULL)' : '') . ')';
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

    /** Saves a new one-year price for a salesman and keeps the old one in the history. */
    public static function setPrice(int $organizationId, int $salesmanId, float $price, int $userId): bool
    {
        return (bool) Database::transaction(static function (\PDO $pdo) use ($organizationId, $salesmanId, $price, $userId): bool {
            $stmt = $pdo->prepare('SELECT contract_price FROM salesmen WHERE id = ? AND organization_id = ? AND deleted_at IS NULL FOR UPDATE');
            $stmt->execute([$salesmanId, $organizationId]);
            $row = $stmt->fetch();
            if (!$row) {
                return false;
            }
            $old = $row['contract_price'] !== null ? (float) $row['contract_price'] : null;
            if ($old !== null && abs($old - $price) < 0.005) {
                return true;
            }
            $pdo->prepare('UPDATE salesmen SET contract_price = ?, contract_price_updated_at = NOW() WHERE id = ? AND organization_id = ?')
                ->execute([$price, $salesmanId, $organizationId]);
            $pdo->prepare('INSERT INTO salesman_price_history (organization_id, salesman_id, old_price, new_price, changed_by, created_at) VALUES (?, ?, ?, ?, ?, NOW())')
                ->execute([$organizationId, $salesmanId, $old, $price, $userId]);
            return true;
        });
    }

    public static function history(int $organizationId, int $salesmanId, int $limit = 10): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT old_price, new_price, created_at FROM salesman_price_history
             WHERE organization_id = ? AND salesman_id = ? ORDER BY id DESC LIMIT ' . (int) $limit
        );
        $stmt->execute([$organizationId, $salesmanId]);
        return $stmt->fetchAll();
    }

    /** Years a contract counts for: its duration, or the whole years between its dates (at least 1). */
    public static function years(array $c): int
    {
        if ((int) ($c['duration_years'] ?? 0) > 0) {
            return (int) $c['duration_years'];
        }
        $days = (strtotime((string) $c['end_date']) - strtotime((string) $c['start_date'])) / 86400;
        return max(1, (int) round(($days + 1) / 365));
    }

    /** Amount of one contract: the locked amount, or (not priced yet) the salesman's current price x years. */
    public static function amount(array $c): ?float
    {
        if ($c['amount'] !== null) {
            return (float) $c['amount'];
        }
        if (($c['current_price'] ?? null) === null) {
            return null;
        }
        return round((float) $c['current_price'] * self::years($c), 2);
    }

    /** Price and amount to lock on a contract for this salesman and number of years. */
    public static function lockFor(?array $salesman, int $years): array
    {
        if (!$salesman || $salesman['contract_price'] === null) {
            return ['salesman_price' => null, 'amount' => null];
        }
        $price = (float) $salesman['contract_price'];
        return ['salesman_price' => $price, 'amount' => round($price * max(1, $years), 2)];
    }

    /** Contracts of one salesman (optionally one month: YYYY-MM, by the date the contract was made). */
    public static function contracts(int $organizationId, int $salesmanId, string $month, string $status): array
    {
        $where = 'c.organization_id = ? AND c.deleted_at IS NULL AND c.salesman_id = ?';
        $params = [$organizationId, $salesmanId];
        [$from, $to] = self::monthRange($month);
        if ($from) {
            $where .= ' AND c.created_at >= ? AND c.created_at < ?';
            array_push($params, $from, $to);
        }
        if (in_array($status, ['paid', 'pending'], true)) {
            $where .= ' AND c.payment_status = ?';
            $params[] = $status;
        }
        $stmt = Database::pdo()->prepare(
            "SELECT c.id, c.contract_number, c.customer_name, c.content_title, c.contract_type, c.start_date, c.end_date,
                    c.duration_years, c.salesman_price, c.amount, c.payment_status, c.paid_at, c.payment_method, c.created_at,
                    s.contract_price AS current_price
             FROM contracts c JOIN salesmen s ON s.id = c.salesman_id
             WHERE $where ORDER BY c.created_at DESC, c.id DESC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Totals for a list of contracts. */
    public static function totals(array $rows): array
    {
        $t = ['count' => count($rows), 'total' => 0.0, 'paid' => 0.0, 'pending' => 0.0, 'unpriced' => 0];
        foreach ($rows as $r) {
            $a = self::amount($r);
            if ($a === null) {
                $t['unpriced']++;
                continue;
            }
            $t['total'] += $a;
            $r['payment_status'] === 'paid' ? $t['paid'] += $a : $t['pending'] += $a;
        }
        return $t;
    }

    /** One line per salesman for the chosen month: contracts, total, paid, pending. */
    public static function summary(int $organizationId, string $month): array
    {
        $out = [];
        foreach (self::priceList($organizationId, '', true) as $s) {
            $rows = self::contracts($organizationId, (int) $s['id'], $month, 'all');
            $t = self::totals($rows);
            $out[] = $s + ['month_count' => $t['count'], 'total' => $t['total'], 'paid' => $t['paid'], 'pending' => $t['pending'], 'unpriced' => $t['unpriced']];
        }
        return $out;
    }

    /** Marks a contract paid (locking its price and amount) or back to pending. */
    public static function setPayment(int $organizationId, int $contractId, string $status, string $method = 'cash', ?string $paidOn = null): bool
    {
        $method = $method === 'bank' ? 'bank' : 'cash';
        $paidAt = $paidOn && \DateTime::createFromFormat('!Y-m-d', $paidOn) && $paidOn <= date('Y-m-d') ? $paidOn . ' 12:00:00' : date('Y-m-d H:i:s');
        $stmt = Database::pdo()->prepare(
            'SELECT c.*, s.contract_price AS current_price FROM contracts c LEFT JOIN salesmen s ON s.id = c.salesman_id
             WHERE c.id = ? AND c.organization_id = ? AND c.deleted_at IS NULL'
        );
        $stmt->execute([$contractId, $organizationId]);
        $c = $stmt->fetch();
        if (!$c || !$c['salesman_id']) {
            return false;
        }
        if ($status === 'paid') {
            $amount = self::amount($c);
            $price = $c['salesman_price'] ?? $c['current_price'];
            Database::pdo()->prepare(
                "UPDATE contracts SET payment_status = 'paid', paid_at = ?, payment_method = ?, salesman_price = ?, amount = ? WHERE id = ? AND organization_id = ?"
            )->execute([$paidAt, $method, $price, $amount, $contractId, $organizationId]);
        } else {
            Database::pdo()->prepare("UPDATE contracts SET payment_status = 'pending', paid_at = NULL WHERE id = ? AND organization_id = ?")
                ->execute([$contractId, $organizationId]);
        }
        return true;
    }

    /** @return array{0:?string,1:?string} */
    public static function monthRange(string $month): array
    {
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            return [null, null];
        }
        $from = $month . '-01 00:00:00';
        return [$from, date('Y-m-d H:i:s', strtotime($from . ' +1 month'))];
    }
}
