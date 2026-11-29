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
            'SELECT id, code, name, is_active FROM salesmen
             WHERE organization_id = ? AND ((deleted_at IS NULL AND is_active = 1) OR id = ?)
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
                  WHERE q.salesman_id = s.id AND q.deleted_at IS NULL) AS quotation_count,
                (SELECT COUNT(*) FROM invoices i WHERE i.salesman_id = s.id AND i.deleted_at IS NULL) AS invoice_count,
                (SELECT COUNT(*) FROM contracts c WHERE c.salesman_id = s.id AND c.deleted_at IS NULL) AS contract_count,
                (SELECT COUNT(*) FROM memo_books m WHERE m.salesman_id = s.id AND m.deleted_at IS NULL) AS memo_count
             FROM salesmen s
             WHERE $where
             ORDER BY s.is_active DESC, s.code ASC"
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

    /** Active salesman (may be chosen on a new quotation, invoice, contract paper or memo book). */
    public static function findActive(int $organizationId, int $id): ?array
    {
        $s = self::find($organizationId, $id);
        return $s && (int) ($s['is_active'] ?? 1) === 1 ? $s : null;
    }

    /** Every salesman of the company, active first (dashboard, reports). */
    public static function everyone(int $organizationId): array
    {
        $stmt = Database::pdo()->prepare('SELECT id, code, name, is_active FROM salesmen WHERE organization_id = ? AND deleted_at IS NULL ORDER BY is_active DESC, name');
        $stmt->execute([$organizationId]);
        return $stmt->fetchAll();
    }

    public static function setActive(int $organizationId, int $id, bool $active): bool
    {
        $stmt = Database::pdo()->prepare('UPDATE salesmen SET is_active = ?, updated_at = NOW() WHERE id = ? AND organization_id = ? AND deleted_at IS NULL');
        $stmt->execute([$active ? 1 : 0, $id, $organizationId]);
        return $stmt->rowCount() > 0;
    }

    /** Documents made in the salesman's name; a salesman with any record can only be deactivated. */
    public static function records(int $organizationId, int $id): array
    {
        $pdo = Database::pdo();
        $count = static function (string $table) use ($pdo, $organizationId, $id): int {
            $st = $pdo->prepare("SELECT COUNT(*) FROM $table WHERE organization_id = ? AND salesman_id = ? AND deleted_at IS NULL");
            $st->execute([$organizationId, $id]);
            return (int) $st->fetchColumn();
        };
        return ['quotations' => $count('quotations'), 'invoices' => $count('invoices'), 'contracts' => $count('contracts'), 'memo books' => $count('memo_books')];
    }

    /**
     * Iqama number of a salesman (digits, unique in the company). Empty clears it.
     * @return string|null error message, or null when saved
     */
    public static function setIqama(int $organizationId, int $id, string $iqama): ?string
    {
        $iqama = preg_replace('/\s+/', '', $iqama) ?? '';
        if ($iqama !== '' && !preg_match('/^\d{10}$/', $iqama)) {
            return 'The iqama number has 10 digits.';
        }
        if ($iqama !== '') {
            $st = Database::pdo()->prepare('SELECT name FROM salesmen WHERE organization_id = ? AND iqama_number = ? AND id <> ? AND deleted_at IS NULL LIMIT 1');
            $st->execute([$organizationId, $iqama, $id]);
            if ($other = $st->fetchColumn()) {
                return 'This iqama number already belongs to ' . $other . '.';
            }
        }
        Database::pdo()->prepare('UPDATE salesmen SET iqama_number = ?, updated_at = NOW() WHERE id = ? AND organization_id = ?')
            ->execute([$iqama !== '' ? $iqama : null, $id, $organizationId]);
        return null;
    }

    /** WhatsApp number of a salesman (optional). */
    public static function setWhatsapp(int $organizationId, int $id, string $phone): void
    {
        $phone = mb_substr(trim(preg_replace('/[^\d+ ]/', '', $phone) ?? ''), 0, 25);
        Database::pdo()->prepare('UPDATE salesmen SET whatsapp = ?, updated_at = NOW() WHERE id = ? AND organization_id = ?')
            ->execute([$phone !== '' ? $phone : null, $id, $organizationId]);
    }
}
