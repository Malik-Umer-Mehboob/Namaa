<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * One ZATCA EGS unit (e-invoice generating device) of an organization in one environment.
 * Each device has its own keys, certificates, invoice counter (ICV) and hash chain (PIH).
 * Only one device per organization is active at a time; old ones are kept for the audit trail.
 */
final class ZatcaDevice
{
    public const ENVIRONMENTS = [
        'sandbox' => 'Sandbox (Developer Portal)',
        'simulation' => 'Simulation',
        'production' => 'Production',
    ];

    /** Onboarding progress, in order. */
    public const STATUSES = [
        'new' => 'Not connected',
        'keys_ready' => 'Key and CSR ready',
        'compliance_csid' => 'Compliance certificate received',
        'compliance_passed' => 'Compliance checks passed',
        'connected' => 'Connected',
    ];

    public static function active(int $organizationId): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT * FROM zatca_devices WHERE organization_id = ? AND is_active = 1 ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute([$organizationId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Creates a new device and makes it the active one (earlier devices stay, inactive). */
    public static function create(int $organizationId, array $data): int
    {
        return (int) Database::transaction(static function (\PDO $pdo) use ($organizationId, $data): int {
            $pdo->prepare('UPDATE zatca_devices SET is_active = 0, updated_at = NOW() WHERE organization_id = ?')->execute([$organizationId]);
            $pdo->prepare(
                'INSERT INTO zatca_devices
                    (organization_id, environment, is_active, common_name, serial_number, branch_name, location,
                     industry, invoice_type_code, status, created_at, updated_at)
                 VALUES (?, ?, 1, ?, ?, ?, ?, ?, ?, \'new\', NOW(), NOW())'
            )->execute([
                $organizationId,
                $data['environment'],
                $data['common_name'],
                $data['serial_number'],
                $data['branch_name'],
                $data['location'],
                $data['industry'],
                $data['invoice_type_code'],
            ]);
            return (int) $pdo->lastInsertId();
        });
    }

    /** Device details can change only before keys exist (they are written into the CSR). */
    public static function updateDetails(int $organizationId, int $id, array $data): bool
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE zatca_devices SET environment = ?, common_name = ?, branch_name = ?, location = ?, industry = ?,
                invoice_type_code = ?, updated_at = NOW()
             WHERE id = ? AND organization_id = ? AND status = \'new\''
        );
        $stmt->execute([
            $data['environment'], $data['common_name'], $data['branch_name'], $data['location'],
            $data['industry'], $data['invoice_type_code'], $id, $organizationId,
        ]);
        return $stmt->rowCount() > 0;
    }

    /** Saves selected columns (only the ones listed here can be written). */
    public static function save(int $organizationId, int $id, array $fields): void
    {
        $allowed = ['vat_number', 'status', 'private_key_enc', 'csr_base64', 'compliance_request_id', 'compliance_token_enc',
            'compliance_secret_enc', 'production_request_id', 'production_token_enc', 'production_secret_enc',
            'certificate_subject', 'certificate_expires_at', 'last_error', 'last_step_at'];
        $sets = [];
        $params = [];
        foreach ($fields as $column => $value) {
            if (!in_array($column, $allowed, true)) {
                throw new \InvalidArgumentException('Unknown device field ' . $column);
            }
            $sets[] = $column . ' = ?';
            $params[] = $value;
        }
        if ($sets === []) {
            return;
        }
        $params[] = $id;
        $params[] = $organizationId;
        Database::pdo()->prepare('UPDATE zatca_devices SET ' . implode(', ', $sets) . ', updated_at = NOW() WHERE id = ? AND organization_id = ?')
            ->execute($params);
    }

    /** Audit trail of ZATCA actions (never contains OTPs, keys or secrets). */
    public static function log(int $organizationId, ?int $deviceId, string $event, ?int $httpStatus, ?string $message): void
    {
        Database::pdo()->prepare(
            'INSERT INTO zatca_events (organization_id, device_id, event, http_status, message, created_at) VALUES (?, ?, ?, ?, ?, NOW())'
        )->execute([$organizationId, $deviceId, $event, $httpStatus, $message !== null ? mb_substr($message, 0, 1000) : null]);
    }

    public static function events(int $organizationId, int $limit = 15): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT event, http_status, message, created_at FROM zatca_events WHERE organization_id = ? ORDER BY id DESC LIMIT ' . (int) $limit
        );
        $stmt->execute([$organizationId]);
        return $stmt->fetchAll();
    }
}
