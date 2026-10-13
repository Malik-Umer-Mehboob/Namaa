<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class User
{
    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByEmail(string $email): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([mb_strtolower($email)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByUsername(string $username): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByLogin(string $login): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE email = ? OR username = ? LIMIT 1');
        $loginLower = mb_strtolower(trim($login));
        $stmt->execute([$loginLower, trim($login)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function emailExists(string $email, ?int $exceptId = null): bool
    {
        $sql = 'SELECT id FROM users WHERE email = ?';
        $params = [mb_strtolower($email)];
        if ($exceptId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptId;
        }
        $stmt = Database::pdo()->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    public static function create(array $data): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO users (contact_person_name, username, email, mobile_number, password_hash, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, NOW(), NOW())'
        );
        $stmt->execute([
            $data['contact_person_name'],
            $data['username'],
            mb_strtolower($data['email']),
            $data['mobile_number'],
            $data['password_hash'],
        ]);
        return (int) Database::pdo()->lastInsertId();
    }

    public static function updateProfile(int $id, string $name): void
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE users SET contact_person_name = ?, updated_at = NOW() WHERE id = ?'
        );
        $stmt->execute([$name, $id]);
    }

    public static function updatePassword(int $id, string $hash): void
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?'
        );
        $stmt->execute([$hash, $id]);
    }

    public static function markLogin(int $id): void
    {
        $stmt = Database::pdo()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?');
        $stmt->execute([$id]);
    }

    public static function uniqueUsername(string $base): string
    {
        $base = strtolower($base);
        $base = preg_replace('/[^a-z0-9._]/', '', $base) ?: 'user';
        $base = substr($base, 0, 60);
        $candidate = $base;
        $n = 0;
        while (self::findByUsername($candidate) !== null) {
            $n++;
            $candidate = $base . $n;
        }
        return $candidate;
    }
}
