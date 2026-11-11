<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Services\OrganizationService;

final class OrganizationController
{
    public function edit(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireOrganization();
        $complete = OrganizationService::isComplete($org);

        View::render('settings/organization', [
            'title' => $complete ? 'Organization settings' : 'Organization setup',
            'user' => $user,
            'organization' => $org,
            'displayName' => OrganizationService::displayName($org),
            'setupComplete' => $complete,
            'onboarding' => !$complete,
            'progress' => OrganizationService::completionPercent($org),
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'href' => $complete ? url('/dashboard') : null],
                ['label' => 'Settings', 'href' => url('/settings')],
                ['label' => 'Organization'],
            ],
        ]);
    }

    public function update(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireOrganization();
        $input = [
            'company_name_en' => $request->string('company_name_en'),
            'company_name_ar' => $request->string('company_name_ar'),
            'street_address' => $request->string('street_address'),
            'address_ar' => $request->string('address_ar'),
            'building_number' => $request->string('building_number'),
            'district' => $request->string('district'),
            'city' => $request->string('city'),
            'country_code' => $request->string('country_code') ?: 'SA',
            'postal_code' => $request->string('postal_code'),
            'crn' => $request->string('crn'),
            'contact_email' => $request->string('contact_email'),
            'contact_phone' => $request->string('contact_phone'),
            'vat_registered' => $request->bool('vat_registered') ? '1' : '0',
            'vat_number' => $request->string('vat_number'),
        ];

        $result = OrganizationService::save((int) $org['id'], (int) $user['id'], $input, $request->file('logo'), $request->file('stamp'), $request->ip, $request->file('invoice_stamp'), $request->file('contract_stamp'));
        if (!$result['ok']) {
            Session::flashErrors($result['errors'], $input);
            if (isset($result['errors']['logo'])) {
                Session::toast('error', $result['errors']['logo']);
            } elseif (isset($result['errors']['stamp'])) {
                Session::toast('error', $result['errors']['stamp']);
            } elseif (isset($result['errors']['invoice_stamp'])) {
                Session::toast('error', $result['errors']['invoice_stamp']);
            } elseif (isset($result['errors']['contract_stamp'])) {
                Session::toast('error', $result['errors']['contract_stamp']);
            } else {
                Session::toast('error', 'Please correct the highlighted fields.');
            }
            redirect('/settings/organization');
        }

        Session::toast('success', 'Organization profile saved.');
        $saved = $result['organization'];
        if (OrganizationService::isComplete($saved)) {
            redirect('/dashboard');
        }
        redirect('/settings/organization');
    }

    public function removeLogo(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireOrganization();
        OrganizationService::removeLogo((int) $org['id'], (int) $user['id'], $request->ip);
        Session::toast('success', 'Company logo removed.');
        redirect('/settings/organization');
    }

    public function removeStamp(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireOrganization();
        OrganizationService::removeStamp((int) $org['id'], (int) $user['id'], $request->ip);
        Session::toast('success', 'Quotation stamp removed.');
        redirect('/settings/organization');
    }

    public function removeInvoiceStamp(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireOrganization();
        OrganizationService::removeInvoiceStamp((int) $org['id'], (int) $user['id'], $request->ip);
        Session::toast('success', 'Invoice stamp removed.');
        redirect('/settings/organization');
    }

    public function removeContractStamp(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireOrganization();
        OrganizationService::removeContractStamp((int) $org['id'], (int) $user['id'], $request->ip);
        Session::toast('success', 'Contract stamp removed.');
        redirect('/settings/organization');
    }
}
