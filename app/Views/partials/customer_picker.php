<?php
/**
 * Customer picker: a searchable list of all customers with "+ Create contact" at the bottom.
 * The real <select name="customer_id"> stays in the page (hidden) so saving, validation and the
 * live preview keep working exactly as before.
 *
 * @var array  $customerOptions
 * @var string $customerId
 * @var string $pickerExtra  Extra attributes for the select (optional)
 */
use App\Core\Icon;

$pickerExtra = $pickerExtra ?? '';
$selectedName = '';
foreach ($customerOptions as $c) {
    if ((string) $c['id'] === (string) $customerId) {
        $selectedName = (string) $c['contact_name'];
    }
}
$pickerError = error('customer_id');
?>
<div class="field wf-field-top">
    <label for="customer_picker_button">Customer*</label>
    <div class="wf-combo" data-combo data-combo-target="customer_id" data-combo-placeholder="Customer">
        <button type="button" id="customer_picker_button" class="wf-combo-button<?= $selectedName === '' ? ' is-empty' : '' ?>" data-combo-toggle
                aria-haspopup="listbox" aria-expanded="false" aria-invalid="<?= $pickerError ? 'true' : 'false' ?>">
            <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="10" r="3"/><path d="M6.5 18.2c1.2-2 3.1-3 5.5-3s4.3 1 5.5 3"/></svg>
            <span class="wf-combo-label" data-combo-label dir="auto"><?= $selectedName !== '' ? e($selectedName) : 'Customer' ?></span>
            <span class="wf-combo-chev" aria-hidden="true"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m6 9 6 6 6-6"/></svg></span>
        </button>
        <div class="wf-combo-pop" data-combo-pop hidden>
            <div class="wf-combo-search"><?= Icon::svg('search', 16) ?><input type="search" placeholder="Search customers" aria-label="Search customers" autocomplete="off" data-combo-search></div>
            <ul class="wf-combo-list" role="listbox" data-combo-list></ul>
            <p class="wf-combo-empty" data-combo-empty hidden>No customer found.</p>
            <button type="button" class="wf-combo-create" data-open-dialog="customer-dialog" data-combo-create>+ Create contact</button>
        </div>
        <select id="customer_id" name="customer_id" class="wf-combo-native" tabindex="-1" aria-hidden="true" <?= $pickerExtra ?>>
            <option value="">Select customer</option>
            <?php foreach ($customerOptions as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= (string) $customerId === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['contact_name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php if ($pickerError): ?><p class="error"><?= e($pickerError) ?></p><?php endif; ?>
</div>
