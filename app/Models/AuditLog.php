<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class AuditLog
{
    public static function record(int $organizationId, int $userId, string $action, array $meta = [], ?string $ip = null): void
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO organization_audit_logs (organization_id, user_id, action, meta, ip_address, created_at)
             VALUES (?, ?, ?, ?, ?, NOW())'
        );
        $stmt->execute([
            $organizationId,
            $userId,
            $action,
            $meta === [] ? null : json_encode($meta, JSON_UNESCAPED_UNICODE),
            $ip,
        ]);
    }
}
