<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Services\CounterService;

/** Open letters: free text printed on the company's letterhead (A4). */
final class Letter
{
    public static function all(int $organizationId, string $search = ''): array
    {
        $sql = 'SELECT id, letter_number, letter_date, subject, recipient, updated_at FROM letters WHERE organization_id = ? AND deleted_at IS NULL';
        $params = [$organizationId];
        if ($search !== '') {
            $sql .= ' AND (letter_number LIKE ? OR subject LIKE ? OR recipient LIKE ?)';
            $like = '%' . addcslashes($search, '%_\\') . '%';
            array_push($params, $like, $like, $like);
        }
        $st = Database::pdo()->prepare($sql . ' ORDER BY id DESC LIMIT 300');
        $st->execute($params);
        return $st->fetchAll();
    }

    public static function find(int $organizationId, int $id): ?array
    {
        $st = Database::pdo()->prepare('SELECT * FROM letters WHERE id = ? AND organization_id = ? AND deleted_at IS NULL');
        $st->execute([$id, $organizationId]);
        return $st->fetch() ?: null;
    }

    public static function save(int $organizationId, int $userId, array $in, ?array $existing): array
    {
        $e = [];
        $date = (string) ($in['letter_date'] ?? '');
        if (!\DateTime::createFromFormat('!Y-m-d', $date)) {
            $e['letter_date'] = 'Choose the date.';
        }
        $subject = mb_substr(trim((string) ($in['subject'] ?? '')), 0, 255);
        if ($subject === '') {
            $e['subject'] = 'Enter a subject.';
        }
        $recipient = mb_substr(trim((string) ($in['recipient'] ?? '')), 0, 255);
        $body = \App\Core\ContractHtml::sanitize((string) ($in['body'] ?? ''));
        if (\App\Core\ContractHtml::textLength($body) === 0) {
            $e['body'] = 'Write the letter.';
        }
        if ($e) {
            return ['ok' => false, 'errors' => $e];
        }
        $pdo = Database::pdo();
        if ($existing) {
            $pdo->prepare('UPDATE letters SET letter_date = ?, subject = ?, recipient = ?, body = ?, updated_at = NOW() WHERE id = ? AND organization_id = ?')
                ->execute([$date, $subject, $recipient !== '' ? $recipient : null, $body, (int) $existing['id'], $organizationId]);
            return ['ok' => true, 'errors' => [], 'id' => (int) $existing['id']];
        }
        $number = 'LTR-' . str_pad((string) CounterService::next($organizationId, 'letter', 1), 6, '0', STR_PAD_LEFT);
        $pdo->prepare('INSERT INTO letters (organization_id, letter_number, letter_date, subject, recipient, body, created_by, created_at, updated_at)
                       VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())')
            ->execute([$organizationId, $number, $date, $subject, $recipient !== '' ? $recipient : null, $body, $userId]);
        return ['ok' => true, 'errors' => [], 'id' => (int) $pdo->lastInsertId()];
    }
}
