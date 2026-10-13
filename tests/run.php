<?php

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Validator;
use App\Services\OrganizationService;
use App\Services\PhoneNormalizer;

$failed = 0;
$passed = 0;

function expect(bool $cond, string $label): void
{
    global $failed, $passed;
    if ($cond) {
        $passed++;
        echo "PASS  {$label}\n";
    } else {
        $failed++;
        echo "FAIL  {$label}\n";
    }
}

expect(PhoneNormalizer::normalize('0512345678') === '+966512345678', 'Normalize 05xxxxxxxx');
expect(PhoneNormalizer::normalize('+966512345678') === '+966512345678', 'Normalize +9665xxxxxxxx');
expect(PhoneNormalizer::normalize('966512345678') === '+966512345678', 'Normalize 9665xxxxxxxx');
expect(PhoneNormalizer::normalize('512345678') === '+966512345678', 'Normalize 5xxxxxxxx');
expect(PhoneNormalizer::normalize('412345678') === null, 'Reject non-5 mobile');
expect(PhoneNormalizer::normalize('051234567') === null, 'Reject short mobile');

$v = Validator::make(['email' => 'bad'])->email('email');
expect($v->fails() && isset($v->errors()['email']), 'Invalid email rejected');

$v = Validator::make(['email' => 'ok@example.com'])->email('email');
expect(!$v->fails(), 'Valid email accepted');

$v = Validator::make(['password' => 'short', 'password_confirmation' => 'x'])->password()->confirmed('password', 'password_confirmation');
expect($v->fails(), 'Weak password and mismatch rejected');

$v = Validator::make(['password' => 'Secret123', 'password_confirmation' => 'Secret123'])->password()->confirmed('password', 'password_confirmation');
expect(!$v->fails(), 'Policy-compliant password accepted');

$v = Validator::make(['contact_person_name' => 'عبد الله محمد'])->personName('contact_person_name');
expect(!$v->fails(), 'Arabic contact name accepted');

$v = Validator::make(['company_name' => 'شركة النور'])->companyName('company_name', 'Company name');
expect(!$v->fails(), 'Arabic company name accepted');

$v = Validator::make(['company_name_en' => 'شركة'])->englishCompanyName('company_name_en');
expect($v->fails(), 'Arabic rejected in English name');

$v = Validator::make(['company_name_ar' => 'Acme'])->arabicCompanyName('company_name_ar');
expect($v->fails(), 'Latin-only rejected in Arabic name');

$v = Validator::make(['postal_code' => '1234'])->digits('postal_code', 5, 'Postal code');
expect($v->fails(), 'Short postal code rejected');

$v = Validator::make(['postal_code' => '12345'])->digits('postal_code', 5, 'Postal code');
expect(!$v->fails(), '5-digit postal code accepted');

$v = Validator::make(['crn' => '123456789'])->digits('crn', 10, 'CRN');
expect($v->fails(), '9-digit CRN rejected');

$v = Validator::make(['crn' => '1234567890'])->digits('crn', 10, 'CRN');
expect(!$v->fails(), '10-digit CRN accepted');

$v = Validator::make(['vat_number' => ''])->vatNumber('vat_number', false);
expect(!$v->fails(), 'Empty VAT allowed when optional');

$v = Validator::make(['vat_number' => ''])->vatNumber('vat_number', true);
expect($v->fails(), 'Empty VAT rejected when registered');

$v = Validator::make(['vat_number' => '301234567890121'])->vatNumber('vat_number', true);
expect($v->fails(), 'VAT not ending with 3 rejected');

$v = Validator::make(['vat_number' => '301234567890121'])->vatNumber('vat_number', false);
expect($v->fails(), 'Invalid VAT rejected even if optional when provided');

$v = Validator::make(['vat_number' => '312345678901233'])->vatNumber('vat_number', true);
expect(!$v->fails(), 'Valid VAT 15 digits start/end 3');

$v = Validator::make(['building_number' => '12a'])->digits('building_number', 4, 'Building number');
expect($v->fails(), 'Non-digit building number rejected');

$v = Validator::make(['street_address' => 'JQJC6176'])->addressText('street_address', 'Street address');
expect(!$v->fails(), 'National Address short code accepted');

$hash = password_hash('Secret123', PASSWORD_DEFAULT);
expect($hash !== 'Secret123' && password_verify('Secret123', $hash), 'Password hashing and verify');

$incomplete = ['company_name_en' => 'Acme', 'company_name_ar' => ''];
expect(!OrganizationService::isComplete($incomplete), 'Incomplete org detected');

$complete = [
    'company_name_en' => 'Acme Trading',
    'company_name_ar' => 'شركة أكمي',
    'street_address' => 'JQJC6176',
    'building_number' => '1234',
    'district' => 'Al Olaya',
    'city' => 'Riyadh',
    'country_code' => 'SA',
    'postal_code' => '12345',
    'crn' => '1010123456',
    'vat_registered' => 0,
    'vat_number' => null,
];
expect(OrganizationService::isComplete($complete), 'Complete org without VAT');
$complete['vat_registered'] = 1;
expect(!OrganizationService::isComplete($complete), 'VAT-registered without number incomplete');
$complete['vat_number'] = '312345678901233';
expect(OrganizationService::isComplete($complete), 'VAT-registered complete');
expect(OrganizationService::displayName($complete) === 'Acme Trading / شركة أكمي', 'Dual-language display name');

echo "\n{$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
