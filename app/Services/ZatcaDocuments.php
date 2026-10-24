<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Crypto;

/** Builds and signs ZATCA documents with a device's key and certificate. */
final class ZatcaDocuments
{
    /**
     * Signs one document.
     *
     * @param string $which 'compliance' or 'production' certificate
     * @return array{xml:string,hash:string,qr:string,uuid:string}
     */
    public static function sign(array $org, array $device, array $doc, int $icv, string $pih, string $which = 'compliance', ?string $uuid = null): array
    {
        $keyPem = Crypto::decrypt($device['private_key_enc'] ?? null);
        $token = Crypto::decrypt($device[$which === 'production' ? 'production_token_enc' : 'compliance_token_enc'] ?? null);
        if ($keyPem === null || $token === null) {
            throw new \RuntimeException('This device has no ' . $which . ' certificate yet. Connect to ZATCA first.');
        }
        $cert = (string) base64_decode($token, true);

        $uuid = $uuid ?? ZatcaXml::uuid();
        $issuedAt = !empty($doc['issued_at']) ? strtotime((string) $doc['issued_at']) : time();
        $issueDate = (string) ($doc['invoice_date'] ?: date('Y-m-d', $issuedAt));
        $issueTime = date('H:i:s', $issuedAt);

        $built = ZatcaXml::build($org, $doc, $uuid, $icv, $pih, $issueDate, $issueTime);
        $signed = ZatcaSigner::sign($built['xml'], $keyPem, $cert, $built['qr_base']);
        return ['xml' => $signed['xml'], 'hash' => $signed['hash'], 'qr' => $signed['qr'], 'uuid' => $uuid];
    }

    /**
     * The sample documents ZATCA's compliance check needs for the device's invoice types:
     * invoice, credit note and debit note for standard and/or simplified.
     */
    public static function complianceSamples(array $device): array
    {
        $code = (string) $device['invoice_type_code'];
        $types = [];
        if (($code[0] ?? '0') === '1') {
            $types[] = 'standard';
        }
        if (($code[1] ?? '0') === '1') {
            $types[] = 'simplified';
        }
        $today = date('Y-m-d');
        $docs = [];
        $n = 0;
        foreach ($types as $type) {
            foreach (['invoice', 'credit_note', 'debit_note'] as $docType) {
                $n++;
                $docs[] = [
                    'label' => ucfirst($type) . ' ' . str_replace('_', ' ', $docType),
                    'invoice_number' => 'CMP-' . str_pad((string) $n, 4, '0', STR_PAD_LEFT),
                    'invoice_type' => $type,
                    'document_type' => $docType,
                    'invoice_date' => $today,
                    'issued_at' => date('Y-m-d H:i:s', time() - 60),
                    'original_invoice_number' => 'CMP-0001',
                    'original_invoice_date' => $today,
                    'note_reason' => 'Compliance check',
                    'customer_name' => 'Compliance Test Buyer',
                    'customer_vat_number' => $type === 'standard' ? '399999999800003' : '',
                    'customer_street_address' => $type === 'standard' ? 'King Fahd Road' : '',
                    'customer_building_number' => $type === 'standard' ? '1111' : '',
                    'customer_district' => $type === 'standard' ? 'Al Olaya' : '',
                    'customer_city' => $type === 'standard' ? 'Riyadh' : '',
                    'customer_postal_code' => $type === 'standard' ? '12222' : '',
                    'customer_additional_number' => '',
                    'customer_country_code' => 'SA',
                    'discount_amount' => 0,
                    'vat_total' => 15.00,
                    'items' => [[
                        'description' => 'Compliance check item',
                        'quantity' => 1,
                        'unit_price' => 100.00,
                        'vat_rate' => 15,
                        'taxable_amount' => 100.00,
                        'vat_amount' => 15.00,
                    ]],
                ];
            }
        }
        return $docs;
    }
}
