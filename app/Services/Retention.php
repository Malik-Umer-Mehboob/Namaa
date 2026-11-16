<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Retention (حجز حسن التنفيذ): the customer keeps back a percentage of the subtotal (after discount) or a fixed
 * amount, paid later. It does not change the invoice total or VAT; it only lowers the "net due".
 */
final class Retention
{
    /**
     * Reads and checks the retention fields.
     * @return array{mode:?string, value:?float, amount:float, error:?string}
     */
    public static function fromInput(array $input, float $taxableBase, float $total): array
    {
        $none = ['mode' => null, 'value' => null, 'amount' => 0.0, 'error' => null];
        if ((string) ($input['retention_enabled'] ?? '0') !== '1') {
            return $none;
        }
        $mode = (string) ($input['retention_mode'] ?? 'percent') === 'amount' ? 'amount' : 'percent';
        $raw = str_replace([',', ' ', '%'], '', (string) ($input['retention_value'] ?? ''));
        if ($raw === '' || !preg_match('/^\d{1,10}(\.\d{1,3})?$/', $raw) || (float) $raw <= 0) {
            return array_merge($none, ['error' => 'Enter the retention: a percentage or an amount above 0.']);
        }
        $value = (float) $raw;
        if ($mode === 'percent') {
            if ($value > 100) {
                return array_merge($none, ['error' => 'Retention percentage cannot be more than 100.']);
            }
            $amount = round($taxableBase * $value / 100, 2);
        } else {
            $amount = round($value, 2);
            if ($amount > $total) {
                return array_merge($none, ['error' => 'Retention cannot be more than the invoice total.']);
            }
        }
        return ['mode' => $mode, 'value' => $value, 'amount' => $amount, 'error' => null];
    }

    /** Saves the retention of an invoice (after the invoice itself was saved). */
    public static function saveForInvoice(int $organizationId, int $invoiceId, array $input): void
    {
        $stmt = Database::pdo()->prepare('SELECT subtotal, discount_amount, total, document_type FROM invoices WHERE id = ? AND organization_id = ?');
        $stmt->execute([$invoiceId, $organizationId]);
        $inv = $stmt->fetch();
        if (!$inv) {
            return;
        }
        // Retention is for invoices only (not credit / debit notes).
        $r = ($inv['document_type'] ?? 'invoice') === 'invoice'
            ? self::fromInput($input, (float) $inv['subtotal'] - (float) $inv['discount_amount'], (float) $inv['total'])
            : ['mode' => null, 'value' => null, 'amount' => 0.0, 'error' => null];
        if ($r['error'] !== null) {
            $r = ['mode' => null, 'value' => null, 'amount' => 0.0];
        }
        Database::pdo()->prepare('UPDATE invoices SET retention_mode = ?, retention_value = ?, retention_amount = ? WHERE id = ? AND organization_id = ?')
            ->execute([$r['mode'], $r['value'], number_format((float) $r['amount'], 2, '.', ''), $invoiceId, $organizationId]);
    }
}
