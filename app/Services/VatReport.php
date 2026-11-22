<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * VAT report for a quarter or any two dates: every invoice, credit note and debit note of the company
 * (all salesmen and the user's own), with totals for the VAT return, and how payments came in.
 */
final class VatReport
{
    /** Quarter → [first day, last day] of a year. */
    public static function quarter(int $year, int $q): array
    {
        $q = max(1, min(4, $q));
        $startMonth = ($q - 1) * 3 + 1;
        $from = sprintf('%04d-%02d-01', $year, $startMonth);
        return [$from, date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $year, $startMonth + 2)))];
    }

    /** @param string $who '' = everyone, 'me' = made by the user himself, or a salesman id */
    public static function rows(int $organizationId, string $from, string $to, string $who = '', bool $withDrafts = true): array
    {
        $sql = "SELECT i.id, i.invoice_number, i.document_type, i.invoice_type, i.status, i.invoice_date, i.subtotal, i.discount_amount,
                       i.vat_total, i.total, i.payment_status, i.paid_at, i.payment_method,
                       COALESCE(c.contact_name, i.customer_name) AS customer, c.vat_number AS customer_vat, s.name AS salesman_name
                FROM invoices i
                LEFT JOIN customers c ON c.id = i.customer_id
                LEFT JOIN salesmen s ON s.id = i.salesman_id
                WHERE i.organization_id = ? AND i.deleted_at IS NULL AND i.invoice_date BETWEEN ? AND ?
                  AND i.status IN (" . ($withDrafts ? "'issued', 'draft'" : "'issued'") . ')';
        $params = [$organizationId, $from, $to];
        if ($who === 'me') {
            $sql .= ' AND i.salesman_id IS NULL';
        } elseif ($who !== '' && ctype_digit($who)) {
            $sql .= ' AND i.salesman_id = ?';
            $params[] = (int) $who;
        }
        $stmt = Database::pdo()->prepare($sql . ' ORDER BY i.invoice_date, i.id');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Totals for the VAT return: credit notes reduce, debit notes add. */
    public static function totals(array $rows): array
    {
        $t = ['invoices' => 0, 'credit_notes' => 0, 'debit_notes' => 0, 'taxable' => 0.0, 'vat' => 0.0, 'total' => 0.0,
              'received' => 0, 'received_total' => 0.0, 'cash' => 0, 'cash_total' => 0.0, 'bank' => 0, 'bank_total' => 0.0,
              'not_received' => 0, 'not_received_total' => 0.0, 'drafts' => 0];
        foreach ($rows as $r) {
            $sign = $r['document_type'] === 'credit_note' ? -1 : 1;
            $taxable = (float) $r['subtotal'] - (float) $r['discount_amount'];
            $t['taxable'] += $sign * $taxable;
            $t['vat'] += $sign * (float) $r['vat_total'];
            $t['total'] += $sign * (float) $r['total'];
            $t['drafts'] += $r['status'] === 'draft' ? 1 : 0;
            if ($r['document_type'] === 'credit_note') {
                $t['credit_notes']++;
                continue;
            }
            if ($r['document_type'] === 'debit_note') {
                $t['debit_notes']++;
                continue;
            }
            $t['invoices']++;
            if ($r['payment_status'] === 'paid') {
                $t['received']++;
                $t['received_total'] += (float) $r['total'];
                $k = $r['payment_method'] === 'bank' ? 'bank' : 'cash';
                $t[$k]++;
                $t[$k . '_total'] += (float) $r['total'];
            } else {
                $t['not_received']++;
                $t['not_received_total'] += (float) $r['total'];
            }
        }
        foreach (['taxable', 'vat', 'total', 'received_total', 'cash_total', 'bank_total', 'not_received_total'] as $k) {
            $t[$k] = round($t[$k], 2);
        }
        return $t;
    }
}
