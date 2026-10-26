<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Signs a ZATCA UBL invoice the way ZATCA's SDK does (checked byte-for-byte against SDK output):
 *  - invoice hash: remove UBLExtensions, cac:Signature and the QR reference, canonicalise (C14N),
 *    SHA-256, Base64
 *  - signature: ECDSA (secp256k1) with SHA-256 over the raw hash bytes
 *  - certificate digest and signed-properties digest: Base64 of the hex SHA-256
 *  - QR: TLV tags 1–9 (seller, VAT, time, total, VAT total, hash, signature, public key, certificate signature)
 * The XML must contain the placeholders {{UBL_EXTENSIONS}} and {{QR}} (see ZatcaXml).
 */
final class ZatcaSigner
{
    private const NS = [
        'ext' => 'urn:oasis:names:specification:ubl:schema:xsd:CommonExtensionComponents-2',
        'cac' => 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2',
        'cbc' => 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2',
    ];

    /**
     * @param string $xml           Unsigned XML from ZatcaXml (with placeholders)
     * @param string $privateKeyPem EC private key (PEM)
     * @param string $certBase64    Certificate as Base64 DER text (the decoded binarySecurityToken)
     * @param array  $qrBase        tags 1–5: seller, vat, timestamp, total, vat_total
     * @return array{xml:string,hash:string,qr:string}
     */
    public static function sign(string $xml, string $privateKeyPem, string $certBase64, array $qrBase, ?string $signingTime = null): array
    {
        $certBase64 = preg_replace('/\s+/', '', $certBase64) ?? '';
        $certPem = "-----BEGIN CERTIFICATE-----\n" . chunk_split($certBase64, 64, "\n") . "-----END CERTIFICATE-----\n";
        $certInfo = openssl_x509_parse($certPem);
        if (!is_array($certInfo)) {
            throw new \RuntimeException('The ZATCA certificate cannot be read.');
        }
        $key = openssl_pkey_get_private($privateKeyPem);
        if ($key === false) {
            throw new \RuntimeException('The private key cannot be read.');
        }

        // 1. Invoice hash over the document without the signature parts (placeholders are not in it yet).
        $hashXml = str_replace(['{{UBL_EXTENSIONS}}', '{{QR}}'], ['', 'placeholder'], $xml);
        $hash = self::invoiceHash($hashXml);

        // 2. Signature over the raw hash bytes.
        if (!openssl_sign(base64_decode($hash), $signatureRaw, $key, OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('Signing failed.');
        }
        $signature = base64_encode($signatureRaw);

        // 3. Signed properties (signing time + certificate).
        $time = $signingTime ?? gmdate('Y-m-d\TH:i:s');
        $ext = (string) file_get_contents(__DIR__ . '/zatca/ubl-extensions.tpl.xml');
        $ext = strtr($ext, [
            '{{SIGNING_TIME}}' => $time,
            '{{CERT_DIGEST}}' => base64_encode(hash('sha256', $certBase64)),
            '{{ISSUER}}' => htmlspecialchars(self::issuerName($certInfo), ENT_XML1),
            '{{SERIAL}}' => self::serialDecimal($certInfo),
        ]);
        $propsDigest = self::signedPropertiesDigest($ext);

        $ext = strtr($ext, [
            '{{INVOICE_HASH}}' => $hash,
            '{{PROPS_DIGEST}}' => $propsDigest,
            '{{SIGNATURE}}' => $signature,
            '{{CERT}}' => $certBase64,
        ]);

        // 4. QR with all nine tags.
        $qr = ZatcaQr::encode([
            1 => (string) $qrBase['seller'],
            2 => (string) $qrBase['vat'],
            3 => (string) $qrBase['timestamp'],
            4 => (string) $qrBase['total'],
            5 => (string) $qrBase['vat_total'],
            6 => $hash,
            7 => $signature,
            8 => self::publicKeyDer($certPem),
            9 => self::certificateSignature(base64_decode($certBase64)),
        ]);

        $signed = str_replace(['{{UBL_EXTENSIONS}}', '{{QR}}'], [$ext, $qr], $xml);
        return ['xml' => $signed, 'hash' => $hash, 'qr' => $qr];
    }

    /** SHA-256 (Base64) of the canonical invoice without UBLExtensions, cac:Signature and the QR reference. */
    public static function invoiceHash(string $xml): string
    {
        $doc = new \DOMDocument();
        $doc->preserveWhiteSpace = true;
        if (!$doc->loadXML($xml)) {
            throw new \RuntimeException('The invoice XML is not well formed.');
        }
        $xp = new \DOMXPath($doc);
        foreach (self::NS as $p => $uri) {
            $xp->registerNamespace($p, $uri);
        }
        foreach (['//ext:UBLExtensions', '//cac:Signature', "//cac:AdditionalDocumentReference[cbc:ID='QR']"] as $q) {
            foreach (iterator_to_array($xp->query($q)) as $node) {
                $node->parentNode->removeChild($node);
            }
        }
        return base64_encode(hash('sha256', $doc->documentElement->C14N(false, false), true));
    }

    /** Digest of xades:SignedProperties written out with its namespaces, as ZATCA computes it. */
    private static function signedPropertiesDigest(string $ext): string
    {
        $start = strpos($ext, '<xades:SignedProperties ');
        $end = strpos($ext, '</xades:SignedProperties>');
        $sp = substr($ext, $start, $end - $start + strlen('</xades:SignedProperties>'));
        $sp = str_replace('<xades:SignedProperties Id=', '<xades:SignedProperties xmlns:xades="http://uri.etsi.org/01903/v1.3.2#" Id=', $sp);
        $sp = (string) preg_replace('/<ds:(\w+)/', '<ds:$1 xmlns:ds="http://www.w3.org/2000/09/xmldsig#"', $sp);
        return base64_encode(hash('sha256', $sp));
    }

    /** Issuer as "CN=..., DC=..., DC=..." (most specific first), the form used in ZATCA's samples. */
    private static function issuerName(array $certInfo): string
    {
        $parts = [];
        foreach ($certInfo['issuer'] as $k => $v) {
            foreach ((array) $v as $item) {
                $parts[] = $k . '=' . $item;
            }
        }
        return implode(', ', array_reverse($parts));
    }

    /**
     * Certificate serial in decimal. PHP gives large serials (ZATCA production certificates) in hex
     * ("0x..."), so it is converted here without needing the bcmath/gmp extensions.
     */
    public static function serialDecimal(array $certInfo): string
    {
        $hex = (string) ($certInfo['serialNumberHex'] ?? '');
        if ($hex === '') {
            $raw = (string) $certInfo['serialNumber'];
            if (!str_starts_with(strtolower($raw), '0x')) {
                return $raw;
            }
            $hex = substr($raw, 2);
        }
        $digits = [0];
        foreach (str_split(strtolower(ltrim($hex, '0')) ?: '0') as $h) {
            $carry = hexdec($h);
            foreach ($digits as $i => $d) {
                $v = $d * 16 + $carry;
                $digits[$i] = $v % 10;
                $carry = intdiv($v, 10);
            }
            while ($carry > 0) {
                $digits[] = $carry % 10;
                $carry = intdiv($carry, 10);
            }
        }
        return implode('', array_reverse($digits));
    }

    private static function publicKeyDer(string $certPem): string
    {
        $details = openssl_pkey_get_details(openssl_pkey_get_public($certPem));
        return (string) base64_decode(preg_replace('/-----[^-]+-----|\s/', '', (string) $details['key']));
    }

    /** The certificate's own signature (last BIT STRING of the certificate), raw DER bytes. */
    public static function certificateSignature(string $der): string
    {
        // Certificate ::= SEQUENCE { tbsCertificate, signatureAlgorithm, signatureValue BIT STRING }
        $pos = 0;
        self::readTag($der, $pos); // outer SEQUENCE header
        foreach ([1, 2] as $skip) {
            [$len, $hdr] = self::readTag($der, $pos);
            $pos += $len;
        }
        [$len] = self::readTag($der, $pos);
        return substr($der, $pos + 1, $len - 1); // skip the "unused bits" byte
    }

    /** Reads a tag + length at $pos, moves $pos to the content; returns [content length, header length]. */
    private static function readTag(string $der, int &$pos): array
    {
        $start = $pos;
        $pos++; // tag
        $len = ord($der[$pos++]);
        if ($len & 0x80) {
            $n = $len & 0x7f;
            $len = 0;
            for ($i = 0; $i < $n; $i++) {
                $len = ($len << 8) | ord($der[$pos++]);
            }
        }
        return [$len, $pos - $start];
    }
}
