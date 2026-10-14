<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Services\CounterService;

final class Salesman
{
    public static function find(int $organizationId, int $id): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT * FROM salesmen WHERE id = ? AND organization_id = ? AND deleted_at IS NULL LIMIT 1'
        );
        $stmt->execute([$id, $organizationId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Active salesmen, plus one extra id (e.g. the salesman already on an edited quotation). */
    public static function options(int $organizationId, ?int $includeId = null): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT id, code, name FROM salesmen
             WHERE organization_id = ? AND (deleted_at IS NULL OR id = ?)
             ORDER BY name ASC'
        );
        $stmt->execute([$organizationId, $includeId ?? 0]);
        return $stmt->fetchAll();
    }

    public static function search(int $organizationId, string $search): array
    {
        $where = 's.organization_id = ? AND s.deleted_at IS NULL';
        $params = [$organizationId];
        if ($search !== '') {
            $where .= ' AND (s.name LIKE ? OR s.code LIKE ?)';
            $like = '%' . addcslashes($search, '%_\\') . '%';
            array_push($params, $like, $like);
        }
        $stmt = Database::pdo()->prepare(
            "SELECT s.*,
                (SELECT COUNT(*) FROM quotations q
                  WHERE q.salesman_id = s.id AND q.deleted_at IS NULL) AS quotation_count
             FROM salesmen s
             WHERE $where
             ORDER BY s.code ASC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Creates a salesman with the next free 4-digit ID (1001, 1002, ...).
     * Returns null when the 4-digit range is used up.
     *
     * @return array{id:int,code:string}|null
     */
    public static function create(int $organizationId, string $name): ?array
    {
        try {
            return Database::transaction(static function (\PDO $pdo) use ($organizationId, $name): array {
                $number = CounterService::next($organizationId, 'salesman', 1001);
                if ($number > 9999) {
                    throw new \DomainException('Salesman IDs exhausted.');
                }
                $code = (string) $number;
                $stmt = $pdo->prepare(
                    'INSERT INTO salesmen (organization_id, code, name, created_at, updated_at)
                     VALUES (?, ?, ?, NOW(), NOW())'
                );
                $stmt->execute([$organizationId, $code, $name]);
                return ['id' => (int) $pdo->lastInsertId(), 'code' => $code];
            });
        } catch (\DomainException $e) {
            return null;
        }
    }

    public static function updateName(int $organizationId, int $id, string $name): void
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE salesmen SET name = ?, updated_at = NOW()
             WHERE id = ? AND organization_id = ? AND deleted_at IS NULL'
        );
        $stmt->execute([$name, $id, $organizationId]);
    }

    /** Soft delete: the ID is never handed out again and old quotations keep their salesman. */
    public static function delete(int $organizationId, int $id): bool
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE salesmen SET deleted_at = NOW(), updated_at = NOW()
             WHERE id = ? AND organization_id = ? AND deleted_at IS NULL'
        );
        $stmt->execute([$id, $organizationId]);
        return $stmt->rowCount() > 0;
    }
}