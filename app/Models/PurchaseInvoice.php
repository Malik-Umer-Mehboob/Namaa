<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Purchase invoices (bills from suppliers) with their lines and the attached original. */
final class PurchaseInvoice
{
    public static function all(int $organizationId, string $search = ''): array
    {
        $sql = 'SELECT p.*, s.name AS salesman_name FROM purchase_invoices p LEFT JOIN salesmen s ON s.id = p.salesman_id
                WHERE p.organization_id = ? AND p.deleted_at IS NULL';
        $params = [$organizationId];
        if ($search !== '') {
            $sql .= ' AND (p.supplier_name LIKE ? OR p.invoice_number LIKE ? OR p.supplier_vat LIKE ?)';
            $like = '%' . addcslashes($search, '%_\\') . '%';
            array_push($params, $like, $like, $like);
        }
        $st = Database::pdo()->prepare($sql . ' ORDER BY p.invoice_date DESC, p.id DESC LIMIT 500');
        $st->execute($params);
        return $st->fetchAll();
    }

    public static function find(int $organizationId, int $id): ?array
    {
        $st = Database::pdo()->prepare('SELECT * FROM purchase_invoices WHERE id = ? AND organization_id = ? AND deleted_at IS NULL');
        $st->execute([$id, $organizationId]);
        $p = $st->fetch();
        if (!$p) {
            return null;
        }
        $it = Database::pdo()->prepare('SELECT * FROM purchase_invoice_items WHERE purchase_invoice_id = ? ORDER BY position, id');
        $it->execute([$id]);
        $p['items'] = $it->fetchAll();
        return $p;
    }

    /** Validates and saves. @return array{ok:bool, errors:array, id?:int} */
    public static function save(int $organizationId, int $userId, array $in, array $rows, ?array $existing, ?array $file): array
    {
        $e = [];
        $supplier = mb_substr(trim((string) ($in['supplier_name'] ?? '')), 0, 191);
        if ($supplier === '') {
            $e['supplier_name'] = 'Enter the supplier.';
        }
        $vat = preg_replace('/\D/', '', (string) ($in['supplier_vat'] ?? '')) ?? '';
        if ($vat !== '' && !preg_match('/^3\d{13}3$/', $vat)) {
            $e['supplier_vat'] = 'A VAT number has 15 digits, starting and ending with 3.';
        }
        $date = (string) ($in['invoice_date'] ?? '');
        if (!\DateTime::createFromFormat('!Y-m-d', $date)) {
            $e['invoice_date'] = 'Choose the invoice date.';
        }
        $items = [];
        $sub = 0.0;
        $vatTotal = 0.0;
        foreach ($rows as $r) {
            $desc = mb_substr(trim((string) ($r['description'] ?? '')), 0, 500);
            $qty = (float) str_replace(',', '', (string) ($r['quantity'] ?? '1'));
            $price = (float) str_replace(',', '', (string) ($r['unit_price'] ?? '0'));
            $rate = in_array((string) ($r['vat_rate'] ?? '15'), ['0', '15'], true) ? (float) $r['vat_rate'] : 15.0;
            if ($desc === '' && $price == 0.0) {
                continue;
            }
            if ($desc === '') {
                $desc = 'Item';
            }
            $qty = $qty > 0 ? $qty : 1;
            $taxable = round($qty * $price, 2);
            $lineVat = round($taxable * $rate / 100, 2);
            $sub += $taxable;
            $vatTotal += $lineVat;
            $items[] = [$desc, $qty, round($price, 2), $rate, $taxable, $lineVat, round($taxable + $lineVat, 2)];
        }
        if (!$items) {
            $e['items'] = 'Add at least one line (or one line for the whole invoice).';
        }
        if ($e) {
            return ['ok' => false, 'errors' => $e];
        }
        $sub = round($sub, 2);
        $vatTotal = round($vatTotal, 2);
        $pdo = Database::pdo();
        $vals = [$supplier, $vat !== '' ? $vat : null, mb_substr(trim((string) ($in['supplier_address'] ?? '')), 0, 255) ?: null,
            mb_substr(trim((string) ($in['invoice_number'] ?? '')), 0, 60) ?: null, $date, $sub, $vatTotal, round($sub + $vatTotal, 2),
            (int) ($in['salesman_id'] ?? 0) > 0 ? (int) $in['salesman_id'] : null,
            in_array($in['payment_method'] ?? '', ['cash', 'bank', 'credit'], true) ? $in['payment_method'] : null,
            mb_substr(trim((string) ($in['notes'] ?? '')), 0, 2000) ?: null];
        $pdo->beginTransaction();
        try {
            if ($existing) {
                $pdo->prepare('UPDATE purchase_invoices SET supplier_name = ?, supplier_vat = ?, supplier_address = ?, invoice_number = ?, invoice_date = ?,
                        subtotal = ?, vat_total = ?, total = ?, salesman_id = ?, payment_method = ?, notes = ?, updated_at = NOW() WHERE id = ? AND organization_id = ?')
                    ->execute([...$vals, (int) $existing['id'], $organizationId]);
                $id = (int) $existing['id'];
                $pdo->prepare('DELETE FROM purchase_invoice_items WHERE purchase_invoice_id = ?')->execute([$id]);
            } else {
                $pdo->prepare('INSERT INTO purchase_invoices (supplier_name, supplier_vat, supplier_address, invoice_number, invoice_date, subtotal, vat_total, total,
                        salesman_id, payment_method, notes, organization_id, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())')
                    ->execute([...$vals, $organizationId, $userId]);
                $id = (int) $pdo->lastInsertId();
            }
            $ins = $pdo->prepare('INSERT INTO purchase_invoice_items (purchase_invoice_id, position, description, quantity, unit_price, vat_rate, taxable_amount, vat_amount, line_total)
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            foreach ($items as $i => $it) {
                $ins->execute([$id, $i, ...$it]);
            }
            if ($file) {
                $pdo->prepare('UPDATE purchase_invoices SET attachment_path = ?, attachment_mime = ? WHERE id = ?')->execute([$file['path'], $file['mime'], $id]);
            }
            $pdo->commit();
        } catch (\Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }
        return ['ok' => true, 'errors' => [], 'id' => $id];
    }

    /** Stores an uploaded original (PDF or image, max 10 MB) under storage/uploads/purchases. */
    public static function storeFile(array $upload, int $organizationId): ?array
    {
        if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || ($upload['size'] ?? 0) > 10 * 1024 * 1024) {
            return null;
        }
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file((string) $upload['tmp_name']);
        $ext = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
        if ($ext === null) {
            return null;
        }
        $dir = BASE_PATH . '/storage/uploads/purchases/' . $organizationId;
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $name = bin2hex(random_bytes(12)) . '.' . $ext;
        if (!move_uploaded_file((string) $upload['tmp_name'], $dir . '/' . $name)) {
            return null;
        }
        return ['path' => 'purchases/' . $organizationId . '/' . $name, 'mime' => $mime];
    }

    /** Input VAT of a period (for the VAT report). */
    public static function totals(int $organizationId, string $from, string $to): array
    {
        $st = Database::pdo()->prepare('SELECT COUNT(*) n, COALESCE(SUM(subtotal),0) sub, COALESCE(SUM(vat_total),0) vat, COALESCE(SUM(total),0) tot
            FROM purchase_invoices WHERE organization_id = ? AND deleted_at IS NULL AND invoice_date BETWEEN ? AND ?');
        $st->execute([$organizationId, $from, $to]);
        $r = $st->fetch();
        return ['count' => (int) $r['n'], 'taxable' => round((float) $r['sub'], 2), 'vat' => round((float) $r['vat'], 2), 'total' => round((float) $r['tot'], 2)];
    }
}
