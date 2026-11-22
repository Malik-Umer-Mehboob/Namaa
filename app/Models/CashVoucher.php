<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Services\CounterService;

/** Cash vouchers (receipt vouchers): money received from a customer, usually through a salesman. */
final class CashVoucher
{
    public const METHODS = ['cash' => 'Cash', 'cheque' => 'Cheque', 'bank' => 'Bank transfer'];

    public static function all(int $organizationId, string $search = ''): array
    {
        $sql = 'SELECT v.*, i.invoice_number FROM cash_vouchers v LEFT JOIN invoices i ON i.id = v.invoice_id
                WHERE v.organization_id = ? AND v.deleted_at IS NULL';
        $params = [$organizationId];
        if ($search !== '') {
            $sql .= ' AND (v.voucher_number LIKE ? OR v.received_from LIKE ? OR v.salesman_name LIKE ? OR v.purpose LIKE ?)';
            $like = '%' . addcslashes($search, '%_\\') . '%';
            array_push($params, $like, $like, $like, $like);
        }
        $st = Database::pdo()->prepare($sql . ' ORDER BY v.id DESC LIMIT 300');
        $st->execute($params);
        return $st->fetchAll();
    }

    public static function find(int $organizationId, int $id): ?array
    {
        $st = Database::pdo()->prepare('SELECT v.*, i.invoice_number FROM cash_vouchers v LEFT JOIN invoices i ON i.id = v.invoice_id
                                        WHERE v.id = ? AND v.organization_id = ? AND v.deleted_at IS NULL');
        $st->execute([$id, $organizationId]);
        return $st->fetch() ?: null;
    }

    /** @return array{ok:bool, errors:array, id?:int} */
    public static function save(int $organizationId, int $userId, array $in, ?array $existing): array
    {
        $e = [];
        $date = (string) ($in['voucher_date'] ?? '');
        if (!\DateTime::createFromFormat('!Y-m-d', $date)) {
            $e['voucher_date'] = 'Choose the date.';
        }
        $from = mb_substr(trim((string) ($in['received_from'] ?? '')), 0, 191);
        if ($from === '') {
            $e['received_from'] = 'Enter who paid (customer or company).';
        }
        $amountRaw = str_replace(',', '', trim((string) ($in['amount'] ?? '')));
        if (!preg_match('/^\d{1,11}(\.\d{1,2})?$/', $amountRaw) || (float) $amountRaw <= 0) {
            $e['amount'] = 'Enter the amount (up to 2 decimals).';
        }
        $method = isset(self::METHODS[$in['method'] ?? '']) ? (string) $in['method'] : 'cash';
        $cheque = mb_substr(trim((string) ($in['cheque_number'] ?? '')), 0, 40);
        $bank = mb_substr(trim((string) ($in['bank_name'] ?? '')), 0, 120);
        if ($method === 'cheque' && $cheque === '') {
            $e['cheque_number'] = 'Enter the cheque number.';
        }
        $purpose = mb_substr(trim((string) ($in['purpose'] ?? '')), 0, 255);
        $sid = (int) ($in['salesman_id'] ?? 0);
        $salesman = $sid > 0 ? (Salesman::findActive($organizationId, $sid) ?: ($existing && (int) $existing['salesman_id'] === $sid ? Salesman::find($organizationId, $sid) : null)) : null;
        if ($sid > 0 && !$salesman) {
            $e['salesman_id'] = 'Choose an active salesman.';
        }
        // Optional invoice this money is for: it is then marked "payment received".
        $invoice = null;
        $invNo = trim((string) ($in['invoice_number'] ?? ''));
        if ($invNo !== '') {
            $st = Database::pdo()->prepare("SELECT id, customer_id FROM invoices WHERE organization_id = ? AND invoice_number = ? AND document_type = 'invoice' AND deleted_at IS NULL LIMIT 1");
            $st->execute([$organizationId, $invNo]);
            $invoice = $st->fetch() ?: null;
            if (!$invoice) {
                $e['invoice_number'] = 'No invoice has this number.';
            }
        }
        if ($e) {
            return ['ok' => false, 'errors' => $e];
        }
        $pdo = Database::pdo();
        $vals = [$date, $from, (float) $amountRaw, $method, $method === 'cheque' ? $cheque : null, $method !== 'cash' && $bank !== '' ? $bank : null,
            $purpose !== '' ? $purpose : null, $salesman ? (int) $salesman['id'] : null, $salesman ? (string) $salesman['name'] : null,
            $salesman ? ($salesman['iqama_number'] ?? null) : null, $invoice ? (int) $invoice['id'] : null];
        if ($existing) {
            $pdo->prepare('UPDATE cash_vouchers SET voucher_date = ?, received_from = ?, amount = ?, method = ?, cheque_number = ?, bank_name = ?, purpose = ?,
                    salesman_id = ?, salesman_name = ?, salesman_iqama = ?, invoice_id = ?, updated_at = NOW() WHERE id = ? AND organization_id = ?')
                ->execute([...$vals, (int) $existing['id'], $organizationId]);
            $id = (int) $existing['id'];
        } else {
            $number = 'CV-' . str_pad((string) CounterService::next($organizationId, 'cash_voucher', 1), 6, '0', STR_PAD_LEFT);
            $pdo->prepare('INSERT INTO cash_vouchers (voucher_date, received_from, amount, method, cheque_number, bank_name, purpose, salesman_id, salesman_name,
                    salesman_iqama, invoice_id, organization_id, voucher_number, created_by, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())')
                ->execute([...$vals, $organizationId, $number, $userId]);
            $id = (int) $pdo->lastInsertId();
        }
        if ($invoice) {
            $pdo->prepare("UPDATE invoices SET payment_status = 'paid', paid_at = ?, payment_method = ? WHERE id = ? AND organization_id = ?")
                ->execute([$date . ' 12:00:00', $method === 'cash' ? 'cash' : 'bank', (int) $invoice['id'], $organizationId]);
        }
        return ['ok' => true, 'errors' => [], 'id' => $id];
    }
}
