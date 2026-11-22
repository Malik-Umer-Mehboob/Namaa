<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Services\CounterService;

/** Receipt memo books issued to salesmen, and the lookup of any page number. */
final class MemoBook
{
    public const CAPACITIES = [50, 100];

    /** A page number shown with leading zeros, e.g. 17 → "0017". */
    public static function page(int $n, int $digits = 4): string
    {
        return str_pad((string) $n, max(1, $digits), '0', STR_PAD_LEFT);
    }

    public static function all(int $organizationId, string $search = ''): array
    {
        $sql = 'SELECT * FROM memo_books WHERE organization_id = ? AND deleted_at IS NULL';
        $params = [$organizationId];
        if ($search !== '') {
            $sql .= ' AND (book_number LIKE ? OR salesman_name LIKE ? OR voucher_number LIKE ?)';
            $like = '%' . addcslashes($search, '%_\\') . '%';
            array_push($params, $like, $like, $like);
        }
        $stmt = Database::pdo()->prepare($sql . ' ORDER BY id DESC LIMIT 300');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function find(int $organizationId, int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM memo_books WHERE id = ? AND organization_id = ? AND deleted_at IS NULL');
        $stmt->execute([$id, $organizationId]);
        return $stmt->fetch() ?: null;
    }

    /** The book that contains a page number (or a book number typed in the search). */
    public static function track(int $organizationId, string $query): ?array
    {
        $q = trim($query);
        if ($q === '') {
            return null;
        }
        $pdo = Database::pdo();
        if (ctype_digit($q)) {
            $stmt = $pdo->prepare('SELECT * FROM memo_books WHERE organization_id = ? AND deleted_at IS NULL AND ? BETWEEN start_page AND end_page ORDER BY id DESC LIMIT 1');
            $stmt->execute([$organizationId, (int) $q]);
            if ($row = $stmt->fetch()) {
                return $row;
            }
        }
        $stmt = $pdo->prepare('SELECT * FROM memo_books WHERE organization_id = ? AND deleted_at IS NULL AND book_number = ? LIMIT 1');
        $stmt->execute([$organizationId, $q]);
        return $stmt->fetch() ?: null;
    }

    /** Checks and saves a new book. @return array{ok:bool, errors:array, id?:int} */
    public static function issue(int $organizationId, int $userId, array $in): array
    {
        return self::save($organizationId, $userId, $in, null);
    }

    /** Corrects an issued book (wrong salesman, number or pages). */
    public static function update(int $organizationId, int $userId, int $id, array $in): array
    {
        $book = self::find($organizationId, $id);
        if (!$book) {
            return ['ok' => false, 'errors' => ['book_number' => 'Book not found.']];
        }
        return self::save($organizationId, $userId, $in, $book);
    }

    private static function save(int $organizationId, int $userId, array $in, ?array $existing): array
    {
        $errors = [];
        $sid = (int) ($in['salesman_id'] ?? 0);
        // A corrected book may keep its salesman even if he was deactivated since.
        $salesman = $sid > 0 ? (Salesman::findActive($organizationId, $sid) ?: ($existing && (int) $existing['salesman_id'] === $sid ? Salesman::find($organizationId, $sid) : null)) : null;
        if (!$salesman) {
            $errors['salesman_id'] = 'Choose the salesman.';
        }
        $whatsapp = preg_replace('/[^\d+]/', '', (string) ($in['whatsapp'] ?? '')) ?? '';
        if ($whatsapp !== '' && !preg_match('/^\+?\d{8,15}$/', $whatsapp)) {
            $errors['whatsapp'] = 'Enter a valid WhatsApp number (8 to 15 digits).';
        }
        $book = trim((string) ($in['book_number'] ?? ''));
        if ($book === '' || !preg_match('/^[A-Za-z0-9\-\/]{1,30}$/', $book)) {
            $errors['book_number'] = 'Enter the book number (letters, digits, - or /).';
        }
        $capacity = (int) ($in['capacity'] ?? 0);
        if (!in_array($capacity, self::CAPACITIES, true)) {
            $errors['capacity'] = 'Choose 50 or 100 pages.';
        }
        $startRaw = trim((string) ($in['start_page'] ?? ''));
        if ($startRaw === '' || !ctype_digit($startRaw) || strlen($startRaw) > 9 || (int) $startRaw < 1) {
            $errors['start_page'] = 'Enter the starting page number (digits only).';
        }
        if ($errors) {
            return ['ok' => false, 'errors' => $errors];
        }
        $start = (int) $startRaw;
        $end = $start + $capacity - 1;
        $digits = max(4, strlen($startRaw), strlen((string) $end));
        $pdo = Database::pdo();
        $dup = $pdo->prepare('SELECT book_number FROM memo_books WHERE organization_id = ? AND deleted_at IS NULL AND id <> ? AND (book_number = ? OR (start_page <= ? AND end_page >= ?)) LIMIT 1');
        $dup->execute([$organizationId, $existing ? (int) $existing['id'] : 0, $book, $end, $start]);
        if ($other = $dup->fetchColumn()) {
            $msg = (string) $other === $book ? 'This book number is already issued.' : 'These pages overlap book ' . $other . '.';
            return ['ok' => false, 'errors' => [(string) $other === $book ? 'book_number' : 'start_page' => $msg]];
        }
        if ($existing) {
            $pdo->prepare('UPDATE memo_books SET salesman_id = ?, salesman_name = ?, whatsapp = ?, book_number = ?, capacity = ?, start_page = ?, end_page = ?,
                    page_digits = ?, updated_at = NOW() WHERE id = ? AND organization_id = ?')
                ->execute([(int) $salesman['id'], (string) $salesman['name'], $whatsapp ?: null, $book, $capacity, $start, $end, $digits, (int) $existing['id'], $organizationId]);
            return ['ok' => true, 'errors' => [], 'id' => (int) $existing['id']];
        }
        $pdo->beginTransaction();
        try {
            $voucher = 'MV-' . str_pad((string) CounterService::next($organizationId, 'memo_voucher', 1), 6, '0', STR_PAD_LEFT);
            $pdo->prepare('INSERT INTO memo_books (organization_id, voucher_number, salesman_id, salesman_name, whatsapp, book_number, capacity,
                    start_page, end_page, page_digits, issued_on, created_by, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), ?, NOW(), NOW())')
                ->execute([$organizationId, $voucher, (int) $salesman['id'], (string) $salesman['name'], $whatsapp ?: null, $book, $capacity,
                    $start, $end, $digits, $userId]);
            $id = (int) $pdo->lastInsertId();
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        return ['ok' => true, 'errors' => [], 'id' => $id];
    }

    public static function delete(int $organizationId, int $id): void
    {
        Database::pdo()->prepare('UPDATE memo_books SET deleted_at = NOW() WHERE id = ? AND organization_id = ?')->execute([$id, $organizationId]);
    }
}
