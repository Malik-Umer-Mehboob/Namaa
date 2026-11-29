<?php
// Customer VAT / address errors (the fields themselves are hidden; a message shows under the customer).
$custErrors = array_filter(['customer_vat_number', 'customer_building_number', 'customer_street_address', 'customer_district', 'customer_city', 'customer_postal_code', 'customer_additional_number'], static fn ($f) => (bool) error($f));
/** @var array $invoice */
/** @var bool $isEdit */
/** @var array $salesmanOptions */
/** @var array $customerOptions */
/** @var array|null $quotation */
/** @var string|null $nextNumber */
/** @var array $vatRates */
/** @var array $organization */
/** @var array $countries */

$extraJs = 'js/invoice-form.js';
$val = static fn (string $key, string $default = ''): string => (string) old($key, $invoice[$key] ?? $default);
// Standard (B2B) or simplified (B2C) tax invoice.
$invoiceType = $val('invoice_type', 'standard') === 'simplified' ? 'simplified' : 'standard';
$isSimplified = $invoiceType === 'simplified';
// Credit / debit note against an issued invoice ($original), or a normal invoice.
$docType = \App\Models\Invoice::docType($invoice);
$isNote = $docType !== 'invoice';
$docLabel = \App\Models\Invoice::DOC_LABEL[$docType];
$original = $original ?? null;
if ($isNote) {
    $invoiceType = ($invoice['invoice_type'] ?? 'standard') === 'simplified' ? 'simplified' : 'standard';
    $isSimplified = $invoiceType === 'simplified';
}
$salesmanId = $val('salesman_id');
$customerId = $val('customer_id');
$invoiceDate = $val('invoice_date');
$expiryDate = $val('expiry_date');
$names = org_name_lines($organization);
$countryCode = (string) ($invoice['customer_country_code'] ?? 'SA');
$isSaudi = $countryCode === 'SA';

$rows = old('items', $invoice['items'] ?? []);
if (!is_array($rows) || !$rows) {
    $rows = [['description' => '', 'quantity' => '1', 'unit_price' => '', 'vat_rate' => '15']];
}
$nextIndex = 0;
foreach (array_keys($rows) as $k) {
    $nextIndex = max($nextIndex, (int) $k + 1);
}

$kindRequired = !$isNote; // every invoice line needs a Type; credit / debit notes do not
$renderRow = static function (string $i, array $row) use ($vatRates, $kindRequired): void {
    $desc = (string) ($row['description'] ?? '');
    $qty = (string) ($row['quantity'] ?? '');
    $price = (string) ($row['unit_price'] ?? '');
    $rate = (string) ($row['vat_rate'] ?? '');
    $kind = (string) ($row['line_kind'] ?? '');
    $eDesc = error("items.$i.description");
    $eQty = error("items.$i.quantity");
    $ePrice = error("items.$i.unit_price");
    $eRate = error("items.$i.vat_rate");
    $eKind = error("items.$i.line_kind");
    ?>
    <tr class="line" data-line>
        <td class="c-sn"><span class="line-no" data-line-no></span></td>
        <td class="c-desc">
            <textarea name="items[<?= e($i) ?>][description]" rows="1" dir="auto" maxlength="1000" placeholder="Description or item name" data-required
                      aria-invalid="<?= $eDesc ? 'true' : 'false' ?>"><?= e($desc) ?></textarea>
            <?php if ($eDesc): ?><p class="error"><?= e($eDesc) ?></p><?php endif; ?>
        </td>
        <td class="c-qty">
            <input type="text" inputmode="decimal" name="items[<?= e($i) ?>][quantity]" value="<?= e($qty) ?>" placeholder="Required" data-required aria-invalid="<?= $eQty ? 'true' : 'false' ?>">
            <?php if ($eQty): ?><p class="error"><?= e($eQty) ?></p><?php endif; ?>
        </td>
        <td class="c-price">
            <input type="text" inputmode="decimal" name="items[<?= e($i) ?>][unit_price]" value="<?= e($price) ?>" placeholder="Required" data-required aria-invalid="<?= $ePrice ? 'true' : 'false' ?>">
            <?php if ($ePrice): ?><p class="error"><?= e($ePrice) ?></p><?php endif; ?>
        </td>
        <td class="c-vat">
            <span class="wf-rate">
            <select name="items[<?= e($i) ?>][vat_rate]" data-required aria-invalid="<?= $eRate ? 'true' : 'false' ?>">
                <option value="">Select</option>
                <?php foreach ($vatRates as $value => $label): ?>
                    <option value="<?= e((string) $value) ?>" <?= $rate === (string) $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="button" class="wf-rate-clear" data-rate-clear aria-label="Clear tax rate" title="Clear">×</button>
            </span>
            <?php if ($eRate): ?><p class="error"><?= e($eRate) ?></p><?php endif; ?>
        </td>
        <td class="c-kind">
            <select name="items[<?= e($i) ?>][line_kind]" data-line-kind <?= $kindRequired ? 'data-required' : '' ?> aria-invalid="<?= $eKind ? 'true' : 'false' ?>"
                    title="Not printed. A refill line makes this a refill invoice (comes back every 6 months).">
                <option value="">Select</option>
                <option value="refill" <?= $kind === 'refill' ? 'selected' : '' ?>>Refill</option>
                <option value="maintenance" <?= $kind === 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
                <option value="supply" <?= $kind === 'supply' ? 'selected' : '' ?>>Supply</option>
            </select>
            <?php if ($eKind): ?><p class="error"><?= e($eKind) ?></p><?php endif; ?>
        </td>
        <td class="c-total"><span data-line-total>0.00</span></td>
        <td class="c-x"><button type="button" class="icon-x wf-line-delete" data-remove-line aria-label="Remove line" title="Remove line"><?= \App\Core\Icon::svg('delete', 17) ?></button></td>
    </tr>
    <?php
};

// One customer field (VAT number / address). Every one is required except the additional number.
// On a simplified (B2C) invoice these become optional; the script switches the markers and checks.
$customerField = static function (string $name, string $label, bool $required, string $attrs = '') use ($val, $isSimplified, $isNote): void {
    // On a credit/debit note the customer details come from the original invoice and cannot change.
    if ($isNote) {
        $attrs .= ' readonly';
    }
    $value = $val($name);
    $err = error($name);
    ?>
    <div class="field">
        <label for="<?= e($name) ?>"><?= e($label) ?><?php if ($required): ?> <span class="req" data-std-only>*</span> <span class="muted" data-simp-only>(optional)</span><?php else: ?> <span class="muted">(optional)</span><?php endif; ?></label>
        <input id="<?= e($name) ?>" name="<?= e($name) ?>" type="text" value="<?= e($value) ?>" <?= $attrs ?>
               aria-invalid="<?= $err ? 'true' : 'false' ?>">
        <?php if ($err): ?><p class="error"><?= e($err) ?></p><?php endif; ?>
    </div>
    <?php
};
?>
<script src="<?= e(asset('js/pdf-download.js')) ?>" defer></script>
<link rel="stylesheet" href="<?= e(asset('css/quotations.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/doc-editor.css')) ?>">
<script src="<?= e(asset('js/rich-text.js')) ?>" defer></script>
<script src="<?= e(asset('js/live-preview.js')) ?>" defer></script>
<link rel="stylesheet" href="<?= e(asset('css/invoices.css')) ?>">
<script src="<?= e(asset('js/customer-picker.js')) ?>" defer></script>
<script src="<?= e(asset('js/item-suggest.js')) ?>" defer></script>
<?php
// Document page: ✕ and title on the left of the top bar; Print / Download, Hide preview and the two
// save buttons (they sit outside the form and submit it through form="invoice-form").
$pageClass = 'is-doc';
$topTitle = $isEdit ? 'Edit ' . strtolower($docLabel) : (!empty($copyOf) ? 'Copy of ' . $copyOf : 'Create ' . strtolower($docLabel));
$topClose = url($isNote ? '/invoices?doc=' . $docType : (!$isEdit && !empty($invoice['quotation_id']) ? '/quotations' : '/invoices'));
$printIcon = \App\Core\Icon::svg('print', 18);
$eyeIcon = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.8"/></svg>';
$previewTitle = $docLabel . ' ' . ($isEdit ? \App\Models\Invoice::label($invoice) : (string) ($nextNumber ?? ''));
$previewDownload = $isEdit ? url('/invoices/view?id=' . (int) $invoice['id'] . '&pdf=1') : null;
$topActions = ($previewDownload
        ? '<button type="button" class="wf-tool" data-print-url="' . e(str_replace('&pdf=1', '', $previewDownload)) . '">' . $printIcon . '<span>Print</span></button>'
          . '<button type="button" class="wf-tool" data-pdf-url="' . e($previewDownload) . '">' . \App\Core\Icon::svg('download', 18) . '<span data-pdf-label>Download PDF</span></button>'
        : '<span class="wf-tool is-disabled" title="Save first">' . $printIcon . '<span>Print</span></span>')
    . '<button type="button" class="wf-tool" data-preview-toggle aria-expanded="true">' . $eyeIcon . '<span data-preview-toggle-label>Hide preview</span></button>'
    . '<button class="btn btn-secondary" type="submit" form="invoice-form" data-save="draft">Save draft</button>'
    . '<button class="btn btn-primary" type="submit" form="invoice-form" data-save="issue">Save &amp; finalize</button>';
?>
<div class="page-head wf-hidden-head">
    <div>
        <h1><?= $isEdit ? 'Edit ' . e(\App\Models\Invoice::label($invoice)) : (!empty($copyOf) ? 'Copy of ' . e($copyOf) : 'New ' . e(strtolower($docLabel))) ?> <span class="mode-badge status-badge status-draft">Draft</span></h1>
        <?php if (!empty($nextNumber)): ?>
            <div class="number-preview">
                <span>Next <?= e(strtolower($docLabel)) ?> number</span>
                <strong><?= e($nextNumber) ?></strong>
                <small>Given when you save; a saved invoice keeps its number (it is never deleted)</small>
            </div>
        <?php endif; ?>
        <?php if ($isNote): ?>
            <div class="note-ref">
                <span class="note-ref-label"><?= e($docLabel) ?> for</span>
                <a href="<?= e(url('/invoices/view?id=' . (int) $invoice['original_invoice_id'])) ?>" target="_blank" rel="noopener"><strong><?= e((string) $invoice['original_invoice_number']) ?></strong></a>
                <span>dated <?= e((string) $invoice['original_invoice_date']) ?></span>
                <span>· <?= e((string) ($invoice['customer_name'] ?? '')) ?></span>
                <?php if ($original): ?><span>· invoice total SAR <?= e(fmt_money($original['total'])) ?></span><?php endif; ?>
            </div>
        <?php endif; ?>
        <p>
            <?php if ($isNote): ?>
                <?= $docType === 'credit_note'
                    ? 'A credit note lowers what the customer owes (returns, price corrections, discounts given later).'
                    : 'A debit note adds to what the customer owes (extra charges, price increases).' ?>
            <?php elseif (!empty($copyOf)): ?>
                A new invoice filled from <strong><?= e($copyOf) ?></strong>.
            <?php elseif (!empty($invoice['quotation_number'])): ?>
                Created from quotation <strong><?= e($invoice['quotation_number']) ?></strong>.
            <?php endif; ?>
            <?= $isEdit ? 'The invoice number stays the same.' : 'Fill in the details in any order. The invoice is saved only when everything required is filled.' ?>
        </p>
    </div>
</div>

<div class="doc-split" data-doc-split>
<div class="doc-split-main">
<form method="post" id="invoice-form" class="<?= $isSimplified ? 'is-simplified' : '' ?>" data-suggest-url="<?= e(url('/items/suggest')) ?>" data-preview-url="<?= e(url('/invoices/preview')) ?>" action="<?= e(url($isEdit ? '/invoices/update' : '/invoices')) ?>"
      data-customer-url="<?= e(url('/invoices/customer')) ?>" data-busy novalidate>
    <?= csrf_field() ?>
    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= (int) $invoice['id'] ?>">
    <?php elseif (!empty($invoice['quotation_id'])): ?>
        <input type="hidden" name="quotation_id" value="<?= (int) $invoice['quotation_id'] ?>">
    <?php endif; ?>
    <?php if ($isNote): ?>
        <input type="hidden" name="document_type" value="<?= e($docType) ?>">
        <input type="hidden" name="original_invoice_id" value="<?= (int) $invoice['original_invoice_id'] ?>">
    <?php endif; ?>

    <input type="hidden" name="save_action" value="draft" data-save-action>

    <div class="wf-doc-top">
        <h2 class="wf-doc-kind"><?= e($docLabel) ?></h2>
        <span class="wf-doc-no"># <?= e($isEdit ? \App\Models\Invoice::label($invoice) : (string) ($nextNumber ?? '')) ?></span>
        <span class="wf-status">DRAFT</span>
    </div>
    <p class="wf-doc-note">
        <?php if ($isNote): ?>
            <?= e($docLabel) ?> for <strong><?= e((string) $invoice['original_invoice_number']) ?></strong> (<?= e((string) $invoice['original_invoice_date']) ?>).
        <?php elseif (!empty($copyOf)): ?>
            A new invoice filled from <strong><?= e($copyOf) ?></strong>.
        <?php elseif (!empty($invoice['quotation_number'])): ?>
            Created from quotation <strong><?= e($invoice['quotation_number']) ?></strong>.
        <?php endif; ?>
        The number is given when you save.
    </p>

    <section class="wf-doc-fields wf-doc-fields-wide">

        <?php if ($isNote): ?>
            <input type="hidden" name="invoice_type" value="<?= e($invoiceType) ?>" data-fixed-type>
            <div class="note-type-card">
                <strong><?= $isSimplified ? 'Simplified' : 'Standard' ?> <?= e(strtolower($docLabel)) ?></strong>
                <small>Same type as the invoice it corrects (<?= $isSimplified ? 'B2C, simplified' : 'B2B, standard' ?>).</small>
            </div>
        <?php else: ?>
        <div class="type-switch" role="radiogroup" aria-label="Invoice type">
            <label class="type-option">
                <input type="radio" name="invoice_type" value="standard" data-type-radio <?= $isSimplified ? '' : 'checked' ?>>
                <span class="type-card">
                    <strong><span class="en">Standard tax invoice</span> <span class="ar">فاتورة ضريبية</span></strong>
                    <small>B2B: customer VAT number and address required</small>
                </span>
            </label>
            <label class="type-option">
                <input type="radio" name="invoice_type" value="simplified" data-type-radio <?= $isSimplified ? 'checked' : '' ?>>
                <span class="type-card">
                    <strong><span class="en">Simplified tax invoice</span> <span class="ar">فاتورة ضريبية مبسطة</span></strong>
                    <small>B2C: customer VAT number and address optional</small>
                </span>
            </label>
        </div>
        <?php endif; ?>

        <span class="wf-field-label">Issuer*</span>
        <div class="wf-issuer">
            <label class="wf-issuer-logo" title="Change the logo" data-quick-logo-box><input type="file" accept="image/png,image/jpeg,image/webp" hidden data-quick-logo data-url="<?= e(url('/settings/logo')) ?>">
                <?php if (!empty($organization['logo_path'])): ?>
                    <img src="<?= e(media_url('logo')) ?>" alt="Company logo">
                <?php else: ?>
                    <svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M7 18a4.5 4.5 0 1 1 .6-8.96A6 6 0 0 1 19 9.5a3.5 3.5 0 0 1-.5 6.97"/><path d="M12 12v8M9 15l3-3 3 3"/></svg>
                    <span>Logo</span>
                <?php endif; ?>
            </label>
            <div class="wf-issuer-card">
                <?php if ($names['en'] !== ''): ?><strong><?= e($names['en']) ?></strong><?php endif; ?>
                <?php if ($names['ar'] !== ''): ?><strong class="name-ar" dir="rtl"><?= e($names['ar']) ?></strong><?php endif; ?>
                <span><?= e(trim(implode(', ', array_filter([(string) ($organization['street_address'] ?? ''), (string) ($organization['district'] ?? ''), (string) ($organization['city'] ?? '')])))) ?></span>
            </div>
        </div>

        <?php // Header fields in rows: 70/30 · three columns · two columns. ?>
        <div class="dh-rows">
            <div class="dh-row dh-70-30">
                <div class="dh-cell">
                <?php if ($isNote): ?>
                <div class="field">
                    <label>Customer</label>
                    <div class="readonly-value" dir="auto"><?= e((string) ($invoice['customer_name'] ?? '')) ?></div>
                    <input type="hidden" name="customer_id" value="<?= (int) $invoice['customer_id'] ?>">
                </div>
                <?php else: ?>
                <?php
                $pickerExtra = 'data-required data-customer-select' . ($quotation ? ' data-quotation-customer="' . (int) $quotation['customer_id'] . '"' : '');
                include VIEW_PATH . '/partials/customer_picker.php';
                ?>
                <?php if ($quotation): ?>
                    <p class="error" data-customer-mismatch hidden>Customer must match quotation <?= e($quotation['quote_number']) ?> (<?= e($quotation['customer_name']) ?>).</p>
                <?php endif; ?>
                <?php endif; ?>
                <?php if (!$isNote): ?>
                <?php
                // $custErrors is worked out at the top of this view, before any partial clears the form state.
                ?>
                <div class="cust-sum" data-cust-summary data-edit-url="<?= e(url('/customers/edit')) ?>">
                    <?php if ($custErrors): ?>
                        <p class="cust-sum-err">This customer has no VAT number or full address yet, which a standard tax invoice needs. Add them to the customer, then pick the customer again.</p>
                    <?php endif; ?>
                    <div class="cust-sum-body" data-cust-summary-body></div>
                </div>
                <?php endif; ?>
                </div>
                <div class="dh-cell">
                <?php $salesmanRequired = false; include VIEW_PATH . '/partials/salesman_picker.php'; ?>
                </div>
            </div>
            <div class="dh-row dh-3">
                <div class="field">
                    <label for="project_name">Project name</label>
                    <input id="project_name" name="project_name" type="text" value="<?= e($val('project_name')) ?>" dir="auto" maxlength="191"
                           placeholder="Optional. Branch or site" aria-invalid="<?= error('project_name') ? 'true' : 'false' ?>">
                    <?php if (error('project_name')): ?><p class="error"><?= e(error('project_name')) ?></p><?php endif; ?>
                </div>
                <?php $doc = $invoice ?? []; include VIEW_PATH . '/partials/doc_contact.php'; ?>
            </div>
            <div class="dh-row dh-2">
                <div class="field date-field<?= $invoiceDate === '' ? ' is-empty' : '' ?>" data-date-field>
                    <label for="invoice_date">Date of issue <span class="req">*</span></label>
                    <input id="invoice_date" name="invoice_date" type="date" value="<?= e($invoiceDate) ?>" data-required data-issue-date
                           aria-invalid="<?= error('invoice_date') ? 'true' : 'false' ?>" aria-describedby="invoice_date-hint">
                    <?php if (error('invoice_date')): ?>
                        <p class="error"><?= e(error('invoice_date')) ?></p>
                    <?php else: ?>
                        <p class="hint date-hint" id="invoice_date-hint"><?= (int) ($invoice['date_pending'] ?? 0) === 1
                            ? 'This is a copy. Pick the date of issue, then save.'
                            : ($invoiceDate !== '' ? 'Today’s date is filled in. You can change it.' : 'The invoice is saved only after you pick a date.') ?></p>
                    <?php endif; ?>
                </div>
                <?php if (!$isNote): ?>
                <div class="field">
                    <label for="expiry_date">Expiry date <span class="req">*</span></label>
                    <input id="expiry_date" name="expiry_date" type="date" value="<?= e($expiryDate) ?>" data-required data-expiry-date
                           data-default-gap="<?= (int) ($invoice['date_gap'] ?? \App\Services\InvoiceService::DEFAULT_VALID_DAYS) ?>"
                           aria-invalid="<?= error('expiry_date') ? 'true' : 'false' ?>" aria-describedby="expiry_date-hint">
                    <?php if (error('expiry_date')): ?>
                        <p class="error"><?= e(error('expiry_date')) ?></p>
                    <?php else: ?>
                        <p class="hint" id="expiry_date-hint">Filled in automatically (<?= (int) \App\Services\InvoiceService::DEFAULT_VALID_DAYS ?> days after the date of issue). You can change it.</p>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <?php
    // The customer's VAT number and address come from the customer record (Customers → Edit),
    // so this section is hidden; its fields are still filled in and sent with the form.
    ?>
    <section class="card" hidden aria-hidden="true">
        <div class="card-head-row">
            <h2>Customer VAT and address</h2>
            <span class="country-chip" data-country-chip><?= e($countries[$countryCode] ?? $countryCode) ?></span>
        </div>
        <?php if ($isNote): ?>
        <p class="section-copy">Copied from <?= e((string) $invoice['original_invoice_number']) ?> and cannot be changed on a <?= e(strtolower($docLabel)) ?>.</p>
        <?php else: ?>
        <p class="section-copy" data-std-only>Required on a standard tax invoice. Picking a customer fills in their saved details; whatever you enter here is also saved to the customer.</p>
        <p class="section-copy" data-simp-only>Optional on a simplified tax invoice. Anything you enter is printed on the invoice; the customer record is not changed.</p>
        <?php endif; ?>

        <div class="form-grid two" data-customer-fields data-country="<?= e($countryCode) ?>">
            <?php
            $customerField('customer_vat_number', 'VAT number', true, 'inputmode="numeric" maxlength="15" placeholder="15 digits, starts and ends with 3"');
            $customerField('customer_building_number', 'Building number', true, 'inputmode="numeric" maxlength="' . ($isSaudi ? 4 : 10) . '"' . ($isSaudi ? ' placeholder="4 digits"' : ''));
            $customerField('customer_street_address', 'Street', true, 'dir="auto" maxlength="255"');
            $customerField('customer_district', 'District', true, 'dir="auto" maxlength="150"');
            $customerField('customer_city', 'City', true, 'dir="auto" maxlength="150"');
            $customerField('customer_postal_code', 'Postal code', true, 'inputmode="numeric" maxlength="' . ($isSaudi ? 5 : 10) . '"' . ($isSaudi ? ' placeholder="5 digits"' : ''));
            $customerField('customer_additional_number', 'Additional number', false, 'inputmode="numeric" maxlength="' . ($isSaudi ? 4 : 10) . '"' . ($isSaudi ? ' placeholder="4 digits"' : ''));
            ?>
        </div>
    </section>

    <?php if ($isNote): ?>
    <section class="card">
        <h2>Reason <span class="req">*</span></h2>
        <p class="section-copy">Printed on the <?= e(strtolower($docLabel)) ?> and required by ZATCA.</p>
        <div class="field">
            <label for="note_reason" class="sr-only">Reason</label>
            <input id="note_reason" name="note_reason" type="text" maxlength="255" dir="auto" list="note-reasons" data-required
                   value="<?= e($val('note_reason')) ?>" placeholder="e.g. Goods returned by the customer"
                   aria-invalid="<?= error('note_reason') ? 'true' : 'false' ?>">
            <datalist id="note-reasons">
                <?php if ($docType === 'credit_note'): ?>
                    <option value="Goods returned by the customer">
                    <option value="Price correction">
                    <option value="Discount given after the invoice">
                    <option value="Invoice cancelled">
                    <option value="Quantity correction">
                <?php else: ?>
                    <option value="Additional goods or services">
                    <option value="Price increase">
                    <option value="Quantity correction">
                    <option value="Additional charges">
                <?php endif; ?>
            </datalist>
            <?php if (error('note_reason')): ?><p class="error"><?= e(error('note_reason')) ?></p><?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

    <section class="card">
        <h2>Items</h2>
        <?php if ($docType === 'credit_note'): ?>
            <p class="section-copy">The lines being credited, copied from the invoice. Lower the quantities or prices, or remove lines, to credit only part of it.</p>
        <?php elseif ($docType === 'debit_note'): ?>
            <p class="section-copy">Add the extra amounts being charged on top of the invoice.</p>
        <?php else: ?>
        <p class="section-copy">Description, quantity, price and VAT are required on every line.</p>
        <?php endif; ?>

        <div class="table-wrap">
            <table class="lines-table">
                <thead>
                    <tr>
                        <th class="c-sn">#</th>
                        <th>Description</th>
                        <th class="th-ql"><?php $doc = $invoice ?? []; include VIEW_PATH . '/partials/qty_label.php'; ?></th>
                        <th>Price (SAR)</th>
                        <th>VAT</th>
                        <th>Type<?= $isNote ? '' : '*' ?></th>
                        <th class="num">Amount</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody data-lines data-next="<?= (int) $nextIndex ?>">
                    <?php foreach ($rows as $i => $row): $renderRow((string) $i, is_array($row) ? $row : []); endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if (error('items')): ?><p class="error" style="margin-top:8px"><?= e(error('items')) ?></p><?php endif; ?>

        <div class="line-actions">
            <button type="button" class="btn btn-secondary btn-sm" data-add-line>+ Add line</button>
            <button type="button" class="btn btn-secondary btn-sm" data-clear-lines><?= \App\Core\Icon::svg('delete', 15) ?> Clear lines</button>
        </div>

        <?php
        // Refill tracking (screen only, not printed): shown when any line is a "Refill".
        $refillLast = (string) old('last_refill_date', (string) ($invoice['last_refill_date'] ?? '') ?: (string) ($invoice['invoice_date'] ?? '') ?: date('Y-m-d'));
        $refillNext = (string) old('next_refill_date', (string) ($invoice['next_refill_date'] ?? '') ?: date('Y-m-d', strtotime($refillLast . ' +6 months')));
        ?>
        <section class="rf-box" data-refill-box hidden>
            <header class="rf-head"><span>Refill tracking</span><small>Not printed on the invoice</small></header>
            <div class="rf-grid">
                <div class="field">
                    <label for="last_refill_date">Last refill date</label>
                    <input id="last_refill_date" name="last_refill_date" type="date" value="<?= e($refillLast) ?>" data-refill-last>
                    <p class="hint">Next refill is set 6 months from this date.</p>
                </div>
                <div class="field">
                    <label for="next_refill_date">Upcoming refill date</label>
                    <input id="next_refill_date" name="next_refill_date" type="date" value="<?= e($refillNext) ?>" data-refill-next>
                    <p class="rf-remaining" data-refill-remaining></p>
                </div>
            </div>
        </section>

        <?php
        // Discount state: old input after a failed save, otherwise the invoice or quotation.
        $savedDiscount = (float) ($invoice['discount_amount'] ?? 0);
        $discountOn = (string) old('discount_enabled', $savedDiscount > 0 ? '1' : '0') === '1';
        $discountValue = (string) old('discount_amount', $savedDiscount > 0 ? number_format($savedDiscount, 2, '.', '') : '');
        $eDiscount = error('discount_amount');
        // Retention state (invoices only).
        $savedRetMode = (string) ($invoice['retention_mode'] ?? '');
        $retOn = !$isNote && (string) old('retention_enabled', $savedRetMode !== '' ? '1' : '0') === '1';
        $retMode = (string) old('retention_mode', $savedRetMode !== '' ? $savedRetMode : 'percent');
        $retValue = (string) old('retention_value', isset($invoice['retention_value']) && $invoice['retention_value'] !== null ? rtrim(rtrim(number_format((float) $invoice['retention_value'], 3, '.', ''), '0'), '.') : '');
        $eRet = error('retention_value');
        ?>
        <div class="totals-wrap">
            <div class="totals-side">
            <div class="discount-box<?= $discountOn ? ' is-on' : '' ?>" data-discount>
                <label class="switch">
                    <input type="hidden" name="discount_enabled" value="0">
                    <input type="checkbox" name="discount_enabled" value="1" data-discount-toggle <?= $discountOn ? 'checked' : '' ?>>
                    <span class="switch-track" aria-hidden="true"><span class="switch-thumb"></span></span>
                    <span class="switch-text">
                        <strong>Discount</strong>
                        <small>Fixed amount, taken off before VAT</small>
                    </span>
                </label>
                <div class="discount-field" data-discount-field>
                    <div class="field discount-field-inner">
                        <label for="discount_amount">Discount amount (SAR)</label>
                        <input id="discount_amount" type="text" inputmode="decimal" name="discount_amount" value="<?= e($discountValue) ?>"
                               placeholder="e.g. 100" autocomplete="off" aria-invalid="<?= $eDiscount ? 'true' : 'false' ?>" <?= $discountOn ? '' : 'disabled' ?>>
                        <?php if ($eDiscount): ?><p class="error"><?= e($eDiscount) ?></p><?php endif; ?>
                    </div>
                </div>
            </div>

            <?php if (!$isNote): ?>
            <div class="discount-box<?= $retOn ? ' is-on' : '' ?>" data-retention>
                <label class="switch">
                    <input type="hidden" name="retention_enabled" value="0">
                    <input type="checkbox" name="retention_enabled" value="1" data-retention-toggle <?= $retOn ? 'checked' : '' ?>>
                    <span class="switch-track" aria-hidden="true"><span class="switch-thumb"></span></span>
                    <span class="switch-text">
                        <strong>Retention</strong>
                        <small>Held back by the customer, paid later. Total and VAT stay the same.</small>
                    </span>
                </label>
                <div class="discount-field" data-retention-field>
                    <div class="field discount-field-inner rt-row">
                        <label for="retention_value">Retention</label>
                        <div class="rt-inputs">
                            <input id="retention_value" type="text" inputmode="decimal" name="retention_value" value="<?= e($retValue) ?>"
                                   placeholder="e.g. 5" autocomplete="off" aria-invalid="<?= $eRet ? 'true' : 'false' ?>" data-retention-value <?= $retOn ? '' : 'disabled' ?>>
                            <select name="retention_mode" data-retention-mode <?= $retOn ? '' : 'disabled' ?>>
                                <option value="percent" <?= $retMode !== 'amount' ? 'selected' : '' ?>>% of subtotal</option>
                                <option value="amount" <?= $retMode === 'amount' ? 'selected' : '' ?>>SAR amount</option>
                            </select>
                        </div>
                        <?php if ($eRet): ?><p class="error"><?= e($eRet) ?></p><?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            </div>

            <dl class="totals-box">
                <div><dt>Subtotal</dt><dd><span class="cur">SAR</span> <span data-subtotal>0.00</span></dd></div>
                <div class="discount-line" data-discount-line <?= $discountOn ? '' : 'hidden' ?>><dt>Discount</dt><dd><span class="cur">SAR</span> &minus;<span data-discount-total>0.00</span></dd></div>
                <div class="discount-line after-disc-line" data-after-disc-line <?= $discountOn ? '' : 'hidden' ?>><dt>Amount after discount</dt><dd><span class="cur">SAR</span> <span data-after-disc>0.00</span></dd></div>
                <div><dt>Total VAT</dt><dd><span class="cur">SAR</span> <span data-vat-total>0.00</span></dd></div>
                <div class="grand"><dt>Total</dt><dd><span class="cur">SAR</span> <span data-grand-total>0.00</span></dd></div>
                <?php if (!$isNote): ?>
                <div class="discount-line" data-retention-line <?= $retOn ? '' : 'hidden' ?>><dt>Retention</dt><dd><span class="cur">SAR</span> &minus;<span data-retention-total>0.00</span></dd></div>
                <div class="grand rt-net" data-retention-net <?= $retOn ? '' : 'hidden' ?>><dt>Net due</dt><dd><span class="cur">SAR</span> <span data-net-due>0.00</span></dd></div>
                <?php endif; ?>
            </dl>
        </div>
    </section>

    <?php
    $notesValue = (string) old('notes', $invoice['notes'] ?? '');
    $hasStamp = !empty($organization['invoice_stamp_path']);
    $stampOn = (string) old('show_stamp', (int) ($invoice['show_stamp'] ?? 1) === 1 ? '1' : '0') === '1';
    $stampLabel = 'Invoice stamp';
    $notesPlaceholder = 'Terms and conditions, payment terms, bank details…';
    include VIEW_PATH . '/partials/notes_stamp.php';
    ?>

    <p class="error form-alert" data-form-alert hidden>Please fill in the highlighted fields.</p>
</form>
</div>
<?php include VIEW_PATH . '/partials/live_preview.php'; ?>
</div>

<template id="line-template">
    <?php $renderRow('__I__', ['description' => '', 'quantity' => '1', 'unit_price' => '', 'vat_rate' => '15']); ?>
</template>

<dialog class="modal" id="salesman-dialog">
    <form data-quick-form data-url="<?= e(url('/salesmen/quick')) ?>" data-target="salesman_id" data-kind="salesman">
        <h2>Add salesman</h2>
        <p class="section-copy">The system gives the salesman a unique 4-digit ID. It is also added to the Salesmen list.</p>
        <div class="field">
            <label for="quick_salesman_name">Salesman name <span class="req">*</span></label>
            <input id="quick_salesman_name" name="name" type="text" maxlength="150" dir="auto" required>
        </div>
        <p class="error" data-quick-error hidden></p>
        <div class="modal-actions">
            <button class="btn btn-secondary btn-sm" type="button" data-close-dialog>Cancel</button>
            <button class="btn btn-primary btn-sm" type="submit">Add salesman</button>
        </div>
    </form>
</dialog>
<?php include VIEW_PATH . '/partials/customer_modal.php'; ?>
