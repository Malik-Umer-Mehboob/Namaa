<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Services\ShareLink;

/**
 * WhatsApp sending: a signed link to the document (opened by the customer without signing in)
 * and the wa.me message with that link, to the customer's or the salesman's number.
 */
final class ShareController
{
    /** Public view of a shared document: the normal printable page, without the app's buttons. */
    public function show(Request $request): void
    {
        $link = ShareLink::read($request->string('t'));
        if ($link === null) {
            http_response_code(404);
            echo '<!DOCTYPE html><meta charset="utf-8"><title>Link expired</title><p style="font-family:sans-serif;padding:40px">This link is not valid or has expired. Please ask the sender for a new one.</p>';
            exit;
        }
        $st = Database::pdo()->prepare('SELECT user_id FROM organization_users WHERE organization_id = ? ORDER BY id LIMIT 1');
        $st->execute([$link['org']]);
        $userId = (int) $st->fetchColumn();
        if ($userId === 0) {
            http_response_code(404);
            exit;
        }
        Auth::shareAs($userId, $link['org']);
        $_GET['id'] = (string) $link['id'];
        $req = Request::capture();
        $isPdf = $request->string('pdf') === '1';
        ob_start();
        match ($link['type']) {
            'quotation' => (new QuotationController())->show($req),
            'invoice' => (new InvoiceController())->show($req),
            'delivery' => (new DeliveryNoteController())->show($req),
            'cash' => (new CashVoucherController())->voucher($req),
        };
        $html = (string) ob_get_clean();
        $pdfUrl = url('/share?t=' . rawurlencode($request->string('t')) . '&pdf=1');
        $extra = '<style>.toolbar,.bar,.no-print,[data-print]{display:none!important}.share-dl{position:fixed;right:18px;bottom:18px;z-index:50;padding:12px 18px;border-radius:999px;background:#4f46e5;color:#fff;font:600 14px Inter,system-ui,sans-serif;text-decoration:none;box-shadow:0 10px 24px -8px rgba(79,70,229,.6)}@media print{.share-dl{display:none}}</style>';
        if (!$isPdf) {
            $extra .= '<a class="share-dl" href="' . e($pdfUrl) . '">Download PDF</a>';
        }
        echo str_replace('</body>', $extra . '</body>', $html);
        exit;
    }

    /** Builds the WhatsApp message for a document; a number typed here is saved to the customer / salesman. */
    public function whatsapp(Request $request): void
    {
        Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        header('Content-Type: application/json');
        $type = $request->string('type');
        $id = (int) $request->string('id');
        // Documents go to the salesman on WhatsApp; he sends them on to his customer.
        $to = 'salesman';
        $doc = $this->document($type, $id, (int) $org['id']);
        if ($doc === null) {
            echo json_encode(['ok' => false, 'error' => 'Document not found.']);
            exit;
        }
        $typed = trim($request->string('phone'));
        // A document made without a salesman: the salesman chosen in the dialog.
        $picked = (int) $request->string('salesman_id');
        if ($picked > 0 && ($s = \App\Models\Salesman::find((int) $org['id'], $picked))) {
            $doc['salesman_id'] = $picked;
            $doc['salesman_name'] = $s['name'];
            $doc['salesman_phone'] = $s['whatsapp'] ?? '';
        }
        $targetId = (int) ($doc['salesman_id'] ?? 0);
        if ($targetId === 0) {
            echo json_encode(['ok' => false, 'error' => 'Choose the salesman.']);
            exit;
        }
        if ($typed !== '' && $targetId > 0) {
            if ($to === 'salesman') {
                \App\Models\Salesman::setWhatsapp((int) $org['id'], $targetId, $typed);
            } else {
                \App\Models\Customer::setPhone((int) $org['id'], $targetId, $typed);
            }
        }
        $number = wa_number($typed !== '' ? $typed : ($to === 'salesman' ? ($doc['salesman_phone'] ?? '') : ($doc['customer_phone'] ?? '')));
        if ($number === '') {
            echo json_encode(['ok' => false, 'error' => 'Enter a WhatsApp number (e.g. 05X XXX XXXX).', 'needNumber' => true]);
            exit;
        }
        $names = org_name_lines($org);
        $company = $names['en'] !== '' ? $names['en'] : $names['ar'];
        $lines = [
            'Hello ' . ($doc['salesman_name'] ?? '') . ',',
            $doc['title'] . ' ' . $doc['number'] . (!empty($doc['customer_name']) ? ' for ' . $doc['customer_name'] : '') . ' from ' . $company . ($doc['total'] !== null ? ' · Total SAR ' . fmt_money($doc['total']) : '') . '.',
            'View / download: ' . ShareLink::make($doc['share'], $id, (int) $org['id']),
        ];
        echo json_encode(['ok' => true, 'url' => 'https://wa.me/' . $number . '?text=' . rawurlencode(implode("\n", $lines))]);
        exit;
    }

    /** Number, title, total, customer and salesman (with their WhatsApp numbers) of a document. */
    private function document(string $type, int $id, int $orgId): ?array
    {
        $pdo = Database::pdo();
        $sql = match ($type) {
            'quotation' => "SELECT q.quote_number AS number, q.doc_kind, q.quote_mode, q.total, q.customer_id, q.salesman_id FROM quotations q WHERE q.id = ? AND q.organization_id = ? AND q.deleted_at IS NULL",
            'invoice' => "SELECT COALESCE(i.invoice_number, CONCAT('Draft #', i.id)) AS number, i.document_type, i.invoice_type, i.total, i.customer_id, i.salesman_id FROM invoices i WHERE i.id = ? AND i.organization_id = ? AND i.deleted_at IS NULL",
            'delivery' => "SELECT d.note_number AS number, d.total, d.customer_id, NULL AS salesman_id FROM delivery_notes d WHERE d.id = ? AND d.organization_id = ? AND d.deleted_at IS NULL",
            'cash' => "SELECT v.voucher_number AS number, v.amount AS total, NULL AS customer_id, v.salesman_id, v.received_from FROM cash_vouchers v WHERE v.id = ? AND v.organization_id = ? AND v.deleted_at IS NULL",
            default => null,
        };
        if ($sql === null) {
            return null;
        }
        $st = $pdo->prepare($sql);
        $st->execute([$id, $orgId]);
        $d = $st->fetch();
        if (!$d) {
            return null;
        }
        $d['title'] = match ($type) {
            'quotation' => \App\Models\Quotation::KINDS[$d['doc_kind'] ?? 'quotation'][0] ?? 'Quote',
            'invoice' => ['credit_note' => 'Credit note', 'debit_note' => 'Debit note'][$d['document_type']] ?? 'Tax invoice',
            'delivery' => 'Delivery note',
            'cash' => 'Cash voucher',
        };
        $d['share'] = $type;
        $d['total'] = $d['total'] !== null ? (float) $d['total'] : null;
        if (!empty($d['customer_id'])) {
            $c = $pdo->prepare('SELECT contact_name, phone FROM customers WHERE id = ? AND organization_id = ?');
            $c->execute([(int) $d['customer_id'], $orgId]);
            if ($row = $c->fetch()) {
                $d['customer_name'] = $row['contact_name'];
                $d['customer_phone'] = $row['phone'];
            }
        } elseif (!empty($d['received_from'])) {
            $d['customer_name'] = $d['received_from'];
        }
        if (!empty($d['salesman_id'])) {
            $s = $pdo->prepare('SELECT name, whatsapp FROM salesmen WHERE id = ? AND organization_id = ?');
            $s->execute([(int) $d['salesman_id'], $orgId]);
            if ($row = $s->fetch()) {
                $d['salesman_name'] = $row['name'];
                $d['salesman_phone'] = $row['whatsapp'];
            }
        }
        return $d;
    }

    /** Data for the WhatsApp button of a document (names and numbers shown in the dialog). */
    public static function buttonData(string $type, int $id, int $orgId): array
    {
        $d = (new self())->document($type, $id, $orgId) ?? [];
        return [
            'customer' => (string) ($d['customer_name'] ?? ''), 'customerPhone' => (string) ($d['customer_phone'] ?? ''), 'hasCustomer' => !empty($d['customer_id']),
            'salesman' => (string) ($d['salesman_name'] ?? ''), 'salesmanPhone' => (string) ($d['salesman_phone'] ?? ''), 'hasSalesman' => !empty($d['salesman_id']),
            'salesmen' => !empty($d['salesman_id']) ? [] : array_map(static fn ($s) => ['id' => (int) $s['id'], 'name' => (string) $s['name'], 'phone' => (string) ($s['whatsapp'] ?? '')],
                \App\Core\Database::pdo()->query('SELECT id, name, whatsapp FROM salesmen WHERE organization_id = ' . $orgId . ' AND deleted_at IS NULL AND is_active = 1 ORDER BY name')->fetchAll()),
        ];
    }
}
