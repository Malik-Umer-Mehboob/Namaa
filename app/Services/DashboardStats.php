<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Numbers for the company dashboard (optionally for one salesman), in the windows the client asked for:
 * today's invoices / value / VAT / contract value, quotations of the last 15 days, contract papers of the
 * last 10 days, the user's own documents (no salesman), contracts ending in 10 days, refills due in 7 days,
 * paid / unpaid invoices, salesmen this month and a 12-month invoice chart.
 */
final class DashboardStats
{
    public const QUOTE_DAYS = 15;
    public const CONTRACT_DAYS = 10;
    public const EXPIRY_DAYS = 10;
    public const REFILL_DAYS = 7;

    /**
     * @param array{from:string,to:string}|null $range  dates picked on the dashboard; null = the default windows
     *        (today for invoices and contract value, 15 days for quotations, 10 days for contract papers).
     */
    public static function collect(int $organizationId, ?int $salesmanId, ?array $range = null): array
    {
        $pdo = Database::pdo();
        $today = date('Y-m-d');
        $from = $range['from'] ?? $today;
        $to = $range['to'] ?? $today;
        // Every box follows the chosen period (default: today), quotations and contract papers too.
        $qFrom = $from;
        $cFrom = $from;
        $sm = $salesmanId ? ' AND salesman_id = ' . (int) $salesmanId : '';
        $smC = $salesmanId ? ' AND c.salesman_id = ' . (int) $salesmanId : '';
        $one = static function (string $sql, array $params) use ($pdo): array {
            $st = $pdo->prepare($sql);
            $st->execute($params);
            return $st->fetch() ?: [];
        };
        // Drafts count too: most companies keep invoices as drafts until they are paid.
        $invWhere = "organization_id = ? AND deleted_at IS NULL AND status IN ('issued', 'draft') AND document_type = 'invoice'";

        $invToday = $one("SELECT COUNT(*) n, COALESCE(SUM(total),0) t, COALESCE(SUM(vat_total),0) v FROM invoices WHERE $invWhere AND invoice_date BETWEEN ? AND ? $sm", [$organizationId, $from, $to]);
        // Quotations count on the day they were made (a copy can carry an older date of issue).
        $quotes = $one("SELECT COUNT(*) n FROM quotations WHERE organization_id = ? AND deleted_at IS NULL AND DATE(created_at) BETWEEN ? AND ? $sm",
            [$organizationId, $qFrom, $to]);
        $quotesAll = $one("SELECT COUNT(*) n FROM quotations WHERE organization_id = ? AND deleted_at IS NULL $sm", [$organizationId]);
        $contractValue = "COALESCE(c.amount, s.contract_price * GREATEST(c.duration_years, 1), 0)";

        $contracts = $one("SELECT COUNT(*) n FROM contracts c WHERE c.organization_id = ? AND c.deleted_at IS NULL AND DATE(c.created_at) BETWEEN ? AND ? $smC",
            [$organizationId, $cFrom, $to]);
        $contractsToday = $one("SELECT COUNT(*) n, COALESCE(SUM($contractValue),0) t FROM contracts c LEFT JOIN salesmen s ON s.id = c.salesman_id
            WHERE c.organization_id = ? AND c.deleted_at IS NULL AND DATE(c.created_at) BETWEEN ? AND ? $smC", [$organizationId, $from, $to]);
        // Made by the user himself = no salesman on the document.
        $ownInv = $one("SELECT COUNT(*) n FROM invoices WHERE $invWhere AND invoice_date BETWEEN ? AND ? AND salesman_id IS NULL", [$organizationId, $from, $to]);
        $ownCon = $one("SELECT COUNT(*) n FROM contracts c WHERE c.organization_id = ? AND c.deleted_at IS NULL AND DATE(c.created_at) BETWEEN ? AND ? AND c.salesman_id IS NULL", [$organizationId, $from, $to]);

        // Paid / unpaid invoices this month.
        $pay = $one("SELECT COUNT(*) n, SUM(payment_status = 'paid') p, COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN total END),0) pt,
                COALESCE(SUM(CASE WHEN payment_status <> 'paid' THEN total END),0) ut
            FROM invoices WHERE $invWhere AND invoice_date >= ? $sm", [$organizationId, date('Y-m-01')]);

        // Paid / unpaid invoices of the chosen period (the coloured boxes of the dashboard).
        $payR = $one("SELECT COUNT(*) n, COALESCE(SUM(payment_status = 'paid'),0) p, COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN total END),0) pt,
                COALESCE(SUM(CASE WHEN payment_status <> 'paid' THEN total END),0) ut
            FROM invoices WHERE $invWhere AND invoice_date BETWEEN ? AND ? $sm", [$organizationId, $from, $to]);

        // Salesmen who worked in the period: quotations, contract papers and invoices each made.
        $team = [];
        $addTeam = static function (array $rows, string $key) use (&$team): void {
            foreach ($rows as $r) {
                $id = (int) ($r['salesman_id'] ?? 0);
                $team[$id] ??= ['id' => $id, 'q' => 0, 'c' => 0, 'i' => 0];
                $team[$id][$key] = (int) $r['n'];
            }
        };
        $grp = static function (string $sql, array $params) use ($pdo): array {
            $st = $pdo->prepare($sql);
            $st->execute($params);
            return $st->fetchAll();
        };
        $addTeam($grp("SELECT salesman_id, COUNT(*) n FROM quotations WHERE organization_id = ? AND deleted_at IS NULL AND DATE(created_at) BETWEEN ? AND ? $sm GROUP BY salesman_id", [$organizationId, $from, $to]), 'q');
        $addTeam($grp("SELECT c.salesman_id, COUNT(*) n FROM contracts c WHERE c.organization_id = ? AND c.deleted_at IS NULL AND DATE(c.created_at) BETWEEN ? AND ? $smC GROUP BY c.salesman_id", [$organizationId, $from, $to]), 'c');
        $addTeam($grp("SELECT salesman_id, COUNT(*) n FROM invoices WHERE $invWhere AND invoice_date BETWEEN ? AND ? $sm GROUP BY salesman_id", [$organizationId, $from, $to]), 'i');

        // Contract papers ending in the next 10 days.
        $st = $pdo->prepare("SELECT c.id, c.contract_number, c.customer_name, c.end_date, s.name AS salesman_name
            FROM contracts c LEFT JOIN salesmen s ON s.id = c.salesman_id
            WHERE c.organization_id = ? AND c.deleted_at IS NULL AND c.end_date BETWEEN ? AND ? $smC ORDER BY c.end_date LIMIT 20");
        $st->execute([$organizationId, $today, date('Y-m-d', strtotime('+' . self::EXPIRY_DAYS . ' days'))]);
        $expiring = $st->fetchAll();

        // Fire extinguisher refills due in the next 7 days (company wise).
        $st = $pdo->prepare("SELECT i.id, i.invoice_number, i.next_refill_date, i.customer_name, s.name AS salesman_name
            FROM invoices i LEFT JOIN salesmen s ON s.id = i.salesman_id
            WHERE i.organization_id = ? AND i.deleted_at IS NULL AND i.status IN ('issued', 'draft') AND i.is_refill = 1
              AND i.next_refill_date BETWEEN ? AND ?" . ($salesmanId ? ' AND i.salesman_id = ' . (int) $salesmanId : '') . "
            ORDER BY i.next_refill_date LIMIT 20");
        $st->execute([$organizationId, $today, date('Y-m-d', strtotime('+' . self::REFILL_DAYS . ' days'))]);
        $refills = $st->fetchAll();

        // Salesmen this month (and the user's own invoices as "You").
        $st = $pdo->prepare("SELECT i.salesman_id, s.name, COUNT(*) n, COALESCE(SUM(i.total),0) t
            FROM invoices i LEFT JOIN salesmen s ON s.id = i.salesman_id
            WHERE i.organization_id = ? AND i.deleted_at IS NULL AND i.status IN ('issued', 'draft') AND i.document_type = 'invoice' AND i.invoice_date >= ?
            GROUP BY i.salesman_id, s.name ORDER BY t DESC");
        $st->execute([$organizationId, date('Y-m-01')]);
        $people = $st->fetchAll();

        // Last 12 months of invoice value.
        $months = [];
        for ($k = 11; $k >= 0; $k--) {
            $months[date('Y-m', strtotime("first day of -$k month"))] = 0.0;
        }
        $st = $pdo->prepare("SELECT DATE_FORMAT(invoice_date, '%Y-%m') ym, SUM(total) t FROM invoices WHERE $invWhere AND invoice_date >= ? $sm GROUP BY ym");
        $st->execute([$organizationId, array_key_first($months) . '-01']);
        foreach ($st->fetchAll() as $r) {
            if (isset($months[$r['ym']])) {
                $months[$r['ym']] = (float) $r['t'];
            }
        }

        return [
            'invoicesToday' => (int) ($invToday['n'] ?? 0),
            'invoiceValueToday' => (float) ($invToday['t'] ?? 0),
            'invoiceVatToday' => (float) ($invToday['v'] ?? 0),
            'quotes' => (int) ($quotes['n'] ?? 0),
            'quotesTotal' => (int) ($quotesAll['n'] ?? 0),
            'contracts' => (int) ($contracts['n'] ?? 0),
            'contractValueToday' => (float) ($contractsToday['t'] ?? 0),
            'contractsToday' => (int) ($contractsToday['n'] ?? 0),
            'ownInvoicesToday' => (int) ($ownInv['n'] ?? 0),
            'ownContractsToday' => (int) ($ownCon['n'] ?? 0),
            'paid' => (int) ($pay['p'] ?? 0),
            'unpaid' => (int) ($pay['n'] ?? 0) - (int) ($pay['p'] ?? 0),
            'paidTotal' => (float) ($pay['pt'] ?? 0),
            'unpaidTotal' => (float) ($pay['ut'] ?? 0),
            'paidR' => (int) ($payR['p'] ?? 0),
            'unpaidR' => (int) ($payR['n'] ?? 0) - (int) ($payR['p'] ?? 0),
            'paidTotalR' => (float) ($payR['pt'] ?? 0),
            'unpaidTotalR' => (float) ($payR['ut'] ?? 0),
            'team' => $team,
            'expiring' => $expiring,
            'refills' => $refills,
            'people' => $people,
            'months' => $months,
        ];
    }
}
