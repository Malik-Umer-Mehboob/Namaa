<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Uploader;
use App\Core\Validator;
use App\Models\AuditLog;
use App\Models\Organization;
use PDOException;

final class OrganizationService
{
    public static function isComplete(?array $org): bool
    {
        if (!$org) {
            return false;
        }
        $required = ['company_name_en', 'company_name_ar', 'street_address', 'building_number', 'district', 'city', 'country_code', 'postal_code', 'crn'];
        foreach ($required as $key) {
            if (trim((string) ($org[$key] ?? '')) === '') {
                return false;
            }
        }
        if (!preg_match('/^\d{4}$/', (string) $org['building_number'])) {
            return false;
        }
        if (!preg_match('/^\d{5}$/', (string) $org['postal_code'])) {
            return false;
        }
        if (!preg_match('/^\d{10}$/', (string) $org['crn'])) {
            return false;
        }
        if ((int) $org['vat_registered'] === 1) {
            return (bool) preg_match('/^3\d{13}3$/', (string) ($org['vat_number'] ?? ''));
        }
        return true;
    }

    public static function completionPercent(array $org): int
    {
        $checks = [
            trim((string) ($org['company_name_en'] ?? '')) !== '',
            trim((string) ($org['company_name_ar'] ?? '')) !== '',
            trim((string) ($org['street_address'] ?? '')) !== '',
            preg_match('/^\d{4}$/', (string) ($org['building_number'] ?? '')),
            trim((string) ($org['district'] ?? '')) !== '',
            trim((string) ($org['city'] ?? '')) !== '',
            trim((string) ($org['country_code'] ?? '')) !== '',
            preg_match('/^\d{5}$/', (string) ($org['postal_code'] ?? '')),
            preg_match('/^\d{10}$/', (string) ($org['crn'] ?? '')),
            (int) ($org['vat_registered'] ?? 0) !== 1 || preg_match('/^3\d{13}3$/', (string) ($org['vat_number'] ?? '')),
        ];
        $done = count(array_filter($checks));
        return (int) round(($done / count($checks)) * 100);
    }

    public static function displayName(array $org): string
    {
        $en = trim((string) ($org['company_name_en'] ?? ''));
        $ar = trim((string) ($org['company_name_ar'] ?? ''));
        if ($en !== '' && $ar !== '') {
            return $en . ' / ' . $ar;
        }
        if ($en !== '') {
            return $en;
        }
        if ($ar !== '') {
            return $ar;
        }
        return (string) ($org['signup_company_name'] ?? 'Your organization');
    }

    public static function validate(array $input, int $orgId): Validator
    {
        $vatRegistered = in_array($input['vat_registered'] ?? '0', ['1', 'on', true, 1], true);
        $v = Validator::make($input);
        $v->required('company_name_en', 'English company name')
            ->max('company_name_en', 191, 'English company name')
            ->englishCompanyName('company_name_en')
            ->required('company_name_ar', 'Arabic company name')
            ->max('company_name_ar', 191, 'Arabic company name')
            ->arabicCompanyName('company_name_ar')
            ->required('street_address', 'Street address')
            ->max('street_address', 255, 'Street address')
            ->addressText('street_address', 'Street address')
            ->required('building_number', 'Building number')
            ->digits('building_number', 4, 'Building number')
            ->required('district', 'District')
            ->max('district', 150, 'District')
            ->addressText('district', 'District')
            ->required('city', 'City')
            ->max('city', 150, 'City')
            ->addressText('city', 'City')
            ->required('country_code', 'Country')
            ->country('country_code')
            ->required('postal_code', 'Postal code')
            ->digits('postal_code', 5, 'Postal code')
            ->required('crn', 'Commercial registration number')
            ->digits('crn', 10, 'Commercial registration number')
            ->vatNumber('vat_number', $vatRegistered);

        $v->max('address_ar', 255, 'Arabic address')->arabicAddress('address_ar');
        // Optional contact details printed on documents.
        $email = trim((string) ($input['contact_email'] ?? ''));
        if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 191)) {
            $v->fail('contact_email', 'Enter a valid email address.');
        }
        $phone = trim((string) ($input['contact_phone'] ?? ''));
        if ($phone !== '' && !preg_match('/^\+?[0-9 ()-]{5,25}$/', $phone)) {
            $v->fail('contact_phone', 'Enter a valid phone number.');
        }

        $crn = $v->value('crn');
        if ($crn !== '' && Organization::crnTaken($crn, $orgId)) {
            $v->fail('crn', 'This commercial registration number is already registered.');
        }
        $vat = $v->value('vat_number');
        if ($vat !== '' && Organization::vatTaken($vat, $orgId)) {
            $v->fail('vat_number', 'This VAT registration number is already registered.');
        }

        return $v;
    }

    /** @return array{ok:true, organization:array}|array{ok:false, errors:array<string,string>} */
    public static function save(int $orgId, int $userId, array $input, ?array $logoFile, ?array $stampFile, string $ip, ?array $invoiceStampFile = null, ?array $contractStampFile = null): array
    {
        $org = Organization::find($orgId);
        if (!$org || !Organization::userBelongs($orgId, $userId)) {
            return ['ok' => false, 'errors' => ['_form' => 'You are not allowed to update this organization.']];
        }

        $v = self::validate($input, $orgId);
        if ($v->fails()) {
            return ['ok' => false, 'errors' => $v->errors()];
        }

        $vatRegistered = in_array($input['vat_registered'] ?? '0', ['1', 'on', true, 1], true);
        $payload = [
            'company_name_en' => $v->value('company_name_en'),
            'company_name_ar' => $v->value('company_name_ar'),
            'street_address' => $v->value('street_address'),
            'address_ar' => $v->value('address_ar') !== '' ? $v->value('address_ar') : null,
            'building_number' => $v->value('building_number'),
            'district' => $v->value('district'),
            'city' => $v->value('city'),
            'country_code' => $v->value('country_code') ?: 'SA',
            'postal_code' => $v->value('postal_code'),
            'crn' => $v->value('crn'),
            'contact_email' => trim((string) ($input['contact_email'] ?? '')) ?: null,
            'contact_phone' => trim((string) ($input['contact_phone'] ?? '')) ?: null,
            'vat_registered' => $vatRegistered,
            'vat_number' => $v->value('vat_number') !== '' ? $v->value('vat_number') : null,
            'setup_completed_at' => null,
        ];
        $payload['setup_completed_at'] = self::isComplete($payload + ['id' => $orgId]) ? date('Y-m-d H:i:s') : null;

        // Store uploaded images first; nothing is saved if one of them is invalid.
        $newLogo = null;
        $newStamp = null;

        if ($logoFile && (int) ($logoFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $stored = Uploader::storeLogo($logoFile, $orgId);
            if (!$stored['ok']) {
                return ['ok' => false, 'errors' => ['logo' => $stored['error']]];
            }
            $newLogo = $stored;
        }

        if ($stampFile && (int) ($stampFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $stored = Uploader::storeStamp($stampFile, $orgId);
            if (!$stored['ok']) {
                if ($newLogo) {
                    Uploader::deleteLogo($newLogo['path']);
                }
                return ['ok' => false, 'errors' => ['stamp' => $stored['error']]];
            }
            $newStamp = $stored;
        }

        // Invoice stamp: same rules as the quotation stamp, stored in the same folder.
        $newInvoiceStamp = null;
        if ($invoiceStampFile && (int) ($invoiceStampFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $stored = Uploader::storeStamp($invoiceStampFile, $orgId);
            if (!$stored['ok']) {
                if ($newLogo) {
                    Uploader::deleteLogo($newLogo['path']);
                }
                if ($newStamp) {
                    Uploader::deleteStamp($newStamp['path']);
                }
                return ['ok' => false, 'errors' => ['invoice_stamp' => $stored['error']]];
            }
            $newInvoiceStamp = $stored;
        }

        // Contract stamp: same rules again.
        $newContractStamp = null;
        if ($contractStampFile && (int) ($contractStampFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $stored = Uploader::storeStamp($contractStampFile, $orgId);
            if (!$stored['ok']) {
                foreach ([$newLogo ? ['logo', $newLogo] : null, $newStamp ? ['stamp', $newStamp] : null, $newInvoiceStamp ? ['stamp', $newInvoiceStamp] : null] as $f) {
                    if ($f) {
                        $f[0] === 'logo' ? Uploader::deleteLogo($f[1]['path']) : Uploader::deleteStamp($f[1]['path']);
                    }
                }
                return ['ok' => false, 'errors' => ['contract_stamp' => $stored['error']]];
            }
            $newContractStamp = $stored;
        }

        $pdo = Database::pdo();
        try {
            $pdo->beginTransaction();
            Organization::updateProfile($orgId, $payload);
            if ($newLogo) {
                Organization::updateLogo($orgId, $newLogo['path'], $newLogo['mime']);
            }
            if ($newStamp) {
                Organization::updateStamp($orgId, $newStamp['path'], $newStamp['mime']);
            }
            if ($newInvoiceStamp) {
                Organization::updateInvoiceStamp($orgId, $newInvoiceStamp['path'], $newInvoiceStamp['mime']);
            }
            if ($newContractStamp) {
                Organization::updateContractStamp($orgId, $newContractStamp['path'], $newContractStamp['mime']);
            }
            AuditLog::record($orgId, $userId, 'organization.updated', [
                'fields' => array_keys($payload),
            ], $ip);
            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($newLogo) {
                Uploader::deleteLogo($newLogo['path']);
            }
            if ($newStamp) {
                Uploader::deleteStamp($newStamp['path']);
            }
            if ($newInvoiceStamp) {
                Uploader::deleteStamp($newInvoiceStamp['path']);
            }
            if ($newContractStamp) {
                Uploader::deleteStamp($newContractStamp['path']);
            }
            if ((int) $e->errorInfo[1] === 1062) {
                return ['ok' => false, 'errors' => ['crn' => 'A unique registration value is already in use.']];
            }
            return ['ok' => false, 'errors' => ['_form' => 'Unable to save organization settings.']];
        }

        // Old files are removed only after the database change is committed.
        if ($newLogo) {
            Uploader::deleteLogo($org['logo_path'] ?? null);
        }
        if ($newStamp) {
            Uploader::deleteStamp($org['stamp_path'] ?? null);
        }
        if ($newInvoiceStamp) {
            Uploader::deleteStamp($org['invoice_stamp_path'] ?? null);
        }
        if ($newContractStamp) {
            Uploader::deleteStamp($org['contract_stamp_path'] ?? null);
        }

        return ['ok' => true, 'organization' => Organization::find($orgId)];
    }

    public static function removeLogo(int $orgId, int $userId, string $ip): bool
    {
        $org = Organization::find($orgId);
        if (!$org || !Organization::userBelongs($orgId, $userId)) {
            return false;
        }
        Uploader::deleteLogo($org['logo_path'] ?? null);
        Organization::updateLogo($orgId, null, null);
        AuditLog::record($orgId, $userId, 'organization.logo_removed', [], $ip);
        return true;
    }

    public static function removeStamp(int $orgId, int $userId, string $ip): bool
    {
        $org = Organization::find($orgId);
        if (!$org || !Organization::userBelongs($orgId, $userId)) {
            return false;
        }
        Uploader::deleteStamp($org['stamp_path'] ?? null);
        Organization::updateStamp($orgId, null, null);
        AuditLog::record($orgId, $userId, 'organization.stamp_removed', [], $ip);
        return true;
    }

    public static function removeInvoiceStamp(int $orgId, int $userId, string $ip): bool
    {
        $org = Organization::find($orgId);
        if (!$org || !Organization::userBelongs($orgId, $userId)) {
            return false;
        }
        Uploader::deleteStamp($org['invoice_stamp_path'] ?? null);
        Organization::updateInvoiceStamp($orgId, null, null);
        AuditLog::record($orgId, $userId, 'organization.invoice_stamp_removed', [], $ip);
        return true;
    }

    public static function removeContractStamp(int $orgId, int $userId, string $ip): bool
    {
        $org = Organization::find($orgId);
        if (!$org || !Organization::userBelongs($orgId, $userId)) {
            return false;
        }
        Uploader::deleteStamp($org['contract_stamp_path'] ?? null);
        Organization::updateContractStamp($orgId, null, null);
        AuditLog::record($orgId, $userId, 'organization.contract_stamp_removed', [], $ip);
        return true;
    }
}
