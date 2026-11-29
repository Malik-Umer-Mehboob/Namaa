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
use App\Models\ZatcaDevice;
use App\Services\ZatcaDocuments;
use App\Services\ZatcaXml;
use App\Services\ZatcaSubmission;
use App\Models\ZatcaDocument;

final class InvoiceController
{
    public function index(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $search = mb_substr($request->string('q'), 0, 100);
        $salesmanId = (int) $request->string('salesman');
        $page = max(1, (int) $request->string('page', '1'));
        // Tabs: invoices, credit notes, debit notes.
        $docType = $request->string('doc', Invoice::DOC_INVOICE);
        $docType = isset(Invoice::DOC_PREFIX[$docType]) ? $docType : Invoice::DOC_INVOICE;

        $result = Invoice::paginate((int) $org['id'], $search, $salesmanId, $page, $docType);
        $pages = max(1, (int) ceil($result['total'] / Invoice::PER_PAGE));
        if ($page > $pages) {
            $page = $pages;
            $result = Invoice::paginate((int) $org['id'], $search, $salesmanId, $page, $docType);
        }

        View::render('invoices/index', [
            'title' => $docType === Invoice::DOC_INVOICE ? 'Invoices' : Invoice::DOC_LABEL[$docType] . 's',
            'docType' => $docType,
            // An invoice / note opened next to the list (?open=ID).
            'open' => (int) $request->string('open') > 0 ? Invoice::find((int) $org['id'], (int) $request->string('open')) : null,
            'openZatca' => (int) $request->string('open') > 0 ? ZatcaDocument::forInvoice((int) $org['id'], (int) $request->string('open')) : null,
            'zatcaStatuses' => ZatcaDocument::statuses((int) $org['id'], array_column($result['rows'] ?? $result['items'] ?? [], 'id')),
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
        $this->guardInvoiceLimit($org, $request);

        $invoice = [
            'invoice_type' => Invoice::TYPE_STANDARD,
            'customer_id' => '',
            'customer_country_code' => 'SA',
            'salesman_id' => '',
            // A new invoice starts with today's date (it can be changed); expiry follows the usual gap.
            'invoice_date' => date('Y-m-d'),
            'expiry_date' => date('Y-m-d', strtotime('+' . InvoiceService::DEFAULT_VALID_DAYS . ' days')),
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
        $this->guardInvoiceLimit($org, $request);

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
            'qty_label' => $quotation['qty_label'] ?? null,
            'qty_label_ar' => $quotation['qty_label_ar'] ?? null,
            'contact_email' => $quotation['contact_email'] ?? null,
            'contact_phone' => $quotation['contact_phone'] ?? null,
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

    /** New credit note for an issued invoice (lines start as the invoice's lines). */
    public function creditNote(Request $request): void
    {
        $this->newNote($request, Invoice::DOC_CREDIT);
    }

    /** New debit note for an issued invoice (starts with one empty line for the extra amount). */
    public function debitNote(Request $request): void
    {
        $this->newNote($request, Invoice::DOC_DEBIT);
    }

    private function newNote(Request $request, string $docType): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $original = $this->noteOriginal((int) $org['id'], (int) $request->string('invoice_id'));

        $items = [];
        if ($docType === Invoice::DOC_CREDIT) {
            foreach ($original['items'] as $row) {
                $items[] = [
                    'description' => $row['description'],
                    'quantity' => fmt_qty($row['quantity']),
                    'unit_price' => number_format((float) $row['unit_price'], 2, '.', ''),
                    'vat_rate' => (string) (int) $row['vat_rate'],
                ];
            }
        }
        $note = [
            'document_type' => $docType,
            'invoice_type' => $original['invoice_type'],
            'original_invoice_id' => (int) $original['id'],
            'original_invoice_number' => $original['invoice_number'],
            'original_invoice_date' => $original['invoice_date'],
            'note_reason' => '',
            'customer_id' => (string) $original['customer_id'],
            'customer_name' => $original['customer_name'],
            'customer_country_code' => $original['customer_country_code'],
            'salesman_id' => (string) $original['salesman_id'],
            'invoice_date' => '',
            'expiry_date' => '',
            'project_name' => $original['project_name'] ?? '',
            'notes' => '',
            'show_stamp' => $original['show_stamp'] ?? 1,
            'items' => $items ?: [['description' => '', 'quantity' => '1', 'unit_price' => '', 'vat_rate' => '15']],
        ];
        foreach (array_keys(InvoiceService::CUSTOMER_FIELDS) as $field) {
            $note[$field] = (string) ($original[$field] ?? '');
        }

        $label = Invoice::DOC_LABEL[$docType];
        $this->renderForm($user, $org, [
            'title' => 'New ' . strtolower($label) . ' for ' . $original['invoice_number'],
            'invoice' => $note,
            'isEdit' => false,
            'quotation' => null,
            'original' => $original,
            'customerOptions' => [],
            'salesmanOptions' => Salesman::options((int) $org['id'], (int) $original['salesman_id']),
            'crumb' => 'New ' . strtolower($label),
        ]);
    }

    /** The issued invoice a credit/debit note is written against, or back to the list. */
    private function noteOriginal(int $organizationId, int $invoiceId): array
    {
        $original = Invoice::find($organizationId, $invoiceId);
        if (!$original || Invoice::isNote($original) || !Invoice::isIssued($original)) {
            Session::toast('error', 'Credit and debit notes can only be made for an issued invoice.');
            redirect('/invoices');
        }
        return $original;
    }

    /**
     * For a note, the customer and its VAT/address are always those of the original invoice
     * (whatever was posted), so a note can never move to another customer.
     */
    private function applyOriginalCustomer(array &$input, array $original): array
    {
        $input['customer_id'] = (string) $original['customer_id'];
        foreach (array_keys(InvoiceService::CUSTOMER_FIELDS) as $field) {
            $input[$field] = (string) ($original[$field] ?? '');
        }
        return ['id' => (int) $original['customer_id'], 'contact_name' => $original['customer_name'], 'country_code' => $original['customer_country_code']];
    }

    /** A credit note may not take back more than is left on the invoice. */
    private function checkCreditLimit(array &$result, int $organizationId, array $original, int $noteId = 0): void
    {
        if (($result['header']['document_type'] ?? '') !== Invoice::DOC_CREDIT || !$result['ok']) {
            return;
        }
        $left = Invoice::creditableAmount($organizationId, (int) $original['id'], $noteId);
        if ((float) $result['header']['total'] > $left + 0.001) {
            $result['ok'] = false;
            $result['errors']['items'] = 'This credit note (SAR ' . fmt_money($result['header']['total']) . ') is more than what is left to credit on '
                . $original['invoice_number'] . ' (SAR ' . fmt_money(max(0, $left)) . ').';
        }
    }

    /** Saves a new invoice: converted from a quotation when quotation_id is sent, otherwise a direct invoice. */
    public function store(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        if (!in_array($request->string('document_type'), ['credit_note', 'debit_note'], true)) {
            $this->guardInvoiceLimit($org, $request);
        }

        $input = $this->input($request);

        // Credit or debit note against an issued invoice.
        $original = null;
        if (in_array($input['document_type'], [Invoice::DOC_CREDIT, Invoice::DOC_DEBIT], true)) {
            $original = $this->noteOriginal((int) $org['id'], (int) $request->string('original_invoice_id'));
            $customer = $this->applyOriginalCustomer($input, $original);
            $result = InvoiceService::validate($input, (int) $org['id'], $customer, (int) $original['salesman_id'], null, $original);
            $this->checkCreditLimit($result, (int) $org['id'], $original);
            $path = $input['document_type'] === Invoice::DOC_CREDIT ? '/invoices/credit-note' : '/invoices/debit-note';
            if (!$result['ok']) {
                Session::flashErrors($result['errors'], $input);
                Session::toast('error', 'Please fill in the highlighted fields.');
                redirect($path . '?invoice_id=' . (int) $original['id']);
            }
            $id = Invoice::createDirect((int) $org['id'], $result['header'], $result['items'], $result['customer']);
            AuditLog::record((int) $org['id'], (int) $user['id'], 'invoice.note_created', [
                'invoice_id' => $id, 'type' => $input['document_type'], 'original' => $original['invoice_number'],
            ], $request->ip);
            $this->finishSave($request, (int) $org['id'], (int) $user['id'], $id,
                'Draft ' . strtolower(Invoice::DOC_LABEL[$input['document_type']]) . ' for ' . $original['invoice_number'] . ' saved.');
        }

        $quotationId = (int) $request->string('quotation_id');
        $quotation = $quotationId > 0 ? $this->convertibleQuotation((int) $org['id'], $quotationId) : null;
        $back = $quotation ? '/invoices/convert?quotation_id=' . $quotationId : '/invoices/create';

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
            'original' => Invoice::isNote($invoice) ? Invoice::find((int) $org['id'], (int) $invoice['original_invoice_id']) : null,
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
        if ($source && Invoice::isNote($source)) {
            Session::toast('error', 'Credit and debit notes cannot be copied. Make a new one from the invoice.');
            redirect('/invoices?doc=' . Invoice::docType($source));
        }
        $copy = $source ? Invoice::duplicate((int) $org['id'], $id) : null;
        if ($copy) {
            \App\Models\InvoiceLedger::lockRule((int) $org['id'], (int) $copy['id']);
        }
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
        // Invoices and notes are never deleted (drafts are edited, issued ones get a credit note).
        Session::toast('error', 'Invoices cannot be deleted. Edit the draft, or use a credit note for an issued invoice.');
        redirect('/invoices');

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
        redirect('/invoices' . ($invoice && Invoice::isNote($invoice) ? '?doc=' . Invoice::docType($invoice) : ''));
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

        if (Invoice::isNote($existing)) {
            $original = $this->noteOriginal((int) $org['id'], (int) $existing['original_invoice_id']);
            $input['document_type'] = Invoice::docType($existing);
            $customer = $this->applyOriginalCustomer($input, $original);
            $result = InvoiceService::validate($input, (int) $org['id'], $customer, (int) $existing['salesman_id'], null, $original);
            $this->checkCreditLimit($result, (int) $org['id'], $original, $id);
            if (!$result['ok']) {
                Session::flashErrors($result['errors'], $input);
                Session::toast('error', 'Please fill in the highlighted fields.');
                redirect('/invoices/edit?id=' . $id);
            }
            Invoice::update((int) $org['id'], $id, $result['header'], $result['items'], $result['customer']);
            AuditLog::record((int) $org['id'], (int) $user['id'], 'invoice.updated', ['invoice_id' => $id], $request->ip);
            $this->finishSave($request, (int) $org['id'], (int) $user['id'], $id, Invoice::label($existing) . ' saved.');
        }
        $input['document_type'] = Invoice::DOC_INVOICE;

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
        $original = null;
        $originalId = $existing ? (int) ($existing['original_invoice_id'] ?? 0) : (int) $request->string('original_invoice_id');
        if ($existing && Invoice::isNote($existing)) {
            $input['document_type'] = Invoice::docType($existing);
        }
        if ($originalId > 0 && $input['document_type'] !== Invoice::DOC_INVOICE) {
            $original = Invoice::find((int) $org['id'], $originalId);
        }
        if ($original) {
            $customer = $this->applyOriginalCustomer($input, $original);
        } else {
            $input['document_type'] = Invoice::DOC_INVOICE;
            $customer = Customer::find((int) $org['id'], (int) $input['customer_id']);
            if (!$customer && $existing && (int) $input['customer_id'] === (int) $existing['customer_id']) {
                $customer = ['id' => (int) $existing['customer_id'], 'contact_name' => $existing['customer_name'], 'country_code' => $existing['customer_country_code']];
            }
        }

        $result = InvoiceService::validate($input, (int) $org['id'], $customer, null, null, $original);
        $header = $result['header'];

        // Lines are shown as typed, even when something required is still missing.
        $items = InvoiceService::previewItems($input['items']);
        $subtotal = round(array_sum(array_map(static fn (array $i): float => (float) $i['taxable_amount'], $items)), 2);
        $vatTotal = round(array_sum(array_map(static fn (array $i): float => (float) $i['vat_amount'], $items)), 2);
        $discount = min((float) $header['discount_amount'], $subtotal);
        // Same rule as saving: VAT on the total after discount (15% lines only).
        $taxable15 = round(array_sum(array_map(static fn (array $i): float => (float) $i['vat_rate'] > 0 ? (float) $i['taxable_amount'] : 0.0, $items)), 2);
        $vatTotal = $subtotal > 0 ? round(max(0, $taxable15 - $discount * $taxable15 / $subtotal) * 15 / 100, 2) : 0.0;

        $salesman = $header['salesman_id'] > 0 ? Salesman::find((int) $org['id'], (int) $header['salesman_id']) : null;
        $invoice = array_merge($header, [
            'id' => $existing['id'] ?? 0,
            'invoice_number' => !empty($existing['invoice_number']) ? $existing['invoice_number'] : Invoice::nextNumberPreview((int) $org['id'], $header['document_type']),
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
            'retention_amount' => number_format((float) \App\Services\Retention::fromInput($input, $subtotal - $discount, round($subtotal - $discount + $vatTotal, 2))['amount'], 2, '.', ''),
        ] + array_diff_key(\App\Services\DocExtras::fromRequest($request), ['error' => 1]) + [
            'items' => $items,
        ]);

        View::render('invoices/print', [
            'title' => 'Preview',
            'organization' => $org,
            'invoice' => $invoice,
            'countryAr' => QuotationService::COUNTRY_AR,
            'countries' => CustomerService::COUNTRIES,
            'preview' => true,
            // The QR shows in the live preview too (it is final once the invoice is saved).
            'qr' => ZatcaQr::forDraft($org, $invoice),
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
        $zatcaDoc = ZatcaDocument::forInvoice((int) $org['id'], (int) $invoice['id']);

        View::render('invoices/print', [
            'title' => Invoice::label($invoice),
            'organization' => $org,
            'invoice' => $invoice,
            // ZATCA QR code: issued invoices use the final (Phase 2 signed) QR; drafts the five ZATCA fields.
            'qr' => Invoice::isIssued($invoice) ? self::printQr($org, $invoice, $zatcaDoc) : ZatcaQr::forDraft($org, $invoice),
            'zatcaDoc' => $zatcaDoc,
            // Credit/debit notes written against this invoice (shown on screen only).
            'relatedNotes' => Invoice::isNote($invoice) ? [] : Invoice::notesFor((int) $org['id'], (int) $invoice['id']),
            'countryAr' => QuotationService::COUNTRY_AR,
            'countries' => CustomerService::COUNTRIES,
            // "Print / Download" from the list opens the page and the print window straight away.
            'autoPrint' => $request->string('print') === '1',
            // "Download PDF" from the list: the page builds a PDF file and downloads it.
            'pdfMode' => $request->string('pdf') === '1',
            // Inside the list's side panel: the document only, no toolbar.
            'preview' => $request->string('embed') === '1',
        ], null);
    }

    /** List with the document open in the side panel (its own tab: invoices / credit / debit notes). */
    private function panelUrl(int $organizationId, int $id): string
    {
        $doc = Invoice::find($organizationId, $id);
        $type = $doc ? Invoice::docType($doc) : Invoice::DOC_INVOICE;
        return '/invoices?' . http_build_query(array_filter(['doc' => $type === Invoice::DOC_INVOICE ? '' : $type, 'open' => $id]));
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

    /**
     * Test download: the issued document as signed ZATCA XML (compliance certificate, counter 1,
     * first-invoice hash). For checking with ZATCA's SDK (fatoora -validate); nothing is sent or saved.
     */
    public function zatcaXml(Request $request): void
    {
        Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $invoice = Invoice::find((int) $org['id'], (int) $request->string('id'));
        if (!$invoice || !Invoice::isIssued($invoice)) {
            Session::toast('error', 'Only issued documents have ZATCA XML.');
            redirect('/invoices');
        }
        // A document already prepared for ZATCA: give exactly what was (or will be) sent, or ZATCA's cleared copy.
        $stored = ZatcaDocument::forInvoice((int) $org['id'], (int) $invoice['id']);
        if ($stored && !empty($stored['signed_xml'])) {
            $cleared = $request->string('cleared') === '1' && !empty($stored['cleared_xml']);
            header('Content-Type: application/xml; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9_-]/', '', (string) $invoice['invoice_number']) . ($cleared ? '_cleared' : '_signed') . '.xml"');
            header('Cache-Control: no-store');
            echo $cleared ? $stored['cleared_xml'] : $stored['signed_xml'];
            exit;
        }
        $device = ZatcaDevice::active((int) $org['id']);
        if (!$device || empty($device['compliance_token_enc'])) {
            Session::toast('error', 'Connect to ZATCA in Settings → ZATCA e-invoicing first.');
            redirect('/invoices/view?id=' . (int) $invoice['id']);
        }
        try {
            $signed = ZatcaDocuments::sign($org, $device, $invoice, 1, ZatcaXml::INITIAL_PIH, 'compliance');
        } catch (\Throwable $e) {
            Session::toast('error', 'Could not build the XML: ' . $e->getMessage());
            redirect('/invoices/view?id=' . (int) $invoice['id']);
        }
        header('Content-Type: application/xml; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9_-]/', '', (string) $invoice['invoice_number']) . '_zatca_test.xml"');
        header('Cache-Control: no-store');
        echo $signed['xml'];
        exit;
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
            redirect($request->string('back') === 'list' ? '/invoices' : $this->panelUrl((int) $org['id'], $id));
        }

        AuditLog::record((int) $org['id'], (int) $user['id'], 'invoice.issued', ['invoice_id' => $id, 'number' => $result['number']], $request->ip);
        \App\Models\InvoiceLedger::lockOnIssue((int) $org['id'], $id);
        $this->toastIssued($org, $id, $result['number']);
        redirect($this->panelUrl((int) $org['id'], $id));
    }

    /** After saving: issue straight away when "Save & issue" was pressed, otherwise keep the draft. */
    /** Marks an issued invoice as paid or unpaid by the customer (shown on the dashboard). */
    public function paymentStatus(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $id = (int) $request->string('id');
        $status = $request->string('status') === 'paid' ? 'paid' : 'unpaid';
        // Payment received: the date it came in (not in the future) and how (cash / bank transfer).
        $on = $request->string('paid_on');
        $on = \DateTime::createFromFormat('!Y-m-d', $on) && $on <= date('Y-m-d') ? $on : date('Y-m-d');
        $method = $request->string('method') === 'bank' ? 'bank' : 'cash';
        $stmt = \App\Core\Database::pdo()->prepare(
            "UPDATE invoices SET payment_status = ?, paid_at = ?, payment_method = ? WHERE id = ? AND organization_id = ? AND status IN ('issued', 'draft') AND document_type = 'invoice' AND deleted_at IS NULL"
        );
        $stmt->execute([$status, $status === 'paid' ? $on . ' 12:00:00' : null, $status === 'paid' ? $method : null, $id, (int) $org['id']]);
        if ($stmt->rowCount() > 0) {
            AuditLog::record((int) $org['id'], (int) $user['id'], 'invoice.payment', ['invoice_id' => $id, 'status' => $status, 'method' => $method], $request->ip);
            Session::toast('success', $status === 'paid' ? 'Payment received (' . ($method === 'bank' ? 'bank transfer' : 'cash') . ') saved.' : 'Marked as payment not received.');
        }
        redirect('/invoices?open=' . $id);
    }

    private function finishSave(Request $request, int $organizationId, int $userId, int $id, string $draftMessage): never
    {
        // Keep the salesman's rule of today on this invoice (a later rule change only affects newer invoices).
        \App\Models\InvoiceLedger::lockRule($organizationId, $id);
        // Quantity column name and the customer's email / contact number (an invalid one is left out).
        $extras = \App\Services\DocExtras::fromRequest($request);
        if ($extras['error'] !== null) {
            Session::toast('error', $extras['error'] . ' It was not saved.');
            $extras['contact_email'] = $extras['contact_email'] !== null && filter_var($extras['contact_email'], FILTER_VALIDATE_EMAIL) ? $extras['contact_email'] : null;
            $extras['contact_phone'] = $extras['contact_phone'] !== null && preg_match('/^\+?[0-9 ()-]{5,25}$/', $extras['contact_phone']) ? $extras['contact_phone'] : null;
        }
        \App\Services\DocExtras::save('invoices', $organizationId, $id, $extras);
        // Refill tracking: a refill line makes this a refill invoice with its last / next refill dates.
        \App\Models\RefillTracker::saveForInvoice($organizationId, $id, $request->string('last_refill_date'), $request->string('next_refill_date'));
        // Retention (part of the invoice the customer pays later).
        \App\Services\Retention::saveForInvoice($organizationId, $id, $this->input($request));
        if ($request->string('save_action') === 'issue') {
            $result = Invoice::issue($organizationId, $id);
            if ($result['ok']) {
                AuditLog::record($organizationId, $userId, 'invoice.issued', ['invoice_id' => $id, 'number' => $result['number']], $request->ip);
                // Lock the salesman's invoice rule and the company share on the issued invoice.
                \App\Models\InvoiceLedger::lockOnIssue($organizationId, $id);
                $this->toastIssued(Auth::requireCompleteSetup(), $id, $result['number']);
            } else {
                Session::toast('error', 'Saved as a draft, but not issued: ' . $result['error']);
            }
        } else {
            Session::toast('success', $draftMessage . ' Issue it when it is final.');
        }
        redirect($this->panelUrl($organizationId, $id));
    }

    /**
     * QR printed on an issued document: ZATCA's own QR from the cleared copy (standard documents),
     * else the signed 9-field QR, else (ZATCA not connected) the Phase 1 five-field QR.
     */
    private static function printQr(array $org, array $invoice, ?array $zatcaDoc): ?string
    {
        if ($zatcaDoc) {
            $cleared = ZatcaDocument::qrFromXml($zatcaDoc['cleared_xml'] ?? null);
            if ($cleared) {
                return $cleared;
            }
            if (!empty($zatcaDoc['qr'])) {
                return (string) $zatcaDoc['qr'];
            }
        }
        return ZatcaQr::forInvoice($org, $invoice);
    }

    /** After issuing: send to ZATCA (when connected) and say what happened. */
    private function toastIssued(array $org, int $id, string $number): void
    {
        $z = ZatcaSubmission::afterIssue($org, $id);
        $ok = $z['status'] === null || in_array($z['status'], ['CLEARED', 'REPORTED', 'PENDING'], true);
        Session::toast($ok ? 'success' : 'error', $number . ' issued and locked. ' . $z['message']);
    }

    /** "Send to ZATCA again" for a pending or unconfirmed document. */
    public function zatcaRetry(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();
        $id = (int) $request->string('id');
        $z = ZatcaSubmission::retry($org, $id);
        AuditLog::record((int) $org['id'], (int) $user['id'], 'invoice.zatca_retry', ['invoice_id' => $id, 'status' => $z['status']], $request->ip);
        Session::toast($z['sent'] ? 'success' : 'error', $z['message']);
        redirect($request->string('back') === 'panel' ? $this->panelUrl((int) $org['id'], $id) : '/invoices/view?id=' . $id);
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
            'nextNumber' => Invoice::nextNumberPreview((int) $org['id'], Invoice::docType($data['invoice'])),
            'quotation' => $data['quotation'],
            'original' => $data['original'] ?? null,
            'customerOptions' => $data['customerOptions'],
            'salesmanOptions' => $data['salesmanOptions'],
            'vatRates' => InvoiceService::VAT_RATES,
            'countries' => CustomerService::COUNTRIES,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'href' => url('/dashboard')],
                Invoice::isNote($data['invoice'])
                    ? ['label' => Invoice::DOC_LABEL[Invoice::docType($data['invoice'])] . 's', 'href' => url('/invoices?doc=' . Invoice::docType($data['invoice']))]
                    : ['label' => 'Invoices', 'href' => url('/invoices')],
                ['label' => $data['crumb']],
            ],
        ]);
    }

    private function input(Request $request): array
    {
        $items = $request->input('items', []);
        $input = [
            'invoice_type' => $request->string('invoice_type', Invoice::TYPE_STANDARD),
            'document_type' => in_array($request->string('document_type'), [Invoice::DOC_CREDIT, Invoice::DOC_DEBIT], true)
                ? $request->string('document_type') : Invoice::DOC_INVOICE,
            'note_reason' => $request->string('note_reason'),
            'customer_id' => $request->string('customer_id'),
            'salesman_id' => $request->string('salesman_id'),
            'invoice_date' => $request->string('invoice_date'),
            'expiry_date' => $request->string('expiry_date'),
            'project_name' => $request->string('project_name'),
            'notes' => $request->string('notes'),
            'show_stamp' => $request->string('show_stamp', '1'),
            'discount_enabled' => $request->string('discount_enabled', '0'),
            'discount_amount' => $request->string('discount_amount'),
            'retention_enabled' => $request->string('retention_enabled', '0'),
            'retention_mode' => $request->string('retention_mode', 'percent'),
            'retention_value' => $request->string('retention_value'),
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

    /** Basic package: at most N invoices a month (drafts included). Credit / debit notes are not counted. */
    private function guardInvoiceLimit(array $org, Request $request): void
    {
        if (\App\Services\Features::canCreateInvoice($org)) {
            return;
        }
        $u = \App\Services\Features::invoiceUsage($org);
        Session::toast('error', 'Your package allows ' . $u['limit'] . ' invoices a month and this month\'s ' . $u['limit'] . ' are used. Contact us to upgrade for unlimited invoices.');
        redirect('/invoices');
    }
}
