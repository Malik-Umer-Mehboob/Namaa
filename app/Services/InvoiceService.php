<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\RichText;
use App\Core\Validator;
use App\Models\Salesman;

/**
 * Invoice rules. Unlike a quotation, everything on an invoice is mandatory:
 * the date, the customer's VAT number and address, and every line's quantity, price and VAT.
 */
final class InvoiceService
{
    /** Default gap between the date of issue and the expiry date (same as quotations). */
    public const DEFAULT_VALID_DAYS = 30;

    /** Invoices only allow the standard VAT rate. */
    public const VAT_RATES = ['15' => '15%'];

    /** Customer fields shown on the invoice form (form field => customers column). */
    public const CUSTOMER_FIELDS = [
        'customer_vat_number' => 'vat_number',
        'customer_building_number' => 'building_number',
        'customer_street_address' => 'street_address',
        'customer_district' => 'district',
        'customer_city' => 'city',
        'customer_postal_code' => 'postal_code',
        'customer_additional_number' => 'address_additional_number',
    ];

    /**
     * Validates the form and calculates every amount on the server.
     *
     * @param array|null $customer  The selected customer row (null when none or not found).
     * @param array|null $quotation When converting: the customer must be the quotation's customer.
     * @return array{ok:bool,errors:array<string,string>,header:array,items:array,customer:array}
     */
    /**
     * @param array|null $original For a credit/debit note: the issued invoice it corrects.
     */
    public static function validate(array $input, int $organizationId, ?array $customer, ?int $currentSalesmanId = null, ?array $quotation = null, ?array $original = null): array
    {
        $errors = [];

        // Invoice, credit note or debit note. A note always follows its original invoice.
        $docType = (string) ($input['document_type'] ?? 'invoice');
        $docType = in_array($docType, ['credit_note', 'debit_note'], true) && $original !== null ? $docType : 'invoice';
        $isNote = $docType !== 'invoice';
        $reason = trim((string) ($input['note_reason'] ?? ''));
        if ($isNote) {
            if ($reason === '') {
                $errors['note_reason'] = 'Write the reason for this ' . str_replace('_', ' ', $docType) . '.';
            } elseif (mb_strlen($reason) > 255) {
                $errors['note_reason'] = 'Reason must be at most 255 characters.';
            }
        }

        // The customer always comes from the dropdown, so it must exist.
        if ($customer === null) {
            $errors['customer_id'] = 'Select a customer.';
        } elseif ($quotation !== null && (int) $customer['id'] !== (int) $quotation['customer_id']) {
            $errors['customer_id'] = 'Customer must match quotation ' . $quotation['quote_number']
                . ' (' . $quotation['customer_name'] . ').';
        }

        $salesmanId = (int) ($input['salesman_id'] ?? 0);
        // Optional: an invoice without a salesman was made by the user himself.
        if ($salesmanId > 0 && $salesmanId !== $currentSalesmanId && !Salesman::findActive($organizationId, $salesmanId)) {
            $errors['salesman_id'] = 'Select a valid salesman.';
        }

        // The date is left empty on purpose when converting, so an invoice is never saved by accident.
        $date = trim((string) ($input['invoice_date'] ?? ''));
        $parsed = \DateTime::createFromFormat('Y-m-d', $date);
        if ($date === '') {
            $errors['invoice_date'] = 'Date of issue is required.';
        } elseif (!$parsed || $parsed->format('Y-m-d') !== $date) {
            $errors['invoice_date'] = 'Enter a valid date.';
        }

        // Expiry date: filled in automatically from the date of issue, can be changed by hand.
        // Credit and debit notes have no expiry date.
        $expiry = $isNote ? '' : trim((string) ($input['expiry_date'] ?? ''));
        $parsedExpiry = $expiry !== '' ? \DateTime::createFromFormat('Y-m-d', $expiry) : null;
        if ($isNote) {
            // nothing to check
        } elseif ($expiry === '') {
            $errors['expiry_date'] = 'Expiry date is required.';
        } elseif (!$parsedExpiry || $parsedExpiry->format('Y-m-d') !== $expiry) {
            $errors['expiry_date'] = 'Enter a valid date.';
        } elseif (!isset($errors['invoice_date']) && $expiry < $date) {
            $errors['expiry_date'] = 'Expiry date cannot be before the date of issue.';
        }

        $project = trim((string) ($input['project_name'] ?? ''));
        if (mb_strlen($project) > 191) {
            $errors['project_name'] = 'Project name must be at most 191 characters.';
        }

        // Notes come from the text editor (bold, colour, lists); only safe formatting is kept.
        $notes = RichText::sanitize((string) ($input['notes'] ?? ''));
        if (RichText::textLength($notes) > 5000 || strlen($notes) > RichText::MAX_LENGTH) {
            $errors['notes'] = 'Notes are too long (at most 5000 characters).';
        }

        // Customer VAT number and address: all required on an invoice, except the additional number.
        // Standard (B2B) or simplified (B2C) tax invoice.
        $type = (string) ($input['invoice_type'] ?? 'standard') === 'simplified' ? 'simplified' : 'standard';
        if ($isNote) {
            // A note has the same type (standard/simplified) as the invoice it corrects.
            $type = ($original['invoice_type'] ?? 'standard') === 'simplified' ? 'simplified' : 'standard';
        }
        $errors += self::validateCustomer($input, (string) ($customer['country_code'] ?? 'SA'), $type === 'standard');

        $items = self::validateItems($input['items'] ?? [], $errors, !$isNote);

        $subtotal = round(array_sum(array_map(static fn (array $i): float => (float) $i['taxable_amount'], $items)), 2);
        $vatTotal = round(array_sum(array_map(static fn (array $i): float => (float) $i['vat_amount'], $items)), 2);

        // Discount: a fixed amount (not a percentage) taken off the subtotal before VAT.
        $discountOn = (string) ($input['discount_enabled'] ?? '0') === '1';
        $discountRaw = trim((string) ($input['discount_amount'] ?? ''));
        $discount = 0.0;
        if ($discountOn) {
            if ($discountRaw === '' || !preg_match('/^\d{1,10}(\.\d{1,2})?$/', $discountRaw) || (float) $discountRaw <= 0) {
                $errors['discount_amount'] = 'Enter a discount amount above 0 (up to 2 decimals).';
            } elseif ($items !== [] && round((float) $discountRaw, 2) > $subtotal) {
                $errors['discount_amount'] = 'Discount cannot be more than the subtotal.';
            } else {
                $discount = round((float) $discountRaw, 2);
            }
        }

        // One 15% rate: VAT is worked out on the total after discount, so the document VAT always equals
        // taxable amount × 15% (ZATCA checks this). Lines keep their own VAT for display.
        $vatTotal = round(($subtotal - $discount) * 15 / 100, 2);

        // Retention (invoices only): checked here, saved after the invoice.
        $retention = ['mode' => null, 'value' => null, 'amount' => 0.0, 'error' => null];
        if (($input['document_type'] ?? 'invoice') === 'invoice') {
            $retention = Retention::fromInput($input, $subtotal - $discount, round($subtotal - $discount + $vatTotal, 2));
            if ($retention['error'] !== null) {
                $errors['retention_value'] = $retention['error'];
            }
        }

        $customerData = [];
        foreach (self::CUSTOMER_FIELDS as $field => $column) {
            $value = trim((string) ($input[$field] ?? ''));
            $customerData[$column] = $value !== '' ? $value : null;
        }

        return [
            'ok' => $errors === [],
            'errors' => $errors,
            'customer' => $customerData,
            'header' => [
                'invoice_type' => $type,
                'document_type' => $docType,
                'original_invoice_id' => $isNote ? (int) $original['id'] : null,
                'original_invoice_number' => $isNote ? (string) $original['invoice_number'] : null,
                'original_invoice_date' => $isNote ? (string) $original['invoice_date'] : null,
                'note_reason' => $isNote ? $reason : null,
                'customer_id' => (int) ($customer['id'] ?? 0),
                'salesman_id' => $salesmanId > 0 ? $salesmanId : null,
                'invoice_date' => $date,
                'expiry_date' => $expiry !== '' ? $expiry : null,
                'project_name' => $project !== '' ? $project : null,
                'notes' => $notes !== '' ? $notes : null,
                // The organization stamp can be switched off per document.
                'show_stamp' => (string) ($input['show_stamp'] ?? '1') === '1' ? 1 : 0,
                'customer_name' => (string) ($customer['contact_name'] ?? ''),
                'customer_country_code' => (string) ($customer['country_code'] ?? 'SA'),
                'customer_vat_number' => $customerData['vat_number'],
                'customer_building_number' => $customerData['building_number'],
                'customer_street_address' => $customerData['street_address'],
                'customer_district' => $customerData['district'],
                'customer_city' => $customerData['city'],
                'customer_postal_code' => $customerData['postal_code'],
                'customer_additional_number' => $customerData['address_additional_number'],
                'subtotal' => number_format($subtotal, 2, '.', ''),
                'discount_amount' => number_format($discount, 2, '.', ''),
                'vat_total' => number_format($vatTotal, 2, '.', ''),
                'total' => number_format(round($subtotal - $discount + $vatTotal, 2), 2, '.', ''),
                'retention_mode' => $retention['mode'],
                'retention_value' => $retention['value'],
                'retention_amount' => number_format((float) $retention['amount'], 2, '.', ''),
            ],
            'items' => $items,
        ];
    }

    /** @return array<string,string> */
    /**
     * Customer VAT number and address. Required on a standard (B2B) invoice; optional on a simplified
     * (B2C) invoice, where anything filled in is still checked.
     */
    private static function validateCustomer(array $input, string $countryCode, bool $required = true): array
    {
        $v = Validator::make($input);

        if ($required) {
            $v->required('customer_vat_number', 'Customer VAT number');
            $v->required('customer_building_number', 'Building number');
            $v->required('customer_street_address', 'Street');
            $v->required('customer_district', 'District');
            $v->required('customer_city', 'City');
            $v->required('customer_postal_code', 'Postal code');
        }
        $v->vatNumber('customer_vat_number', false);
        $v->max('customer_street_address', 255, 'Street')->addressText('customer_street_address', 'Street');
        $v->max('customer_district', 150, 'District')->addressText('customer_district', 'District');
        $v->max('customer_city', 150, 'City')->addressText('customer_city', 'City');

        // Saudi National Address uses fixed-length numbers; other GCC countries are more flexible.
        if ($countryCode === 'SA') {
            $v->digits('customer_building_number', 4, 'Building number');
            $v->digits('customer_postal_code', 5, 'Postal code');
            $v->digits('customer_additional_number', 4, 'Additional number');
        } else {
            $v->digitRange('customer_building_number', 1, 10, 'Building number');
            $v->digitRange('customer_postal_code', 1, 10, 'Postal code');
            $v->digitRange('customer_additional_number', 1, 10, 'Additional number');
        }

        return $v->errors();
    }

    /**
     * Lines for the live preview: shown as typed, without the save rules.
     * A missing quantity counts as 1 for the amount, a missing price as 0.
     */
    public static function previewItems(mixed $rawItems): array
    {
        $items = [];
        foreach (is_array($rawItems) ? $rawItems : [] as $row) {
            if (!is_array($row)) {
                continue;
            }
            $description = trim((string) ($row['description'] ?? ''));
            $quantity = trim((string) ($row['quantity'] ?? ''));
            $price = trim((string) ($row['unit_price'] ?? ''));
            $rate = trim((string) ($row['vat_rate'] ?? ''));
            if ($description === '' && $quantity === '' && $price === '') {
                continue;
            }
            $qtyOk = preg_match('/^\d{1,9}(\.\d{1,3})?$/', $quantity) === 1;
            $priceOk = preg_match('/^\d{1,10}(\.\d{1,2})?$/', $price) === 1;
            $vatRate = array_key_exists($rate, self::VAT_RATES) ? (float) $rate : 0.0;

            $taxable = round(($qtyOk ? (float) $quantity : 1.0) * ($priceOk ? (float) $price : 0.0), 2);
            $vat = round($taxable * $vatRate / 100, 2);
            $items[] = [
                'description' => mb_substr($description, 0, 1000),
                'quantity' => $qtyOk ? $quantity : null,
                'unit_price' => $priceOk ? number_format((float) $price, 2, '.', '') : null,
                'vat_rate' => number_format($vatRate, 2, '.', ''),
                'taxable_amount' => number_format($taxable, 2, '.', ''),
                'vat_amount' => number_format($vat, 2, '.', ''),
                'line_total' => number_format(round($taxable + $vat, 2), 2, '.', ''),
            ];
        }
        return $items;
    }

    /** Every line needs description, quantity, price and VAT. A fully empty line is skipped. */
    private static function validateItems(mixed $rawItems, array &$errors, bool $requireKind = false): array
    {
        $items = [];
        if (!is_array($rawItems)) {
            $rawItems = [];
        }

        foreach ($rawItems as $index => $row) {
            if (!is_array($row)) {
                continue;
            }
            $description = trim((string) ($row['description'] ?? ''));
            $quantity = trim((string) ($row['quantity'] ?? ''));
            $price = trim((string) ($row['unit_price'] ?? ''));
            $rate = trim((string) ($row['vat_rate'] ?? ''));

            // Left empty = not added.
            if ($description === '' && $quantity === '' && $price === '') {
                continue;
            }

            $lineOk = true;
            if ($description === '') {
                $errors["items.$index.description"] = 'Description is required.';
                $lineOk = false;
            } elseif (mb_strlen($description) > 1000) {
                $errors["items.$index.description"] = 'Description must be at most 1000 characters.';
                $lineOk = false;
            }
            if ($quantity === '') {
                $errors["items.$index.quantity"] = 'Quantity is required.';
                $lineOk = false;
            } elseif (!preg_match('/^\d{1,9}(\.\d{1,3})?$/', $quantity) || (float) $quantity <= 0) {
                $errors["items.$index.quantity"] = 'Enter a quantity above 0.';
                $lineOk = false;
            }
            if ($price === '') {
                $errors["items.$index.unit_price"] = 'Price is required.';
                $lineOk = false;
            } elseif (!preg_match('/^\d{1,10}(\.\d{1,2})?$/', $price)) {
                $errors["items.$index.unit_price"] = 'Enter a valid price (up to 2 decimals).';
                $lineOk = false;
            }
            if ($rate === '') {
                $errors["items.$index.vat_rate"] = 'VAT is required.';
                $lineOk = false;
            } elseif (!array_key_exists($rate, self::VAT_RATES)) {
                $errors["items.$index.vat_rate"] = 'Select a valid VAT rate.';
                $lineOk = false;
            }
            // Type of the line (refill / maintenance / supply): required on invoices, never printed.
            $kindRaw = (string) ($row['line_kind'] ?? '');
            if ($requireKind && !in_array($kindRaw, ['refill', 'supply', 'maintenance'], true)) {
                $errors["items.$index.line_kind"] = 'Choose the type.';
                $lineOk = false;
            }
            if (!$lineOk) {
                continue;
            }

            $qty = (float) $quantity;
            $unit = (float) $price;
            $vatRate = (float) $rate;
            $taxable = round($qty * $unit, 2);
            $vat = round($taxable * $vatRate / 100, 2);

            $kind = (string) ($row['line_kind'] ?? '');
            $items[] = [
                'description' => $description,
                // Refill / supply / maintenance: screen only, used for refill tracking.
                'line_kind' => in_array($kind, ['refill', 'supply', 'maintenance'], true) ? $kind : null,
                'quantity' => $quantity,
                'unit_price' => number_format($unit, 2, '.', ''),
                'vat_rate' => number_format($vatRate, 2, '.', ''),
                'taxable_amount' => number_format($taxable, 2, '.', ''),
                'vat_amount' => number_format($vat, 2, '.', ''),
                'line_total' => number_format(round($taxable + $vat, 2), 2, '.', ''),
            ];
        }

        if ($items === [] && !preg_grep('/^items\./', array_keys($errors))) {
            $errors['items'] = 'Add at least one line item.';
        }

        return $items;
    }
}
