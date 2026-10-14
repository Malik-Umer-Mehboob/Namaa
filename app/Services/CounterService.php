<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;

/**
 * Gap-free, race-safe counters per organization (quotation numbers, salesman IDs).
 * One atomic statement bumps the counter; the row stays locked until the surrounding
 * transaction commits, so two requests can never receive the same number.
 */
final class CounterService
{
    public static function next(int $organizationId, string $key, int $start = 1): int
    {
        return (int) Database::transaction(static function (PDO $pdo) use ($organizationId, $key, $start): int {
            $pdo->prepare(
                'INSERT INTO organization_counters (organization_id, counter_key, value)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE value = value + 1'
            )->execute([$organizationId, $key, $start]);

            $stmt = $pdo->prepare(
                'SELECT value FROM organization_counters WHERE organization_id = ? AND counter_key = ?'
            );
            $stmt->execute([$organizationId, $key]);
            return (int) $stmt->fetchColumn();
        });
    }
}