<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Builds the private key and Certificate Signing Request (CSR) that ZATCA expects for an EGS unit:
 * an EC secp256k1 key, ecdsa-with-SHA256, the certificate template name extension
 * (1.3.6.1.4.1.311.20.2) and a Subject Alternative Name directory entry with the device serial,
 * VAT number, invoice types, location and industry. The layout matches the CSR made by ZATCA's SDK.
 */
final class ZatcaCsr
{
    /** Certificate template per environment (sandbox / simulation / production). */
    public const TEMPLATES = [
        'sandbox' => 'TSTZATCA-Code-Signing',
        'simulation' => 'PREZATCA-Code-Signing',
        'production' => 'ZATCA-Code-Signing',
    ];

    /**
     * @param array{common_name:string,serial_number:string,vat_number:string,branch_name:string,
     *              organization_name:string,invoice_type_code:string,location:string,industry:string} $d
     * @return array{private_key_pem:string,csr_pem:string,csr_base64:string}
     */
    public static function generate(array $d, string $environment): array
    {
        $template = self::TEMPLATES[$environment] ?? self::TEMPLATES['sandbox'];

        // Our own OpenSSL config is passed to every call: on Windows/XAMPP PHP often cannot find openssl.cnf.
        $config = self::writeConfig($d, $template);
        while (openssl_error_string() !== false) {
            // clear old messages (e.g. "openssl.cnf not found") so only real errors are reported
        }
        try {
            $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'secp256k1', 'config' => $config]);
            if ($key === false) {
                throw new \RuntimeException('This server cannot create secp256k1 keys (OpenSSL). ' . self::opensslErrors());
            }

            $dn = [
                'countryName' => 'SA',
                'organizationalUnitName' => $d['branch_name'],
                'organizationName' => $d['organization_name'],
                'commonName' => $d['common_name'],
            ];
            $csr = openssl_csr_new($dn, $key, [
                'config' => $config,
                'digest_alg' => 'sha256',
                'req_extensions' => 'zatca_ext',
                'string_mask' => 'utf8only',
            ]);
            if ($csr === false) {
                throw new \RuntimeException('Could not create the CSR. ' . self::opensslErrors());
            }
            openssl_csr_export($csr, $csrPem);
            openssl_pkey_export($key, $keyPem, null, ['config' => $config]);
        } finally {
            @unlink($config);
        }

        // ZATCA wants the PEM text of the CSR, Base64 encoded once more.
        return ['private_key_pem' => $keyPem, 'csr_pem' => $csrPem, 'csr_base64' => base64_encode($csrPem)];
    }

    /** Values written into the OpenSSL config: only safe characters, so the config cannot be broken. */
    public static function clean(string $value, int $max = 64): string
    {
        $value = preg_replace('/[^\p{L}\p{N} \-_.|\/()&]/u', '', trim($value)) ?? '';
        return mb_substr($value, 0, $max);
    }

    private static function writeConfig(array $d, string $template): string
    {
        $lines = [
            '[req]',
            'default_bits = 2048',
            'distinguished_name = dn',
            'req_extensions = zatca_ext',
            'prompt = no',
            'utf8 = yes',
            'string_mask = utf8only',
            '[dn]',
            '[zatca_ext]',
            '1.3.6.1.4.1.311.20.2 = ASN1:UTF8String:' . $template,
            'subjectAltName = dirName:zatca_dir',
            '[zatca_dir]',
            'SN = ' . self::clean($d['serial_number'], 191),
            'UID = ' . self::clean($d['vat_number'], 15),
            'title = ' . self::clean($d['invoice_type_code'], 4),
            'registeredAddress = ' . self::clean($d['location'], 100),
            'businessCategory = ' . self::clean($d['industry'], 100),
        ];
        $path = tempnam(sys_get_temp_dir(), 'zcsr');
        file_put_contents($path, implode("\n", $lines) . "\n");
        return $path;
    }

    private static function opensslErrors(): string
    {
        $out = [];
        while (($e = openssl_error_string()) !== false) {
            $out[] = $e;
        }
        return implode(' | ', array_slice($out, 0, 3));
    }
}
