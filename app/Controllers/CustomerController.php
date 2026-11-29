<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Services\CustomerService;
use App\Services\OrganizationService;

final class CustomerController
{
    public function index(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $search = mb_substr($request->string('q'), 0, 100);
        $type = $request->string('type');
        $page = max(1, (int) $request->string('page', '1'));

        $result = Customer::paginate((int) $org['id'], $search, $type, $page);
        $pages = max(1, (int) ceil($result['total'] / Customer::PER_PAGE));
        if ($page > $pages) {
            $page = $pages;
            $result = Customer::paginate((int) $org['id'], $search, $type, $page);
        }

        View::render('customers/index', [
            'title' => 'Customers',
            'user' => $user,
            'organization' => $org,
            'displayName' => OrganizationService::displayName($org),
            'customers' => $result['rows'],
            'total' => $result['total'],
            'page' => $page,
            'pages' => $pages,
            'search' => $search,
            'type' => $type,
            'countries' => CustomerService::COUNTRIES,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'href' => url('/dashboard')],
                ['label' => 'Customers'],
            ],
        ]);
    }

    public function create(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        View::render('customers/form', [
            'title' => 'Add customer',
            'user' => $user,
            'organization' => $org,
            'displayName' => OrganizationService::displayName($org),
            'customer' => [
                'contact_type' => 'business',
                'country_code' => 'SA',
                'vat_treatment' => 'not_vat_registered',
            ],
            'isEdit' => false,
            'countries' => CustomerService::COUNTRIES,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'href' => url('/dashboard')],
                ['label' => 'Customers', 'href' => url('/customers')],
                ['label' => 'Add customer'],
            ],
        ]);
    }

    public function store(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $input = $this->input($request);
        $result = CustomerService::validate($input);
        if (!$result['ok']) {
            Session::flashErrors($result['errors'], $input);
            Session::toast('error', 'Please correct the highlighted fields.');
            redirect('/customers/create');
        }

        $id = Customer::create((int) $org['id'], $result['data']);
        \App\Models\Customer::setPhone((int) $org['id'], (int) $id, $request->string('phone'));
        AuditLog::record((int) $org['id'], (int) $user['id'], 'customer.created', ['customer_id' => $id], $request->ip);

        Session::toast('success', 'Customer added.');
        redirect('/customers');
    }

    public function edit(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $customer = Customer::find((int) $org['id'], (int) $request->string('id'));
        if (!$customer) {
            Session::toast('error', 'Customer not found.');
            redirect('/customers');
        }

        View::render('customers/form', [
            'title' => 'Edit customer',
            'user' => $user,
            'organization' => $org,
            'displayName' => OrganizationService::displayName($org),
            'customer' => $customer,
            'isEdit' => true,
            'countries' => CustomerService::COUNTRIES,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'href' => url('/dashboard')],
                ['label' => 'Customers', 'href' => url('/customers')],
                ['label' => 'Edit customer'],
            ],
        ]);
    }

    public function update(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $id = (int) $request->string('id');
        $customer = Customer::find((int) $org['id'], $id);
        if (!$customer) {
            Session::toast('error', 'Customer not found.');
            redirect('/customers');
        }

        $input = $this->input($request);
        $result = CustomerService::validate($input);
        if (!$result['ok']) {
            Session::flashErrors($result['errors'], $input);
            Session::toast('error', 'Please correct the highlighted fields.');
            redirect('/customers/edit?id=' . $id);
        }

        Customer::update((int) $org['id'], $id, $result['data']);
        \App\Models\Customer::setPhone((int) $org['id'], $id, $request->string('phone'));
        AuditLog::record((int) $org['id'], (int) $user['id'], 'customer.updated', ['customer_id' => $id], $request->ip);

        Session::toast('success', 'Customer updated.');
        redirect('/customers');
    }

    public function delete(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireCompleteSetup();

        $id = (int) $request->string('id');
        if (Customer::delete((int) $org['id'], $id)) {
            AuditLog::record((int) $org['id'], (int) $user['id'], 'customer.deleted', ['customer_id' => $id], $request->ip);
            Session::toast('success', 'Customer deleted.');
        } else {
            Session::toast('error', 'Customer not found.');
        }
        redirect('/customers');
    }

    private function input(Request $request): array
    {
        return [
            'contact_type' => $request->string('contact_type'),
            'contact_name' => $request->string('contact_name'),
            'country_code' => $request->string('country_code') ?: 'SA',
            'vat_treatment' => $request->string('vat_treatment'),
            'vat_number' => $request->string('vat_number'),
            'city' => $request->string('city'),
            'street_address' => $request->string('street_address'),
            'building_number' => $request->string('building_number'),
            'district' => $request->string('district'),
            'address_additional_number' => $request->string('address_additional_number'),
            'postal_code' => $request->string('postal_code'),
        ];
    }
}