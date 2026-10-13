<?php

declare(strict_types=1);

$base = 'http://localhost/Pos';
$cookie = sys_get_temp_dir() . '/pos_test_cookies.txt';
@unlink($cookie);

$failed = 0;
$passed = 0;
$unique = 'qa' . bin2hex(random_bytes(4));
$email = $unique . '@example.com';
$password = 'Secret123';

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

function http(string $method, string $url, array $fields = [], bool $follow = true): array
{
    global $cookie;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => $follow,
        CURLOPT_COOKIEJAR => $cookie,
        CURLOPT_COOKIEFILE => $cookie,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_TIMEOUT => 20,
    ]);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
    }
    $raw = curl_exec($ch);
    $info = curl_getinfo($ch);
    curl_close($ch);
    if ($raw === false) {
        return ['status' => 0, 'body' => '', 'headers' => '', 'url' => $url];
    }
    $headerSize = $info['header_size'] ?? 0;
    return [
        'status' => (int) $info['http_code'],
        'url' => $info['url'] ?? $url,
        'headers' => substr($raw, 0, $headerSize),
        'body' => substr($raw, $headerSize),
    ];
}

function csrfFrom(string $html): string
{
    if (preg_match('/name="_token" value="([^"]+)"/', $html, $m)) {
        return $m[1];
    }
    return '';
}

$register = http('GET', $base . '/register');
expect($register['status'] === 200 && str_contains($register['body'], 'Create company account'), 'Register page loads');
$token = csrfFrom($register['body']);
expect($token !== '', 'CSRF token present');

$bad = http('POST', $base . '/register', [
    '_token' => $token,
    'company_name' => '',
    'contact_person_name' => 'Ali',
    'email' => 'not-an-email',
    'mobile_number' => '123',
    'password' => 'x',
    'password_confirmation' => 'y',
], true);
expect(str_contains($bad['body'], 'required') || str_contains($bad['body'], 'valid'), 'Invalid signup rejected');

$register = http('GET', $base . '/register');
$token = csrfFrom($register['body']);
$ok = http('POST', $base . '/register', [
    '_token' => $token,
    'company_name' => 'Acme Trading',
    'contact_person_name' => 'عبد الله علي',
    'email' => $email,
    'mobile_number' => '0512345678',
    'password' => $password,
    'password_confirmation' => $password,
    'terms' => '1',
], true);
expect($ok['status'] === 200 && (str_contains($ok['body'], 'Organization') || str_contains($ok['url'], 'organization')), 'Signup succeeds and lands on setup');

$logoutToken = csrfFrom($ok['body']);
http('POST', $base . '/logout', ['_token' => $logoutToken], true);

$register = http('GET', $base . '/register');
$token = csrfFrom($register['body']);
$dup = http('POST', $base . '/register', [
    '_token' => $token,
    'company_name' => 'Other Co',
    'contact_person_name' => 'Sara Ahmed',
    'email' => $email,
    'mobile_number' => '0598765432',
    'password' => $password,
    'password_confirmation' => $password,
    'terms' => '1',
], true);
expect(str_contains($dup['body'], 'already exists'), 'Duplicate email handled');

@unlink($cookie);
$dash = http('GET', $base . '/dashboard', [], false);
expect($dash['status'] === 302 && (str_contains($dash['headers'], '/login') || str_contains($dash['headers'], 'login')), 'Dashboard protected');

$loginPage = http('GET', $base . '/login');
$token = csrfFrom($loginPage['body']);
$badLogin = http('POST', $base . '/login', [
    '_token' => $token,
    'login' => $email,
    'password' => 'WrongPass1',
], true);
expect(str_contains($badLogin['body'], 'Invalid credentials') || str_contains($badLogin['body'], 'Too many'), 'Invalid login rejected generically');

$loginPage = http('GET', $base . '/login');
$token = csrfFrom($loginPage['body']);
$goodLogin = http('POST', $base . '/login', [
    '_token' => $token,
    'login' => $email,
    'password' => $password,
], true);
expect($goodLogin['status'] === 200 && str_contains($goodLogin['body'], 'organization'), 'Login with email succeeds');

$orgPage = http('GET', $base . '/settings/organization');
$token = csrfFrom($orgPage['body']);
$invalidOrg = http('POST', $base . '/settings/organization', [
    '_token' => $token,
    'company_name_en' => 'Acme Trading',
    'company_name_ar' => 'شركة أكمي للتجارة',
    'street_address' => 'JQJC6176',
    'building_number' => '12',
    'district' => 'Olaya',
    'city' => 'Riyadh',
    'country_code' => 'SA',
    'postal_code' => '1234',
    'crn' => '12345',
    'vat_registered' => '0',
    'vat_number' => '',
], true);
expect(str_contains($invalidOrg['body'], 'exactly') || str_contains($invalidOrg['body'], 'digits'), 'Org validation rejects short postal/CRN/building');

$orgPage = http('GET', $base . '/settings/organization');
$token = csrfFrom($orgPage['body']);
$validOrg = http('POST', $base . '/settings/organization', [
    '_token' => $token,
    'company_name_en' => 'Acme Trading',
    'company_name_ar' => 'شركة أكمي للتجارة',
    'street_address' => 'JQJC6176',
    'building_number' => '1234',
    'district' => 'Al Olaya',
    'city' => 'Riyadh',
    'country_code' => 'SA',
    'postal_code' => '11564',
    'crn' => '1' . str_pad((string) random_int(0, 999999999), 9, '0', STR_PAD_LEFT),
    'vat_registered' => '0',
    'vat_number' => '',
], true);
expect($validOrg['status'] === 200 && (str_contains($validOrg['body'], 'Dashboard') || str_contains($validOrg['url'], 'dashboard')), 'Organization profile saves and opens dashboard');

$reload = http('GET', $base . '/settings/organization');
expect(str_contains($reload['body'], 'Acme Trading') && str_contains($reload['body'], 'شركة أكمي للتجارة') && str_contains($reload['body'], '1010'), 'Saved organization data reloads');

echo "\n{$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
