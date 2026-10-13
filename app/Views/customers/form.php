<?php
/** @var array $customer */
/** @var bool $isEdit */
/** @var array $countries */

$extraJs = 'js/customers.js';
$val = static fn (string $key, string $default = ''): string => (string) old($key, $customer[$key] ?? $default);
$type = $val('contact_type', 'business');
$vat = $val('vat_treatment', 'not_vat_registered');
$country = $val('country_code', 'SA');
?>
<div class="page-head">
    <div>
        <h1><?= $isEdit ? 'Edit customer' : 'Add customer' ?></h1>
        <p><?= $isEdit ? 'Update this customer\'s details.' : 'Add a customer. Only the identity and tax section is required.' ?></p>
    </div>
</div>

<form method="post" action="<?= e(url($isEdit ? '/customers/update' : '/customers')) ?>" data-busy novalidate>
    <?= csrf_field() ?>
    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= (int) $customer['id'] ?>">
    <?php endif; ?>

    <section class="card">
        <h2>Identity and tax <span class="tag tag-required">Required</span></h2>

        <div class="form-grid">
            <div class="field">
                <label>Contact type <span class="req">*</span></label>
                <div class="choice-group">
                    <label class="choice"><input type="radio" name="contact_type" value="business" <?= $type === 'business' ? 'checked' : '' ?>> Business</label>
                    <label class="choice"><input type="radio" name="contact_type" value="individual" <?= $type === 'individual' ? 'checked' : '' ?>> Individual</label>
                </div>
                <?php if (error('contact_type')): ?><p class="error"><?= e(error('contact_type')) ?></p><?php endif; ?>
            </div>

            <?php
            $name = 'contact_name'; $label = 'Contact name'; $required = true; $value = $customer['contact_name'] ?? '';
            $attrs = 'dir="auto" autofocus'; $placeholder = 'Required';
            include VIEW_PATH . '/partials/field.php';
            ?>

            <div class="field">
                <label for="country_code">Country <span class="req">*</span></label>
                <select id="country_code" name="country_code" aria-invalid="<?= error('country_code') ? 'true' : 'false' ?>">
                    <?php foreach ($countries as $code => $label): ?>
                        <option value="<?= e($code) ?>" <?= $country === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (error('country_code')): ?><p class="error"><?= e(error('country_code')) ?></p><?php endif; ?>
            </div>

            <div class="field">
                <label>VAT treatment <span class="req">*</span></label>
                <div class="choice-group">
                    <label class="choice"><input type="radio" name="vat_treatment" value="vat_registered" <?= $vat === 'vat_registered' ? 'checked' : '' ?>> VAT registered</label>
                    <label class="choice"><input type="radio" name="vat_treatment" value="not_vat_registered" <?= $vat === 'not_vat_registered' ? 'checked' : '' ?>> Not VAT registered</label>
                </div>
                <?php if (error('vat_treatment')): ?><p class="error"><?= e(error('vat_treatment')) ?></p><?php endif; ?>
            </div>
        </div>
    </section>

    <section class="card">
        <h2>Address <span class="tag">Optional</span></h2>

        <div class="form-grid two">
            <?php
            $name = 'city'; $label = 'City'; $value = $customer['city'] ?? ''; $attrs = 'dir="auto"'; $placeholder = 'Optional';
            include VIEW_PATH . '/partials/field.php';
            $name = 'district'; $label = 'District'; $value = $customer['district'] ?? ''; $attrs = 'dir="auto"'; $placeholder = 'Optional';
            include VIEW_PATH . '/partials/field.php';
            ?>

            <div class="field span-2">
                <label for="street_address">Street address</label>
                <textarea id="street_address" name="street_address" dir="auto" placeholder="Optional" maxlength="255" aria-invalid="<?= error('street_address') ? 'true' : 'false' ?>"><?= e($val('street_address')) ?></textarea>
                <?php if (error('street_address')): ?><p class="error"><?= e(error('street_address')) ?></p><?php endif; ?>
            </div>

            <?php
            $name = 'building_number'; $label = 'Building number'; $value = $customer['building_number'] ?? ''; $inputmode = 'numeric'; $maxlength = 10; $placeholder = 'Optional';
            include VIEW_PATH . '/partials/field.php';
            $name = 'address_additional_number'; $label = 'Address additional number'; $value = $customer['address_additional_number'] ?? ''; $inputmode = 'numeric'; $maxlength = 10; $placeholder = 'Optional';
            include VIEW_PATH . '/partials/field.php';
            $name = 'postal_code'; $label = 'Postal code'; $value = $customer['postal_code'] ?? ''; $inputmode = 'numeric'; $maxlength = 10; $placeholder = 'Optional';
            include VIEW_PATH . '/partials/field.php';
            ?>
        </div>
    </section>

    <div class="actions-bar">
        <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Save changes' : 'Add customer' ?></button>
        <a class="btn btn-secondary" href="<?= e(url('/customers')) ?>">Cancel</a>
    </div>
</form>
