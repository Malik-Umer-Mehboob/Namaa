<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Quotation;
use App\Models\Salesman;
use App\Services\CustomerService;
use App\Services\OrganizationService;
use App\Services\QuotationService;

final class QuotationController
{
    public function index(Request $request): void
    {
        $this->listing($request, 'quotation');
    }

    /** Purchase orders made from Mode 1 quotations. */
    public function purchaseOrders(Request $request): void
    {
        $this->listing($request, 'purchase_order');
    }

    /** Proforma invoices made from Mode 1 quotations (no ZATCA QR). */
    public function proformas(Request $request): void
    {
        $this->listing($request, 'proforma');
    }

    /** Quotation → purchase order / proforma invoice (Mode 1 only). */
    public function convert(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $id = (int) $request->string('id');
        $kind = $request->string('kind');
        $copy = Quotation::convertTo((int) $org['id'], $id, $kind);
        if (!$copy) {
            Session::toast('error', 'Only a Mode 1 quotation can be converted.');
            redirect('/quotations');
        }
        AuditLog::record((int) $org['id'], (int) $user['id'], 'quotation.converted', ['from' => $id, 'to' => $copy['id'], 'kind' => $kind], $request->ip);
        Session::toast('success', ($kind === 'proforma' ? 'Proforma invoice ' : 'Purchase order ') . $copy['number'] . ' created from the quotation.');
        redirect(self::kindPath($kind) . '?open=' . (int) $copy['id']);
    }

    public static function kindPath(string $kind): string
    {
        return ['purchase_order' => '/purchase-orders', 'proforma' => '/proforma-invoices'][$kind] ?? '/quotations';
    }

    private function listing(Request $request, string $kind): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $mode = $kind === 'quotation' ? $this->mode($request) : 1;
        $search = mb_substr($request->string('q'), 0, 100);
        $salesmanId = (int) $request->string('salesman');
        $page = max(1, (int) $request->string('page', '1'));

        $result = Quotation::paginate((int) $org['id'], $mode, $search, $salesmanId, $page, $kind);
        $pages = max(1, (int) ceil($result['total'] / Quotation::PER_PAGE));
        if ($page > $pages) {
            $page = $pages;
            $result = Quotation::paginate((int) $org['id'], $mode, $search, $salesmanId, $page, $kind);
        }
        $kindTitle = ['purchase_order' => 'Purchase orders', 'proforma' => 'Proforma invoices'][$kind] ?? ($mode > 1 ? 'Quotations (Mode ' . $mode . ')' : 'Quotations');

        View::render('quotations/index', [
            'title' => $kindTitle,
            'kind' => $kind,
            'user' => $user,
            'organization' => $org,
            'displayName' => OrganizationService::displayName($org),
            'quotations' => $result['rows'],
            'newId' => (int) $request->string('new'),
            'total' => $result['total'],
            'page' => $page,
            'pages' => $pages,
            'search' => $search,
            'salesmanId' => $salesmanId,
            'salesmen' => Salesman::options((int) $org['id']),
            'mode' => $mode,
            // A quotation opened next to the list (?open=ID).
            'open' => (int) $request->string('open') > 0 ? Quotation::find((int) $org['id'], (int) $request->string('open')) : null,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'href' => url('/dashboard')],
                ['label' => $kindTitle],
            ],
        ]);
    }

    public function create(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $mode = $this->mode($request);
        $emptyLine = $mode > 1
            ? ['description' => '', 'quantity' => '', 'unit_price' => '', 'vat_rate' => '']
            : ['description' => '', 'quantity' => '1', 'unit_price' => '', 'vat_rate' => '15'];

        $this->renderForm($user, $org, [
            'title' => $mode > 1 ? 'Create quotation (Mode ' . $mode . ')' : 'Create quotation',
            'quotation' => [
                'quote_mode' => $mode,
                'customer_id' => '',
                'salesman_id' => '',
                'quote_date' => date('Y-m-d'),
                'expiry_date' => date('Y-m-d', strtotime('+' . QuotationService::DEFAULT_VALID_DAYS . ' days')),
                'project_name' => '',
                'notes' => '',
                'vat_enabled' => 1,
                'items' => [$emptyLine],
            ],
            'isEdit' => false,
            'customerOptions' => Customer::options((int) $org['id']),
            'salesmanOptions' => Salesman::options((int) $org['id']),
            'crumb' => 'Create quotation',
        ]);
    }

    public function store(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $input = $this->input($request);
        $mode = $this->mode($request);
        $result = QuotationService::validate($input, (int) $org['id'], null, null, $mode);
        if (!$result['ok']) {
            Session::flashErrors($result['errors'], $input);
            Session::toast('error', 'Please correct the highlighted fields.');
            redirect('/quotations/create' . ($mode > 1 ? '?mode=' . $mode : ''));
        }

        $extras = \App\Services\DocExtras::fromRequest($request);
        if ($extras['error'] !== null) {
            Session::flashErrors(['contact_email' => $extras['error']], $input);
            Session::toast('error', $extras['error']);
            redirect('/quotations/create' . ($mode > 1 ? '?mode=' . $mode : ''));
        }
        $id = Quotation::create((int) $org['id'], $result['header'], $result['items']);
        \App\Services\DocExtras::save('quotations', (int) $org['id'], $id, $extras);
        Quotation::setManualSubtotal((int) $org['id'], $id, $result['header']['manual_subtotal'] ?? null);
        $saved = Quotation::find((int) $org['id'], $id);
        AuditLog::record((int) $org['id'], (int) $user['id'], 'quotation.created', ['quotation_id' => $id, 'number' => $saved['quote_number'] ?? null], $request->ip);

        Session::toast('success', 'Quotation ' . ($saved['quote_number'] ?? '') . ' created.');
        // Back to the list with the new quotation open next to it.
        redirect('/quotations?' . http_build_query(array_filter(['mode' => $mode > 1 ? $mode : '', 'open' => $id])));
    }

    public function edit(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $quotation = Quotation::find((int) $org['id'], (int) $request->string('id'));
        if (!$quotation) {
            Session::toast('error', 'Quotation not found.');
            redirect('/quotations');
        }

        $quotation['items'] = $this->formItems($quotation);

        // A fresh copy: the dates start empty and the date of issue blinks until one is picked.
        if ((int) ($quotation['date_pending'] ?? 0) === 1) {
            $quotation['date_gap'] = !empty($quotation['expiry_date'])
                ? max(0, (int) ((strtotime($quotation['expiry_date']) - strtotime($quotation['quote_date'])) / 86400))
                : QuotationService::DEFAULT_VALID_DAYS;
            $quotation['quote_date'] = '';
            $quotation['expiry_date'] = '';
        }

        $this->renderForm($user, $org, [
            'title' => 'Edit ' . $quotation['quote_number'],
            'quotation' => $quotation,
            'isEdit' => true,
            'customerOptions' => Customer::options((int) $org['id'], (int) $quotation['customer_id']),
            'salesmanOptions' => Salesman::options((int) $org['id'], (int) ($quotation['salesman_id'] ?? 0)),
            'crumb' => 'Edit ' . $quotation['quote_number'],
        ]);
    }

    /** "Make a copy": saves the copy straight away with a new number and shows it at the top of the list. */
    public function copy(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $id = (int) $request->string('id');
        $source = Quotation::find((int) $org['id'], $id, true);
        $copy = $source ? Quotation::duplicate((int) $org['id'], $id) : null;
        if (!$copy) {
            Session::toast('error', 'Quotation not found.');
            redirect('/quotations');
        }

        AuditLog::record((int) $org['id'], (int) $user['id'], 'quotation.copied', [
            'from' => $source['quote_number'],
            'quotation_id' => $copy['id'],
            'number' => $copy['quote_number'],
        ], $request->ip);

        Session::toast('success', 'Copy ' . $copy['quote_number'] . ' created from ' . $source['quote_number'] . '.');
        $mode = in_array((int) $source['quote_mode'], [2, 3], true) ? (int) $source['quote_mode'] : 1;
        redirect('/quotations?' . ($mode > 1 ? 'mode=' . $mode . '&' : '') . 'new=' . $copy['id']);
    }

    public function update(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $id = (int) $request->string('id');
        $existing = Quotation::find((int) $org['id'], $id);
        if (!$existing) {
            Session::toast('error', 'Quotation not found.');
            redirect('/quotations');
        }

        $input = $this->input($request);
        // The mode never changes after the quotation is created.
        $result = QuotationService::validate($input, (int) $org['id'], (int) $existing['customer_id'], (int) ($existing['salesman_id'] ?? 0), (int) $existing['quote_mode']);
        // A copy keeps blinking until a date of issue is picked; it is not filled in with today on its own.
        if ((int) ($existing['date_pending'] ?? 0) === 1 && trim((string) $input['quote_date']) === '') {
            $result['errors']['quote_date'] = 'Pick the date of issue for this copy.';
            $result['ok'] = false;
        }
        if (!$result['ok']) {
            Session::flashErrors($result['errors'], $input);
            Session::toast('error', 'Please correct the highlighted fields.');
            redirect('/quotations/edit?id=' . $id);
        }

        $extras = \App\Services\DocExtras::fromRequest($request);
        if ($extras['error'] !== null) {
            Session::toast('error', $extras['error']);
            redirect('/quotations/edit?id=' . $id);
        }
        Quotation::update((int) $org['id'], $id, $result['header'], $result['items']);
        \App\Services\DocExtras::save('quotations', (int) $org['id'], $id, $extras);
        Quotation::setManualSubtotal((int) $org['id'], $id, $result['header']['manual_subtotal'] ?? null);
        AuditLog::record((int) $org['id'], (int) $user['id'], 'quotation.updated', ['quotation_id' => $id], $request->ip);

        Session::toast('success', 'Quotation ' . $existing['quote_number'] . ' updated.');
        redirect(self::kindPath((string) ($existing['doc_kind'] ?? 'quotation')) . '?' . http_build_query(array_filter(['mode' => (int) $existing['quote_mode'] > 1 ? (int) $existing['quote_mode'] : '', 'open' => $id])));
    }

    public function delete(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $id = (int) $request->string('id');
        if (Quotation::delete((int) $org['id'], $id)) {
            AuditLog::record((int) $org['id'], (int) $user['id'], 'quotation.deleted', ['quotation_id' => $id], $request->ip);
            Session::toast('success', 'Quotation deleted.');
        } else {
            Session::toast('error', 'Quotation not found.');
        }
        redirect($this->listPath($this->mode($request)));
    }

    /**
     * Live preview: renders the printable quotation from the unsaved form, shown next to the form while typing.
     * Nothing is saved and no errors are shown here; invalid lines are simply left out.
     */
    public function preview(Request $request): void
    {
        Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $id = (int) $request->string('id');
        $existing = $id > 0 ? Quotation::find((int) $org['id'], $id) : null;
        $mode = $existing ? (int) $existing['quote_mode'] : $this->mode($request);

        $input = $this->input($request);
        $result = QuotationService::validate(
            $input,
            (int) $org['id'],
            $existing ? (int) $existing['customer_id'] : null,
            $existing ? (int) ($existing['salesman_id'] ?? 0) : null,
            $mode
        );
        $header = $result['header'];
        $customer = $header['customer_id'] > 0 ? Customer::find((int) $org['id'], (int) $header['customer_id']) : null;
        $salesman = $header['salesman_id'] ? Salesman::find((int) $org['id'], (int) $header['salesman_id']) : null;

        $quotation = $header + [
            'id' => $existing['id'] ?? 0,
            'quote_number' => $existing['quote_number'] ?? Quotation::nextNumberPreview((int) $org['id'], $mode),
            'customer_name' => $customer['contact_name'] ?? ($existing['customer_name'] ?? '—'),
            'salesman_name' => $salesman['name'] ?? null,
            'salesman_code' => $salesman['code'] ?? null,
            'items' => $result['items'],
        ] + array_diff_key(\App\Services\DocExtras::fromRequest($request), ['error' => 1]);
        // Discount or VAT errors (e.g. discount above subtotal) are shown on save; the preview still renders.
        View::render('quotations/print', [
            'title' => 'Preview',
            'organization' => $org,
            'quotation' => $quotation,
            'countryAr' => QuotationService::COUNTRY_AR,
            'countries' => CustomerService::COUNTRIES,
            'preview' => true,
            'toasts' => [],
        ], null);
    }

    /** Printable quotation (use the browser's Print / Save as PDF). */
    public function show(Request $request): void
    {
        Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $quotation = Quotation::find((int) $org['id'], (int) $request->string('id'));
        if (!$quotation) {
            Session::toast('error', 'Quotation not found.');
            redirect('/quotations');
        }

        View::render('quotations/print', [
            'title' => $quotation['quote_number'],
            'organization' => $org,
            'quotation' => $quotation,
            'countryAr' => QuotationService::COUNTRY_AR,
            'countries' => CustomerService::COUNTRIES,
            // "Print / Download" from the list opens the page and the print window straight away.
            'autoPrint' => $request->string('print') === '1',
            // "Download PDF" from the list: the page builds a PDF file and downloads it.
            'pdfMode' => $request->string('pdf') === '1',
            // Shown inside the list's side panel: the document only, no toolbar.
            'preview' => $request->string('embed') === '1',
        ], null);
    }

    /**
     * Item descriptions used before (quotations and invoices of this company), for the
     * "type M → Mango" suggestions under the description field. JSON: [{description, unit_price, vat_rate}].
     */
    /** Suggestions for a line description: only the company's saved items (Items page), name only. */
    public function itemSuggest(Request $request): void
    {
        Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $q = trim(mb_substr($request->string('q'), 0, 100));
        $names = \App\Models\Item::suggest((int) $org['id'], $q, 10);
        header('Content-Type: application/json');
        echo json_encode(['items' => array_map(static fn (string $n): array => ['description' => $n, 'unit_price' => '', 'vat_rate' => ''], $names)], JSON_UNESCAPED_UNICODE);
        exit;
    }

    /** Quick add of a customer from the quotation form. Answers with JSON. */
    public function quickCustomer(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        // The "Add customer" window has the full customer form; missing fields get the usual defaults.
        $input = [
            'contact_type' => $request->string('contact_type') ?: 'business',
            'contact_name' => $request->string('contact_name'),
            'country_code' => $request->string('country_code') ?: 'SA',
            'vat_treatment' => $request->string('vat_treatment') ?: 'not_vat_registered',
            'vat_number' => $request->string('vat_number'),
            'city' => $request->string('city'),
            'street_address' => $request->string('street_address'),
            'building_number' => $request->string('building_number'),
            'district' => $request->string('district'),
            'address_additional_number' => $request->string('address_additional_number'),
            'postal_code' => $request->string('postal_code'),
        ];
        $result = CustomerService::validate($input);
        if (!$result['ok']) {
            $message = $result['errors']['contact_name'] ?? ($result['errors']['contact_type'] ?? reset($result['errors']) ?: 'Enter a valid name.');
            $this->json(['ok' => false, 'error' => $message, 'errors' => $result['errors']], 422);
        }
        $input = $result['data'] ?? $input;

        $id = Customer::create((int) $org['id'], $input);
        AuditLog::record((int) $org['id'], (int) $user['id'], 'customer.created', ['customer_id' => $id], $request->ip);
        $this->json(['ok' => true, 'id' => $id, 'name' => $input['contact_name']]);
    }

    /** Saved lines in the shape the form expects (Mode 2 shows the free-text quantity). */
    private function formItems(array $quotation): array
    {
        $isMode2 = (int) $quotation['quote_mode'] >= 2;   // Mode 2 and Mode 3 share the free form
        $items = [];
        foreach ($quotation['items'] as $row) {
            if ($isMode2) {
                $items[] = [
                    'description' => $row['description'],
                    'quantity' => (string) ($row['quantity_text'] ?? ''),
                    'unit_price' => $row['unit_price'] === null ? '' : number_format((float) $row['unit_price'], 2, '.', ''),
                    'vat_rate' => $row['vat_rate'] === null ? '' : (string) (int) (float) $row['vat_rate'],
                ];
                continue;
            }
            // Quantity and price are optional on a quotation, so they may be empty.
            $items[] = [
                'description' => $row['description'],
                'quantity' => $row['quantity'] === null ? '' : fmt_qty($row['quantity']),
                'unit_price' => $row['unit_price'] === null ? '' : number_format((float) $row['unit_price'], 2, '.', ''),
                'vat_rate' => (string) (int) $row['vat_rate'],
            ];
        }
        $emptyLine = $isMode2
            ? ['description' => '', 'quantity' => '', 'unit_price' => '', 'vat_rate' => '']
            : ['description' => '', 'quantity' => '1', 'unit_price' => '', 'vat_rate' => '15'];
        return $items ?: [$emptyLine];
    }

    private function renderForm(array $user, array $org, array $data): void
    {
        // Mode 2 has its own form (free-text quantity, optional price, VAT switch).
        $mode = in_array((int) ($data['quotation']['quote_mode'] ?? 1), [2, 3], true) ? (int) $data['quotation']['quote_mode'] : 1;
        View::render($mode > 1 ? 'quotations/form_mode2' : 'quotations/form', [
            'title' => $data['title'],
            'user' => $user,
            'organization' => $org,
            'displayName' => OrganizationService::displayName($org),
            'quotation' => $data['quotation'],
            'isEdit' => $data['isEdit'],
            'copyOf' => $data['copyOf'] ?? null,
            'mode' => $mode,
            'nextNumber' => $data['isEdit'] ? (string) ($data['quotation']['quote_number'] ?? '') : Quotation::nextNumberPreview((int) $org['id'], $mode),
            'customerOptions' => $data['customerOptions'],
            'salesmanOptions' => $data['salesmanOptions'],
            'vatRates' => QuotationService::VAT_RATES,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'href' => url('/dashboard')],
                ['label' => $mode > 1 ? 'Quotations (Mode ' . $mode . ')' : 'Quotations', 'href' => url($this->listPath($mode))],
                ['label' => $data['crumb']],
            ],
        ]);
    }

    private function input(Request $request): array
    {
        $items = $request->input('items', []);
        return [
            'customer_id' => $request->string('customer_id'),
            'salesman_id' => $request->string('salesman_id'),
            'quote_date' => $request->string('quote_date'),
            'expiry_date' => $request->string('expiry_date'),
            'project_name' => $request->string('project_name'),
            'notes' => $request->string('notes'),
            'show_stamp' => $request->string('show_stamp', '1'),
            'discount_enabled' => $request->string('discount_enabled', '0'),
            'discount_amount' => $request->string('discount_amount'),
            'vat_enabled' => $request->string('vat_enabled', '0'),
            'manual_subtotal' => $request->string('manual_subtotal'),
            'items' => is_array($items) ? $items : [],
        ];
    }

    /** Mode from the query string or form: 2 = Mode 2, 3 = Mode 3 (options / price list), else Mode 1. */
    private function mode(Request $request): int
    {
        $m = (int) $request->string('mode');
        return in_array($m, [2, 3], true) ? $m : 1;
    }

    /** List page of a mode, e.g. /quotations?mode=2 */
    private function listPath(int $mode): string
    {
        return $mode > 1 ? '/quotations?mode=' . $mode : '/quotations';
    }

    private function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
