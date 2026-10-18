<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Services\CounterService;

final class Invoice
{
    public const PER_PAGE = 15;

    /** Number prefix of the invoice series. */
    public const PREFIX = 'INV-';

    public static function find(int $organizationId, int $id): ?array
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare(
            'SELECT i.*, s.name AS salesman_name, s.code AS salesman_code
             FROM invoices i
             INNER JOIN salesmen s ON s.id = i.salesman_id
             WHERE i.id = ? AND i.organization_id = ? AND i.deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute([$id, $organizationId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $items = $pdo->prepare('SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY position ASC, id ASC');
        $items->execute([$id]);
        $row['items'] = $items->fetchAll();
        return $row;
    }

    /**
     * The number the next saved invoice will most likely get, for display only.
     * The real number is taken inside the save transaction, so two users can never get the same one.
     */
    public static function nextNumberPreview(int $organizationId): string
    {
        $stmt = Database::pdo()->prepare(
            'SELECT value FROM organization_counters WHERE organization_id = ? AND counter_key = ?'
        );
        $stmt->execute([$organizationId, 'invoice']);
        $next = (int) $stmt->fetchColumn() + 1;
        return self::PREFIX . str_pad((string) $next, 6, '0', STR_PAD_LEFT);
    }

    /** @return array{rows:array<int,array>,total:int} */
    public static function paginate(int $organizationId, string $search, int $salesmanId, int $page): array
    {
        // Newest first by creation, so a new invoice or a copy is always at the top.
        $where = 'i.organization_id = ? AND i.deleted_at IS NULL';
        $params = [$organizationId];

        if ($search !== '') {
            $where .= ' AND (i.invoice_number LIKE ? OR i.quotation_number LIKE ? OR i.customer_name LIKE ? OR i.project_name LIKE ? OR s.name LIKE ?)';
            $like = '%' . addcslashes($search, '%_\\') . '%';
            array_push($params, $like, $like, $like, $like, $like);
        }
        if ($salesmanId > 0) {
            $where .= ' AND i.salesman_id = ?';
            $params[] = $salesmanId;
        }

        $from = 'FROM invoices i INNER JOIN salesmen s ON s.id = i.salesman_id';

        $pdo = Database::pdo();
        $count = $pdo->prepare("SELECT COUNT(*) $from WHERE $where");
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $offset = max(0, ($page - 1) * self::PER_PAGE);
        $stmt = $pdo->prepare(
            "SELECT i.*, s.name AS salesman_name, s.code AS salesman_code
             $from
             WHERE $where
             ORDER BY i.id DESC
             LIMIT " . self::PER_PAGE . " OFFSET $offset"
        );
        $stmt->execute($params);

        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    /**
     * Turns a Mode 1 quotation into an invoice in one transaction:
     * creates the invoice, saves the customer details and moves the quotation out of the quotation list.
     * Returns null when the quotation was already converted (e.g. a double click).
     */
    public static function createFromQuotation(int $organizationId, int $quotationId, array $header, array $items, array $customerData): ?int
    {
        return Database::transaction(static function (\PDO $pdo) use ($organizationId, $quotationId, $header, $items, $customerData): ?int {
            // Lock the quotation row so two clicks cannot create two invoices.
            $lock = $pdo->prepare(
                'SELECT id, quote_number FROM quotations
                 WHERE id = ? AND organization_id = ? AND quote_mode = 1 AND invoice_id IS NULL AND deleted_at IS NULL
                 FOR UPDATE'
            );
            $lock->execute([$quotationId, $organizationId]);
            $quotation = $lock->fetch();
            if (!$quotation) {
                return null;
            }

            $id = self::insert($pdo, $organizationId, $quotationId, (string) $quotation['quote_number'], $header, $items);

            // The quotation now lives on as this invoice, so it leaves the quotation list.
            $pdo->prepare('UPDATE quotations SET invoice_id = ?, status = \'invoiced\', updated_at = NOW() WHERE id = ?')
                ->execute([$id, $quotationId]);

            self::saveCustomerDetails($organizationId, (int) $header['customer_id'], $customerData);
            return $id;
        });
    }

    /** An invoice created directly from the Invoices page (no quotation). */
    public static function createDirect(int $organizationId, array $header, array $items, array $customerData): int
    {
        return (int) Database::transaction(static function (\PDO $pdo) use ($organizationId, $header, $items, $customerData): int {
            $id = self::insert($pdo, $organizationId, null, null, $header, $items);
            self::saveCustomerDetails($organizationId, (int) $header['customer_id'], $customerData);
            return $id;
        });
    }

    public static function update(int $organizationId, int $id, array $header, array $items, array $customerData): void
    {
        Database::transaction(static function (\PDO $pdo) use ($organizationId, $id, $header, $items, $customerData): void {
            $stmt = $pdo->prepare(
                'UPDATE invoices SET customer_id = ?, customer_name = ?, customer_country_code = ?, salesman_id = ?,
                    invoice_date = ?, expiry_date = ?, date_pending = 0, project_name = ?, notes = ?,
                    customer_vat_number = ?, customer_building_number = ?, customer_street_address = ?,
                    customer_district = ?, customer_city = ?, customer_postal_code = ?, customer_additional_number = ?,
                    subtotal = ?, discount_amount = ?, vat_total = ?, total = ?, show_stamp = ?, updated_at = NOW()
                 WHERE id = ? AND organization_id = ? AND deleted_at IS NULL'
            );
            $stmt->execute([
                $header['customer_id'],
                $header['customer_name'],
                $header['customer_country_code'],
                $header['salesman_id'],
                $header['invoice_date'],
                $header['expiry_date'],
                $header['project_name'],
                $header['notes'],
                $header['customer_vat_number'],
                $header['customer_building_number'],
                $header['customer_street_address'],
                $header['customer_district'],
                $header['customer_city'],
                $header['customer_postal_code'],
                $header['customer_additional_number'],
                $header['subtotal'],
                $header['discount_amount'],
                $header['vat_total'],
                $header['total'],
                $header['show_stamp'],
                $id,
                $organizationId,
            ]);

            $pdo->prepare('DELETE FROM invoice_items WHERE invoice_id = ?')->execute([$id]);
            self::insertItems($id, $items);
            self::saveCustomerDetails($organizationId, (int) $header['customer_id'], $customerData);
        });
    }

    /** Inserts the invoice row with the next INV- number and its lines. */
    private static function insert(\PDO $pdo, int $organizationId, ?int $quotationId, ?string $quotationNumber, array $header, array $items): int
    {
        $sequence = CounterService::next($organizationId, 'invoice', 1);
        $number = self::PREFIX . str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);

        $stmt = $pdo->prepare(
            'INSERT INTO invoices
                (organization_id, invoice_number, quotation_id, quotation_number, customer_id, salesman_id, invoice_date,
                 expiry_date, project_name, currency, notes, customer_name, customer_country_code, customer_vat_number,
                 customer_building_number, customer_street_address, customer_district, customer_city,
                 customer_postal_code, customer_additional_number, subtotal, discount_amount, vat_total, total,
                 show_stamp, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, \'SAR\', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
        );
        $stmt->execute([
            $organizationId,
            $number,
            $quotationId,
            $quotationNumber,
            $header['customer_id'],
            $header['salesman_id'],
            $header['invoice_date'],
            $header['expiry_date'],
            $header['project_name'],
            $header['notes'],
            $header['customer_name'],
            $header['customer_country_code'],
            $header['customer_vat_number'],
            $header['customer_building_number'],
            $header['customer_street_address'],
            $header['customer_district'],
            $header['customer_city'],
            $header['customer_postal_code'],
            $header['customer_additional_number'],
            $header['subtotal'],
            $header['discount_amount'],
            $header['vat_total'],
            $header['total'],
            $header['show_stamp'],
        ]);
        $id = (int) $pdo->lastInsertId();
        self::insertItems($id, $items);
        return $id;
    }

    /**
     * "Make a copy": saves a new invoice straight away with the next INV- number.
     * Same customer details, lines, notes and settings; dated today with the same gap to the expiry date.
     * The copy is not linked to any quotation, and is marked "date pending": its date blinks until picked and saved.
     *
     * @return array{id:int,invoice_number:string}|null
     */
    public static function duplicate(int $organizationId, int $id): ?array
    {
        return Database::transaction(static function (\PDO $pdo) use ($organizationId, $id): ?array {
            $src = $pdo->prepare('SELECT id FROM invoices WHERE id = ? AND organization_id = ? AND deleted_at IS NULL');
            $src->execute([$id, $organizationId]);
            if ($src->fetchColumn() === false) {
                return null;
            }

            $sequence = CounterService::next($organizationId, 'invoice', 1);
            $number = self::PREFIX . str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
            $today = date('Y-m-d');

            $pdo->prepare(
                'INSERT INTO invoices
                    (organization_id, invoice_number, quotation_id, quotation_number, customer_id, salesman_id, invoice_date, expiry_date,
                     date_pending, project_name, currency, notes, customer_name, customer_country_code, customer_vat_number,
                     customer_building_number, customer_street_address, customer_district, customer_city,
                     customer_postal_code, customer_additional_number, subtotal, discount_amount, vat_total, total,
                     show_stamp, created_at, updated_at)
                 SELECT organization_id, ?, NULL, NULL, customer_id, salesman_id, ?,
                        DATE_ADD(?, INTERVAL GREATEST(COALESCE(DATEDIFF(expiry_date, invoice_date), 30), 0) DAY),
                        1, project_name, currency, notes, customer_name, customer_country_code, customer_vat_number,
                        customer_building_number, customer_street_address, customer_district, customer_city,
                        customer_postal_code, customer_additional_number, subtotal, discount_amount, vat_total, total,
                        show_stamp, NOW(), NOW()
                 FROM invoices WHERE id = ? AND organization_id = ?'
            )->execute([$number, $today, $today, $id, $organizationId]);
            $newId = (int) $pdo->lastInsertId();

            $pdo->prepare(
                'INSERT INTO invoice_items
                    (invoice_id, position, description, quantity, unit_price, vat_rate, taxable_amount, vat_amount, line_total)
                 SELECT ?, position, description, quantity, unit_price, vat_rate, taxable_amount, vat_amount, line_total
                 FROM invoice_items WHERE invoice_id = ? ORDER BY position, id'
            )->execute([$newId, $id]);

            return ['id' => $newId, 'invoice_number' => $number];
        });
    }

    /**
     * Soft delete. The number stays used, so invoice numbers never repeat.
     * A quotation that was converted into this invoice is put back in the quotation list.
     */
    public static function delete(int $organizationId, int $id): bool
    {
        return (bool) Database::transaction(static function (\PDO $pdo) use ($organizationId, $id): bool {
            $stmt = $pdo->prepare(
                'UPDATE invoices SET deleted_at = NOW(), updated_at = NOW()
                 WHERE id = ? AND organization_id = ? AND deleted_at IS NULL'
            );
            $stmt->execute([$id, $organizationId]);
            if ($stmt->rowCount() === 0) {
                return false;
            }
            $pdo->prepare(
                'UPDATE quotations SET invoice_id = NULL, status = \'draft\', updated_at = NOW()
                 WHERE invoice_id = ? AND organization_id = ?'
            )->execute([$id, $organizationId]);
            return true;
        });
    }

    /** The VAT number and address entered on the invoice are saved to the customer too. */
    private static function saveCustomerDetails(int $organizationId, int $customerId, array $data): void
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE customers SET vat_number = ?, vat_treatment = \'vat_registered\', building_number = ?,
                street_address = ?, district = ?, city = ?, postal_code = ?, address_additional_number = ?, updated_at = NOW()
             WHERE id = ? AND organization_id = ?'
        );
        $stmt->execute([
            $data['vat_number'],
            $data['building_number'],
            $data['street_address'],
            $data['district'],
            $data['city'],
            $data['postal_code'],
            $data['address_additional_number'],
            $customerId,
            $organizationId,
        ]);
    }

    private static function insertItems(int $invoiceId, array $items): void
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO invoice_items
                (invoice_id, position, description, quantity, unit_price, vat_rate, taxable_amount, vat_amount, line_total)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach (array_values($items) as $position => $item) {
            $stmt->execute([
                $invoiceId,
                $position + 1,
                $item['description'],
                $item['quantity'],
                $item['unit_price'],
                $item['vat_rate'],
                $item['taxable_amount'],
                $item['vat_amount'],
                $item['line_total'],
            ]);
        }
    }
}
