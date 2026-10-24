<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Read-only figures for the Reporting module: each salesman's invoices (their "datasheet").
 * Only issued invoices count; drafts and deleted invoices are left out.
 */
final class SalesReport
{
    /** Invoices of one salesman between two dates (date of issue), oldest first like a sheet. */
    public static function invoices(int $organizationId, int $salesmanId, string $from, string $to): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT id, invoice_number, invoice_date, customer_name, subtotal, discount_amount, vat_total, total
             FROM invoices
             WHERE organization_id = ? AND salesman_id = ? AND deleted_at IS NULL AND status = \'issued\' AND document_type = \'invoice\'
               AND invoice_date BETWEEN ? AND ?
             ORDER BY invoice_date ASC, id ASC'
        );
        $stmt->execute([$organizationId, $salesmanId, $from, $to]);

        $rows = [];
        foreach ($stmt->fetchAll() as $row) {
            // Sub total after discount, so that Sub Total + VAT = Total on every row.
            $net = round((float) $row['subtotal'] - (float) $row['discount_amount'], 2);
            $rows[] = [
                'id' => (int) $row['id'],
                'invoice_number' => $row['invoice_number'],
                'date' => $row['invoice_date'],
                'day' => date('D', strtotime($row['invoice_date'])),
                'company' => $row['customer_name'],
                'subtotal' => $net,
                'vat' => (float) $row['vat_total'],
                'total' => (float) $row['total'],
            ];
        }
        return $rows;
    }

    /** Totals for the four cards above the table. */
    public static function totals(array $rows): array
    {
        return [
            'count' => count($rows),
            'subtotal' => round(array_sum(array_column($rows, 'subtotal')), 2),
            'vat' => round(array_sum(array_column($rows, 'vat')), 2),
            'total' => round(array_sum(array_column($rows, 'total')), 2),
        ];
    }

    /** One salesman of this organization, including one that was deleted later (old invoices keep it). */
    public static function salesman(int $organizationId, int $salesmanId): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT id, code, name FROM salesmen WHERE id = ? AND organization_id = ? LIMIT 1');
        $stmt->execute([$salesmanId, $organizationId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
