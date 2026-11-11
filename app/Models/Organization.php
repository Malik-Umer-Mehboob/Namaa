<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Organization
{
    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM organizations WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function forUser(int $userId): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT o.* FROM organizations o
             INNER JOIN organization_users ou ON ou.organization_id = o.id
             WHERE ou.user_id = ?
             ORDER BY ou.id ASC
             LIMIT 1'
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function create(array $data): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO organizations (owner_user_id, signup_company_name, country_code, created_at, updated_at)
             VALUES (?, ?, ?, NOW(), NOW())'
        );
        $stmt->execute([
            $data['owner_user_id'],
            $data['signup_company_name'],
            $data['country_code'] ?? 'SA',
        ]);
        return (int) Database::pdo()->lastInsertId();
    }

    public static function attachUser(int $organizationId, int $userId, string $role = 'owner'): void
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO organization_users (organization_id, user_id, role, created_at)
             VALUES (?, ?, ?, NOW())'
        );
        $stmt->execute([$organizationId, $userId, $role]);
    }

    public static function userBelongs(int $organizationId, int $userId): bool
    {
        $stmt = Database::pdo()->prepare(
            'SELECT id FROM organization_users WHERE organization_id = ? AND user_id = ? LIMIT 1'
        );
        $stmt->execute([$organizationId, $userId]);
        return (bool) $stmt->fetchColumn();
    }

    public static function updateProfile(int $id, array $data): void
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE organizations SET
                company_name_en = ?,
                company_name_ar = ?,
                street_address = ?,
                address_ar = ?,
                building_number = ?,
                district = ?,
                city = ?,
                country_code = ?,
                postal_code = ?,
                crn = ?,
                contact_email = ?,
                contact_phone = ?,
                vat_registered = ?,
                vat_number = ?,
                setup_completed_at = ?,
                updated_at = NOW()
             WHERE id = ?'
        );
        $stmt->execute([
            $data['company_name_en'],
            $data['company_name_ar'],
            $data['street_address'],
            $data['address_ar'],
            $data['building_number'],
            $data['district'],
            $data['city'],
            $data['country_code'],
            $data['postal_code'],
            $data['crn'],
            $data['contact_email'] ?? null,
            $data['contact_phone'] ?? null,
            $data['vat_registered'] ? 1 : 0,
            $data['vat_number'],
            $data['setup_completed_at'],
            $id,
        ]);
    }

    public static function updateLogo(int $id, ?string $path, ?string $mime): void
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE organizations SET logo_path = ?, logo_mime = ?, updated_at = NOW() WHERE id = ?'
        );
        $stmt->execute([$path, $mime, $id]);
    }

    public static function updateStamp(int $id, ?string $path, ?string $mime): void
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE organizations SET stamp_path = ?, stamp_mime = ?, updated_at = NOW() WHERE id = ?'
        );
        $stmt->execute([$path, $mime, $id]);
    }

    /** Separate stamp printed on invoices (the company stamp is used on quotations). */
    public static function updateInvoiceStamp(int $id, ?string $path, ?string $mime): void
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE organizations SET invoice_stamp_path = ?, invoice_stamp_mime = ?, updated_at = NOW() WHERE id = ?'
        );
        $stmt->execute([$path, $mime, $id]);
    }

    public static function updateContractStamp(int $id, ?string $path, ?string $mime): void
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE organizations SET contract_stamp_path = ?, contract_stamp_mime = ?, updated_at = NOW() WHERE id = ?'
        );
        $stmt->execute([$path, $mime, $id]);
    }

    public static function crnTaken(string $crn, int $exceptId): bool
    {
        $stmt = Database::pdo()->prepare('SELECT id FROM organizations WHERE crn = ? AND id <> ? LIMIT 1');
        $stmt->execute([$crn, $exceptId]);
        return (bool) $stmt->fetchColumn();
    }

    public static function vatTaken(string $vat, int $exceptId): bool
    {
        $stmt = Database::pdo()->prepare('SELECT id FROM organizations WHERE vat_number = ? AND id <> ? LIMIT 1');
        $stmt->execute([$vat, $exceptId]);
        return (bool) $stmt->fetchColumn();
    }
}