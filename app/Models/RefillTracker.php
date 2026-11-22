<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Refill tracking: an invoice with at least one "Refill" line comes back for refilling on its
 * next refill date (6 months after the last refill by default). A later refill invoice of the
 * same customer counts as the refill being done.
 */
final class RefillTracker
{
    public const SOON_DAYS = 10;

    /** After saving an invoice: mark it as refill (or not) and keep the two dates. */
    public static function saveForInvoice(int $organizationId, int $invoiceId, string $last, string $next): void
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM invoice_items WHERE invoice_id = ? AND line_kind = 'refill'");
        $stmt->execute([$invoiceId]);
        $isRefill = (int) $stmt->fetchColumn() > 0;
        if (!$isRefill) {
            $pdo->prepare('UPDATE invoices SET is_refill = 0, last_refill_date = NULL, next_refill_date = NULL WHERE id = ? AND organization_id = ?')
                ->execute([$invoiceId, $organizationId]);
            return;
        }
        $valid = static fn (string $d): bool => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
        $stmt = $pdo->prepare('SELECT invoice_date FROM invoices WHERE id = ? AND organization_id = ?');
        $stmt->execute([$invoiceId, $organizationId]);
        $invoiceDate = (string) ($stmt->fetchColumn() ?: date('Y-m-d'));
        $last = $valid($last) ? $last : $invoiceDate;
        $next = $valid($next) ? $next : date('Y-m-d', strtotime($last . ' +6 months'));
        $pdo->prepare('UPDATE invoices SET is_refill = 1, last_refill_date = ?, next_refill_date = ? WHERE id = ? AND organization_id = ?')
            ->execute([$last, $next, $invoiceId, $organizationId]);
    }

    private static function baseSql(): string
    {
        return "SELECT i.id, i.status, i.invoice_number, i.document_type, i.invoice_date, i.total, i.last_refill_date, i.next_refill_date,
                       c.contact_name AS customer_name, s.name AS salesman_name,
                       (SELECT GROUP_CONCAT(ii.description ORDER BY ii.position SEPARATOR ', ') FROM invoice_items ii
                          WHERE ii.invoice_id = i.id AND ii.line_kind = 'refill') AS refill_items,
                       EXISTS (SELECT 1 FROM invoices n WHERE n.organization_id = i.organization_id AND n.customer_id = i.customer_id
                                 AND n.is_refill = 1 AND n.status IN ('issued', 'draft') AND n.deleted_at IS NULL AND n.document_type = 'invoice'
                                 AND n.id <> i.id AND (n.invoice_date > i.invoice_date OR (n.invoice_date = i.invoice_date AND n.id > i.id))) AS refilled
                FROM invoices i
                LEFT JOIN customers c ON c.id = i.customer_id
                LEFT JOIN salesmen s ON s.id = i.salesman_id
                WHERE i.organization_id = ? AND i.deleted_at IS NULL AND i.status IN ('issued', 'draft')
                  AND i.document_type = 'invoice' AND i.is_refill = 1 AND i.next_refill_date IS NOT NULL";
    }

    /** active | soon (within 10 days) | expired | refilled */
    public static function status(array $r): string
    {
        if ((int) $r['refilled'] === 1) {
            return 'refilled';
        }
        $days = self::daysLeft($r);
        if ($days < 0) {
            return 'expired';
        }
        return $days <= self::SOON_DAYS ? 'soon' : 'active';
    }

    public static function daysLeft(array $r): int
    {
        return (int) floor((strtotime((string) $r['next_refill_date']) - strtotime(date('Y-m-d'))) / 86400);
    }

    /** All refill invoices (optionally invoice-date range and search), with their status. */
    public static function all(int $organizationId, string $from, string $to, string $search): array
    {
        $sql = self::baseSql();
        $params = [$organizationId];
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $sql .= ' AND i.invoice_date >= ?';
            $params[] = $from;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $sql .= ' AND i.invoice_date <= ?';
            $params[] = $to;
        }
        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $sql .= ' AND (i.invoice_number LIKE ? OR c.contact_name LIKE ? OR s.name LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        $stmt = Database::pdo()->prepare($sql . ' ORDER BY i.next_refill_date ASC, i.id DESC');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Refills due within $days days (not refilled yet), for the dashboard reminder. */
    public static function dueSoon(int $organizationId, int $days = self::SOON_DAYS): array
    {
        $sql = self::baseSql() . ' AND i.next_refill_date BETWEEN ? AND ? ORDER BY i.next_refill_date, i.id';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([$organizationId, date('Y-m-d'), date('Y-m-d', strtotime("+$days days"))]);
        return array_values(array_filter($stmt->fetchAll(), static fn (array $r): bool => (int) $r['refilled'] === 0));
    }
}
