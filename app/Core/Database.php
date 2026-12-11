<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $host = Env::get('DB_HOST', '127.0.0.1');
        $port = Env::get('DB_PORT', '3306');
        $db = Env::get('DB_DATABASE', 'pos_saas');
        $user = Env::get('DB_USERNAME', 'root');
        $pass = Env::get('DB_PASSWORD', '');

        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $db);

        try {
            self::$pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            // Same clock as PHP (Saudi time): NOW() / CURDATE() in SQL then agree with "today" on the pages,
            // also when the database server runs in UTC (e.g. Hostinger).
            try {
                self::$pdo->exec("SET time_zone = '" . date('P') . "'");
            } catch (PDOException) {
            }
        } catch (PDOException $e) {
            throw new RuntimeException('Unable to connect to the database.');
        }

        return self::$pdo;
    }

    /**
     * Runs $callback in a transaction. When MySQL reports a deadlock or lock timeout the whole
     * transaction is rolled back and tried again, so busy moments never reach the user.
     * If a transaction is already open, the callback simply joins it.
     */
    public static function transaction(callable $callback, int $attempts = 5): mixed
    {
        $pdo = self::pdo();
        if ($pdo->inTransaction()) {
            return $callback($pdo);
        }

        for ($try = 1; ; $try++) {
            $pdo->beginTransaction();
            try {
                $result = $callback($pdo);
                $pdo->commit();
                return $result;
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $code = (int) ($e->errorInfo[1] ?? 0);
                if (in_array($code, [1213, 1205], true) && $try < $attempts) {
                    usleep(random_int(20000, 120000) * $try);
                    continue;
                }
                throw $e;
            } catch (\Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
        }
    }

    public static function migrate(): void
    {
        // Speed: once every migration file has been applied, a small stamp file lets later requests
        // skip the database check completely. A new or changed migration file changes the stamp.
        $dir = BASE_PATH . '/database/migrations';
        $files = is_dir($dir) ? (glob($dir . '/*.sql') ?: []) : [];
        $stampFile = BASE_PATH . '/storage/migrations.stamp';
        $stamp = md5(implode('|', array_map(static fn ($f) => basename($f) . ':' . filesize($f), $files)));
        if (is_file($stampFile) && trim((string) @file_get_contents($stampFile)) === $stamp) {
            return;
        }
        self::runMigrations();
        @file_put_contents($stampFile, $stamp);
    }

    private static function runMigrations(): void
    {
        $pdo = self::pdo();
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS migrations (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                migration VARCHAR(191) NOT NULL UNIQUE,
                applied_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $dir = BASE_PATH . '/database/migrations';
        if (!is_dir($dir)) {
            return;
        }

        $files = glob($dir . '/*.sql') ?: [];
        sort($files);

        $applied = $pdo->query('SELECT migration FROM migrations')->fetchAll(PDO::FETCH_COLUMN) ?: [];

        foreach ($files as $file) {
            $name = basename($file);
            if (in_array($name, $applied, true)) {
                continue;
            }
            $sql = file_get_contents($file);
            if ($sql === false || trim($sql) === '') {
                continue;
            }
            $pdo->exec($sql);
            $stmt = $pdo->prepare('INSERT INTO migrations (migration, applied_at) VALUES (?, NOW())');
            $stmt->execute([$name]);
        }
    }
}