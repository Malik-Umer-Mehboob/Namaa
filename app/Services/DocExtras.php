<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Request;

/**
 * Extra fields of quotations and invoices kept outside the main save:
 * the quantity column's name (Qty, Hours, Days…) and the customer's email / contact number.
 */
final class DocExtras
{
    /** Quantity column names: English => Arabic. */
    public const QTY_LABELS = [
        'Qty' => 'الكمية',
        'Hours' => 'الساعات',
        'Days' => 'الأيام',
        'Months' => 'الأشهر',
        'Units' => 'الوحدات',
        'Pieces' => 'القطع',
        'Trips' => 'الرحلات',
        'Visits' => 'الزيارات',
    ];

    /** @return array{qty_label:?string, qty_label_ar:?string, contact_email:?string, contact_phone:?string, error:?string} */
    public static function fromRequest(Request $request): array
    {
        $label = trim($request->string('qty_label'));
        $labelAr = null;
        if ($label === '__custom') {
            $label = mb_substr(trim($request->string('qty_label_custom')), 0, 30);
            $labelAr = mb_substr(trim($request->string('qty_label_custom_ar')), 0, 30) ?: null;
        } elseif (isset(self::QTY_LABELS[$label])) {
            $labelAr = self::QTY_LABELS[$label];
        } else {
            $label = '';
        }
        if ($label === '' || $label === 'Qty') {
            $label = null;
            $labelAr = null;
        }
        $email = mb_substr(trim($request->string('contact_email')), 0, 191);
        $phone = mb_substr(trim($request->string('contact_phone')), 0, 30);
        $error = null;
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Enter a valid email address.';
        } elseif ($phone !== '' && !preg_match('/^\+?[0-9 ()-]{5,25}$/', $phone)) {
            $error = 'Enter a valid contact number.';
        }
        return ['qty_label' => $label, 'qty_label_ar' => $labelAr, 'contact_email' => $email ?: null, 'contact_phone' => $phone ?: null, 'error' => $error];
    }

    public static function save(string $table, int $organizationId, int $id, array $x): void
    {
        if (!in_array($table, ['quotations', 'invoices'], true)) {
            return;
        }
        Database::pdo()->prepare("UPDATE $table SET qty_label = ?, qty_label_ar = ?, contact_email = ?, contact_phone = ? WHERE id = ? AND organization_id = ?")
            ->execute([$x['qty_label'], $x['qty_label_ar'], $x['contact_email'], $x['contact_phone'], $id, $organizationId]);
    }

    /** Header text of the quantity column on printed documents. @return array{0:string,1:string} */
    public static function qtyHeader(array $doc, string $defaultEn = 'Qty', string $defaultAr = 'الكمية'): array
    {
        $en = trim((string) ($doc['qty_label'] ?? ''));
        if ($en === '') {
            return [$defaultEn, $defaultAr];
        }
        return [$en, trim((string) ($doc['qty_label_ar'] ?? '')) ?: (self::QTY_LABELS[$en] ?? '')];
    }
}
