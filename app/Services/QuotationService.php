<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\RichText;
use App\Models\Customer;
use App\Models\Salesman;

final class QuotationService
{
    /** Allowed VAT rates (value => label). */
    public const VAT_RATES = ['15' => '15%', '0' => '0%'];

    /** Default gap between the date of issue and the expiry date. */
    public const DEFAULT_VALID_DAYS = 30;

    /** VAT rate used by the Mode 2 VAT switch. */
    public const MODE2_VAT_RATE = 15;

    public const COUNTRY_AR = [
        'SA' => 'المملكة العربية السعودية',
        'AE' => 'الإمارات العربية المتحدة',
        'KW' => 'الكويت',
        'BH' => 'البحرين',
        'OM' => 'سلطنة عمان',
        'QA' => 'قطر',
    ];

    /**
     * Validates the form and calculates every amount on the server.
     * A line with no description and no price is treated as empty and skipped.
     *
     * @return array{ok:bool,errors:array<string,string>,header:array,items:array}
     */
    public static function validate(array $input, int $organizationId, ?int $currentCustomerId = null, ?int $currentSalesmanId = null, int $mode = 1): array
    {
        $errors = [];
        $mode = $mode === 2 ? 2 : 1;
        // Mode 1 always has VAT (per line). Mode 2 has an optional VAT switch.
        $vatOn = $mode === 1 || (string) ($input['vat_enabled'] ?? '0') === '1';

        $customerId = (int) ($input['customer_id'] ?? 0);
        if ($customerId <= 0) {
            $errors['customer_id'] = 'Select a customer.';
        } elseif ($customerId !== $currentCustomerId && !Customer::find($organizationId, $customerId)) {
            $errors['customer_id'] = 'Select a valid customer.';
        }

        // Only the customer is mandatory on a quotation; everything else is optional.
        // Optional fields are still checked when they are filled in.
        $salesmanId = (int) ($input['salesman_id'] ?? 0);
        if ($salesmanId > 0 && $salesmanId !== $currentSalesmanId && !Salesman::find($organizationId, $salesmanId)) {
            $errors['salesman_id'] = 'Select a valid salesman.';
        }

        // An empty date of issue means today.
        $date = trim((string) ($input['quote_date'] ?? ''));
        if ($date === '') {
            $date = date('Y-m-d');
        }
        $parsed = \DateTime::createFromFormat('Y-m-d', $date);
        if (!$parsed || $parsed->format('Y-m-d') !== $date) {
            $errors['quote_date'] = 'Enter a valid date.';
        }

        // Expiry date is shown on the quotation only; nothing expires automatically.
        $expiry = trim((string) ($input['expiry_date'] ?? ''));
        $parsedExpiry = $expiry !== '' ? \DateTime::createFromFormat('Y-m-d', $expiry) : null;
        if ($expiry !== '' && (!$parsedExpiry || $parsedExpiry->format('Y-m-d') !== $expiry)) {
            $errors['expiry_date'] = 'Enter a valid date.';
        } elseif ($expiry !== '' && !isset($errors['quote_date']) && $expiry < $date) {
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

        $items = [];
        $rawItems = $input['items'] ?? [];
        if (!is_array($rawItems)) {
            $rawItems = [];
        }

        foreach ($rawItems as $index => $row) {
            if (!is_array($row)) {
                continue;
            }
            if ($mode === 2) {
                $line = self::mode2Line($row, (string) $index, $errors);
                if ($line !== null) {
                    $items[] = $line;
                }
                continue;
            }
            $description = trim((string) ($row['description'] ?? ''));
            $quantity = trim((string) ($row['quantity'] ?? ''));
            $price = trim((string) ($row['unit_price'] ?? ''));
            $rate = trim((string) ($row['vat_rate'] ?? ''));
            if ($rate === '') {
                $rate = '15';
            }

            // Left empty = not added.
            if ($description === '' && $quantity === '' && $price === '') {
                continue;
            }

            // Mode 1: every line that is used needs a quantity and a price.
            // The line is still kept (as 1 × 0) so the live preview shows it while it is being typed.
            $lineOk = true;
            if ($quantity === '') {
                $errors["items.$index.quantity"] = 'Quantity is required.';
            }
            if ($price === '') {
                $errors["items.$index.unit_price"] = 'Price is required.';
            }
            if (mb_strlen($description) > 1000) {
                $errors["items.$index.description"] = 'Description must be at most 1000 characters.';
                $lineOk = false;
            }
            if ($quantity !== '' && (!preg_match('/^\d{1,9}(\.\d{1,3})?$/', $quantity) || (float) $quantity <= 0)) {
                $errors["items.$index.quantity"] = 'Enter a quantity above 0.';
                $lineOk = false;
            }
            if ($price !== '' && !preg_match('/^\d{1,10}(\.\d{1,2})?$/', $price)) {
                $errors["items.$index.unit_price"] = 'Enter a valid price (up to 2 decimals).';
                $lineOk = false;
            }
            if (!array_key_exists($rate, self::VAT_RATES)) {
                $errors["items.$index.vat_rate"] = 'Select a VAT rate.';
                $lineOk = false;
            }
            if (!$lineOk) {
                continue;
            }

            // While typing (preview only): no quantity counts as 1, no price as 0.
            $qty = $quantity !== '' ? (float) $quantity : 1.0;
            $unit = $price !== '' ? (float) $price : 0.0;
            $vatRate = (float) $rate;
            $taxable = round($qty * $unit, 2);
            $vat = round($taxable * $vatRate / 100, 2);

            $items[] = [
                'description' => $description,
                'quantity' => $quantity !== '' ? $quantity : null,
                'quantity_text' => null,
                'unit_price' => $price !== '' ? number_format($unit, 2, '.', '') : null,
                'vat_rate' => number_format($vatRate, 2, '.', ''),
                'taxable_amount' => number_format($taxable, 2, '.', ''),
                'vat_amount' => number_format($vat, 2, '.', ''),
                'line_total' => number_format(round($taxable + $vat, 2), 2, '.', ''),
            ];
        }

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

        // VAT is charged on the amount after discount.
        if ($mode === 2) {
            // Mode 2: one optional VAT switch for the whole quotation, at the standard rate.
            $vatTotal = $vatOn ? round(($subtotal - $discount) * self::MODE2_VAT_RATE / 100, 2) : 0.0;
        } elseif ($discount > 0 && $subtotal > 0) {
            // Mode 1: per-line rates, so the VAT goes down in the same ratio as the discount.
            $vatTotal = round($vatTotal * ($subtotal - $discount) / $subtotal, 2);
        }

        return [
            'ok' => $errors === [],
            'errors' => $errors,
            'header' => [
                'customer_id' => $customerId,
                'salesman_id' => $salesmanId > 0 ? $salesmanId : null,
                'quote_date' => $date,
                'expiry_date' => $expiry !== '' ? $expiry : null,
                'project_name' => $project !== '' ? $project : null,
                'notes' => $notes !== '' ? $notes : null,
                // The organization stamp can be switched off per document.
                'show_stamp' => (string) ($input['show_stamp'] ?? '1') === '1' ? 1 : 0,
                'quote_mode' => $mode,
                'vat_enabled' => $vatOn ? 1 : 0,
                'subtotal' => number_format($subtotal, 2, '.', ''),
                'discount_amount' => number_format($discount, 2, '.', ''),
                'vat_total' => number_format($vatTotal, 2, '.', ''),
                'total' => number_format(round($subtotal - $discount + $vatTotal, 2), 2, '.', ''),
            ],
            'items' => $items,
        ];
    }

    /**
     * Mode 2 line: quantity is free text (digits, English or Arabic words) and the price is optional.
     * Returns null when the line is empty or has errors.
     */
    private static function mode2Line(array $row, string $index, array &$errors): ?array
    {
        $description = trim((string) ($row['description'] ?? ''));
        $quantity = trim((string) ($row['quantity'] ?? ''));
        $price = trim((string) ($row['unit_price'] ?? ''));

        // Left empty = not added.
        if ($description === '' && $quantity === '' && $price === '') {
            return null;
        }

        // Every field of a Mode 2 line is optional.
        $lineOk = true;
        if (mb_strlen($description) > 1000) {
            $errors["items.$index.description"] = 'Description must be at most 1000 characters.';
            $lineOk = false;
        }
        if (mb_strlen($quantity) > 100) {
            $errors["items.$index.quantity"] = 'Quantity must be at most 100 characters.';
            $lineOk = false;
        }
        if ($price !== '' && !preg_match('/^\d{1,10}(\.\d{1,2})?$/', $price)) {
            $errors["items.$index.unit_price"] = 'Enter a valid price (up to 2 decimals) or leave it empty.';
            $lineOk = false;
        }
        if (!$lineOk) {
            return null;
        }

        // The price is the amount of the whole line; no qty x price in Mode 2.
        $amount = $price !== '' ? round((float) $price, 2) : 0.0;

        return [
            'description' => $description,
            'quantity' => '0',
            'quantity_text' => $quantity !== '' ? $quantity : null,
            'unit_price' => $price !== '' ? number_format($amount, 2, '.', '') : null,
            'vat_rate' => '0.00',
            'taxable_amount' => number_format($amount, 2, '.', ''),
            'vat_amount' => '0.00',
            'line_total' => number_format($amount, 2, '.', ''),
        ];
    }
}