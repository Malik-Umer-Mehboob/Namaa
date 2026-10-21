<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Quotation;
use App\Models\Salesman;
use App\Services\CustomerService;
use App\Services\InvoiceService;
use App\Services\OrganizationService;
use App\Services\QuotationService;
use App\Services\ZatcaQr;

final class InvoiceController
{
    public function index(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $search = mb_substr($request->string('q'), 0, 100);
        $salesmanId = (int) $request->string('salesman');
        $page = max(1, (int) $request->string('page', '1'));

        $result = Invoice::paginate((int) $org['id'], $search, $salesmanId, $page);
        $pages = max(1, (int) ceil($result['total'] / Invoice::PER_PAGE));
        if ($page > $pages) {
            $page = $pages;
            $result = Invoice::paginate((int) $org['id'], $search, $salesmanId, $page);
        }

        View::render('invoices/index', [
            'title' => 'Invoices',
            'user' => $user,
            'organization' => $org,
            'displayName' => OrganizationService::displayName($org),
            'invoices' => $result['rows'],
            'newId' => (int) $request->string('new'),
            'total' => $result['total'],
            'page' => $page,
            'pages' => $pages,
            'search' => $search,
            'salesmanId' => $salesmanId,
            'salesmen' => Salesman::options((int) $org['id']),
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'href' => url('/dashboard')],
                ['label' => 'Invoices'],
            ],
        ]);
    }

    /** Empty invoice screen for an invoice without a quotation. */
    public function create(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $invoice = [
            'invoice_type' => Invoice::TYPE_STANDARD,
            'customer_id' => '',
            'customer_country_code' => 'SA',
            'salesman_id' => '',
            'invoice_date' => '',
            'expiry_date' => '',
            'project_name' => '',
            'notes' => '',
            'items' => [['description' => '', 'quantity' => '1', 'unit_price' => '', 'vat_rate' => '15']],
        ];
        foreach (array_keys(InvoiceService::CUSTOMER_FIELDS) as $field) {
            $invoice[$field] = '';
        }

        $this->renderForm($user, $org, [
            'title' => 'Create invoice',
            'invoice' => $invoice,
            'isEdit' => false,
            'quotation' => null,
            'customerOptions' => Customer::options((int) $org['id']),
            'salesmanOptions' => Salesman::options((int) $org['id']),
            'crumb' => 'Create invoice',
        ]);
    }

    /** Opens the invoice screen filled from a Mode 1 quotation. Nothing is saved until the user picks a date and saves. */
    public function convert(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $quotation = $this->convertibleQuotation((int) $org['id'], (int) $request->string('quotation_id'));
        $customer = Customer::find((int) $org['id'], (int) $quotation['customer_id']);

        $items = [];
        foreach ($quotation['items'] as $row) {
            // Anything the quotation left empty must be filled in on the invoice (shown in red on save).
            $items[] = [
                'description' => $row['description'],
                'quantity' => $row['quantity'] === null ? '' : fmt_qty($row['quantity']),
                'unit_price' => $row['unit_price'] === null ? '' : number_format((float) $row['unit_price'], 2, '.', ''),
                // Invoices only allow 15%. A 0% line from the quotation must be picked again.
                'vat_rate' => (int) $row['vat_rate'] === 15 ? '15' : '',
            ];
        }

        $invoice = [
            'invoice_type' => Invoice::TYPE_STANDARD,
            'quotation_id' => (int) $quotation['id'],
            'quotation_number' => $quotation['quote_number'],
            'customer_id' => (string) $quotation['customer_id'],
            'customer_country_code' => $customer['country_code'] ?? 'SA',
            'salesman_id' => (string) ($quotation['salesman_id'] ?? ''),
            'invoice_date' => '',
            'expiry_date' => '',
            'project_name' => $quotation['project_name'] ?? '',
            'notes' => $quotation['notes'] ?? '',
            'discount_amount' => $quotation['discount_amount'] ?? 0,
            'items' => $items ?: [['description' => '', 'quantity' => '1', 'unit_price' => '', 'vat_rate' => '15']],
        ];
        foreach (InvoiceService::CUSTOMER_FIELDS as $field => $column) {
            $invoice[$field] = (string) ($customer[$column] ?? '');
        }

        $this->renderForm($user, $org, [
            'title' => 'Convert ' . $quotation['quote_number'] . ' to invoice',
            'invoice' => $invoice,
            'isEdit' => false,
            'quotation' => $quotation,
            'customerOptions' => Customer::options((int) $org['id'], (int) $quotation['customer_id']),
            'salesmanOptions' => Salesman::options((int) $org['id'], (int) ($quotation['salesman_id'] ?? 0)),
            'crumb' => 'Convert ' . $quotation['quote_number'],
        ]);
    }

    /** Saves a new invoice: converted from a quotation when quotation_id is sent, otherwise a direct invoice. */
    public function store(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $quotationId = (int) $request->string('quotation_id');
        $quotation = $quotationId > 0 ? $this->convertibleQuotation((int) $org['id'], $quotationId) : null;
        $back = $quotation ? '/invoices/convert?quotation_id=' . $quotationId : '/invoices/create';

        $input = $this->input($request);
        $customer = Customer::find((int) $org['id'], (int) $input['customer_id']);
        $result = InvoiceService::validate($input, (int) $org['id'], $customer, $quotation ? (int) ($quotation['salesman_id'] ?? 0) : null, $quotation);
        if (!$result['ok']) {
            Session::flashErrors($result['errors'], $input);
            Session::toast('error', 'Please fill in the highlighted fields.');
            redirect($back);
        }

        if ($quotation) {
            $id = Invoice::createFromQuotation((int) $org['id'], $quotationId, $result['header'], $result['items'], $result['customer']);
            if ($id === null) {
                Session::toast('error', 'This quotation has already been converted to an invoice.');
                redirect('/invoices');
            }
        } else {
            $id = Invoice::createDirect((int) $org['id'], $result['header'], $result['items'], $result['customer']);
        }

        AuditLog::record((int) $org['id'], (int) $user['id'], 'invoice.created', [
            'invoice_id' => $id,
            'quotation_id' => $quotation ? $quotationId : null,
        ], $request->ip);

        $from = $quotation ? ' from ' . $quotation['quote_number'] : '';
        $this->finishSave($request, (int) $org['id'], (int) $user['id'], $id, 'Draft invoice saved' . $from . '.');
    }

    public function edit(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $invoice = Invoice::find((int) $org['id'], (int) $request->string('id'));
        if (!$invoice) {
            Session::toast('error', 'Invoice not found.');
            redirect('/invoices');
        }
        $this->denyIfIssued($invoice);

        $items = [];
        foreach ($invoice['items'] as $row) {
            $items[] = [
                'description' => $row['description'],
                'quantity' => fmt_qty($row['quantity']),
                'unit_price' => number_format((float) $row['unit_price'], 2, '.', ''),
                'vat_rate' => (string) (int) $row['vat_rate'],
            ];
        }
        $invoice['items'] = $items ?: [['description' => '', 'quantity' => '1', 'unit_price' => '', 'vat_rate' => '15']];
        $invoice['customer_id'] = (string) $invoice['customer_id'];
        if (empty($invoice['expiry_date'])) {
            $invoice['expiry_date'] = date('Y-m-d', strtotime($invoice['invoice_date'] . ' +' . InvoiceService::DEFAULT_VALID_DAYS . ' days'));
        }
        // A fresh copy: the dates start empty and the date of issue blinks until one is picked.
        if ((int) ($invoice['date_pending'] ?? 0) === 1) {
            $invoice['date_gap'] = max(0, (int) ((strtotime($invoice['expiry_date']) - strtotime($invoice['invoice_date'])) / 86400));
            $invoice['invoice_date'] = '';
            $invoice['expiry_date'] = '';
        }
        foreach (array_keys(InvoiceService::CUSTOMER_FIELDS) as $field) {
            $invoice[$field] = (string) ($invoice[$field] ?? '');
        }

        $this->renderForm($user, $org, [
            'title' => 'Edit ' . Invoice::label($invoice),
            'invoice' => $invoice,
            'isEdit' => true,
            'quotation' => $this->sourceQuotation($invoice),
            'customerOptions' => Customer::options((int) $org['id'], (int) $invoice['customer_id']),
            'salesmanOptions' => Salesman::options((int) $org['id'], (int) $invoice['salesman_id']),
            'crumb' => 'Edit ' . Invoice::label($invoice),
        ]);
    }

    /** "Make a copy": saves the copy straight away with a new INV- number and shows it at the top of the list. */
    public function copy(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $id = (int) $request->string('id');
        $source = Invoice::find((int) $org['id'], $id);
        $copy = $source ? Invoice::duplicate((int) $org['id'], $id) : null;
        if (!$copy) {
            Session::toast('error', 'Invoice not found.');
            redirect('/invoices');
        }

        AuditLog::record((int) $org['id'], (int) $user['id'], 'invoice.copied', [
            'from' => Invoice::label($source),
            'invoice_id' => $copy['id'],
            'number' => $copy['invoice_number'],
        ], $request->ip);

        Session::toast('success', 'Copy saved as ' . $copy['invoice_number'] . ' (draft) from ' . Invoice::label($source) . '. It gets its invoice number when you issue it.');
        redirect('/invoices?new=' . $copy['id']);
    }

    /** Soft delete. A quotation this invoice was made from goes back to the quotation list. */
    public function delete(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $id = (int) $request->string('id');
        $invoice = Invoice::find((int) $org['id'], $id);
        if ($invoice && Invoice::isIssued($invoice)) {
            Session::toast('error', 'Issued invoices cannot be deleted. Correct them with a credit note.');
            redirect('/invoices');
        }
        if ($invoice && Invoice::delete((int) $org['id'], $id)) {
            AuditLog::record((int) $org['id'], (int) $user['id'], 'invoice.deleted', [
                'invoice_id' => $id,
                'number' => Invoice::label($invoice),
            ], $request->ip);
            $back = !empty($invoice['quotation_number']) ? ' Quotation ' . $invoice['quotation_number'] . ' is back in the quotation list.' : '';
            Session::toast('success', Invoice::label($invoice) . ' deleted.' . $back);
        } else {
            Session::toast('error', 'Invoice not found.');
        }
        redirect('/invoices');
    }

    public function update(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $id = (int) $request->string('id');
        $existing = Invoice::find((int) $org['id'], $id);
        if (!$existing) {
            Session::toast('error', 'Invoice not found.');
            redirect('/invoices');
        }
        $this->denyIfIssued($existing);

        $input = $this->input($request);
        $customerId = (int) $input['customer_id'];
        $customer = Customer::find((int) $org['id'], $customerId);
        if (!$customer && $customerId === (int) $existing['customer_id']) {
            // The invoice's own customer may have been deleted since; keep it as saved on the invoice.
            $customer = [
                'id' => $customerId,
                'contact_name' => $existing['customer_name'],
                'country_code' => $existing['customer_country_code'],
            ];
        }

        $result = InvoiceService::validate($input, (int) $org['id'], $customer, (int) $existing['salesman_id'], $this->sourceQuotation($existing));
        if (!$result['ok']) {
            Session::flashErrors($result['errors'], $input);
            Session::toast('error', 'Please fill in the highlighted fields.');
            redirect('/invoices/edit?id=' . $id);
        }

        Invoice::update((int) $org['id'], $id, $result['header'], $result['items'], $result['customer']);
        AuditLog::record((int) $org['id'], (int) $user['id'], 'invoice.updated', ['invoice_id' => $id], $request->ip);

        $this->finishSave($request, (int) $org['id'], (int) $user['id'], $id, Invoice::label($existing) . ' saved.');
    }

    /**
     * Live preview: renders the printable invoice from the unsaved form, shown next to the form while typing.
     * Nothing is saved; missing values simply show as empty.
     */
    public function preview(Request $request): void
    {
        Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $id = (int) $request->string('id');
        $existing = $id > 0 ? Invoice::find((int) $org['id'], $id) : null;
        $quotationId = (int) $request->string('quotation_id');
        $quotation = !$existing && $quotationId > 0 ? Quotation::find((int) $org['id'], $quotationId) : null;

        $input = $this->input($request);
        $customer = Customer::find((int) $org['id'], (int) $input['customer_id']);
        if (!$customer && $existing && (int) $input['customer_id'] === (int) $existing['customer_id']) {
            $customer = ['id' => (int) $existing['customer_id'], 'contact_name' => $existing['customer_name'], 'country_code' => $existing['customer_country_code']];
        }

        $result = InvoiceService::validate($input, (int) $org['id'], $customer, null, null);
        $header = $result['header'];

        // Lines are shown as typed, even when something required is still missing.
        $items = InvoiceService::previewItems($input['items']);
        $subtotal = round(array_sum(array_map(static fn (array $i): float => (float) $i['taxable_amount'], $items)), 2);
        $vatTotal = round(array_sum(array_map(static fn (array $i): float => (float) $i['vat_amount'], $items)), 2);
        $discount = min((float) $header['discount_amount'], $subtotal);
        if ($discount > 0 && $subtotal > 0) {
            $vatTotal = round($vatTotal * ($subtotal - $discount) / $subtotal, 2);
        }

        $salesman = $header['salesman_id'] > 0 ? Salesman::find((int) $org['id'], (int) $header['salesman_id']) : null;
        $invoice = array_merge($header, [
            'id' => $existing['id'] ?? 0,
            'invoice_number' => !empty($existing['invoice_number']) ? $existing['invoice_number'] : Invoice::nextNumberPreview((int) $org['id']),
            'status' => 'draft',
            'invoice_date' => $header['invoice_date'] !== '' ? $header['invoice_date'] : '—',
            'expiry_date' => $header['expiry_date'] ?? null,
            'quotation_number' => $existing['quotation_number'] ?? ($quotation['quote_number'] ?? null),
            'customer_name' => $customer['contact_name'] ?? '—',
            'customer_country_code' => $customer['country_code'] ?? 'SA',
            'salesman_name' => $salesman['name'] ?? null,
            'salesman_code' => $salesman['code'] ?? null,
            'subtotal' => number_format($subtotal, 2, '.', ''),
            'discount_amount' => number_format($discount, 2, '.', ''),
            'vat_total' => number_format($vatTotal, 2, '.', ''),
            'total' => number_format(round($subtotal - $discount + $vatTotal, 2), 2, '.', ''),
            'items' => $items,
        ]);

        View::render('invoices/print', [
            'title' => 'Preview',
            'organization' => $org,
            'invoice' => $invoice,
            'countryAr' => QuotationService::COUNTRY_AR,
            'countries' => CustomerService::COUNTRIES,
            'preview' => true,
            'toasts' => [],
        ], null);
    }

    /** Printable tax invoice (use the browser's Print / Save as PDF). */
    public function show(Request $request): void
    {
        Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $invoice = Invoice::find((int) $org['id'], (int) $request->string('id'));
        if (!$invoice) {
            Session::toast('error', 'Invoice not found.');
            redirect('/invoices');
        }

        View::render('invoices/print', [
            'title' => Invoice::label($invoice),
            'organization' => $org,
            'invoice' => $invoice,
            // ZATCA QR code (Phase 1: 5 fields), only on issued invoices.
            'qr' => Invoice::isIssued($invoice) ? ZatcaQr::forInvoice($org, $invoice) : null,
            'countryAr' => QuotationService::COUNTRY_AR,
            'countries' => CustomerService::COUNTRIES,
            // "Print / Download" from the list opens the page and the print window straight away.
            'autoPrint' => $request->string('print') === '1',
            // "Download PDF" from the list: the page builds a PDF file and downloads it.
            'pdfMode' => $request->string('pdf') === '1',
        ], null);
    }

    /** Saved VAT number and address of a customer, used to fill the form when a customer is picked. */
    public function customerDetails(Request $request): void
    {
        Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $customer = Customer::find((int) $org['id'], (int) $request->string('id'));
        if (!$customer) {
            $this->json(['ok' => false, 'error' => 'Customer not found.'], 404);
        }

        $fields = [];
        foreach (InvoiceService::CUSTOMER_FIELDS as $field => $column) {
            $fields[$field] = (string) ($customer[$column] ?? '');
        }
        $this->json([
            'ok' => true,
            'country_code' => $customer['country_code'],
            'country' => CustomerService::COUNTRIES[$customer['country_code']] ?? $customer['country_code'],
            'fields' => $fields,
        ]);
    }

    /** A Mode 1 quotation that has not been converted yet, or back to the quotation list. */
    private function convertibleQuotation(int $organizationId, int $quotationId): array
    {
        $quotation = Quotation::find($organizationId, $quotationId);
        if (!$quotation) {
            Session::toast('error', 'Quotation not found or already converted to an invoice.');
            redirect('/quotations');
        }
        if ((int) $quotation['quote_mode'] !== 1) {
            Session::toast('error', 'Only Mode 1 quotations can be converted to an invoice.');
            redirect('/quotations?mode=2');
        }
        return $quotation;
    }

    /** Issues a draft: gives it its INV- number and issue time, and locks it. */
    public function issue(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $id = (int) $request->string('id');
        $result = Invoice::issue((int) $org['id'], $id);
        if (!$result['ok']) {
            Session::toast('error', $result['error']);
            redirect($request->string('back') === 'list' ? '/invoices' : '/invoices/view?id=' . $id);
        }

        AuditLog::record((int) $org['id'], (int) $user['id'], 'invoice.issued', ['invoice_id' => $id, 'number' => $result['number']], $request->ip);
        Session::toast('success', 'Invoice ' . $result['number'] . ' issued. It is now locked and carries the ZATCA QR code.');
        redirect('/invoices/view?id=' . $id);
    }

    /** After saving: issue straight away when "Save & issue" was pressed, otherwise keep the draft. */
    private function finishSave(Request $request, int $organizationId, int $userId, int $id, string $draftMessage): never
    {
        if ($request->string('save_action') === 'issue') {
            $result = Invoice::issue($organizationId, $id);
            if ($result['ok']) {
                AuditLog::record($organizationId, $userId, 'invoice.issued', ['invoice_id' => $id, 'number' => $result['number']], $request->ip);
                Session::toast('success', 'Invoice ' . $result['number'] . ' issued. It is now locked and carries the ZATCA QR code.');
            } else {
                Session::toast('error', 'Saved as a draft, but not issued: ' . $result['error']);
            }
        } else {
            Session::toast('success', $draftMessage . ' Issue it when it is final.');
        }
        redirect('/invoices/view?id=' . $id);
    }

    /** Issued invoices are locked (ZATCA): no editing. */
    private function denyIfIssued(array $invoice): void
    {
        if (Invoice::isIssued($invoice)) {
            Session::toast('error', 'Invoice ' . Invoice::label($invoice) . ' is issued and cannot be changed. Corrections are made with a credit note.');
            redirect('/invoices/view?id=' . (int) $invoice['id']);
        }
    }

    /** For an invoice made from a quotation: the quotation's customer, which the invoice must keep. */
    private function sourceQuotation(array $invoice): ?array
    {
        if (empty($invoice['quotation_id'])) {
            return null;
        }
        $quotation = Quotation::find((int) $invoice['organization_id'], (int) $invoice['quotation_id'], true);
        return [
            'customer_id' => (int) ($quotation['customer_id'] ?? $invoice['customer_id']),
            'customer_name' => (string) ($quotation['customer_name'] ?? $invoice['customer_name']),
            'quote_number' => (string) $invoice['quotation_number'],
        ];
    }

    private function renderForm(array $user, array $org, array $data): void
    {
        View::render('invoices/form', [
            'title' => $data['title'],
            'user' => $user,
            'organization' => $org,
            'displayName' => OrganizationService::displayName($org),
            'invoice' => $data['invoice'],
            'isEdit' => $data['isEdit'],
            'copyOf' => $data['copyOf'] ?? null,
            'nextNumber' => Invoice::nextNumberPreview((int) $org['id']),
            'quotation' => $data['quotation'],
            'customerOptions' => $data['customerOptions'],
            'salesmanOptions' => $data['salesmanOptions'],
            'vatRates' => InvoiceService::VAT_RATES,
            'countries' => CustomerService::COUNTRIES,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'href' => url('/dashboard')],
                ['label' => 'Invoices', 'href' => url('/invoices')],
                ['label' => $data['crumb']],
            ],
        ]);
    }

    private function input(Request $request): array
    {
        $items = $request->input('items', []);
        $input = [
            'invoice_type' => $request->string('invoice_type', Invoice::TYPE_STANDARD),
            'customer_id' => $request->string('customer_id'),
            'salesman_id' => $request->string('salesman_id'),
            'invoice_date' => $request->string('invoice_date'),
            'expiry_date' => $request->string('expiry_date'),
            'project_name' => $request->string('project_name'),
            'notes' => $request->string('notes'),
            'show_stamp' => $request->string('show_stamp', '1'),
            'discount_enabled' => $request->string('discount_enabled', '0'),
            'discount_amount' => $request->string('discount_amount'),
            'items' => is_array($items) ? $items : [],
        ];
        foreach (array_keys(InvoiceService::CUSTOMER_FIELDS) as $field) {
            $input[$field] = $request->string($field);
        }
        return $input;
    }

    private function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
