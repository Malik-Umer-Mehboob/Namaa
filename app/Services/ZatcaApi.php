<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Env;

/**
 * HTTP client for ZATCA's FATOORA APIs.
 * Base addresses can be overridden per installation in .env (ZATCA_URL_SANDBOX, ZATCA_URL_SIMULATION,
 * ZATCA_URL_PRODUCTION). Check them against ZATCA's current API documentation before going live.
 */
final class ZatcaApi
{
    private const DEFAULT_URLS = [
        'sandbox' => 'https://gw-fatoora.zatca.gov.sa/e-invoicing/developer-portal',
        'simulation' => 'https://gw-fatoora.zatca.gov.sa/e-invoicing/simulation',
        'production' => 'https://gw-fatoora.zatca.gov.sa/e-invoicing/core',
    ];

    public static function baseUrl(string $environment): string
    {
        $env = (string) Env::get('ZATCA_URL_' . strtoupper($environment), '');
        return rtrim($env !== '' ? $env : (self::DEFAULT_URLS[$environment] ?? self::DEFAULT_URLS['sandbox']), '/');
    }

    /**
     * Compliance CSID request: the OTP from the FATOORA portal and the Base64 CSR.
     *
     * @return array{ok:bool,status:int,body:?array,error:?string}
     */
    public static function complianceCsid(string $environment, string $otp, string $csrBase64): array
    {
        return self::post(self::baseUrl($environment) . '/compliance', ['csr' => $csrBase64], ['OTP: ' . $otp]);
    }

    /** Compliance check of one signed document (Basic auth with the Compliance CSID token and secret). */
    public static function complianceInvoice(string $environment, string $token, string $secret, string $hash, string $uuid, string $xml): array
    {
        return self::post(self::baseUrl($environment) . '/compliance/invoices',
            ['invoiceHash' => $hash, 'uuid' => $uuid, 'invoice' => base64_encode($xml)], [], $token, $secret);
    }

    /** Reporting of a simplified document (Basic auth with the production CSID). */
    public static function reporting(string $environment, string $token, string $secret, string $hash, string $uuid, string $xml): array
    {
        return self::post(self::baseUrl($environment) . '/invoices/reporting/single',
            ['invoiceHash' => $hash, 'uuid' => $uuid, 'invoice' => base64_encode($xml)], ['Clearance-Status: 0'], $token, $secret);
    }

    /** Clearance of a standard document; a cleared copy with ZATCA's stamp comes back. */
    public static function clearance(string $environment, string $token, string $secret, string $hash, string $uuid, string $xml): array
    {
        return self::post(self::baseUrl($environment) . '/invoices/clearance/single',
            ['invoiceHash' => $hash, 'uuid' => $uuid, 'invoice' => base64_encode($xml)], ['Clearance-Status: 1'], $token, $secret);
    }

    /** Production CSID, after all compliance checks passed. */
    public static function productionCsid(string $environment, string $token, string $secret, string $complianceRequestId): array
    {
        return self::post(self::baseUrl($environment) . '/production/csids',
            ['compliance_request_id' => $complianceRequestId], [], $token, $secret);
    }

    /**
     * @return array{ok:bool,status:int,body:?array,error:?string}
     */
    public static function post(string $url, array $payload, array $headers = [], ?string $user = null, ?string $password = null): array
    {
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'status' => 0, 'body' => null, 'error' => 'PHP cURL extension is not enabled on this server.', 'sent' => false];
        }
        $ch = curl_init($url);
        $allHeaders = array_merge([
            'Accept: application/json',
            'Accept-Language: en',
            'Accept-Version: V2',
            'Content-Type: application/json',
        ], $headers);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_SLASHES),
            CURLOPT_HTTPHEADER => $allHeaders,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 45,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        if ($user !== null) {
            curl_setopt($ch, CURLOPT_USERPWD, $user . ':' . $password);
        }
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        $errno = curl_errno($ch);
        curl_close($ch);

        if ($raw === false) {
            // 'sent' = false only when the request surely never reached ZATCA (no DNS / no connection);
            // a timeout after connecting is ambiguous: ZATCA may have processed it.
            $notSent = in_array($errno, [CURLE_COULDNT_RESOLVE_HOST, CURLE_COULDNT_CONNECT, CURLE_COULDNT_RESOLVE_PROXY], true);
            return ['ok' => false, 'status' => 0, 'body' => null, 'error' => 'Could not reach ZATCA: ' . $curlError, 'sent' => !$notSent];
        }
        $body = json_decode((string) $raw, true);
        $ok = $status >= 200 && $status < 300;
        return ['ok' => $ok, 'status' => $status, 'body' => is_array($body) ? $body : null,
            'error' => $ok ? null : self::errorText($status, is_array($body) ? $body : null, (string) $raw), 'sent' => true];
    }

    /** A readable message from ZATCA's error response (field names differ between endpoints). */
    private static function errorText(int $status, ?array $body, string $raw): string
    {
        $parts = [];
        foreach (['errors', 'validationResults'] as $key) {
            $list = $body[$key] ?? null;
            if (isset($list['errorMessages'])) {
                $list = $list['errorMessages'];
            }
            if (is_array($list)) {
                foreach ($list as $err) {
                    if (is_array($err)) {
                        $parts[] = trim(($err['code'] ?? '') . ' ' . ($err['message'] ?? ''));
                    } elseif (is_string($err)) {
                        $parts[] = $err;
                    }
                }
            }
        }
        foreach (['message', 'dispositionMessage', 'error'] as $key) {
            if (!empty($body[$key]) && is_string($body[$key])) {
                $parts[] = $body[$key];
            }
        }
        $text = $parts !== [] ? implode('; ', array_filter($parts)) : trim(mb_substr(strip_tags($raw), 0, 200));
        $hint = match ($status) {
            400 => 'ZATCA rejected the request',
            401 => 'Not authorised',
            404 => 'Address not found',
            406 => 'Version not accepted',
            500, 502, 503, 504 => 'ZATCA service error',
            default => 'HTTP ' . $status,
        };
        return $hint . ($text !== '' ? ': ' . $text : '.');
    }
}
