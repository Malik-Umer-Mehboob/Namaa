<?php

$cookie = sys_get_temp_dir() . '/pos_debug_cookies.txt';
@unlink($cookie);

function req($method, $url, $fields = []) {
    global $cookie;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR => $cookie,
        CURLOPT_COOKIEFILE => $cookie,
    ]);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
    }
    $raw = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $parts = preg_split("/\r\n\r\n/", $raw, 2);
    return [$code, $parts[0] ?? '', $parts[1] ?? $raw];
}

[$code, $h, $b] = req('GET', 'http://localhost/Pos/register');
echo "GET register: $code\n";
echo substr($h, 0, 400) . "\n";
preg_match('/name="_token" value="([^"]+)"/', $b, $m);
$token = $m[1] ?? '';
echo "token=" . substr($token, 0, 16) . " len=" . strlen($token) . " bodylen=" . strlen($b) . "\n";
echo "has Create: " . (str_contains($b, 'Create company account') ? 'yes' : 'no') . "\n";

[$code, $h, $b] = req('POST', 'http://localhost/Pos/register', [
    '_token' => $token,
    'company_name' => '',
    'contact_person_name' => 'Ali',
    'email' => 'not-an-email',
    'mobile_number' => '123',
    'password' => 'x',
    'password_confirmation' => 'y',
]);
echo "\nPOST invalid: $code\n";
echo substr($h, 0, 500) . "\n";
echo "body snippet: " . substr(strip_tags($b), 0, 400) . "\n";
