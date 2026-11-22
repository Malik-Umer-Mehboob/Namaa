<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Items (products / services) a company saves once; they are suggested while typing a line description. */
final class Item
{
    public static function all(int $organizationId, string $search = ''): array
    {
        [$where, $params] = self::match($organizationId, $search);
        $stmt = Database::pdo()->prepare("SELECT id, name, created_at FROM items WHERE $where ORDER BY name");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Items that contain every typed word anywhere in the name (e.g. "smoke" finds "Optical smoke detector"). */
    public static function suggest(int $organizationId, string $q, int $limit = 10): array
    {
        [$where, $params] = self::match($organizationId, $q);
        $starts = addcslashes(trim($q), '%_\\') . '%';
        $stmt = Database::pdo()->prepare("SELECT name FROM items WHERE $where ORDER BY (name LIKE ?) DESC, name LIMIT " . (int) $limit);
        $stmt->execute([...$params, $starts]);
        return array_column($stmt->fetchAll(), 'name');
    }

    /** @return array{0:string,1:array} */
    private static function match(int $organizationId, string $q): array
    {
        $where = 'organization_id = ? AND deleted_at IS NULL';
        $params = [$organizationId];
        foreach (array_slice(preg_split('/\s+/u', trim($q)) ?: [], 0, 6) as $word) {
            if ($word === '') {
                continue;
            }
            $where .= ' AND name LIKE ?';
            $params[] = '%' . addcslashes($word, '%_\\') . '%';
        }
        return [$where, $params];
    }

    public static function create(int $organizationId, string $name): bool
    {
        $name = mb_substr(trim($name), 0, 255);
        if ($name === '') {
            return false;
        }
        $exists = Database::pdo()->prepare('SELECT 1 FROM items WHERE organization_id = ? AND deleted_at IS NULL AND name = ?');
        $exists->execute([$organizationId, $name]);
        if ($exists->fetchColumn()) {
            return false;
        }
        Database::pdo()->prepare('INSERT INTO items (organization_id, name, created_at, updated_at) VALUES (?, ?, NOW(), NOW())')
            ->execute([$organizationId, $name]);
        return true;
    }

    public static function rename(int $organizationId, int $id, string $name): void
    {
        $name = mb_substr(trim($name), 0, 255);
        if ($name !== '') {
            Database::pdo()->prepare('UPDATE items SET name = ?, updated_at = NOW() WHERE id = ? AND organization_id = ?')->execute([$name, $id, $organizationId]);
        }
    }

    public static function delete(int $organizationId, int $id): void
    {
        Database::pdo()->prepare('UPDATE items SET deleted_at = NOW() WHERE id = ? AND organization_id = ?')->execute([$id, $organizationId]);
    }
}
