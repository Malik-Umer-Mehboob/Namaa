<?php
/** @var array $quotation */
/** @var bool $isEdit */
/** @var array $customerOptions */
/** @var array $salesmanOptions */
/** @var array $organization */

// Mode 2 form: free-text quantity, optional price per line, optional VAT switch.
$extraJs = 'js/quotation-form.js';
// Document page: ✕ and title on the left of the top bar, Save on the right.
$pageClass = 'is-doc';
$topTitle = $isEdit ? 'Edit quote' : (!empty($copyOf) ? 'Copy of ' . $copyOf : 'Create quote');
$topClose = url('/quotations?mode=2');
// Top bar: Print / Download (saved quotes only), Hide preview, Save.
$printIcon = \App\Core\Icon::svg('print', 18);
$eyeIcon = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.8"/></svg>';
$previewTitle = 'Quote ' . (string) ($nextNumber ?? '');
$previewDownload = $isEdit ? url('/quotations/view?id=' . (int) $quotation['id'] . '&pdf=1') : null;
$topActions = ($previewDownload
        ? '<button type="button" class="wf-tool" data-print-url="' . e(str_replace('&pdf=1', '', $previewDownload)) . '">' . $printIcon . '<span>Print</span></button>'
          . '<button type="button" class="wf-tool" data-pdf-url="' . e($previewDownload) . '">' . \App\Core\Icon::svg('download', 18) . '<span data-pdf-label>Download PDF</span></button>'
        : '<span class="wf-tool is-disabled" title="Save the quote first">' . $printIcon . '<span>Print</span></span>')
    . '<button type="button" class="wf-tool" data-preview-toggle aria-expanded="true">' . $eyeIcon . '<span data-preview-toggle-label>Hide preview</span></button>'
    . '<button class="btn btn-primary" type="submit" form="quotation-form">' . ($isEdit ? 'Save changes' : 'Save') . '</button>';
$val = static fn (string $key, string $default = ''): string => (string) old($key, $quotation[$key] ?? $default);
$customerId = $val('customer_id');
$salesmanId = $val('salesman_id');
$names = org_name_lines($organization);
$vatRate = \App\Services\QuotationService::MODE2_VAT_RATE;

$rows = old('items', $quotation['items'] ?? []);
if (!is_array($rows) || !$rows) {
    $rows = [['description' => '', 'quantity' => '', 'unit_price' => '']];
}
$nextIndex = 0;
foreach (array_keys($rows) as $k) {
    $nextIndex = max($nextIndex, (int) $k + 1);
}

$renderRow = static function (string $i, array $row): void {
    $desc = (string) ($row['description'] ?? '');
    $qty = (string) ($row['quantity'] ?? '');
    $price = (string) ($row['unit_price'] ?? '');
    // Saved lines keep the quantity as text (quantity_text); a new form posts it as "quantity".
    if ($qty === '' && isset($row['quantity_text'])) {
        $qty = (string) $row['quantity_text'];
    }
    $rateRaw = $row['vat_rate'] ?? '';
    $rate = $rateRaw === null || $rateRaw === '' ? '' : (string) (int) (float) $rateRaw;
    $eDesc = error("items.$i.description");
    $eQty = error("items.$i.quantity");
    $ePrice = error("items.$i.unit_price");
    ?>
    <tr class="line" data-line>
        <td class="c-sn"><span class="line-no" data-line-no></span></td>
        <td class="c-desc">
            <textarea name="items[<?= e($i) ?>][description]" rows="1" dir="auto" maxlength="1000" placeholder="Item name or description"
                      aria-invalid="<?= $eDesc ? 'true' : 'false' ?>"><?= e($desc) ?></textarea>
            <?php if ($eDesc): ?><p class="error"><?= e($eDesc) ?></p><?php endif; ?>
        </td>
        <td class="c-qty">
            <input type="text" name="items[<?= e($i) ?>][quantity]" value="<?= e($qty) ?>" dir="auto" maxlength="100"
                   placeholder="e.g. 5, 2 boxes, حزمة" aria-invalid="<?= $eQty ? 'true' : 'false' ?>">
            <?php if ($eQty): ?><p class="error"><?= e($eQty) ?></p><?php endif; ?>
        </td>
        <td class="c-price">
            <input type="text" inputmode="decimal" name="items[<?= e($i) ?>][unit_price]" value="<?= e($price) ?>" placeholder="Optional" aria-invalid="<?= $ePrice ? 'true' : 'false' ?>">
            <?php if ($ePrice): ?><p class="error"><?= e($ePrice) ?></p><?php endif; ?>
        </td>
        <td class="c-vat">
            <select name="items[<?= e($i) ?>][vat_rate]" aria-label="VAT">
                <option value="" <?= $rate === '' ? 'selected' : '' ?>>—</option>
                <option value="15" <?= $rate === '15' ? 'selected' : '' ?>>15%</option>
                <option value="0" <?= $rate === '0' ? 'selected' : '' ?>>0%</option>
            </select>
        </td>
        <td class="c-total"><span data-line-total>&mdash;</span></td>
        <td class="c-x"><button type="button" class="icon-x wf-line-delete" data-remove-line aria-label="Remove line" title="Remove line"><?= \App\Core\Icon::svg('delete', 17) ?></button></td>
    </tr>
    <?php
};
?>
<script src="<?= e(asset('js/pdf-download.js')) ?>" defer></script>
<link rel="stylesheet" href="<?= e(asset('css/quotations.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/doc-editor.css')) ?>">
<script src="<?= e(asset('js/rich-text.js')) ?>" defer></script>
<script src="<?= e(asset('js/live-preview.js')) ?>" defer></script>
<script src="<?= e(asset('js/customer-picker.js')) ?>" defer></script>
<script src="<?= e(asset('js/item-suggest.js')) ?>" defer></script>

<div class="doc-split" data-doc-split>
<div class="doc-split-main">
<form method="post" id="quotation-form" data-suggest-url="<?= e(url('/items/suggest')) ?>" data-preview-url="<?= e(url('/quotations/preview')) ?>" action="<?= e(url($isEdit ? '/quotations/update' : '/quotations')) ?>" data-mode="<?= (int) ($mode ?? 2) ?>" data-busy novalidate>
    <input type="hidden" name="mode" value="<?= (int) ($mode ?? 2) ?>">
    <?= csrf_field() ?>
    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= (int) $quotation['id'] ?>">
    <?php endif; ?>

    <div class="wf-doc-top">
        <h2 class="wf-doc-kind"><?= e(\App\Models\Quotation::KINDS[$quotation['doc_kind'] ?? 'quotation'][0] ?? 'Quote') ?></h2>
        <span class="wf-doc-no"># <?= e((string) ($nextNumber ?? '')) ?></span>
        <?php $isOptions = (int) ($mode ?? 2) === 3; ?>
        <span class="wf-doc-mode">Mode <?= $isOptions ? 3 : 2 ?></span>
    </div>
    <?php if (!empty($copyOf)): ?>
        <p class="wf-doc-note">A new quotation filled from <strong><?= e($copyOf) ?></strong>. It gets its own number when you save.</p>
    <?php elseif (!$isEdit): ?>
        <p class="wf-doc-note">The number is given when you save.</p>
    <?php endif; ?>

    <section class="wf-doc-fields">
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

        <?php // Header fields in rows, like the client's layout: 70/30 · three columns · two columns. ?>
        <div class="dh-rows">
            <div class="dh-row dh-70-30">
                <div class="dh-cell"><?php include VIEW_PATH . '/partials/customer_picker.php'; ?></div>
                <div class="dh-cell"><?php $salesmanRequired = false; include VIEW_PATH . '/partials/salesman_picker.php'; ?></div>
            </div>
            <div class="dh-row dh-3">
                <?php
                $name = 'project_name'; $label = 'Project name'; $value = $quotation['project_name'] ?? ''; $attrs = 'dir="auto"'; $maxlength = 191; $placeholder = 'Optional. Branch or site';
                include VIEW_PATH . '/partials/field.php';
                $placeholder = null; $maxlength = null; $attrs = '';
                $doc = $quotation ?? [];
                include VIEW_PATH . '/partials/doc_contact.php';
                ?>
            </div>
            <?php
            // A fresh copy ("date pending") starts with empty dates; the date of issue blinks until one is picked.
            $datePending = (int) ($quotation['date_pending'] ?? 0) === 1;
            $dateGap = (int) ($quotation['date_gap'] ?? \App\Services\QuotationService::DEFAULT_VALID_DAYS);
            $issueDate = $datePending ? '' : (string) ($quotation['quote_date'] ?? date('Y-m-d'));
            $issueValue = (string) old('quote_date', $issueDate);
            // Old quotations without an expiry date get the default gap; a copy fills it in when the date is picked.
            $expiryDefault = $datePending ? '' : (!empty($quotation['expiry_date'])
                ? (string) $quotation['expiry_date']
                : date('Y-m-d', strtotime($issueDate . ' +' . \App\Services\QuotationService::DEFAULT_VALID_DAYS . ' days')));
            ?>
            <div class="dh-row dh-2">
                <div class="date-wrap<?= $datePending ? ' date-field' . ($issueValue === '' ? ' is-empty' : '') : '' ?>" <?= $datePending ? 'data-date-field' : '' ?>>
                    <?php
                    $name = 'quote_date'; $label = 'Starting date'; $required = true; $type = 'date'; $value = $issueDate; $attrs = 'data-issue-date';
                    include VIEW_PATH . '/partials/field.php';
                    ?>
                    <?php if ($datePending && !error('quote_date')): ?>
                        <p class="hint date-hint">This is a copy. Pick the date of issue, then save.</p>
                    <?php endif; ?>
                </div>
                <?php
                $name = 'expiry_date'; $label = 'Expiry date'; $required = true; $type = 'date'; $value = $expiryDefault; $attrs = 'data-expiry-date data-default-gap="' . $dateGap . '"';
                include VIEW_PATH . '/partials/field.php';
                $type = 'text'; $required = false; $attrs = '';
                ?>
            </div>
        </div>
    </section>

    <section class="wf-doc-items">
        <?php if ($isOptions): ?>
        <p class="wf-doc-note">Mode 3: separate options with their own price (for example 1 year · 2 years · 3 years). The customer chooses one, so nothing is added up and there is no subtotal. Quantity and VAT are optional.</p>
        <?php else: ?>
        <p class="wf-doc-note">Only the customer is required. Quantity, price and VAT are optional on every line. Leave the prices empty and type one total in <strong>Subtotal</strong> below, or give each line a price.</p>
        <?php endif; ?>

        <div class="table-wrap">
            <table class="lines-table lines-mode2">
                <thead>
                    <tr>
                        <th class="c-sn">#</th>
                        <th>Description</th>
                        <th class="th-ql"><?php $doc = $quotation ?? []; include VIEW_PATH . '/partials/qty_label.php'; ?></th>
                        <th>Price</th>
                        <th>VAT</th>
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
            <button type="button" class="btn btn-ghost btn-sm" data-clear-lines>Clear lines</button>
        </div>

        <?php
        // Switch states: old input after a failed save, otherwise the saved quotation.
        $vatOn = (string) old('vat_enabled', (int) ($quotation['vat_enabled'] ?? 1) === 1 ? '1' : '0') === '1';
        $savedDiscount = (float) ($quotation['discount_amount'] ?? 0);
        $discountOn = (string) old('discount_enabled', $savedDiscount > 0 ? '1' : '0') === '1';
        $discountValue = (string) old('discount_amount', $savedDiscount > 0 ? number_format($savedDiscount, 2, '.', '') : '');
        $eDiscount = error('discount_amount');
        ?>
        <div class="totals-wrap" <?= $isOptions ? 'hidden' : '' ?>>
            <div class="totals-options">
                <div class="discount-box<?= $vatOn ? ' is-on' : '' ?>" data-vat-box>
                    <label class="switch">
                        <input type="hidden" name="vat_enabled" value="0">
                        <input type="checkbox" name="vat_enabled" value="1" data-vat-toggle <?= $vatOn ? 'checked' : '' ?>>
                        <span class="switch-track" aria-hidden="true"><span class="switch-thumb"></span></span>
                        <span class="switch-text">
                            <strong>VAT <?= (int) $vatRate ?>% on the subtotal</strong>
                            <small>Optional. Off: only the VAT chosen on lines is added</small>
                        </span>
                    </label>
                </div>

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
            </div>

            <?php $manualVal = (string) old('manual_subtotal', isset($quotation['manual_subtotal']) && $quotation['manual_subtotal'] !== null ? number_format((float) $quotation['manual_subtotal'], 2, '.', '') : ''); ?>
            <dl class="totals-box">
                <div class="manual-sub">
                    <dt><label for="manual_subtotal">Subtotal</label><small>Type one amount for all lines, or leave empty to add up the line prices</small></dt>
                    <dd><span class="cur">SAR</span> <input id="manual_subtotal" name="manual_subtotal" type="text" inputmode="decimal" value="<?= e($manualVal) ?>" placeholder="Type amount" data-manual-subtotal autocomplete="off" aria-invalid="<?= error('manual_subtotal') ? 'true' : 'false' ?>"></dd>
                    <?php if (error('manual_subtotal')): ?><p class="error"><?= e(error('manual_subtotal')) ?></p><?php endif; ?>
                </div>
                <div hidden><dt>Lines</dt><dd><span data-subtotal>0.00</span></dd></div>
                <div class="discount-line" data-discount-line <?= $discountOn ? '' : 'hidden' ?>><dt>Discount</dt><dd><span class="cur">SAR</span> &minus;<span data-discount-total>0.00</span></dd></div>
                <div class="discount-line after-disc-line" data-after-disc-line <?= $discountOn ? '' : 'hidden' ?>><dt>Amount after discount</dt><dd><span class="cur">SAR</span> <span data-after-disc>0.00</span></dd></div>
                <div class="vat-line" data-vat-line><dt>Total VAT</dt><dd><span class="cur">SAR</span> <span data-vat-total>0.00</span></dd></div>
                <div class="grand"><dt>Total</dt><dd><span class="cur">SAR</span> <span data-grand-total>0.00</span></dd></div>
            </dl>
        </div>
    </section>

    <?php
    $notesValue = (string) old('notes', $quotation['notes'] ?? '');
    $hasStamp = !empty($organization['stamp_path']);
    $stampOn = (string) old('show_stamp', (int) ($quotation['show_stamp'] ?? 1) === 1 ? '1' : '0') === '1';
    $stampLabel = 'Quotation stamp';
    $notesPlaceholder = 'Terms and conditions, payment terms, contact details…';
    include VIEW_PATH . '/partials/notes_stamp.php';
    ?>

</form>
</div>
<?php include VIEW_PATH . '/partials/live_preview.php'; ?>
</div>

<template id="line-template">
    <?php $renderRow('__I__', ['description' => '', 'quantity' => '', 'unit_price' => '', 'vat_rate' => '']); ?>
</template>

<dialog class="modal" id="salesman-dialog">
    <form data-quick-form data-url="<?= e(url('/salesmen/quick')) ?>" data-target="salesman_id" data-kind="salesman">
        <h2>Add salesman</h2>
        <p class="section-copy">The system gives the salesman a unique 4-digit ID.</p>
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