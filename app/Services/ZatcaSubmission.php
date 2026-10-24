<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Crypto;
use App\Core\Database;
use App\Models\Invoice;
use App\Models\ZatcaDevice;
use App\Models\ZatcaDocument;

/**
 * Sends issued documents to ZATCA.
 *  - prepare(): takes the next counter (ICV) and previous hash (PIH) of the device under a row lock,
 *    builds and signs the XML, and saves it together with the new chain position (one transaction).
 *  - submit(): sends the saved XML (same UUID, same hash) and records ZATCA's answer.
 * Standard documents go to clearance, simplified ones to reporting. In the Developer Portal sandbox,
 * where ZATCA hands out a shared sample production certificate, documents are checked through the
 * compliance endpoint with this device's own certificate instead.
 */
final class ZatcaSubmission
{
    /**
     * Called right after an invoice/note is issued.
     *
     * @return array{sent:bool,status:?string,message:string}
     */
    public static function afterIssue(array $org, int $invoiceId): array
    {
        $device = ZatcaDevice::active((int) $org['id']);
        if (!$device || $device['status'] !== 'connected') {
            return ['sent' => false, 'status' => null, 'message' => 'ZATCA is not connected, so it was not sent to ZATCA.'];
        }
        $prepared = self::prepare($org, $device, $invoiceId);
        if (!$prepared['ok']) {
            return ['sent' => false, 'status' => 'FAILED', 'message' => 'ZATCA XML could not be prepared: ' . $prepared['error']];
        }
        return self::submit($org, $prepared['doc']);
    }

    /** Sends a document again (pending, timed out, or failed before signing). */
    public static function retry(array $org, int $invoiceId): array
    {
        $doc = ZatcaDocument::forInvoice((int) $org['id'], $invoiceId);
        if ($doc && $doc['status'] === 'FAILED') {
            $device = ZatcaDevice::active((int) $org['id']);
            if (!$device || $device['status'] !== 'connected') {
                return ['sent' => false, 'status' => 'FAILED', 'message' => 'ZATCA is not connected.'];
            }
            Database::pdo()->prepare('DELETE FROM zatca_documents WHERE id = ? AND status = \'FAILED\'')->execute([(int) $doc['id']]);
            return self::afterIssue($org, $invoiceId);
        }
        if (!$doc || !in_array($doc['status'], ZatcaDocument::RETRYABLE, true)) {
            return ['sent' => false, 'status' => $doc['status'] ?? null, 'message' => 'Nothing to send again.'];
        }
        return self::submit($org, $doc);
    }

    /** @return array{ok:bool,doc?:array,error?:string} */
    public static function prepare(array $org, array $device, int $invoiceId): array
    {
        $invoice = Invoice::find((int) $org['id'], $invoiceId);
        if (!$invoice || !Invoice::isIssued($invoice)) {
            return ['ok' => false, 'error' => 'Document not found or not issued.'];
        }
        $which = $device['environment'] === 'sandbox' ? 'compliance' : 'production';

        try {
            $doc = Database::transaction(static function (\PDO $pdo) use ($org, $device, $invoice, $which): array {
                // Idempotent: a document is prepared only once.
                $existing = ZatcaDocument::forInvoice((int) $org['id'], (int) $invoice['id']);
                if ($existing) {
                    return $existing;
                }
                // Lock the device row so two users issuing at the same time get different counters.
                $stmt = $pdo->prepare('SELECT * FROM zatca_devices WHERE id = ? FOR UPDATE');
                $stmt->execute([(int) $device['id']]);
                $locked = $stmt->fetch();
                $icv = (int) $locked['icv_counter'] + 1;
                $pih = $locked['last_invoice_hash'] ?: ZatcaXml::INITIAL_PIH;

                $signed = ZatcaDocuments::sign($org, $locked, $invoice, $icv, $pih, $which);

                $pdo->prepare(
                    'INSERT INTO zatca_documents
                        (organization_id, invoice_id, device_id, environment, uuid, icv, invoice_hash, pih, qr, signed_xml, status, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'PENDING\', NOW(), NOW())'
                )->execute([(int) $org['id'], (int) $invoice['id'], (int) $locked['id'], $locked['environment'],
                    $signed['uuid'], $icv, $signed['hash'], $pih, $signed['qr'], $signed['xml']]);
                $pdo->prepare('UPDATE zatca_devices SET icv_counter = ?, last_invoice_hash = ?, updated_at = NOW() WHERE id = ?')
                    ->execute([$icv, $signed['hash'], (int) $locked['id']]);

                return ZatcaDocument::forInvoice((int) $org['id'], (int) $invoice['id']);
            });
        } catch (\Throwable $e) {
            // Nothing was taken from the chain; record the failure so it can be retried.
            Database::pdo()->prepare(
                'INSERT INTO zatca_documents (organization_id, invoice_id, device_id, environment, status, messages, created_at, updated_at)
                 VALUES (?, ?, ?, ?, \'FAILED\', ?, NOW(), NOW())
                 ON DUPLICATE KEY UPDATE messages = VALUES(messages), updated_at = NOW()'
            )->execute([(int) $org['id'], (int) $invoice['id'], (int) $device['id'], $device['environment'],
                json_encode(['errors' => [$e->getMessage()]], JSON_UNESCAPED_UNICODE)]);
            ZatcaDevice::log((int) $org['id'], (int) $device['id'], 'document_failed', null, $invoice['invoice_number'] . ': ' . $e->getMessage());
            return ['ok' => false, 'error' => $e->getMessage()];
        }
        return ['ok' => true, 'doc' => $doc];
    }

    /**
     * Sends the saved signed XML and stores the result.
     *
     * @return array{sent:bool,status:?string,message:string}
     */
    public static function submit(array $org, array $doc): array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM zatca_devices WHERE id = ? AND organization_id = ?');
        $stmt->execute([(int) $doc['device_id'], (int) $org['id']]);
        $device = $stmt->fetch();
        if (!$device) {
            return ['sent' => false, 'status' => $doc['status'], 'message' => 'The ZATCA device of this document no longer exists.'];
        }
        $env = (string) $doc['environment'];
        $standard = str_contains((string) $doc['signed_xml'], 'name="0100000"');

        try {
            if ($env === 'sandbox') {
                $token = Crypto::decrypt($device['compliance_token_enc']);
                $secret = Crypto::decrypt($device['compliance_secret_enc']);
                $res = ZatcaApi::complianceInvoice($env, (string) $token, (string) $secret, $doc['invoice_hash'], $doc['uuid'], $doc['signed_xml']);
            } else {
                $token = Crypto::decrypt($device['production_token_enc']);
                $secret = Crypto::decrypt($device['production_secret_enc']);
                $res = $standard
                    ? ZatcaApi::clearance($env, (string) $token, (string) $secret, $doc['invoice_hash'], $doc['uuid'], $doc['signed_xml'])
                    : ZatcaApi::reporting($env, (string) $token, (string) $secret, $doc['invoice_hash'], $doc['uuid'], $doc['signed_xml']);
                // 303: clearance is switched off by ZATCA; the document is reported instead.
                if ($standard && $res['status'] === 303) {
                    $res = ZatcaApi::reporting($env, (string) $token, (string) $secret, $doc['invoice_hash'], $doc['uuid'], $doc['signed_xml']);
                }
            }
        } catch (\Throwable $e) {
            $res = ['ok' => false, 'status' => 0, 'body' => null, 'error' => $e->getMessage(), 'sent' => false];
        }

        [$status, $messages] = self::classify($res, $standard);
        $fields = [
            'status' => $status,
            'attempts' => (int) $doc['attempts'] + 1,
            'last_http' => $res['status'] ?: null,
            'messages' => json_encode($messages, JSON_UNESCAPED_UNICODE),
            'submitted_at' => date('Y-m-d H:i:s'),
        ];
        if (!empty($res['body']['clearedInvoice'])) {
            $fields['cleared_xml'] = (string) base64_decode((string) $res['body']['clearedInvoice']);
        }
        ZatcaDocument::update((int) $doc['id'], $fields);

        $number = (string) Database::pdo()->query('SELECT invoice_number FROM invoices WHERE id = ' . (int) $doc['invoice_id'])->fetchColumn();
        ZatcaDevice::log((int) $org['id'], (int) $device['id'], 'document_' . strtolower($status), $res['status'] ?: null,
            $number . ' (ICV ' . $doc['icv'] . '): ' . $status . ($messages['errors'] ? ' | ' . implode(' | ', $messages['errors']) : '')
            . ($messages['warnings'] ? ' | warnings: ' . implode(' | ', $messages['warnings']) : ''));

        return ['sent' => in_array($status, ['CLEARED', 'REPORTED'], true), 'status' => $status, 'message' => self::sentence($status, $messages)];
    }

    /** ZATCA's answer → our status. Warnings never turn into a rejection. */
    private static function classify(array $res, bool $standard): array
    {
        $body = $res['body'] ?? [];
        $messages = ['errors' => [], 'warnings' => []];
        foreach ((array) ($body['validationResults']['errorMessages'] ?? []) as $m) {
            $messages['errors'][] = trim(($m['code'] ?? '') . ': ' . ($m['message'] ?? ''));
        }
        foreach ((array) ($body['validationResults']['warningMessages'] ?? []) as $m) {
            $messages['warnings'][] = trim(($m['code'] ?? '') . ': ' . ($m['message'] ?? ''));
        }
        $state = (string) ($body['clearanceStatus'] ?? $body['reportingStatus'] ?? '');

        if ($res['status'] === 200 || $res['status'] === 202) {
            if ($state === 'CLEARED' || $state === 'REPORTED') {
                return [$state, $messages];
            }
            return ['REJECTED', $messages];
        }
        if ($res['status'] === 400 || $res['status'] === 409) {
            $text = strtolower(implode(' ', $messages['errors']) . ' ' . (string) ($res['error'] ?? ''));
            if (str_contains($text, 'duplicate') || str_contains($text, 'already')) {
                // ZATCA already has this exact document (an earlier attempt got through).
                $messages['warnings'][] = 'ZATCA reports this document was already received.';
                return [$standard ? 'CLEARED' : 'REPORTED', $messages];
            }
            if (!$messages['errors'] && !empty($res['error'])) {
                $messages['errors'][] = (string) $res['error'];
            }
            return ['REJECTED', $messages];
        }
        if ($res['status'] === 0 && empty($res['sent'])) {
            $messages['errors'][] = (string) ($res['error'] ?? 'Not sent.');
            return ['PENDING', $messages]; // surely not received: safe to send later
        }
        $messages['errors'][] = (string) ($res['error'] ?? ('HTTP ' . $res['status']));
        return ['RETRY_REQUIRED', $messages]; // timeout, 401, 429, 5xx: unknown or temporary
    }

    private static function sentence(string $status, array $m): string
    {
        $w = $m['warnings'] ? ' (' . count($m['warnings']) . ' warning' . (count($m['warnings']) > 1 ? 's' : '') . ')' : '';
        return match ($status) {
            'CLEARED' => 'Cleared by ZATCA' . $w . '.',
            'REPORTED' => 'Reported to ZATCA' . $w . '.',
            'PENDING' => 'Not sent to ZATCA yet (no connection). It will be sent again.',
            'RETRY_REQUIRED' => 'ZATCA did not confirm it (' . ($m['errors'][0] ?? 'no answer') . '). Use “Send to ZATCA again”.',
            'REJECTED' => 'Rejected by ZATCA: ' . ($m['errors'][0] ?? 'see details') . '.',
            default => 'ZATCA status: ' . $status . '.',
        };
    }
}
