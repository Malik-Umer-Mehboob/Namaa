<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Services\CounterService;

final class Quotation
{
    public const PER_PAGE = 10;

    /** Number prefix of the Mode 2 series (Mode 1 uses QUO-). */
    public const MODE2_PREFIX = 'QUO2-';

    /** The salesman is optional on a quotation, so it is joined with LEFT JOIN. Converted quotations have moved to invoices, so they are hidden unless asked for. */
    public static function find(int $organizationId, int $id, bool $includeConverted = false): ?array
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare(
            'SELECT q.*, c.contact_name AS customer_name, c.contact_type AS customer_type,
                    s.name AS salesman_name, s.code AS salesman_code
             FROM quotations q
             INNER JOIN customers c ON c.id = q.customer_id
             LEFT JOIN salesmen s ON s.id = q.salesman_id
             WHERE q.id = ? AND q.organization_id = ? AND q.deleted_at IS NULL'
            . ($includeConverted ? '' : ' AND q.invoice_id IS NULL') . '
             LIMIT 1'
        );
        $stmt->execute([$id, $organizationId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $items = $pdo->prepare('SELECT * FROM quotation_items WHERE quotation_id = ? ORDER BY position ASC, id ASC');
        $items->execute([$id]);
        $row['items'] = $items->fetchAll();
        return $row;
    }

    /** @return array{rows:array<int,array>,total:int} */
    public static function paginate(int $organizationId, int $mode, string $search, int $salesmanId, int $page): array
    {
        // Newest first by creation, so a new quotation or a copy is always at the top.
        // Quotations converted to an invoice are no longer listed here.
        $where = 'q.organization_id = ? AND q.quote_mode = ? AND q.invoice_id IS NULL AND q.deleted_at IS NULL';
        $params = [$organizationId, $mode === 2 ? 2 : 1];

        if ($search !== '') {
            $where .= ' AND (q.quote_number LIKE ? OR c.contact_name LIKE ? OR q.project_name LIKE ? OR s.name LIKE ?)';
            $like = '%' . addcslashes($search, '%_\\') . '%';
            array_push($params, $like, $like, $like, $like);
        }
        if ($salesmanId > 0) {
            $where .= ' AND q.salesman_id = ?';
            $params[] = $salesmanId;
        }

        $from = 'FROM quotations q
                 INNER JOIN customers c ON c.id = q.customer_id
                 LEFT JOIN salesmen s ON s.id = q.salesman_id';

        $pdo = Database::pdo();
        $count = $pdo->prepare("SELECT COUNT(*) $from WHERE $where");
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $offset = max(0, ($page - 1) * self::PER_PAGE);
        $stmt = $pdo->prepare(
            "SELECT q.*, c.contact_name AS customer_name, s.name AS salesman_name, s.code AS salesman_code
             $from
             WHERE $where
             ORDER BY CHAR_LENGTH(q.quote_number) DESC, q.quote_number DESC, q.id DESC
             LIMIT " . self::PER_PAGE . " OFFSET $offset"
        );
        $stmt->execute($params);

        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    /** The number the next saved quotation of this mode will most likely get (display only). */
    public static function nextNumberPreview(int $organizationId, int $mode): string
    {
        $stmt = Database::pdo()->prepare('SELECT value FROM organization_counters WHERE organization_id = ? AND counter_key = ?');
        $stmt->execute([$organizationId, $mode === 2 ? 'quotation_mode2' : 'quotation']);
        $next = (int) $stmt->fetchColumn() + 1;
        return ($mode === 2 ? self::MODE2_PREFIX : 'QUO-') . str_pad((string) $next, 6, '0', STR_PAD_LEFT);
    }

    /** Creates the quotation and gives it the next unique number of its mode (QUO-000001 or QUO2-000001). */
    public static function create(int $organizationId, array $header, array $items): int
    {
        return (int) Database::transaction(static function (\PDO $pdo) use ($organizationId, $header, $items): int {
            // Mode 1 and Mode 2 have separate number series.
            $mode = (int) ($header['quote_mode'] ?? 1) === 2 ? 2 : 1;
            $sequence = CounterService::next($organizationId, $mode === 2 ? 'quotation_mode2' : 'quotation', 1);
            $prefix = $mode === 2 ? self::MODE2_PREFIX : 'QUO-';
            $number = $prefix . str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);

            $stmt = $pdo->prepare(
                'INSERT INTO quotations
                    (organization_id, quote_number, quote_mode, customer_id, salesman_id, quote_date, expiry_date, project_name,
                     currency, status, notes, vat_enabled, show_stamp, subtotal, discount_amount, vat_total, total, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, \'SAR\', \'draft\', ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
            );
            $stmt->execute([
                $organizationId,
                $number,
                $mode,
                $header['customer_id'],
                $header['salesman_id'],
                $header['quote_date'],
                $header['expiry_date'],
                $header['project_name'],
                $header['notes'],
                $header['vat_enabled'],
                $header['show_stamp'],
                $header['subtotal'],
                $header['discount_amount'],
                $header['vat_total'],
                $header['total'],
            ]);
            $id = (int) $pdo->lastInsertId();
            self::insertItems($id, $items);
            return $id;
        });
    }

    public static function update(int $organizationId, int $id, array $header, array $items): void
    {
        Database::transaction(static function (\PDO $pdo) use ($organizationId, $id, $header, $items): void {
            // A converted quotation belongs to its invoice now and is not changed any more.
            $stmt = $pdo->prepare(
                'UPDATE quotations SET customer_id = ?, salesman_id = ?, quote_date = ?, expiry_date = ?, date_pending = 0, project_name = ?,
                    notes = ?, vat_enabled = ?, show_stamp = ?, subtotal = ?, discount_amount = ?, vat_total = ?, total = ?, updated_at = NOW()
                 WHERE id = ? AND organization_id = ? AND invoice_id IS NULL AND deleted_at IS NULL'
            );
            $stmt->execute([
                $header['customer_id'],
                $header['salesman_id'],
                $header['quote_date'],
                $header['expiry_date'],
                $header['project_name'],
                $header['notes'],
                $header['vat_enabled'],
                $header['show_stamp'],
                $header['subtotal'],
                $header['discount_amount'],
                $header['vat_total'],
                $header['total'],
                $id,
                $organizationId,
            ]);

            $pdo->prepare('DELETE FROM quotation_items WHERE quotation_id = ?')->execute([$id]);
            self::insertItems($id, $items);
        });
    }

    /**
     * "Make a copy": saves a new quotation straight away with the next number of the same mode.
     * Same customer, lines, notes and settings; dated today with the same gap to the expiry date.
     * The copy is marked "date pending": its date blinks until the user picks one and saves.
     *
     * @return array{id:int,quote_number:string}|null
     */
    public static function duplicate(int $organizationId, int $id): ?array
    {
        return Database::transaction(static function (\PDO $pdo) use ($organizationId, $id): ?array {
            $src = $pdo->prepare('SELECT quote_mode FROM quotations WHERE id = ? AND organization_id = ? AND deleted_at IS NULL');
            $src->execute([$id, $organizationId]);
            $mode = $src->fetchColumn();
            if ($mode === false) {
                return null;
            }
            $mode = (int) $mode === 2 ? 2 : 1;

            $sequence = CounterService::next($organizationId, $mode === 2 ? 'quotation_mode2' : 'quotation', 1);
            $number = ($mode === 2 ? self::MODE2_PREFIX : 'QUO-') . str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
            $today = date('Y-m-d');

            $pdo->prepare(
                'INSERT INTO quotations
                    (organization_id, quote_number, quote_mode, customer_id, salesman_id, quote_date, expiry_date, date_pending, project_name,
                     currency, status, notes, vat_enabled, show_stamp, subtotal, discount_amount, vat_total, total, created_at, updated_at)
                 SELECT organization_id, ?, quote_mode, customer_id, salesman_id, ?,
                        DATE_ADD(?, INTERVAL GREATEST(COALESCE(DATEDIFF(expiry_date, quote_date), 30), 0) DAY), 1, project_name,
                        currency, \'draft\', notes, vat_enabled, show_stamp, subtotal, discount_amount, vat_total, total, NOW(), NOW()
                 FROM quotations WHERE id = ? AND organization_id = ?'
            )->execute([$number, $today, $today, $id, $organizationId]);
            $newId = (int) $pdo->lastInsertId();

            $pdo->prepare(
                'INSERT INTO quotation_items
                    (quotation_id, position, description, quantity, quantity_text, unit_price, vat_rate, taxable_amount, vat_amount, line_total)
                 SELECT ?, position, description, quantity, quantity_text, unit_price, vat_rate, taxable_amount, vat_amount, line_total
                 FROM quotation_items WHERE quotation_id = ? ORDER BY position, id'
            )->execute([$newId, $id]);

            return ['id' => $newId, 'quote_number' => $number];
        });
    }

    /** Soft delete. The number stays used, so numbers are never repeated. Converted quotations cannot be deleted. */
    public static function delete(int $organizationId, int $id): bool
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE quotations SET deleted_at = NOW(), updated_at = NOW()
             WHERE id = ? AND organization_id = ? AND invoice_id IS NULL AND deleted_at IS NULL'
        );
        $stmt->execute([$id, $organizationId]);
        return $stmt->rowCount() > 0;
    }

    private static function insertItems(int $quotationId, array $items): void
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO quotation_items
                (quotation_id, position, description, quantity, quantity_text, unit_price, vat_rate, taxable_amount, vat_amount, line_total)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach (array_values($items) as $position => $item) {
            $stmt->execute([
                $quotationId,
                $position + 1,
                $item['description'],
                $item['quantity'],
                $item['quantity_text'] ?? null,
                $item['unit_price'],
                $item['vat_rate'],
                $item['taxable_amount'],
                $item['vat_amount'],
                $item['line_total'],
            ]);
        }
    }
}
