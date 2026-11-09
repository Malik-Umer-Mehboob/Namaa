<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Builds the UBL 2.1 XML of an invoice, credit note or debit note in the layout of ZATCA's samples.
 * The result contains two placeholders that ZatcaSigner fills: {{UBL_EXTENSIONS}} (signature block)
 * and {{QR}} (QR code). All amounts come from the saved document so XML, print and QR always agree.
 */
final class ZatcaXml
{
    /** Hash every chain starts with: Base64 of the hex SHA-256 of "0". */
    public const INITIAL_PIH = 'NWZlY2ViNjZmZmM4NmYzOGQ5NTI3ODZjNmQ2OTZjNzljMmRiYzIzOWRkNGU5MWI0NjcyOWQ3M2EyN2ZiNTdlOQ==';

    private const TYPE_CODES = ['invoice' => '388', 'credit_note' => '381', 'debit_note' => '383'];

    /**
     * @param array $org Organization row
     * @param array $doc Invoice row with 'items' (as returned by Invoice::find)
     * @return array{xml:string,qr_base:array}
     */
    public static function build(array $org, array $doc, string $uuid, int $icv, string $pih, string $issueDate, string $issueTime): array
    {
        $docType = in_array($doc['document_type'] ?? 'invoice', ['credit_note', 'debit_note'], true) ? $doc['document_type'] : 'invoice';
        $simplified = ($doc['invoice_type'] ?? 'standard') === 'simplified';
        $sellerName = self::sellerName($org);

        $lineTotal = 0.0;
        $lines = '';
        foreach (array_values($doc['items']) as $i => $item) {
            $net = (float) $item['taxable_amount'];
            $vat = (float) $item['vat_amount'];
            $rate = (float) $item['vat_rate'];
            $lineTotal += $net;
            $lines .= '
    <cac:InvoiceLine>
        <cbc:ID>' . ($i + 1) . '</cbc:ID>
        <cbc:InvoicedQuantity unitCode="PCE">' . number_format((float) $item['quantity'], 6, '.', '') . '</cbc:InvoicedQuantity>
        <cbc:LineExtensionAmount currencyID="SAR">' . self::amt($net) . '</cbc:LineExtensionAmount>
        <cac:TaxTotal>
            <cbc:TaxAmount currencyID="SAR">' . self::amt($vat) . '</cbc:TaxAmount>
            <cbc:RoundingAmount currencyID="SAR">' . self::amt($net + $vat) . '</cbc:RoundingAmount>
        </cac:TaxTotal>
        <cac:Item>
            <cbc:Name>' . self::x(self::oneLine((string) $item['description'])) . '</cbc:Name>
            <cac:ClassifiedTaxCategory>
                <cbc:ID>' . self::category($rate) . '</cbc:ID>
                <cbc:Percent>' . number_format($rate, 2, '.', '') . '</cbc:Percent>
                <cac:TaxScheme>
                    <cbc:ID>VAT</cbc:ID>
                </cac:TaxScheme>
            </cac:ClassifiedTaxCategory>
        </cac:Item>
        <cac:Price>
            <cbc:PriceAmount currencyID="SAR">' . self::amt((float) $item['unit_price']) . '</cbc:PriceAmount>
        </cac:Price>
    </cac:InvoiceLine>';
        }

        $discount = round((float) ($doc['discount_amount'] ?? 0), 2);
        $lineTotal = round($lineTotal, 2);
        $taxExclusive = round($lineTotal - $discount, 2);
        $vatTotal = round((float) $doc['vat_total'], 2);
        $taxInclusive = round($taxExclusive + $vatTotal, 2);

        $billing = '';
        $instruction = '';
        if ($docType !== 'invoice') {
            $billing = '
    <cac:BillingReference>
        <cac:InvoiceDocumentReference>
            <cbc:ID>Invoice Number: ' . self::x((string) $doc['original_invoice_number']) . '; Invoice Issue Date: ' . self::x((string) $doc['original_invoice_date']) . '</cbc:ID>
        </cac:InvoiceDocumentReference>
    </cac:BillingReference>';
            $instruction = '
        <cbc:InstructionNote>' . self::x(self::oneLine((string) $doc['note_reason'])) . '</cbc:InstructionNote>';
        }

        $allowance = '';
        if ($discount > 0) {
            $allowance = '
    <cac:AllowanceCharge>
        <cbc:ChargeIndicator>false</cbc:ChargeIndicator>
        <cbc:AllowanceChargeReason>discount</cbc:AllowanceChargeReason>
        <cbc:Amount currencyID="SAR">' . self::amt($discount) . '</cbc:Amount>
        <cac:TaxCategory>
            <cbc:ID schemeID="UN/ECE 5305" schemeAgencyID="6">S</cbc:ID>
            <cbc:Percent>15</cbc:Percent>
            <cac:TaxScheme>
                <cbc:ID schemeID="UN/ECE 5153" schemeAgencyID="6">VAT</cbc:ID>
            </cac:TaxScheme>
        </cac:TaxCategory>
    </cac:AllowanceCharge>';
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>
<Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2" xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2" xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2" xmlns:ext="urn:oasis:names:specification:ubl:schema:xsd:CommonExtensionComponents-2">{{UBL_EXTENSIONS}}

    <cbc:ProfileID>reporting:1.0</cbc:ProfileID>
    <cbc:ID>' . self::x((string) $doc['invoice_number']) . '</cbc:ID>
    <cbc:UUID>' . self::x($uuid) . '</cbc:UUID>
    <cbc:IssueDate>' . $issueDate . '</cbc:IssueDate>
    <cbc:IssueTime>' . $issueTime . '</cbc:IssueTime>
    <cbc:InvoiceTypeCode name="' . ($simplified ? '0200000' : '0100000') . '">' . self::TYPE_CODES[$docType] . '</cbc:InvoiceTypeCode>
    <cbc:DocumentCurrencyCode>SAR</cbc:DocumentCurrencyCode>
    <cbc:TaxCurrencyCode>SAR</cbc:TaxCurrencyCode>' . $billing . '
    <cac:AdditionalDocumentReference>
        <cbc:ID>ICV</cbc:ID>
        <cbc:UUID>' . $icv . '</cbc:UUID>
    </cac:AdditionalDocumentReference>
    <cac:AdditionalDocumentReference>
        <cbc:ID>PIH</cbc:ID>
        <cac:Attachment>
            <cbc:EmbeddedDocumentBinaryObject mimeCode="text/plain">' . $pih . '</cbc:EmbeddedDocumentBinaryObject>
        </cac:Attachment>
    </cac:AdditionalDocumentReference>
    <cac:AdditionalDocumentReference>
        <cbc:ID>QR</cbc:ID>
        <cac:Attachment>
            <cbc:EmbeddedDocumentBinaryObject mimeCode="text/plain">{{QR}}</cbc:EmbeddedDocumentBinaryObject>
        </cac:Attachment>
</cac:AdditionalDocumentReference><cac:Signature>
      <cbc:ID>urn:oasis:names:specification:ubl:signature:Invoice</cbc:ID>
      <cbc:SignatureMethod>urn:oasis:names:specification:ubl:dsig:enveloped:xades</cbc:SignatureMethod>
</cac:Signature><cac:AccountingSupplierParty>
        <cac:Party>
            <cac:PartyIdentification>
                <cbc:ID schemeID="CRN">' . self::x((string) $org['crn']) . '</cbc:ID>
            </cac:PartyIdentification>
            <cac:PostalAddress>
                <cbc:StreetName>' . self::x((string) $org['street_address']) . '</cbc:StreetName>
                <cbc:BuildingNumber>' . self::x((string) $org['building_number']) . '</cbc:BuildingNumber>
                <cbc:CitySubdivisionName>' . self::x((string) $org['district']) . '</cbc:CitySubdivisionName>
                <cbc:CityName>' . self::x((string) $org['city']) . '</cbc:CityName>
                <cbc:PostalZone>' . self::x((string) $org['postal_code']) . '</cbc:PostalZone>
                <cac:Country>
                    <cbc:IdentificationCode>SA</cbc:IdentificationCode>
                </cac:Country>
            </cac:PostalAddress>
            <cac:PartyTaxScheme>
                <cbc:CompanyID>' . self::x((string) $org['vat_number']) . '</cbc:CompanyID>
                <cac:TaxScheme>
                    <cbc:ID>VAT</cbc:ID>
                </cac:TaxScheme>
            </cac:PartyTaxScheme>
            <cac:PartyLegalEntity>
                <cbc:RegistrationName>' . self::x($sellerName) . '</cbc:RegistrationName>
            </cac:PartyLegalEntity>
        </cac:Party>
    </cac:AccountingSupplierParty>
    <cac:AccountingCustomerParty>' . self::buyer($doc, $simplified) . '
    </cac:AccountingCustomerParty>
    <cac:Delivery>
        <cbc:ActualDeliveryDate>' . self::x((string) $doc['invoice_date']) . '</cbc:ActualDeliveryDate>
    </cac:Delivery>
    <cac:PaymentMeans>
        <cbc:PaymentMeansCode>10</cbc:PaymentMeansCode>' . $instruction . '
    </cac:PaymentMeans>' . $allowance . '
    <cac:TaxTotal>
        <cbc:TaxAmount currencyID="SAR">' . self::amt($vatTotal) . '</cbc:TaxAmount>
    </cac:TaxTotal>
    <cac:TaxTotal>
        <cbc:TaxAmount currencyID="SAR">' . self::amt($vatTotal) . '</cbc:TaxAmount>
        <cac:TaxSubtotal>
            <cbc:TaxableAmount currencyID="SAR">' . self::amt($taxExclusive) . '</cbc:TaxableAmount>
            <cbc:TaxAmount currencyID="SAR">' . self::amt($vatTotal) . '</cbc:TaxAmount>
            <cac:TaxCategory>
                <cbc:ID schemeID="UN/ECE 5305" schemeAgencyID="6">S</cbc:ID>
                <cbc:Percent>15.00</cbc:Percent>
                <cac:TaxScheme>
                    <cbc:ID schemeID="UN/ECE 5153" schemeAgencyID="6">VAT</cbc:ID>
                </cac:TaxScheme>
            </cac:TaxCategory>
        </cac:TaxSubtotal>
    </cac:TaxTotal>
    <cac:LegalMonetaryTotal>
        <cbc:LineExtensionAmount currencyID="SAR">' . self::amt($lineTotal) . '</cbc:LineExtensionAmount>
        <cbc:TaxExclusiveAmount currencyID="SAR">' . self::amt($taxExclusive) . '</cbc:TaxExclusiveAmount>
        <cbc:TaxInclusiveAmount currencyID="SAR">' . self::amt($taxInclusive) . '</cbc:TaxInclusiveAmount>
        <cbc:AllowanceTotalAmount currencyID="SAR">' . self::amt($discount) . '</cbc:AllowanceTotalAmount>
        <cbc:PrepaidAmount currencyID="SAR">0.00</cbc:PrepaidAmount>
        <cbc:PayableAmount currencyID="SAR">' . self::amt($taxInclusive) . '</cbc:PayableAmount>
    </cac:LegalMonetaryTotal>' . $lines . '
</Invoice>';

        return ['xml' => $xml, 'qr_base' => [
            'seller' => $sellerName,
            'vat' => (string) $org['vat_number'],
            'timestamp' => $issueDate . 'T' . $issueTime,
            'total' => self::amt($taxInclusive),
            'vat_total' => self::amt($vatTotal),
        ]];
    }

    private static function buyer(array $doc, bool $simplified): string
    {
        $name = self::x((string) ($doc['customer_name'] ?? ''));
        $vat = trim((string) ($doc['customer_vat_number'] ?? ''));
        $hasAddress = trim((string) ($doc['customer_street_address'] ?? '')) !== '' && trim((string) ($doc['customer_city'] ?? '')) !== '';

        $address = '';
        if (!$simplified || $hasAddress) {
            $plot = trim((string) ($doc['customer_additional_number'] ?? ''));
            $address = '
            <cac:PostalAddress>
                <cbc:StreetName>' . self::x((string) $doc['customer_street_address']) . '</cbc:StreetName>
                <cbc:BuildingNumber>' . self::x((string) $doc['customer_building_number']) . '</cbc:BuildingNumber>' . ($plot !== '' ? '
                <cbc:PlotIdentification>' . self::x($plot) . '</cbc:PlotIdentification>' : '') . '
                <cbc:CitySubdivisionName>' . self::x((string) $doc['customer_district']) . '</cbc:CitySubdivisionName>
                <cbc:CityName>' . self::x((string) $doc['customer_city']) . '</cbc:CityName>
                <cbc:PostalZone>' . self::x((string) $doc['customer_postal_code']) . '</cbc:PostalZone>
                <cac:Country>
                    <cbc:IdentificationCode>' . self::x((string) ($doc['customer_country_code'] ?: 'SA')) . '</cbc:IdentificationCode>
                </cac:Country>
            </cac:PostalAddress>';
        }
        $tax = $vat !== '' ? '
            <cac:PartyTaxScheme>
                <cbc:CompanyID>' . self::x($vat) . '</cbc:CompanyID>
                <cac:TaxScheme>
                    <cbc:ID>VAT</cbc:ID>
                </cac:TaxScheme>
            </cac:PartyTaxScheme>' : '';

        return '
        <cac:Party>' . $address . $tax . '
            <cac:PartyLegalEntity>
                <cbc:RegistrationName>' . $name . '</cbc:RegistrationName>
            </cac:PartyLegalEntity>
        </cac:Party>';
    }

    /**
     * Seller name for the XML and the QR code. The QR field length is one byte and ZATCA only accepts
     * up to 127 bytes, so one name is used (Arabic first), and only when it fits; the same value goes
     * into the XML so both always match.
     */
    public static function sellerName(array $org): string
    {
        $ar = trim((string) ($org['company_name_ar'] ?? ''));
        $en = trim((string) ($org['company_name_en'] ?? $org['signup_company_name'] ?? ''));
        foreach ([$ar, $en] as $name) {
            if ($name !== '' && strlen($name) <= ZatcaQr::MAX_FIELD_BYTES) {
                return $name;
            }
        }
        return ZatcaQr::fit($ar !== '' ? $ar : $en);
    }

    private static function category(float $rate): string
    {
        return $rate > 0 ? 'S' : 'Z';
    }

    private static function amt(float $v): string
    {
        return number_format(round($v, 2), 2, '.', '');
    }

    private static function oneLine(string $v): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $v));
    }

    private static function x(string $v): string
    {
        $v = (string) preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $v);
        return htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    public static function uuid(): string
    {
        $b = random_bytes(16);
        $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
        $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
    }
}
