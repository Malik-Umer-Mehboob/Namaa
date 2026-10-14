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
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $search = mb_substr($request->string('q'), 0, 100);
        $salesmanId = (int) $request->string('salesman');
        $page = max(1, (int) $request->string('page', '1'));

        $result = Quotation::paginate((int) $org['id'], $search, $salesmanId, $page);
        $pages = max(1, (int) ceil($result['total'] / Quotation::PER_PAGE));
        if ($page > $pages) {
            $page = $pages;
            $result = Quotation::paginate((int) $org['id'], $search, $salesmanId, $page);
        }

        View::render('quotations/index', [
            'title' => 'Quotations',
            'user' => $user,
            'organization' => $org,
            'displayName' => OrganizationService::displayName($org),
            'quotations' => $result['rows'],
            'total' => $result['total'],
            'page' => $page,
            'pages' => $pages,
            'search' => $search,
            'salesmanId' => $salesmanId,
            'salesmen' => Salesman::options((int) $org['id']),
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'href' => url('/dashboard')],
                ['label' => 'Quotations'],
            ],
        ]);
    }

    public function create(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $this->renderForm($user, $org, [
            'title' => 'Create quotation',
            'quotation' => [
                'customer_id' => '',
                'salesman_id' => '',
                'quote_date' => date('Y-m-d'),
                'project_name' => '',
                'notes' => '',
                'items' => [['description' => '', 'quantity' => '1', 'unit_price' => '', 'vat_rate' => '15']],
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
        $result = QuotationService::validate($input, (int) $org['id']);
        if (!$result['ok']) {
            Session::flashErrors($result['errors'], $input);
            Session::toast('error', 'Please correct the highlighted fields.');
            redirect('/quotations/create');
        }

        $id = Quotation::create((int) $org['id'], $result['header'], $result['items']);
        $saved = Quotation::find((int) $org['id'], $id);
        AuditLog::record((int) $org['id'], (int) $user['id'], 'quotation.created', ['quotation_id' => $id, 'number' => $saved['quote_number'] ?? null], $request->ip);

        Session::toast('success', 'Quotation ' . ($saved['quote_number'] ?? '') . ' created.');
        redirect('/quotations/view?id=' . $id);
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

        $items = [];
        foreach ($quotation['items'] as $row) {
            $items[] = [
                'description' => $row['description'],
                'quantity' => fmt_qty($row['quantity']),
                'unit_price' => number_format((float) $row['unit_price'], 2, '.', ''),
                'vat_rate' => (string) (int) $row['vat_rate'],
            ];
        }
        $quotation['items'] = $items ?: [['description' => '', 'quantity' => '1', 'unit_price' => '', 'vat_rate' => '15']];

        $this->renderForm($user, $org, [
            'title' => 'Edit ' . $quotation['quote_number'],
            'quotation' => $quotation,
            'isEdit' => true,
            'customerOptions' => Customer::options((int) $org['id'], (int) $quotation['customer_id']),
            'salesmanOptions' => Salesman::options((int) $org['id'], (int) $quotation['salesman_id']),
            'crumb' => 'Edit ' . $quotation['quote_number'],
        ]);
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
        $result = QuotationService::validate($input, (int) $org['id'], (int) $existing['customer_id'], (int) $existing['salesman_id']);
        if (!$result['ok']) {
            Session::flashErrors($result['errors'], $input);
            Session::toast('error', 'Please correct the highlighted fields.');
            redirect('/quotations/edit?id=' . $id);
        }

        Quotation::update((int) $org['id'], $id, $result['header'], $result['items']);
        AuditLog::record((int) $org['id'], (int) $user['id'], 'quotation.updated', ['quotation_id' => $id], $request->ip);

        Session::toast('success', 'Quotation ' . $existing['quote_number'] . ' updated.');
        redirect('/quotations/view?id=' . $id);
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
        redirect('/quotations');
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
        ], null);
    }

    /** Quick add of a customer from the quotation form. Answers with JSON. */
    public function quickCustomer(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $input = [
            'contact_type' => $request->string('contact_type') ?: 'business',
            'contact_name' => $request->string('contact_name'),
            'country_code' => 'SA',
            'vat_treatment' => 'not_vat_registered',
            'city' => '',
            'street_address' => '',
            'building_number' => '',
            'district' => '',
            'address_additional_number' => '',
            'postal_code' => '',
        ];
        $result = CustomerService::validate($input);
        if (!$result['ok']) {
            $message = $result['errors']['contact_name'] ?? ($result['errors']['contact_type'] ?? 'Enter a valid name.');
            $this->json(['ok' => false, 'error' => $message], 422);
        }

        $id = Customer::create((int) $org['id'], $input);
        AuditLog::record((int) $org['id'], (int) $user['id'], 'customer.created', ['customer_id' => $id], $request->ip);
        $this->json(['ok' => true, 'id' => $id, 'name' => $input['contact_name']]);
    }

    private function renderForm(array $user, array $org, array $data): void
    {
        View::render('quotations/form', [
            'title' => $data['title'],
            'user' => $user,
            'organization' => $org,
            'displayName' => OrganizationService::displayName($org),
            'quotation' => $data['quotation'],
            'isEdit' => $data['isEdit'],
            'customerOptions' => $data['customerOptions'],
            'salesmanOptions' => $data['salesmanOptions'],
            'vatRates' => QuotationService::VAT_RATES,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'href' => url('/dashboard')],
                ['label' => 'Quotations', 'href' => url('/quotations')],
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
            'project_name' => $request->string('project_name'),
            'notes' => $request->string('notes'),
            'items' => is_array($items) ? $items : [],
        ];
    }

    private function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
