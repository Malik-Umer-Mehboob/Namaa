<?php
/** @var array $note */
/** @var bool $isEdit */
/** @var string $nextNumber */
/** @var array $customerOptions */

use App\Core\Icon;

$customerId = (string) old('customer_id', (string) ($note['customer_id'] ?? ''));
$showPrices = (string) old('show_prices', (string) ($note['show_prices'] ?? '1')) !== '0';
$rows = old('items', $note['items'] ?? []);
if (!is_array($rows) || !$rows) {
    $rows = [['description' => '', 'quantity' => '1', 'unit_price' => '', 'vat_rate' => '15']];
}
$pageClass = 'is-centered';
$topTitle = $isEdit ? 'Edit delivery note' : 'Create delivery note';
$topClose = url('/delivery-notes');
$topActions = '<button class="btn btn-primary" type="submit" form="delivery-form">' . ($isEdit ? 'Save changes' : 'Save') . '</button>';
$row = static function (string $i, array $r): void {
    $e = static fn (string $f) => error("items.$i.$f");
    ?>
    <tr data-dn-line>
        <td class="dn-sn"><span data-dn-no></span></td>
        <td><textarea name="items[<?= e($i) ?>][description]" rows="1" dir="auto" maxlength="1000" placeholder="Description or item name" aria-invalid="<?= $e('description') ? 'true' : 'false' ?>"><?= e((string) ($r['description'] ?? '')) ?></textarea></td>
        <td class="dn-qty"><input name="items[<?= e($i) ?>][quantity]" type="text" value="<?= e((string) ($r['quantity'] ?? '')) ?>" placeholder="Required" aria-invalid="<?= $e('quantity') ? 'true' : 'false' ?>" data-dn-qty></td>
        <td class="dn-price" data-dn-priced><input name="items[<?= e($i) ?>][unit_price]" type="text" inputmode="decimal" value="<?= e((string) ($r['unit_price'] ?? '')) ?>" placeholder="0.00" aria-invalid="<?= $e('unit_price') ? 'true' : 'false' ?>" data-dn-price></td>
        <td class="dn-vat" data-dn-priced>
            <select name="items[<?= e($i) ?>][vat_rate]" data-dn-rate>
                <option value="15" <?= (string) ($r['vat_rate'] ?? '15') !== '0' ? 'selected' : '' ?>>15%</option>
                <option value="0" <?= (string) ($r['vat_rate'] ?? '15') === '0' ? 'selected' : '' ?>>0%</option>
            </select>
        </td>
        <td class="dn-total num" data-dn-priced><span data-dn-total>0.00</span></td>
        <td class="dn-x"><button type="button" class="icon-x wf-line-delete" data-dn-remove aria-label="Remove line" title="Remove line"><?= Icon::svg('delete', 17) ?></button></td>
    </tr>
    <?php
};
?>
<script src="<?= e(asset('js/customer-picker.js')) ?>" defer></script>
<script src="<?= e(asset('js/delivery-note.js')) ?>" defer></script>

<div class="wf-doc-top">
    <h2 class="wf-doc-kind">Delivery note</h2>
    <span class="wf-doc-no"># <?= e($nextNumber) ?></span>
</div>
<?php if (!empty($note['source_number'])): ?>
    <p class="wf-doc-note">Made from <strong><?= e((string) $note['source_number']) ?></strong>.</p>
<?php else: ?>
    <p class="wf-doc-note">Delivery notes have their own number series.</p>
<?php endif; ?>

<form method="post" id="delivery-form" action="<?= e(url($isEdit ? '/delivery-notes/update' : '/delivery-notes')) ?>" data-busy novalidate class="<?= $showPrices ? '' : 'dn-no-prices' ?>">
    <?= csrf_field() ?>
    <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $note['id'] ?>"><?php endif; ?>
    <?php if (!$isEdit && !empty($note['source_type'])): ?>
        <input type="hidden" name="source_type" value="<?= e((string) $note['source_type']) ?>">
        <input type="hidden" name="source_id" value="<?= (int) $note['source_id'] ?>">
        <input type="hidden" name="source_number" value="<?= e((string) $note['source_number']) ?>">
    <?php endif; ?>

    <section class="wf-section">
        <div class="wf-section-bar">Delivery note type</div>
        <div class="ct-form-grid">
            <div class="field ct-span-2">
                <div class="ct-tpl" role="radiogroup" aria-label="Delivery note type">
                    <label class="ct-tpl-card"><input type="radio" name="show_prices" value="1" data-dn-type <?= $showPrices ? 'checked' : '' ?>>
                        <span><strong>With prices</strong><small>Description, quantity, price, VAT and totals, like an invoice</small></span></label>
                    <label class="ct-tpl-card"><input type="radio" name="show_prices" value="0" data-dn-type <?= $showPrices ? '' : 'checked' ?>>
                        <span><strong>Without prices</strong><small>Only description and quantity</small></span></label>
                </div>
            </div>
        </div>
    </section>

    <section class="wf-section">
        <div class="wf-section-bar">Details</div>
        <div class="ct-form-grid">
            <div class="ct-span-2"><?php include VIEW_PATH . '/partials/customer_picker.php'; ?></div>
            <div class="field">
                <label for="note_date">Date*</label>
                <input id="note_date" name="note_date" type="date" value="<?= e((string) old('note_date', (string) ($note['note_date'] ?? date('Y-m-d')))) ?>" aria-invalid="<?= error('note_date') ? 'true' : 'false' ?>">
                <?php if (error('note_date')): ?><p class="error"><?= e(error('note_date')) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="reference">Reference</label>
                <input id="reference" name="reference" type="text" maxlength="150" dir="auto" value="<?= e((string) old('reference', (string) ($note['reference'] ?? ''))) ?>" placeholder="Optional, e.g. salesman or PO number">
            </div>
            <div class="field ct-span-2">
                <label for="project_name">Project name</label>
                <input id="project_name" name="project_name" type="text" maxlength="191" dir="auto" value="<?= e((string) old('project_name', (string) ($note['project_name'] ?? ''))) ?>" placeholder="Optional. Branch or site, e.g. KFC Olaya">
            </div>
        </div>
    </section>

    <section class="wf-section">
        <div class="wf-section-bar">Items</div>
        <div class="dn-items">
            <?php if (error('items')): ?><p class="error"><?= e(error('items')) ?></p><?php endif; ?>
            <table class="dn-table">
                <thead><tr><th>#</th><th>Description*</th><th>Qty*</th><th data-dn-priced>Price</th><th data-dn-priced>VAT</th><th class="num" data-dn-priced>Amount</th><th></th></tr></thead>
                <tbody data-dn-lines data-next="<?= count($rows) ?>">
                    <?php foreach (array_values($rows) as $i => $r): $row((string) $i, is_array($r) ? $r : []); endforeach; ?>
                </tbody>
            </table>
            <button type="button" class="btn btn-secondary btn-sm" data-dn-add>+ Add line</button>
            <div class="dn-totals" data-dn-priced>
                <div><span>Subtotal</span><strong data-dn-sub>0.00</strong></div>
                <div><span>Total VAT</span><strong data-dn-vat>0.00</strong></div>
                <div class="is-total"><span>Total</span><strong data-dn-grand>0.00</strong></div>
            </div>
        </div>
    </section>

    <section class="wf-section">
        <div class="wf-section-bar">Notes</div>
        <div class="ct-form-grid">
            <div class="field ct-span-2">
                <textarea name="notes" rows="4" dir="auto" maxlength="5000" placeholder="Optional. Printed under the items."><?= e((string) old('notes', (string) ($note['notes'] ?? ''))) ?></textarea>
            </div>
        </div>
    </section>
</form>
<?php include VIEW_PATH . '/partials/customer_modal.php'; ?>
<template id="dn-row-template"><?php $row('__I__', ['quantity' => '1', 'vat_rate' => '15']); ?></template>
