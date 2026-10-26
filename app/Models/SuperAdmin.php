<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Super admins (the software provider) and their audit trail. */
final class SuperAdmin
{
    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM super_admins WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByEmail(string $email): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM super_admins WHERE email = ? LIMIT 1');
        $stmt->execute([mb_strtolower(trim($email))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function markLogin(int $id): void
    {
        Database::pdo()->prepare('UPDATE super_admins SET last_login_at = NOW() WHERE id = ?')->execute([$id]);
    }

    public static function updatePassword(int $id, string $hash): void
    {
        Database::pdo()->prepare('UPDATE super_admins SET password_hash = ?, must_change_password = 0, updated_at = NOW() WHERE id = ?')
            ->execute([$hash, $id]);
    }

    public static function log(?int $adminId, ?int $organizationId, string $action, string $details = '', ?string $ip = null): void
    {
        Database::pdo()->prepare(
            'INSERT INTO super_admin_audit (super_admin_id, organization_id, action, details, ip_address, created_at) VALUES (?, ?, ?, ?, ?, NOW())'
        )->execute([$adminId, $organizationId, $action, mb_substr($details, 0, 1000), $ip]);
    }

    public static function recentLog(int $limit = 15): array
    {
        $stmt = Database::pdo()->query(
            'SELECT a.*, o.signup_company_name, o.company_name_en
             FROM super_admin_audit a LEFT JOIN organizations o ON o.id = a.organization_id
             ORDER BY a.id DESC LIMIT ' . (int) $limit
        );
        return $stmt->fetchAll();
    }

    /** @return array{rows:array,total:int} */
    public static function logPage(int $page, int $perPage = 40): array
    {
        $total = (int) Database::pdo()->query('SELECT COUNT(*) FROM super_admin_audit')->fetchColumn();
        $rows = Database::pdo()->query(
            'SELECT a.*, o.signup_company_name, o.company_name_en, s.email AS admin_email
             FROM super_admin_audit a
             LEFT JOIN organizations o ON o.id = a.organization_id
             LEFT JOIN super_admins s ON s.id = a.super_admin_id
             ORDER BY a.id DESC LIMIT ' . (int) $perPage . ' OFFSET ' . ((max(1, $page) - 1) * $perPage)
        )->fetchAll();
        return ['rows' => $rows, 'total' => $total];
    }
}
