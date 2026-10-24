<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** The ZATCA side of one issued document: counter, hash, signed XML, QR and ZATCA's answer. */
final class ZatcaDocument
{
    /** Statuses shown to users. */
    public const LABELS = [
        'CLEARED' => 'Cleared',
        'REPORTED' => 'Reported',
        'PENDING' => 'Pending',
        'RETRY_REQUIRED' => 'Retry needed',
        'REJECTED' => 'Rejected',
        'FAILED' => 'Failed',
    ];

    /** Statuses that can be sent again with the same signed XML. */
    public const RETRYABLE = ['PENDING', 'RETRY_REQUIRED'];

    public static function forInvoice(int $organizationId, int $invoiceId): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM zatca_documents WHERE organization_id = ? AND invoice_id = ? LIMIT 1');
        $stmt->execute([$organizationId, $invoiceId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** Status per invoice for a list page: [invoice_id => status]. */
    public static function statuses(int $organizationId, array $invoiceIds): array
    {
        $ids = array_values(array_filter(array_map('intval', $invoiceIds)));
        if ($ids === []) {
            return [];
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $stmt = Database::pdo()->prepare("SELECT invoice_id, status, environment FROM zatca_documents WHERE organization_id = ? AND invoice_id IN ($in)");
        $stmt->execute(array_merge([$organizationId], $ids));
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[(int) $row['invoice_id']] = $row;
        }
        return $out;
    }

    public static function update(int $id, array $fields): void
    {
        $allowed = ['status', 'attempts', 'last_http', 'messages', 'submitted_at', 'cleared_xml'];
        $sets = [];
        $params = [];
        foreach ($fields as $col => $val) {
            if (!in_array($col, $allowed, true)) {
                throw new \InvalidArgumentException('Unknown field ' . $col);
            }
            $sets[] = $col . ' = ?';
            $params[] = $val;
        }
        $params[] = $id;
        Database::pdo()->prepare('UPDATE zatca_documents SET ' . implode(', ', $sets) . ', updated_at = NOW() WHERE id = ?')->execute($params);
    }

    /** Documents waiting to be sent (for the retry job). */
    public static function waiting(int $limit = 50): array
    {
        $stmt = Database::pdo()->prepare(
            "SELECT * FROM zatca_documents WHERE status IN ('PENDING', 'RETRY_REQUIRED') AND attempts < 30 ORDER BY id LIMIT " . (int) $limit
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** The QR text inside a (cleared) XML document. */
    public static function qrFromXml(?string $xml): ?string
    {
        if ($xml && preg_match('#<cbc:ID>QR</cbc:ID>\s*<cac:Attachment>\s*<cbc:EmbeddedDocumentBinaryObject[^>]*>([^<]+)</#', $xml, $m)) {
            return trim($m[1]);
        }
        return null;
    }
}
