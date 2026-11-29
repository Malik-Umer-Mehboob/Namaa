<?php
/** @var array $customer */
/** @var bool $isEdit */
/** @var array $countries */

use App\Core\Icon;

$extraJs = 'js/customers.js';
$val = static fn (string $key, string $default = ''): string => (string) old($key, $customer[$key] ?? $default);
$contactType = $val('contact_type', 'business');
$vat = $val('vat_treatment', 'not_vat_registered');
$country = $val('country_code', 'SA');

// Centered form page: close (✕) and title on the left of the top bar, Save on the right.
$pageClass = 'is-centered';
$topTitle = $isEdit ? 'Edit customer' : 'Add customer';
$topClose = url('/customers');
$topActions = '<button class="btn btn-primary" type="submit" form="customer-form">' . ($isEdit ? 'Save changes' : 'Save') . '</button>';

// One labelled row: label on the left, the shared field partial on the right.
$row = static function (string $label, bool $required, string $for, callable $control): void {
    ?>
    <div class="wf-row">
        <label class="wf-label" for="<?= e($for) ?>"><?= e($label) ?><?= $required ? '*' : '' ?></label>
        <div><?php $control(); ?></div>
    </div>
    <?php
};
$field = static function (array $opts): void {
    extract($opts);
    include VIEW_PATH . '/partials/field.php';
};
$addressError = error('city') || error('district') || error('street_address') || error('building_number') || error('address_additional_number') || error('postal_code');
?>
<h2 class="wf-doc-head">Customer</h2>
<p class="wf-doc-sub">A person or business you send quotations and invoices to</p>

<form method="post" id="customer-form" action="<?= e(url($isEdit ? '/customers/update' : '/customers')) ?>" data-busy novalidate>
    <?= csrf_field() ?>
    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= (int) $customer['id'] ?>">
    <?php endif; ?>

    <section class="wf-section">
        <div class="wf-section-bar">Identity and tax</div>
        <div class="wf-rows">
            <div class="wf-row">
                <span class="wf-label">Contact type*</span>
                <div>
                    <div class="wf-radios" role="radiogroup" aria-label="Contact type">
                        <label><input type="radio" name="contact_type" value="business" <?= $contactType === 'business' ? 'checked' : '' ?>> Business</label>
                        <label><input type="radio" name="contact_type" value="individual" <?= $contactType === 'individual' ? 'checked' : '' ?>> Individual</label>
                    </div>
                    <?php if (error('contact_type')): ?><p class="error"><?= e(error('contact_type')) ?></p><?php endif; ?>
                </div>
            </div>

            <?php $row('Contact name', true, 'contact_name', static function () use ($field, $customer) {
                $field(['name' => 'contact_name', 'label' => 'Contact name', 'required' => true, 'value' => $customer['contact_name'] ?? '',
                    'attrs' => 'dir="auto" autofocus', 'placeholder' => 'Required']);
            }); ?>

            <div class="wf-row">
                <label class="wf-label" for="country_code">Country*</label>
                <div class="field">
                    <select id="country_code" name="country_code" aria-invalid="<?= error('country_code') ? 'true' : 'false' ?>">
                        <?php foreach ($countries as $code => $label): ?>
                            <option value="<?= e($code) ?>" <?= $country === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (error('country_code')): ?><p class="error"><?= e(error('country_code')) ?></p><?php endif; ?>
                </div>
            </div>

            <div class="wf-divider" role="presentation"></div>

            <div class="wf-row">
                <span class="wf-label">VAT treatment*</span>
                <div>
                    <div class="wf-radios" role="radiogroup" aria-label="VAT treatment">
                        <label><input type="radio" name="vat_treatment" value="vat_registered" <?= $vat === 'vat_registered' ? 'checked' : '' ?>> VAT registered</label>
                        <label><input type="radio" name="vat_treatment" value="not_vat_registered" <?= $vat === 'not_vat_registered' ? 'checked' : '' ?>> Not VAT registered</label>
                    </div>
                    <?php if (error('vat_treatment')): ?><p class="error"><?= e(error('vat_treatment')) ?></p><?php endif; ?>
                </div>
            </div>

            <div class="wf-row" data-vat-number-row <?= $vat === 'vat_registered' ? '' : 'hidden' ?>>
                <label class="wf-label" for="vat_number">VAT number*</label>
                <div class="field">
                    <input id="vat_number" name="vat_number" type="text" inputmode="numeric" maxlength="15" value="<?= e((string) $val('vat_number', '')) ?>"
                           placeholder="15 digits, starts and ends with 3" aria-invalid="<?= error('vat_number') ? 'true' : 'false' ?>">
                    <?php if (error('vat_number')): ?><p class="error"><?= e(error('vat_number')) ?></p><?php endif; ?>
                </div>
            </div>

            <div class="wf-row">
                <label class="wf-label" for="phone">Mobile / WhatsApp</label>
                <div class="field">
                    <input id="phone" name="phone" type="tel" inputmode="tel" dir="ltr" maxlength="20" value="<?= e((string) $val('phone', '')) ?>" placeholder="05X XXX XXXX (optional)">
                    <p class="hint">Quotations, invoices and other documents can be sent to this number on WhatsApp.</p>
                </div>
            </div>
        </div>
    </section>
    <script>
      // The VAT number row shows only for a VAT-registered customer.
      (function () {
        const row = document.querySelector('[data-vat-number-row]');
        document.querySelectorAll('input[name="vat_treatment"]').forEach((r) => r.addEventListener('change', () => {
          row.hidden = !(document.querySelector('input[name="vat_treatment"]:checked')?.value === 'vat_registered');
          if (!row.hidden) row.querySelector('input').focus();
        }));
      })();
    </script>

    <details class="wf-section" open<?= $addressError ? ' data-has-error' : '' ?>>
        <summary class="wf-section-bar">Address <span class="wf-chev"><?= Icon::svg('chevron-up', 18) ?></span></summary>
        <div class="wf-rows">
            <?php $row('City', false, 'city', static function () use ($field, $customer) {
                $field(['name' => 'city', 'label' => 'City', 'value' => $customer['city'] ?? '', 'attrs' => 'dir="auto"', 'placeholder' => 'Optional']);
            }); ?>

            <div class="wf-row">
                <label class="wf-label" for="street_address">Street address</label>
                <div class="field">
                    <textarea id="street_address" name="street_address" dir="auto" placeholder="Optional" maxlength="255" aria-invalid="<?= error('street_address') ? 'true' : 'false' ?>"><?= e($val('street_address')) ?></textarea>
                    <?php if (error('street_address')): ?><p class="error"><?= e(error('street_address')) ?></p><?php endif; ?>
                </div>
            </div>

            <?php // Same order as on the national address: building, district, additional number, postal code. ?>
            <?php $row('Building number', false, 'building_number', static function () use ($field, $customer) {
                $field(['name' => 'building_number', 'label' => 'Building number', 'value' => $customer['building_number'] ?? '',
                    'inputmode' => 'numeric', 'maxlength' => 4, 'placeholder' => '4 digits']);
            }); ?>

            <?php $row('District', false, 'district', static function () use ($field, $customer) {
                $field(['name' => 'district', 'label' => 'District', 'value' => $customer['district'] ?? '', 'attrs' => 'dir="auto"', 'placeholder' => 'Optional']);
            }); ?>

            <?php $row('Address additional number', false, 'address_additional_number', static function () use ($field, $customer) {
                $field(['name' => 'address_additional_number', 'label' => 'Address additional number', 'value' => $customer['address_additional_number'] ?? '',
                    'inputmode' => 'numeric', 'maxlength' => 4, 'placeholder' => 'Optional']);
            }); ?>

            <?php $row('Postal code', false, 'postal_code', static function () use ($field, $customer) {
                $field(['name' => 'postal_code', 'label' => 'Postal code', 'value' => $customer['postal_code'] ?? '',
                    'inputmode' => 'numeric', 'maxlength' => 5, 'placeholder' => 'Optional']);
            }); ?>
        </div>
    </details>
</form>
