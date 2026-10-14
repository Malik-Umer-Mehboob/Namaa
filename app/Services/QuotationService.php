<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Customer;
use App\Models\Salesman;

final class QuotationService
{
    /** Allowed VAT rates (value => label). */
    public const VAT_RATES = ['15' => '15%', '0' => '0%'];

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
    public static function validate(array $input, int $organizationId, ?int $currentCustomerId = null, ?int $currentSalesmanId = null): array
    {
        $errors = [];

        $customerId = (int) ($input['customer_id'] ?? 0);
        if ($customerId <= 0) {
            $errors['customer_id'] = 'Select a customer.';
        } elseif ($customerId !== $currentCustomerId && !Customer::find($organizationId, $customerId)) {
            $errors['customer_id'] = 'Select a valid customer.';
        }

        $salesmanId = (int) ($input['salesman_id'] ?? 0);
        if ($salesmanId <= 0) {
            $errors['salesman_id'] = 'Select a salesman.';
        } elseif ($salesmanId !== $currentSalesmanId && !Salesman::find($organizationId, $salesmanId)) {
            $errors['salesman_id'] = 'Select a valid salesman.';
        }

        $date = trim((string) ($input['quote_date'] ?? ''));
        $parsed = \DateTime::createFromFormat('Y-m-d', $date);
        if ($date === '') {
            $errors['quote_date'] = 'Date is required.';
        } elseif (!$parsed || $parsed->format('Y-m-d') !== $date) {
            $errors['quote_date'] = 'Enter a valid date.';
        }

        $project = trim((string) ($input['project_name'] ?? ''));
        if (mb_strlen($project) > 191) {
            $errors['project_name'] = 'Project name must be at most 191 characters.';
        }

        $notes = str_replace("\r\n", "\n", trim((string) ($input['notes'] ?? '')));
        if (mb_strlen($notes) > 5000) {
            $errors['notes'] = 'Notes must be at most 5000 characters.';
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
            $description = trim((string) ($row['description'] ?? ''));
            $quantity = trim((string) ($row['quantity'] ?? ''));
            $price = trim((string) ($row['unit_price'] ?? ''));
            $rate = trim((string) ($row['vat_rate'] ?? '15'));

            // Left empty = not added.
            if ($description === '' && $price === '') {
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
            if ($quantity === '' || !preg_match('/^\d{1,9}(\.\d{1,3})?$/', $quantity) || (float) $quantity <= 0) {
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
            if (!array_key_exists($rate, self::VAT_RATES)) {
                $errors["items.$index.vat_rate"] = 'Select a VAT rate.';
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

            $items[] = [
                'description' => $description,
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

        $subtotal = round(array_sum(array_map(static fn (array $i): float => (float) $i['taxable_amount'], $items)), 2);
        $vatTotal = round(array_sum(array_map(static fn (array $i): float => (float) $i['vat_amount'], $items)), 2);

        return [
            'ok' => $errors === [],
            'errors' => $errors,
            'header' => [
                'customer_id' => $customerId,
                'salesman_id' => $salesmanId,
                'quote_date' => $date,
                'project_name' => $project !== '' ? $project : null,
                'notes' => $notes !== '' ? $notes : null,
                'subtotal' => number_format($subtotal, 2, '.', ''),
                'vat_total' => number_format($vatTotal, 2, '.', ''),
                'total' => number_format(round($subtotal + $vatTotal, 2), 2, '.', ''),
            ],
            'items' => $items,
        ];
    }
}