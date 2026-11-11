<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\DeliveryNote;
use App\Models\Invoice;
use App\Models\Quotation;

/** Delivery notes: list (with side panel), create (blank or from a quotation / invoice), edit, print / PDF. */
final class DeliveryNoteController
{
    public function index(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $search = mb_substr($request->string('q'), 0, 100);
        $page = max(1, (int) $request->string('page', '1'));
        $result = DeliveryNote::paginate((int) $org['id'], $search, $page);
        View::render('delivery/index', [
            'title' => 'Delivery notes',
            'user' => $user,
            'organization' => $org,
            'notes' => $result['rows'],
            'total' => $result['total'],
            'page' => $page,
            'pages' => max(1, (int) ceil($result['total'] / DeliveryNote::PER_PAGE)),
            'search' => $search,
            'open' => (int) $request->string('open') > 0 ? DeliveryNote::find((int) $org['id'], (int) $request->string('open')) : null,
            'breadcrumbs' => [['label' => 'Dashboard', 'href' => url('/dashboard')], ['label' => 'Delivery notes']],
        ]);
    }

    public function create(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $note = ['note_date' => date('Y-m-d'), 'show_prices' => 1, 'items' => [], 'customer_id' => '', 'reference' => '', 'notes' => ''];
        $from = $request->string('from');
        $sourceId = (int) $request->string('id');
        if ($from === 'quotation' && $sourceId > 0 && ($q = Quotation::find((int) $org['id'], $sourceId, true))) {
            $note = array_merge($note, ['customer_id' => (string) $q['customer_id'], 'reference' => (string) ($q['salesman_name'] ?? ''),
                'notes' => self::plain((string) ($q['notes'] ?? '')), 'items' => DeliveryNote::linesFrom($q),
                'source_type' => 'quotation', 'source_id' => (int) $q['id'], 'source_number' => (string) $q['quote_number'], 'project_name' => (string) ($q['project_name'] ?? '')]);
        } elseif ($from === 'invoice' && $sourceId > 0 && ($inv = Invoice::find((int) $org['id'], $sourceId))) {
            $note = array_merge($note, ['customer_id' => (string) $inv['customer_id'], 'reference' => (string) ($inv['salesman_name'] ?? ''),
                'notes' => self::plain((string) ($inv['notes'] ?? '')), 'items' => DeliveryNote::linesFrom($inv),
                'source_type' => 'invoice', 'source_id' => (int) $inv['id'], 'source_number' => Invoice::label($inv), 'project_name' => (string) ($inv['project_name'] ?? '')]);
        }
        $this->renderForm($user, $org, $note, false);
    }

    public function edit(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $note = $this->found((int) $org['id'], (int) $request->string('id'));
        $note['items'] = array_map(static fn (array $it): array => [
            'description' => $it['description'], 'quantity' => $it['quantity'],
            'unit_price' => $it['unit_price'] !== null ? number_format((float) $it['unit_price'], 2, '.', '') : '',
            'vat_rate' => $it['vat_rate'] !== null ? (string) (int) $it['vat_rate'] : '15',
        ], $note['items']);
        $this->renderForm($user, $org, $note, true);
    }

    public function store(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        [$h, $items] = $this->validated($request, (int) $org['id'], '/delivery-notes/create');
        $h['source_type'] = in_array($request->string('source_type'), ['quotation', 'invoice'], true) ? $request->string('source_type') : null;
        $h['source_id'] = (int) $request->string('source_id') ?: null;
        $h['source_number'] = mb_substr($request->string('source_number'), 0, 30) ?: null;
        $id = DeliveryNote::create((int) $org['id'], (int) $user['id'], $h, $items);
        $saved = DeliveryNote::find((int) $org['id'], $id);
        AuditLog::record((int) $org['id'], (int) $user['id'], 'delivery_note.created', ['id' => $id], $request->ip);
        Session::toast('success', 'Delivery note ' . ($saved['note_number'] ?? '') . ' saved.');
        redirect('/delivery-notes?open=' . $id);
    }

    public function update(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $id = (int) $request->string('id');
        $existing = $this->found((int) $org['id'], $id);
        [$h, $items] = $this->validated($request, (int) $org['id'], '/delivery-notes/edit?id=' . $id);
        DeliveryNote::update((int) $org['id'], $id, $h, $items);
        AuditLog::record((int) $org['id'], (int) $user['id'], 'delivery_note.updated', ['id' => $id], $request->ip);
        Session::toast('success', 'Delivery note ' . $existing['note_number'] . ' updated.');
        redirect('/delivery-notes?open=' . $id);
    }

    public function delete(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $id = (int) $request->string('id');
        if (DeliveryNote::delete((int) $org['id'], $id)) {
            AuditLog::record((int) $org['id'], (int) $user['id'], 'delivery_note.deleted', ['id' => $id], $request->ip);
            Session::toast('success', 'Delivery note deleted.');
        }
        redirect('/delivery-notes');
    }

    /** Printable delivery note. ?embed=1 side panel, ?print=1 print dialog, ?pdf=1 downloads a PDF. */
    public function show(Request $request): void
    {
        Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $note = $this->found((int) $org['id'], (int) $request->string('id'));
        View::render('delivery/print', [
            'organization' => $org,
            'note' => $note,
            'embed' => $request->string('embed') === '1',
            'autoPrint' => $request->string('print') === '1',
            'pdfMode' => $request->string('pdf') === '1',
        ], null);
    }

    private function renderForm(array $user, array $org, array $note, bool $isEdit): void
    {
        View::render('delivery/form', [
            'title' => $isEdit ? 'Edit delivery note' : 'Create delivery note',
            'user' => $user,
            'organization' => $org,
            'note' => $note,
            'isEdit' => $isEdit,
            'nextNumber' => $isEdit ? (string) $note['note_number'] : DeliveryNote::nextNumberPreview((int) $org['id']),
            'customerOptions' => Customer::options((int) $org['id'], (int) ($note['customer_id'] ?? 0) ?: null),
            'breadcrumbs' => [['label' => 'Delivery notes', 'href' => url('/delivery-notes')], ['label' => $isEdit ? 'Edit' : 'Create']],
        ]);
    }

    private function found(int $organizationId, int $id): array
    {
        $note = DeliveryNote::find($organizationId, $id);
        if (!$note) {
            Session::toast('error', 'Delivery note not found.');
            redirect('/delivery-notes');
        }
        return $note;
    }

    /** @return array{0: array, 1: array} */
    private function validated(Request $request, int $organizationId, string $back): array
    {
        $errors = [];
        $showPrices = $request->string('show_prices') === '0' ? 0 : 1;
        $customerId = (int) $request->string('customer_id');
        if ($customerId <= 0 || !Customer::find($organizationId, $customerId)) {
            $errors['customer_id'] = 'Choose the customer.';
        }
        $date = $request->string('note_date');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || strtotime($date) === false) {
            $errors['note_date'] = 'Pick the date.';
        }
        $items = [];
        $sub = 0.0;
        $vat = 0.0;
        $raw = $request->input('items', []);
        foreach (is_array($raw) ? $raw : [] as $idx => $row) {
            $d = trim((string) ($row['description'] ?? ''));
            $q = trim((string) ($row['quantity'] ?? ''));
            $p = trim(str_replace(',', '', (string) ($row['unit_price'] ?? '')));
            $r = (string) ($row['vat_rate'] ?? '15');
            if ($d === '' && $q === '' && $p === '') {
                continue;
            }
            if ($d === '') {
                $errors["items.$idx.description"] = 'Description is required.';
            }
            if ($q === '') {
                $errors["items.$idx.quantity"] = 'Quantity is required.';
            }
            $price = null;
            $rate = null;
            $taxable = 0.0;
            $lineVat = 0.0;
            if ($showPrices) {
                if ($p !== '' && !preg_match('/^\d{1,10}(\.\d{1,2})?$/', $p)) {
                    $errors["items.$idx.unit_price"] = 'Enter a valid price.';
                }
                $price = $p === '' ? 0.0 : (float) $p;
                $rate = in_array($r, ['0', '15'], true) ? (float) $r : 15.0;
                $qtyNum = is_numeric($q) ? (float) $q : 1.0;
                $taxable = round($qtyNum * $price, 2);
                $lineVat = round($taxable * $rate / 100, 2);
            }
            $sub += $taxable;
            $vat += $lineVat;
            $items[] = ['description' => mb_substr($d, 0, 1000), 'quantity' => mb_substr($q, 0, 50), 'unit_price' => $price, 'vat_rate' => $rate,
                'taxable_amount' => $taxable, 'vat_amount' => $lineVat, 'line_total' => round($taxable + $lineVat, 2)];
        }
        if (!$items) {
            $errors['items'] = 'Add at least one line.';
        }
        if ($errors) {
            Session::flashErrors($errors, $_POST);
            Session::toast('error', 'Please fill in the highlighted fields.');
            redirect($back);
        }
        return [[
            'show_prices' => $showPrices,
            'customer_id' => $customerId,
            'note_date' => $date,
            'reference' => mb_substr(trim($request->string('reference')), 0, 150) ?: null,
            'project_name' => mb_substr(trim($request->string('project_name')), 0, 191) ?: null,
            'notes' => mb_substr(trim(str_replace("\r\n", "\n", (string) $request->input('notes', ''))), 0, 5000) ?: null,
            'subtotal' => round($sub, 2),
            'vat_total' => round($vat, 2),
            'total' => round($sub + $vat, 2),
        ], $items];
    }

    /** Notes of a quotation / invoice (rich text) as plain lines for the delivery note. */
    private static function plain(string $html): string
    {
        $text = preg_replace('/<(br|\/p|\/div|\/li)\b[^>]*>/i', "\n", $html) ?? $html;
        return trim(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
}
