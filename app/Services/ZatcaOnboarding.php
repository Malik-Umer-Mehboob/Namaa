<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Crypto;
use App\Models\ZatcaDevice;

/**
 * Onboarding of an EGS unit with ZATCA:
 *   1. private key + CSR (made here, kept encrypted)
 *   2. Compliance CSID (OTP from the FATOORA portal + CSR)
 *   3. Compliance checks (sample invoice, credit note and debit note per invoice type, signed and sent)
 *   4. Production CSID
 * Every step records what really happened; nothing is marked done unless ZATCA answered successfully.
 */
final class ZatcaOnboarding
{
    public const APP_VERSION = '1.0';

    /**
     * Seller details ZATCA needs, checked against Settings → Organization.
     *
     * @return array<int,array{label:string,ok:bool,hint:string}>
     */
    public static function sellerChecklist(array $org): array
    {
        $name = trim((string) ($org['company_name_en'] ?? '')) !== '' || trim((string) ($org['company_name_ar'] ?? '')) !== '';
        $vat = (string) ($org['vat_number'] ?? '');
        return [
            ['label' => 'Company name', 'ok' => $name, 'hint' => 'English or Arabic company name'],
            ['label' => 'VAT number', 'ok' => (bool) preg_match('/^3\d{13}3$/', $vat), 'hint' => '15 digits, starts and ends with 3'],
            ['label' => 'CR number', 'ok' => (bool) preg_match('/^\d{10}$/', (string) ($org['crn'] ?? '')), 'hint' => '10 digits'],
            ['label' => 'Building number', 'ok' => (bool) preg_match('/^\d{4}$/', (string) ($org['building_number'] ?? '')), 'hint' => '4 digits'],
            ['label' => 'Street', 'ok' => trim((string) ($org['street_address'] ?? '')) !== '', 'hint' => 'Street name'],
            ['label' => 'District', 'ok' => trim((string) ($org['district'] ?? '')) !== '', 'hint' => 'District name'],
            ['label' => 'City', 'ok' => trim((string) ($org['city'] ?? '')) !== '', 'hint' => 'City name'],
            ['label' => 'Postal code', 'ok' => (bool) preg_match('/^\d{5}$/', (string) ($org['postal_code'] ?? '')), 'hint' => '5 digits'],
        ];
    }

    public static function sellerReady(array $org): bool
    {
        foreach (self::sellerChecklist($org) as $item) {
            if (!$item['ok']) {
                return false;
            }
        }
        return true;
    }

    /** New serial for a device: 1-<solution>|2-<version>|3-<unique id>, as in ZATCA's examples. */
    public static function newSerial(): string
    {
        $b = random_bytes(16);
        $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
        $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
        $uuid = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
        return '1-MashPOS|2-' . self::APP_VERSION . '|3-' . $uuid;
    }

    /**
     * Step 1: create the private key and CSR once. If they already exist they are reused, so a failed
     * OTP can simply be tried again; keys are never replaced silently.
     */
    public static function prepareKeys(array $org, array $device): array
    {
        if (!empty($device['private_key_enc']) && !empty($device['csr_base64'])) {
            return ['ok' => true, 'created' => false];
        }
        $orgName = trim((string) ($org['company_name_en'] ?? '')) !== '' ? (string) $org['company_name_en'] : (string) $org['company_name_ar'];
        try {
            $result = ZatcaCsr::generate([
                'common_name' => $device['common_name'],
                'serial_number' => $device['serial_number'],
                'vat_number' => (string) $org['vat_number'],
                'branch_name' => $device['branch_name'],
                'organization_name' => $orgName,
                'invoice_type_code' => $device['invoice_type_code'],
                'location' => $device['location'],
                'industry' => $device['industry'],
            ], $device['environment']);
        } catch (\Throwable $e) {
            ZatcaDevice::log((int) $org['id'], (int) $device['id'], 'csr_failed', null, $e->getMessage());
            ZatcaDevice::save((int) $org['id'], (int) $device['id'], ['last_error' => $e->getMessage()]);
            return ['ok' => false, 'error' => $e->getMessage()];
        }

        ZatcaDevice::save((int) $org['id'], (int) $device['id'], [
            'vat_number' => (string) $org['vat_number'],
            'private_key_enc' => Crypto::encrypt($result['private_key_pem']),
            'csr_base64' => $result['csr_base64'],
            'status' => 'keys_ready',
            'last_error' => null,
            'last_step_at' => date('Y-m-d H:i:s'),
        ]);
        ZatcaDevice::log((int) $org['id'], (int) $device['id'], 'keys_created', null, 'Private key and CSR created for ' . $device['common_name'] . '.');
        return ['ok' => true, 'created' => true];
    }

    /** Step 2: ask ZATCA for the Compliance CSID with the OTP. The OTP is never stored or logged. */
    public static function requestComplianceCsid(array $org, array $device, string $otp): array
    {
        $otp = trim($otp);
        if (!preg_match('/^\d{4,10}$/', $otp)) {
            return ['ok' => false, 'error' => 'Enter the OTP from the FATOORA portal (digits only).'];
        }
        if (empty($device['csr_base64'])) {
            return ['ok' => false, 'error' => 'The CSR has not been created yet.'];
        }

        $res = ZatcaApi::complianceCsid($device['environment'], $otp, $device['csr_base64']);
        $body = $res['body'] ?? [];
        if (!$res['ok'] || empty($body['binarySecurityToken']) || empty($body['secret'])) {
            $error = $res['error'] ?? 'ZATCA did not return a certificate.';
            ZatcaDevice::save((int) $org['id'], (int) $device['id'], ['last_error' => $error, 'last_step_at' => date('Y-m-d H:i:s')]);
            ZatcaDevice::log((int) $org['id'], (int) $device['id'], 'compliance_csid_failed', $res['status'], $error);
            return ['ok' => false, 'error' => $error];
        }

        $cert = self::certificateInfo((string) $body['binarySecurityToken']);
        ZatcaDevice::save((int) $org['id'], (int) $device['id'], [
            'compliance_request_id' => (string) ($body['requestID'] ?? ''),
            'compliance_token_enc' => Crypto::encrypt((string) $body['binarySecurityToken']),
            'compliance_secret_enc' => Crypto::encrypt((string) $body['secret']),
            'certificate_subject' => $cert['subject'],
            'certificate_expires_at' => $cert['expires_at'],
            'status' => 'compliance_csid',
            'last_error' => null,
            'last_step_at' => date('Y-m-d H:i:s'),
        ]);
        ZatcaDevice::log((int) $org['id'], (int) $device['id'], 'compliance_csid_issued', $res['status'],
            'Compliance CSID issued (request ' . ($body['requestID'] ?? '?') . ', ' . ($body['dispositionMessage'] ?? 'ISSUED') . ').');
        return ['ok' => true];
    }

    /**
     * Step 3: compliance checks. Builds the sample documents for the device's invoice types, signs them
     * with the compliance certificate and sends each one. Every result is logged.
     *
     * @return array{ok:bool,results:array<int,array>,error:?string}
     */
    public static function runComplianceChecks(array $org, array $device): array
    {
        $token = Crypto::decrypt($device['compliance_token_enc'] ?? null);
        $secret = Crypto::decrypt($device['compliance_secret_enc'] ?? null);
        if ($token === null || $secret === null) {
            return ['ok' => false, 'results' => [], 'error' => 'No compliance certificate yet.'];
        }

        $results = [];
        $allOk = true;
        $pih = ZatcaXml::INITIAL_PIH;
        $icv = 1;
        foreach (ZatcaDocuments::complianceSamples($device) as $sample) {
            try {
                $signed = ZatcaDocuments::sign($org, $device, $sample, $icv, $pih, 'compliance');
            } catch (\Throwable $e) {
                $results[] = ['label' => $sample['label'], 'ok' => false, 'summary' => 'Could not build/sign: ' . $e->getMessage()];
                $allOk = false;
                break;
            }
            $res = ZatcaApi::complianceInvoice($device['environment'], $token, $secret, $signed['hash'], $signed['uuid'], $signed['xml']);
            $body = $res['body'] ?? [];
            $validation = (string) ($body['validationResults']['status'] ?? '');
            $state = (string) ($body['clearanceStatus'] ?? $body['reportingStatus'] ?? '');
            $ok = in_array($res['status'], [200, 202], true) && in_array($validation, ['PASS', 'WARNING'], true)
                && in_array($state, ['CLEARED', 'REPORTED'], true);

            $messages = [];
            foreach (['warningMessages' => 'Warning', 'errorMessages' => 'Error'] as $key => $word) {
                foreach ((array) ($body['validationResults'][$key] ?? []) as $m) {
                    $messages[] = $word . ' ' . ($m['code'] ?? '') . ': ' . ($m['message'] ?? '');
                }
            }
            $summary = $ok
                ? trim($validation . ', ' . $state)
                : ($res['error'] ?? trim('HTTP ' . $res['status'] . ' ' . $validation . ' ' . $state));
            if ($messages) {
                $summary .= ' | ' . implode(' | ', $messages);
            }
            $results[] = ['label' => $sample['label'], 'ok' => $ok, 'summary' => $summary];
            ZatcaDevice::log((int) $org['id'], (int) $device['id'], $ok ? 'compliance_check_passed' : 'compliance_check_failed',
                $res['status'], $sample['label'] . ': ' . $summary);

            $allOk = $allOk && $ok;
            $pih = $signed['hash'];
            $icv++;
        }

        if ($allOk && $results !== []) {
            ZatcaDevice::save((int) $org['id'], (int) $device['id'], ['status' => 'compliance_passed', 'last_error' => null, 'last_step_at' => date('Y-m-d H:i:s')]);
            return ['ok' => true, 'results' => $results, 'error' => null];
        }
        $error = 'Not all compliance checks passed.';
        ZatcaDevice::save((int) $org['id'], (int) $device['id'], ['last_error' => $error, 'last_step_at' => date('Y-m-d H:i:s')]);
        return ['ok' => false, 'results' => $results, 'error' => $error];
    }

    /** Step 4: production certificate, using the compliance request ID. */
    public static function requestProductionCsid(array $org, array $device): array
    {
        $token = Crypto::decrypt($device['compliance_token_enc'] ?? null);
        $secret = Crypto::decrypt($device['compliance_secret_enc'] ?? null);
        if ($token === null || $secret === null || empty($device['compliance_request_id'])) {
            return ['ok' => false, 'error' => 'No compliance certificate yet.'];
        }
        $res = ZatcaApi::productionCsid($device['environment'], $token, $secret, (string) $device['compliance_request_id']);
        $body = $res['body'] ?? [];
        if (!$res['ok'] || empty($body['binarySecurityToken']) || empty($body['secret'])) {
            $error = $res['error'] ?? 'ZATCA did not return a production certificate.';
            ZatcaDevice::save((int) $org['id'], (int) $device['id'], ['last_error' => $error, 'last_step_at' => date('Y-m-d H:i:s')]);
            ZatcaDevice::log((int) $org['id'], (int) $device['id'], 'production_csid_failed', $res['status'], $error);
            return ['ok' => false, 'error' => $error];
        }
        $cert = self::certificateInfo((string) $body['binarySecurityToken']);
        ZatcaDevice::save((int) $org['id'], (int) $device['id'], [
            'production_request_id' => (string) ($body['requestID'] ?? ''),
            'production_token_enc' => Crypto::encrypt((string) $body['binarySecurityToken']),
            'production_secret_enc' => Crypto::encrypt((string) $body['secret']),
            'certificate_subject' => $cert['subject'],
            'certificate_expires_at' => $cert['expires_at'],
            'status' => 'connected',
            'last_error' => null,
            'last_step_at' => date('Y-m-d H:i:s'),
        ]);
        ZatcaDevice::log((int) $org['id'], (int) $device['id'], 'production_csid_issued', $res['status'],
            'Production CSID issued (request ' . ($body['requestID'] ?? '?') . ').' . ($device['environment'] === 'sandbox'
                ? ' Note: the Developer Portal sandbox returns a fixed sample certificate, not one for this device.' : ''));
        return ['ok' => true, 'error' => null];
    }

    /**
     * Subject and expiry of the certificate inside a binarySecurityToken
     * (the token is Base64 of the Base64 DER certificate).
     *
     * @return array{subject:?string,expires_at:?string}
     */
    public static function certificateInfo(string $token): array
    {
        $inner = base64_decode($token, true);
        if ($inner === false) {
            return ['subject' => null, 'expires_at' => null];
        }
        $pem = "-----BEGIN CERTIFICATE-----\n" . chunk_split(trim($inner), 64, "\n") . "-----END CERTIFICATE-----\n";
        $info = @openssl_x509_parse($pem);
        if (!is_array($info)) {
            return ['subject' => null, 'expires_at' => null];
        }
        $subject = [];
        foreach (['CN', 'O', 'OU', 'C'] as $k) {
            if (!empty($info['subject'][$k])) {
                $subject[] = $k . '=' . (is_array($info['subject'][$k]) ? implode(',', $info['subject'][$k]) : $info['subject'][$k]);
            }
        }
        return [
            'subject' => mb_substr(implode(', ', $subject), 0, 255),
            'expires_at' => isset($info['validTo_time_t']) ? date('Y-m-d H:i:s', (int) $info['validTo_time_t']) : null,
        ];
    }
}
