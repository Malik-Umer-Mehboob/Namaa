<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Services\CounterService;

/** Delivery notes (إشعار تسليم) with their own number series GDN-000001. */
final class DeliveryNote
{
    public const PREFIX = 'GDN-';
    public const PER_PAGE = 15;

    public static function nextNumberPreview(int $organizationId): string
    {
        $stmt = Database::pdo()->prepare('SELECT value FROM organization_counters WHERE organization_id = ? AND counter_key = ?');
        $stmt->execute([$organizationId, 'delivery_note']);
        return self::PREFIX . str_pad((string) ((int) $stmt->fetchColumn() + 1), 6, '0', STR_PAD_LEFT);
    }

    public static function find(int $organizationId, int $id): ?array
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare(
            'SELECT d.*, c.contact_name AS customer_name, c.city, c.district, c.street_address, c.building_number, c.postal_code,
                    c.country_code, c.vat_number AS customer_vat
             FROM delivery_notes d JOIN customers c ON c.id = d.customer_id
             WHERE d.id = ? AND d.organization_id = ? AND d.deleted_at IS NULL'
        );
        $stmt->execute([$id, $organizationId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $items = $pdo->prepare('SELECT * FROM delivery_note_items WHERE delivery_note_id = ? ORDER BY position, id');
        $items->execute([$id]);
        $row['items'] = $items->fetchAll();
        return $row;
    }

    public static function paginate(int $organizationId, string $search, int $page): array
    {
        $where = 'd.organization_id = ? AND d.deleted_at IS NULL';
        $params = [$organizationId];
        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $where .= ' AND (d.note_number LIKE ? OR c.contact_name LIKE ? OR d.reference LIKE ? OR d.source_number LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }
        $from = "FROM delivery_notes d JOIN customers c ON c.id = d.customer_id WHERE $where";
        $count = Database::pdo()->prepare('SELECT COUNT(*) ' . $from);
        $count->execute($params);
        $stmt = Database::pdo()->prepare(
            'SELECT d.id, d.note_number, d.note_date, d.show_prices, d.reference, d.source_type, d.source_number, d.total, c.contact_name AS customer_name '
            . $from . ' ORDER BY CHAR_LENGTH(d.note_number) DESC, d.note_number DESC, d.id DESC LIMIT ' . self::PER_PAGE . ' OFFSET ' . ((max(1, $page) - 1) * self::PER_PAGE)
        );
        $stmt->execute($params);
        return ['rows' => $stmt->fetchAll(), 'total' => (int) $count->fetchColumn()];
    }

    public static function create(int $organizationId, int $userId, array $h, array $items): int
    {
        return (int) Database::transaction(static function (\PDO $pdo) use ($organizationId, $userId, $h, $items): int {
            $number = self::PREFIX . str_pad((string) CounterService::next($organizationId, 'delivery_note', 1), 6, '0', STR_PAD_LEFT);
            $pdo->prepare(
                'INSERT INTO delivery_notes (organization_id, note_number, show_prices, customer_id, note_date, reference, project_name, notes,
                    source_type, source_id, source_number, subtotal, vat_total, total, created_by, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
            )->execute([
                $organizationId, $number, $h['show_prices'], $h['customer_id'], $h['note_date'], $h['reference'], $h['project_name'], $h['notes'],
                $h['source_type'], $h['source_id'], $h['source_number'], $h['subtotal'], $h['vat_total'], $h['total'], $userId,
            ]);
            $id = (int) $pdo->lastInsertId();
            self::insertItems($id, $items);
            return $id;
        });
    }

    public static function update(int $organizationId, int $id, array $h, array $items): void
    {
        Database::transaction(static function (\PDO $pdo) use ($organizationId, $id, $h, $items): void {
            $pdo->prepare(
                'UPDATE delivery_notes SET show_prices = ?, customer_id = ?, note_date = ?, reference = ?, project_name = ?, notes = ?,
                    subtotal = ?, vat_total = ?, total = ?, updated_at = NOW()
                 WHERE id = ? AND organization_id = ? AND deleted_at IS NULL'
            )->execute([$h['show_prices'], $h['customer_id'], $h['note_date'], $h['reference'], $h['project_name'], $h['notes'], $h['subtotal'], $h['vat_total'], $h['total'], $id, $organizationId]);
            $pdo->prepare('DELETE FROM delivery_note_items WHERE delivery_note_id = ?')->execute([$id]);
            self::insertItems($id, $items);
        });
    }

    public static function delete(int $organizationId, int $id): bool
    {
        $stmt = Database::pdo()->prepare('UPDATE delivery_notes SET deleted_at = NOW() WHERE id = ? AND organization_id = ? AND deleted_at IS NULL');
        $stmt->execute([$id, $organizationId]);
        return $stmt->rowCount() > 0;
    }

    private static function insertItems(int $noteId, array $items): void
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO delivery_note_items (delivery_note_id, position, description, quantity, unit_price, vat_rate, taxable_amount, vat_amount, line_total)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach (array_values($items) as $i => $it) {
            $stmt->execute([$noteId, $i + 1, $it['description'], $it['quantity'], $it['unit_price'], $it['vat_rate'], $it['taxable_amount'], $it['vat_amount'], $it['line_total']]);
        }
    }

    /** Lines from a quotation or invoice, ready for the form. */
    public static function linesFrom(array $doc): array
    {
        $out = [];
        foreach ($doc['items'] ?? [] as $it) {
            $qty = (string) ($it['quantity_text'] ?? '') !== '' ? (string) $it['quantity_text'] : rtrim(rtrim(number_format((float) $it['quantity'], 3, '.', ''), '0'), '.');
            $out[] = [
                'description' => (string) $it['description'],
                'quantity' => $qty,
                'unit_price' => $it['unit_price'] !== null ? number_format((float) $it['unit_price'], 2, '.', '') : '',
                'vat_rate' => $it['vat_rate'] !== null ? (string) (int) $it['vat_rate'] : '15',
            ];
        }
        return $out;
    }
}
