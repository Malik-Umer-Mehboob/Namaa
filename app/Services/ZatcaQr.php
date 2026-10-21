<?php

declare(strict_types=1);

namespace App\Services;

/**
 * ZATCA Phase 1 QR code content: five TLV fields (tag, length, value) joined and Base64 encoded.
 * 1 seller name, 2 seller VAT number, 3 invoice date and time, 4 total with VAT, 5 VAT total.
 */
final class ZatcaQr
{
    /** Base64 TLV string for an issued invoice, or null when something required is missing. */
    public static function forInvoice(array $organization, array $invoice): ?string
    {
        $seller = trim((string) ($organization['company_name_ar'] ?? '')) !== ''
            ? trim((string) $organization['company_name_ar'])
            : trim((string) ($organization['company_name_en'] ?? $organization['signup_company_name'] ?? ''));
        $vat = trim((string) ($organization['vat_number'] ?? ''));
        if ($seller === '' || $vat === '' || empty($invoice['issued_at'])) {
            return null;
        }

        return self::encode([
            1 => $seller,
            2 => $vat,
            3 => self::timestamp((string) $invoice['invoice_date'], (string) $invoice['issued_at']),
            4 => number_format((float) $invoice['total'], 2, '.', ''),
            5 => number_format((float) $invoice['vat_total'], 2, '.', ''),
        ]);
    }

    /** @param array<int,string> $fields tag => value */
    public static function encode(array $fields): string
    {
        $bytes = '';
        foreach ($fields as $tag => $value) {
            $value = (string) $value;
            $length = strlen($value); // length in bytes (Arabic names take 2 bytes per letter)
            if ($length > 255) {
                $value = mb_strcut($value, 0, 255, 'UTF-8');
                $length = strlen($value);
            }
            $bytes .= chr((int) $tag) . chr($length) . $value;
        }
        return base64_encode($bytes);
    }

    /** Invoice date + the time it was issued (Riyadh time), written in UTC as ZATCA's examples do. */
    public static function timestamp(string $date, string $issuedAt): string
    {
        $time = date('H:i:s', strtotime($issuedAt));
        $local = new \DateTimeImmutable($date . ' ' . $time, new \DateTimeZone('Asia/Riyadh'));
        return $local->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
    }

    /** Decodes a TLV string back into tag => value (used by tests and for display). */
    public static function decode(string $base64): array
    {
        $bytes = (string) base64_decode($base64, true);
        $out = [];
        $i = 0;
        while ($i + 2 <= strlen($bytes)) {
            $tag = ord($bytes[$i]);
            $len = ord($bytes[$i + 1]);
            $out[$tag] = substr($bytes, $i + 2, $len);
            $i += 2 + $len;
        }
        return $out;
    }
}
