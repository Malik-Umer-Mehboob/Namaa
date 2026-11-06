<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Saved contract texts (usually Arabic) of a company; a company can keep many. */
final class ContractContent
{
    public static function all(int $organizationId, string $search = ''): array
    {
        $sql = 'SELECT id, title, content, created_at, updated_at FROM contract_contents
                WHERE organization_id = ? AND deleted_at IS NULL';
        $params = [$organizationId];
        if ($search !== '') {
            $sql .= ' AND (title LIKE ? OR content LIKE ?)';
            $like = '%' . addcslashes($search, '%_\\') . '%';
            array_push($params, $like, $like);
        }
        $stmt = Database::pdo()->prepare($sql . ' ORDER BY updated_at DESC, id DESC');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function find(int $organizationId, int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM contract_contents WHERE id = ? AND organization_id = ? AND deleted_at IS NULL');
        $stmt->execute([$id, $organizationId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function create(int $organizationId, int $userId, string $title, string $content, int $template = 1): int
    {
        Database::pdo()->prepare(
            'INSERT INTO contract_contents (organization_id, title, content, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())'
        )->execute([$organizationId, $title, $content, $userId]);
        return (int) Database::pdo()->lastInsertId();
    }

    public static function update(int $organizationId, int $id, string $title, string $content, int $template = 1): bool
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE contract_contents SET title = ?, content = ?, updated_at = NOW() WHERE id = ? AND organization_id = ? AND deleted_at IS NULL'
        );
        $stmt->execute([$title, $content, $id, $organizationId]);
        return $stmt->rowCount() > 0;
    }

    public static function delete(int $organizationId, int $id): bool
    {
        $stmt = Database::pdo()->prepare('UPDATE contract_contents SET deleted_at = NOW() WHERE id = ? AND organization_id = ? AND deleted_at IS NULL');
        $stmt->execute([$id, $organizationId]);
        return $stmt->rowCount() > 0;
    }
}
