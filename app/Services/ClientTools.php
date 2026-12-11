<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Super admin tools for one client (company):
 *  - backup(): every row of the company as JSON (download before clearing or deleting);
 *  - clearData(): removes the company's work (customers, salesmen, products, quotations, invoices,
 *    delivery notes, contracts, vouchers, purchases, letters…) but keeps the company settings,
 *    users, subscription and the ZATCA device with its invoice counter and hash chain, so the next
 *    invoice continues the chain ZATCA expects;
 *  - deleteClient(): removes the company completely (users that belong to no other company too).
 */
final class ClientTools
{
    /** Company data cleared by "Clear all data" (tables with organization_id). */
    private const WORK = [
        'cash_vouchers', 'contracts', 'contract_contents', 'customers', 'delivery_notes', 'imported_invoices', 'import_batches',
        'invoices', 'items', 'letters', 'memo_books', 'purchase_invoices', 'purchase_scans', 'quotations',
        'salesman_price_history', 'salesman_rule_history', 'salesmen', 'zatca_documents',
    ];

    /** Every table that has an organization_id column. */
    private static function orgTables(): array
    {
        $st = Database::pdo()->query("SELECT table_name FROM information_schema.columns WHERE table_schema = DATABASE() AND column_name = 'organization_id'");
        return array_map('strval', $st->fetchAll(\PDO::FETCH_COLUMN));
    }

    /** Child tables pointing at a table: [child, column]. */
    private static function children(string $parent): array
    {
        $st = Database::pdo()->prepare("SELECT table_name, column_name FROM information_schema.key_column_usage
            WHERE table_schema = DATABASE() AND referenced_table_name = ? AND referenced_column_name = 'id'");
        $st->execute([$parent]);
        return $st->fetchAll(\PDO::FETCH_NUM);
    }

    private static function hasColumn(string $table, string $col): bool
    {
        $st = Database::pdo()->prepare('SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?');
        $st->execute([$table, $col]);
        return (bool) $st->fetchColumn();
    }

    /** Deletes the rows of a company in these tables, child rows (lines etc.) first. */
    private static function wipe(int $orgId, array $tables): array
    {
        $pdo = Database::pdo();
        $counts = [];
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        try {
            foreach ($tables as $t) {
                if (!preg_match('/^[a-z_]+$/', $t) || !self::hasColumn($t, 'organization_id')) {
                    continue;
                }
                foreach (self::children($t) as [$child, $col]) {
                    if (in_array($child, $tables, true) || $child === 'organizations' || !preg_match('/^[a-z_]+$/', $child . $col)) {
                        continue;   // cleared on its own
                    }
                    $pdo->prepare("DELETE c FROM `$child` c JOIN `$t` p ON c.`$col` = p.id WHERE p.organization_id = ?")->execute([$orgId]);
                }
                $st = $pdo->prepare("DELETE FROM `$t` WHERE organization_id = ?");
                $st->execute([$orgId]);
                $counts[$t] = $st->rowCount();
            }
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        }
        return $counts;
    }

    /** All rows of the company (and the lines of its documents) as JSON text. */
    public static function backup(int $orgId): string
    {
        $pdo = Database::pdo();
        $out = ['exported_at' => date('c'), 'organization_id' => $orgId, 'tables' => []];
        $org = $pdo->prepare('SELECT * FROM organizations WHERE id = ?');
        $org->execute([$orgId]);
        $out['organization'] = $org->fetch();
        foreach (self::orgTables() as $t) {
            if (!preg_match('/^[a-z_]+$/', $t)) {
                continue;
            }
            $st = $pdo->prepare("SELECT * FROM `$t` WHERE organization_id = ?");
            $st->execute([$orgId]);
            $rows = $st->fetchAll();
            // Secrets stay out of the backup file.
            if ($t === 'zatca_devices') {
                foreach ($rows as &$r) {
                    foreach (array_keys($r) as $k) {
                        if (preg_match('/secret|private|key|password|token/i', (string) $k)) {
                            $r[$k] = '(removed)';
                        }
                    }
                }
                unset($r);
            }
            $out['tables'][$t] = $rows;
            foreach (self::children($t) as [$child, $col]) {
                if (in_array($child, self::orgTables(), true) || !preg_match('/^[a-z_]+$/', $child . $col)) {
                    continue;
                }
                $c = $pdo->prepare("SELECT c.* FROM `$child` c JOIN `$t` p ON c.`$col` = p.id WHERE p.organization_id = ?");
                $c->execute([$orgId]);
                $out['tables'][$child] = array_merge($out['tables'][$child] ?? [], $c->fetchAll());
            }
        }
        return (string) json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    /** "Fresh start": the company's work is removed; settings, users, subscription and ZATCA chain stay. */
    public static function clearData(int $orgId): array
    {
        $counts = self::wipe($orgId, array_values(array_intersect(self::WORK, self::orgTables())));
        self::removeFiles(BASE_PATH . '/storage/uploads/purchases/' . $orgId);
        return $counts;
    }

    /** Removes the company completely: data, settings, ZATCA device, users who belong to no other company, files. */
    public static function deleteClient(int $orgId): void
    {
        $pdo = Database::pdo();
        $org = $pdo->prepare('SELECT * FROM organizations WHERE id = ?');
        $org->execute([$orgId]);
        $o = $org->fetch();
        if (!$o) {
            return;
        }
        $users = $pdo->prepare('SELECT user_id FROM organization_users WHERE organization_id = ?');
        $users->execute([$orgId]);
        $userIds = array_map('intval', $users->fetchAll(\PDO::FETCH_COLUMN));

        $tables = self::orgTables();
        // Document tables first, then the rest; the audit of the super admin is kept.
        $tables = array_values(array_diff($tables, ['super_admin_audit']));
        self::wipe($orgId, $tables);

        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        try {
            foreach ($userIds as $uid) {
                $other = $pdo->prepare('SELECT COUNT(*) FROM organization_users WHERE user_id = ?');
                $other->execute([$uid]);
                if ((int) $other->fetchColumn() === 0) {
                    foreach (self::children('users') as [$child, $col]) {
                        if ($child !== 'organization_users' && preg_match('/^[a-z_]+$/', $child . $col)) {
                            $pdo->prepare("DELETE FROM `$child` WHERE `$col` = ?")->execute([$uid]);
                        }
                    }
                    $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$uid]);
                }
            }
            $pdo->prepare('DELETE FROM organizations WHERE id = ?')->execute([$orgId]);
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        }
        foreach (['logo_path', 'stamp_path', 'invoice_stamp_path', 'contract_stamp_path', 'memo_stamp_path', 'bank_logo_path', 'footer_qr_path'] as $col) {
            $rel = (string) ($o[$col] ?? '');
            if ($rel !== '' && !str_contains($rel, '..')) {
                @unlink(BASE_PATH . '/storage/uploads/' . $rel);
            }
        }
        self::removeFiles(BASE_PATH . '/storage/uploads/purchases/' . $orgId);
    }

    private static function removeFiles(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (glob($dir . '/*') ?: [] as $f) {
            is_file($f) && @unlink($f);
        }
        @rmdir($dir);
    }
}
