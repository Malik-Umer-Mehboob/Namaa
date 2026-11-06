<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Validator;

final class CustomerService
{
    public const COUNTRIES = [
        'SA' => 'Kingdom of Saudi Arabia',
        'AE' => 'United Arab Emirates',
        'KW' => 'Kuwait',
        'BH' => 'Bahrain',
        'OM' => 'Oman',
        'QA' => 'Qatar',
    ];

    /**
     * @return array{ok:bool,errors:array<string,string>,data:array<string,string>}
     */
    public static function validate(array $input): array
    {
        // A customer that is not VAT-registered keeps no VAT number.
        $input['vat_number'] = preg_replace('/\s+/', '', (string) ($input['vat_number'] ?? '')) ?? '';
        $isRegistered = ($input['vat_treatment'] ?? '') === 'vat_registered';
        if (!$isRegistered) {
            $input['vat_number'] = '';
        }
        $v = Validator::make($input);

        $v->required('contact_type', 'Contact type')
            ->in('contact_type', ['business', 'individual'], 'Select a valid contact type.');

        $v->required('contact_name', 'Contact name')
            ->max('contact_name', 191, 'Contact name')
            ->companyName('contact_name', 'Contact name');

        $v->required('country_code', 'Country')->country('country_code');

        $v->required('vat_treatment', 'VAT treatment')
            ->in('vat_treatment', ['vat_registered', 'not_vat_registered'], 'Select a valid VAT treatment.');

        // VAT number: required (15 digits, 3…3) for a VAT-registered customer.
        $v->vatNumber('vat_number', $isRegistered);

        $v->max('city', 150, 'City')->addressText('city', 'City');
        $v->max('street_address', 255, 'Street address')->addressText('street_address', 'Street address');
        $v->max('district', 150, 'District')->addressText('district', 'District');

        // Saudi National Address uses fixed-length numbers; other GCC countries are more flexible.
        if (($input['country_code'] ?? '') === 'SA') {
            $v->digits('building_number', 4, 'Building number');
            $v->digits('address_additional_number', 4, 'Address additional number');
            $v->digits('postal_code', 5, 'Postal code');
        } else {
            $v->digitRange('building_number', 1, 10, 'Building number');
            $v->digitRange('address_additional_number', 1, 10, 'Address additional number');
            $v->digitRange('postal_code', 1, 10, 'Postal code');
        }

        $errors = $v->errors();
        if (isset($errors['vat_number']) && str_contains($errors['vat_number'], 'organization')) {
            $errors['vat_number'] = 'VAT number is required for a VAT-registered customer.';
        }
        return ['ok' => !$v->fails(), 'errors' => $errors, 'data' => $input];
    }
}