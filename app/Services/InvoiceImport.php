<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Customer;

/**
 * Import of invoices exported from Wafeq (or a similar program): column matching, row checks,
 * customers found or created, and the rows saved as imported invoices (not sent to ZATCA).
 */
final class InvoiceImport
{
    /** Fields we read, with the column names (English / Arabic) that usually hold them. */
    public const SOURCES = ['wafeq' => 'Wafeq', 'zoho' => 'Zoho', 'other' => 'Other program'];

    /** Fields we read (only these), with the column names (English / Arabic) that usually hold them. */
    public const FIELDS = [
        'number' => ['label' => 'Invoice number', 'required' => true, 'names' => ['number', 'invoice number', 'invoice no', 'invoice #', 'invoice', 'invoice id', 'no', 'رقم الفاتورة', 'الرقم', 'رقم']],
        'date' => ['label' => 'Invoice date', 'required' => true, 'names' => ['date', 'invoice date', 'issue date', 'created date', 'التاريخ', 'تاريخ الفاتورة', 'تاريخ الإصدار']],
        'customer' => ['label' => 'Company (customer)', 'required' => true, 'names' => ['customer', 'customer name', 'company', 'company name', 'contact', 'client', 'العميل', 'اسم العميل', 'الشركة', 'اسم الشركة']],
        'subtotal' => ['label' => 'Subtotal (before VAT)', 'required' => false, 'names' => ['subtotal', 'sub total', 'amount before vat', 'taxable amount', 'المجموع الفرعي', 'المبلغ قبل الضريبة']],
        'vat' => ['label' => 'VAT amount', 'required' => false, 'names' => ['vat', 'tax', 'vat amount', 'total vat', 'tax amount', 'الضريبة', 'ضريبة القيمة المضافة', 'إجمالي الضريبة']],
        'total' => ['label' => 'Grand total (with VAT)', 'required' => true, 'names' => ['total', 'grand total', 'amount', 'total amount', 'total with vat', 'الإجمالي', 'المجموع', 'المبلغ', 'المجموع شامل الضريبة']],
    ];

    /** Guesses which column holds each field from the header names. @return array<string,int|null> */
    public static function guessMapping(array $headers): array
    {
        $norm = array_map(static fn (string $h): string => mb_strtolower(trim(preg_replace('/[\s_\-:]+/u', ' ', $h) ?? $h)), $headers);
        $map = [];
        $used = [];
        foreach (self::FIELDS as $key => $f) {
            $map[$key] = null;
            foreach ($f['names'] as $name) {
                foreach ($norm as $i => $h) {
                    if (!in_array($i, $used, true) && $h === $name) {
                        $map[$key] = $i;
                        $used[] = $i;
                        continue 3;
                    }
                }
            }
        }
        return $map;
    }

    public static function money(string $v): ?float
    {
        $v = trim(str_replace(['SAR', 'ر.س', 'ريال', '﷼', "\u{00A0}", ' '], '', $v));
        $v = strtr($v, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9', '٫' => '.', '٬' => ',']);
        $neg = str_starts_with($v, '(') && str_ends_with($v, ')');
        $v = trim($v, '()');
        $v = str_replace(',', '', $v);
        if ($v === '' || !is_numeric($v)) {
            return null;
        }
        return round(($neg ? -1 : 1) * (float) $v, 2);
    }

    /** Accepts 2026-11-05, 05/11/2026, 05-11-2026, 2026/11/05 or an Excel day number. */
    public static function date(string $v): ?string
    {
        $v = trim($v);
        if ($v === '') {
            return null;
        }
        if (preg_match('/^\d{5}(\.\d+)?$/', $v)) { // Excel serial date
            return gmdate('Y-m-d', ((int) $v - 25569) * 86400);
        }
        $v = preg_replace('/[T ].*$/', '', $v) ?? $v;
        if (preg_match('#^(\d{4})[-/.](\d{1,2})[-/.](\d{1,2})$#', $v, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]);
        }
        if (preg_match('#^(\d{1,2})[-/.](\d{1,2})[-/.](\d{4})$#', $v, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]); // day/month/year (Saudi format)
        }
        return null;
    }

    public static function status(string $v): string
    {
        $v = mb_strtolower(trim($v));
        return in_array($v, ['draft', 'مسودة'], true) ? 'draft' : 'issued';
    }

    /**
     * Checks every row with the chosen columns.
     * @return array{rows: array<int,array>, errors: array<int,string>}
     */
    public static function prepare(array $rows, array $map): array
    {
        $col = static fn (array $r, string $f) => ($map[$f] ?? null) === null ? '' : (string) ($r[$map[$f]] ?? '');
        $out = [];
        $errors = [];
        $seen = [];
        foreach ($rows as $i => $r) {
            $line = $i + 2; // spreadsheet row number (row 1 = headers)
            $number = mb_substr(trim($col($r, 'number')), 0, 60);
            $date = self::date($col($r, 'date'));
            $customer = mb_substr(trim($col($r, 'customer')), 0, 255);
            $total = self::money($col($r, 'total'));
            $problems = [];
            if ($number === '') {
                $problems[] = 'no invoice number';
            } elseif (isset($seen[$number])) {
                $problems[] = 'number repeated in the file (row ' . $seen[$number] . ')';
            }
            if ($date === null) {
                $problems[] = 'date not readable';
            }
            if ($customer === '') {
                $problems[] = 'no customer';
            }
            if ($total === null) {
                $problems[] = 'total not a number';
            }
            if ($problems) {
                $errors[$line] = implode(', ', $problems);
                continue;
            }
            $seen[$number] = $line;
            $out[$line] = [
                'number' => $number,
                'date' => $date,
                'customer' => $customer,
                'subtotal' => self::money($col($r, 'subtotal')),
                'vat' => self::money($col($r, 'vat')),
                'total' => $total,
            ];
        }
        return ['rows' => $out, 'errors' => $errors];
    }

    /**
     * Saves the prepared rows. Existing numbers are skipped; customers are matched by exact name,
     * otherwise created.
     * @return array{batch:int, imported:int, skipped:int, customers:int}
     */
    public static function run(int $organizationId, int $userId, string $source, string $fileName, array $rows): array
    {
        return Database::transaction(static function (\PDO $pdo) use ($organizationId, $userId, $source, $fileName, $rows): array {
            $pdo->prepare('INSERT INTO import_batches (organization_id, source, file_name, created_by, created_at) VALUES (?, ?, ?, ?, NOW())')
                ->execute([$organizationId, $source, mb_substr($fileName, 0, 255), $userId]);
            $batch = (int) $pdo->lastInsertId();

            $exists = $pdo->prepare('SELECT 1 FROM imported_invoices WHERE organization_id = ? AND source = ? AND external_number = ?');
            $byName = $pdo->prepare('SELECT id FROM customers WHERE organization_id = ? AND deleted_at IS NULL AND contact_name = ? LIMIT 1');
            $insert = $pdo->prepare(
                'INSERT INTO imported_invoices (organization_id, batch_id, source, external_number, status, status_text, invoice_date, due_date,
                    customer_id, customer_name, customer_vat, reference, currency, subtotal, vat_total, total, balance, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
            );
            $imported = $skipped = $created = 0;
            $customerIds = [];
            foreach ($rows as $r) {
                $exists->execute([$organizationId, $source, $r['number']]);
                if ($exists->fetchColumn()) {
                    $skipped++;
                    continue;
                }
                $key = $r['customer'];
                if (!isset($customerIds[$key])) {
                    $byName->execute([$organizationId, $r['customer']]);
                    $id = $byName->fetchColumn() ?: null;
                    if (!$id) {
                        $id = Customer::create($organizationId, [
                            'contact_type' => 'business',
                            'contact_name' => mb_substr($r['customer'], 0, 191),
                            'country_code' => 'SA',
                            'vat_treatment' => 'not_vat_registered',
                        ]);
                        $created++;
                    }
                    $customerIds[$key] = (int) $id;
                }
                $insert->execute([
                    $organizationId, $batch, $source, $r['number'], 'issued', null, $r['date'], null,
                    $customerIds[$key], $r['customer'], null, null, null,
                    $r['subtotal'], $r['vat'], $r['total'], null,
                ]);
                $imported++;
            }
            if ($imported === 0) {
                // Nothing new: keep the history clean.
                $pdo->prepare('DELETE FROM import_batches WHERE id = ?')->execute([$batch]);
            } else {
                $pdo->prepare('UPDATE import_batches SET imported_count = ?, skipped_count = ?, customers_created = ? WHERE id = ?')
                    ->execute([$imported, $skipped, $created, $batch]);
            }
            return ['batch' => $batch, 'imported' => $imported, 'skipped' => $skipped, 'customers' => $created];
        });
    }

    public static function list(int $organizationId, string $search, int $page, int $perPage = 25): array
    {
        $where = 'organization_id = ?';
        $params = [$organizationId];
        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $where .= ' AND (external_number LIKE ? OR customer_name LIKE ?)';
            array_push($params, $like, $like);
        }
        $pdo = Database::pdo();
        $sum = $pdo->prepare("SELECT COUNT(*) AS n, COALESCE(SUM(total),0) AS total, COALESCE(SUM(vat_total),0) AS vat, SUM(pdf_path IS NOT NULL) AS pdfs FROM imported_invoices WHERE $where");
        $sum->execute($params);
        $s = $sum->fetch();
        $stmt = $pdo->prepare("SELECT * FROM imported_invoices WHERE $where ORDER BY invoice_date DESC, id DESC LIMIT $perPage OFFSET " . ((max(1, $page) - 1) * $perPage));
        $stmt->execute($params);
        return ['rows' => $stmt->fetchAll(), 'count' => (int) $s['n'], 'total' => (float) $s['total'], 'vat' => (float) $s['vat'], 'pdfs' => (int) $s['pdfs']];
    }

    public static function batches(int $organizationId): array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM import_batches WHERE organization_id = ? ORDER BY id DESC LIMIT 20');
        $stmt->execute([$organizationId]);
        return $stmt->fetchAll();
    }

    /** Removes one import (its invoices); customers created by it are kept. */
    public static function deleteBatch(int $organizationId, int $batchId): bool
    {
        // Remove the attached PDF files too.
        $files = Database::pdo()->prepare('SELECT pdf_path FROM imported_invoices WHERE batch_id = ? AND organization_id = ? AND pdf_path IS NOT NULL');
        $files->execute([$batchId, $organizationId]);
        foreach ($files->fetchAll(\PDO::FETCH_COLUMN) as $path) {
            @unlink(STORAGE_PATH . '/' . ltrim((string) $path, '/'));
        }
        $stmt = Database::pdo()->prepare('DELETE FROM import_batches WHERE id = ? AND organization_id = ?');
        $stmt->execute([$batchId, $organizationId]);
        return $stmt->rowCount() > 0;
    }

    private static function pdfDir(int $organizationId): string
    {
        return STORAGE_PATH . '/uploads/imported/' . $organizationId;
    }

    public static function find(int $organizationId, int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM imported_invoices WHERE id = ? AND organization_id = ?');
        $stmt->execute([$id, $organizationId]);
        return $stmt->fetch() ?: null;
    }

    public static function pdfFile(array $inv): ?string
    {
        $path = $inv['pdf_path'] ? STORAGE_PATH . '/' . ltrim((string) $inv['pdf_path'], '/') : '';
        return $path !== '' && is_file($path) ? $path : null;
    }

    /** Stores one PDF for one imported invoice (replaces an older one). */
    public static function attachPdf(int $organizationId, int $id, string $tmpPath): bool
    {
        $fh = @fopen($tmpPath, 'rb');
        $magic = $fh ? (string) fread($fh, 5) : '';
        if ($fh) {
            fclose($fh);
        }
        if ($magic !== '%PDF-') {
            return false;
        }
        $dir = self::pdfDir($organizationId);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $name = $id . '-' . bin2hex(random_bytes(4)) . '.pdf';
        if (!@move_uploaded_file($tmpPath, $dir . '/' . $name) && !@copy($tmpPath, $dir . '/' . $name)) {
            return false;
        }
        $old = self::find($organizationId, $id);
        if ($old && ($oldFile = self::pdfFile($old))) {
            @unlink($oldFile);
        }
        Database::pdo()->prepare('UPDATE imported_invoices SET pdf_path = ? WHERE id = ? AND organization_id = ?')
            ->execute(['uploads/imported/' . $organizationId . '/' . $name, $id, $organizationId]);
        return true;
    }

    /** Finds the imported invoice whose number appears in a PDF's file name (longest number wins). */
    public static function matchByFileName(int $organizationId, string $fileName): ?int
    {
        $norm = static fn (string $v): string => preg_replace('/[^A-Z0-9]/', '', strtoupper($v)) ?? '';
        $base = $norm(pathinfo($fileName, PATHINFO_FILENAME));
        if ($base === '') {
            return null;
        }
        $stmt = Database::pdo()->prepare('SELECT id, external_number FROM imported_invoices WHERE organization_id = ?');
        $stmt->execute([$organizationId]);
        $best = null;
        $bestLen = 0;
        foreach ($stmt->fetchAll() as $r) {
            $n = $norm((string) $r['external_number']);
            if ($n !== '' && strlen($n) > $bestLen && str_contains($base, $n)) {
                // Avoid INV-0024 matching INV-002424: the number must not continue with another digit.
                $pos = strpos($base, $n);
                $next = $base[$pos + strlen($n)] ?? '';
                if ($next === '' || !ctype_digit($next)) {
                    $best = (int) $r['id'];
                    $bestLen = strlen($n);
                }
            }
        }
        return $best;
    }
}
