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
        if ($result['ok']) {
            // District and city in Arabic (optional; the Arabic header falls back to the English ones).
            $arText = static fn (string $v): ?string => ($v = trim(mb_substr($v, 0, 150))) !== '' ? $v : null;
            \App\Core\Database::pdo()->prepare('UPDATE organizations SET district_ar = ?, city_ar = ? WHERE id = ?')
                ->execute([$arText($request->string('district_ar')), $arText($request->string('city_ar')), (int) $org['id']]);
        }
        if (!$result['ok']) {
            $input['district_ar'] = $request->string('district_ar');
            $input['city_ar'] = $request->string('city_ar');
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

    /**
     * Logo changed from a quotation / invoice editor (the logo box): saved as the company logo
     * without leaving the page. Answers JSON for the page script.
     */
    public function quickLogo(Request $request): void
    {
        $user = Auth::requireUser();
        $org = Auth::requireOrganization();
        header('Content-Type: application/json');
        $file = $request->file('logo');
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            echo json_encode(['ok' => false, 'error' => 'Choose an image file.']);
            exit;
        }
        $stored = \App\Core\Uploader::storeLogo($file, (int) $org['id']);
        if (!$stored['ok']) {
            echo json_encode(['ok' => false, 'error' => $stored['error']]);
            exit;
        }
        \App\Core\Uploader::deleteLogo($org['logo_path'] ?? null);
        \App\Core\Database::pdo()->prepare('UPDATE organizations SET logo_path = ?, logo_mime = ?, updated_at = NOW() WHERE id = ?')
            ->execute([$stored['path'], $stored['mime'], (int) $org['id']]);
        \App\Models\AuditLog::record((int) $org['id'], (int) $user['id'], 'organization.logo_changed', ['from' => 'editor'], $request->ip);
        echo json_encode(['ok' => true, 'url' => url('/media/logo') . '?v=' . time()]);
        exit;
    }
}
