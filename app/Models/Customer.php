<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Customer
{
    public const PER_PAGE = 15;

    private const COLUMNS = [
        'contact_type', 'contact_name', 'country_code', 'vat_treatment', 'vat_number',
        'city', 'street_address', 'building_number', 'district',
        'address_additional_number', 'postal_code',
    ];

    public static function find(int $organizationId, int $id): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT * FROM customers WHERE id = ? AND organization_id = ? AND deleted_at IS NULL LIMIT 1'
        );
        $stmt->execute([$id, $organizationId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Customers for a dropdown, plus one extra id (e.g. the customer already on an edited quotation). */
    public static function options(int $organizationId, ?int $includeId = null): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT id, contact_name, contact_type FROM customers
             WHERE organization_id = ? AND (deleted_at IS NULL OR id = ?)
             ORDER BY contact_name ASC
             LIMIT 2000'
        );
        $stmt->execute([$organizationId, $includeId ?? 0]);
        return $stmt->fetchAll();
    }

    /**
     * @return array{rows:array<int,array>,total:int}
     */
    public static function paginate(int $organizationId, string $search, string $type, int $page): array
    {
        $where = 'organization_id = ? AND deleted_at IS NULL';
        $params = [$organizationId];

        if ($search !== '') {
            $where .= ' AND (contact_name LIKE ? OR city LIKE ? OR district LIKE ?)';
            $like = '%' . addcslashes($search, '%_\\') . '%';
            array_push($params, $like, $like, $like);
        }
        if (in_array($type, ['business', 'individual'], true)) {
            $where .= ' AND contact_type = ?';
            $params[] = $type;
        }

        $pdo = Database::pdo();

        $count = $pdo->prepare("SELECT COUNT(*) FROM customers WHERE $where");
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $offset = max(0, ($page - 1) * self::PER_PAGE);
        $stmt = $pdo->prepare(
            "SELECT * FROM customers WHERE $where ORDER BY created_at DESC, id DESC LIMIT " . self::PER_PAGE . " OFFSET $offset"
        );
        $stmt->execute($params);

        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public static function create(int $organizationId, array $data): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO customers (organization_id, ' . implode(', ', self::COLUMNS) . ', created_at, updated_at)
             VALUES (?, ' . implode(', ', array_fill(0, count(self::COLUMNS), '?')) . ', NOW(), NOW())'
        );
        $stmt->execute(array_merge([$organizationId], self::values($data)));
        return (int) Database::pdo()->lastInsertId();
    }

    public static function update(int $organizationId, int $id, array $data): void
    {
        $set = implode(', ', array_map(static fn (string $c): string => "$c = ?", self::COLUMNS));
        $stmt = Database::pdo()->prepare(
            "UPDATE customers SET $set, updated_at = NOW() WHERE id = ? AND organization_id = ? AND deleted_at IS NULL"
        );
        $stmt->execute(array_merge(self::values($data), [$id, $organizationId]));
    }

    /** Soft delete, so past invoices can still reference the customer later. */
    public static function delete(int $organizationId, int $id): bool
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE customers SET deleted_at = NOW(), updated_at = NOW()
             WHERE id = ? AND organization_id = ? AND deleted_at IS NULL'
        );
        $stmt->execute([$id, $organizationId]);
        return $stmt->rowCount() > 0;
    }

    private static function values(array $data): array
    {
        $out = [];
        foreach (self::COLUMNS as $column) {
            $value = $data[$column] ?? null;
            $out[] = ($value === '' || $value === null) ? null : $value;
        }
        return $out;
    }

    /** Mobile / WhatsApp number of a customer (optional). */
    public static function setPhone(int $organizationId, int $id, string $phone): void
    {
        $phone = mb_substr(trim(preg_replace('/[^\d+ ]/', '', $phone) ?? ''), 0, 25);
        Database::pdo()->prepare('UPDATE customers SET phone = ? WHERE id = ? AND organization_id = ?')
            ->execute([$phone !== '' ? $phone : null, $id, $organizationId]);
    }
}
