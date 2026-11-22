<?php
$org = $organization;
$extraJs = 'js/organization.js';
// "Save changes" sits in the top bar and submits the form below.
$topActions = '<button class="btn btn-primary" type="submit" form="organization-form">Save changes</button>';
$countries = [
    'SA' => 'Kingdom of Saudi Arabia',
    'AE' => 'United Arab Emirates',
    'KW' => 'Kuwait',
    'BH' => 'Bahrain',
    'OM' => 'Oman',
    'QA' => 'Qatar',
];
$country = old('country_code', $org['country_code'] ?: 'SA');
$previewNames = org_name_lines($org);
?>
<div class="page-head">
    <div>
        <h1><?= !empty($onboarding) ? 'Set up your organization' : 'Organization settings' ?></h1>
        <p><?= !empty($onboarding) ? 'Complete the required company details to open the dashboard. You can return later — saved values are kept.' : 'Update branding, legal identity, and Saudi address details for this company.' ?></p>
    </div>
</div>

<div class="progress" aria-hidden="true"><b style="width: <?= (int) $progress ?>%"></b></div>
<div class="steps" aria-label="Setup progress">
    <div class="step <?= $org['logo_path'] || old('company_name_en', $org['company_name_en']) ? 'done' : '' ?>">Branding</div>
    <div class="step <?= old('company_name_en', $org['company_name_en']) && old('company_name_ar', $org['company_name_ar']) ? 'done' : '' ?>">Identity</div>
    <div class="step <?= old('city', $org['city']) ? 'done' : '' ?>">Address</div>
    <div class="step <?= old('crn', $org['crn']) ? 'done' : '' ?>">Tax</div>
</div>

<?php if (error('_form')): ?><div class="form-error"><?= e(error('_form')) ?></div><?php endif; ?>

<form id="organization-form" method="post" action="<?= e(url('/settings/organization')) ?>" enctype="multipart/form-data" data-busy>
    <?= csrf_field() ?>

    <section class="card">
        <h2>Company branding</h2>
        <p class="section-copy">Optional PNG or JPG logo, up to 5 MB. The current logo is kept if a new upload fails.</p>
        <div class="logo-uploader">
            <div class="logo-preview" data-logo-preview>
                <?php if (!empty($org['logo_path'])): ?>
                    <img src="<?= e(media_url('logo')) ?>" alt="Current company logo">
                <?php else: ?>
                    <span>Logo</span>
                <?php endif; ?>
            </div>
            <div class="logo-side">
                <div class="brand-names big" data-brand-preview>
                    <div class="name-ar" dir="rtl" data-preview-ar <?= $previewNames['ar'] === '' ? 'hidden' : '' ?>><?= e($previewNames['ar']) ?></div>
                    <div class="name-en" data-preview-en <?= $previewNames['en'] === '' ? 'hidden' : '' ?>><?= e($previewNames['en']) ?></div>
                </div>
                <div class="logo-actions">
                    <label class="btn btn-secondary btn-sm" for="logo">Upload or replace</label>
                    <input id="logo" name="logo" type="file" accept="image/png,image/jpeg" hidden>
                    <?php if (!empty($org['logo_path'])): ?>
                        <button class="btn btn-danger btn-sm" type="submit" form="remove-logo-form">Remove</button>
                    <?php endif; ?>
                </div>
                <p class="hint">Preview updates immediately. Save changes to store the file.</p>
                <?php if (error('logo')): ?><p class="error"><?= e(error('logo')) ?></p><?php endif; ?>
            </div>
        </div>

        <div class="stamp-block">
            <h3>Quotation stamp</h3>
            <p class="section-copy">Optional PNG or JPG, up to 5 MB. A PNG with a transparent background looks best. It is printed at the bottom of quotations.</p>
            <div class="logo-uploader">
                <div class="logo-preview" data-stamp-preview>
                    <?php if (!empty($org['stamp_path'])): ?>
                        <img src="<?= e(media_url('stamp')) ?>" alt="Current company stamp">
                    <?php else: ?>
                        <span>Stamp</span>
                    <?php endif; ?>
                </div>
                <div class="logo-side">
                    <div class="logo-actions">
                        <label class="btn btn-secondary btn-sm" for="stamp">Upload or replace</label>
                        <input id="stamp" name="stamp" type="file" accept="image/png,image/jpeg" hidden>
                        <?php if (!empty($org['stamp_path'])): ?>
                            <button class="btn btn-danger btn-sm" type="submit" form="remove-stamp-form">Remove</button>
                        <?php endif; ?>
                    </div>
                    <p class="hint">Preview updates immediately. Save changes to store the file.</p>
                    <?php if (error('stamp')): ?><p class="error"><?= e(error('stamp')) ?></p><?php endif; ?>
                </div>
            </div>
        </div>

        <div class="stamp-block">
            <h3>Invoice stamp</h3>
            <p class="section-copy">Optional PNG or JPG, up to 5 MB. It is printed at the bottom of invoices only.</p>
            <div class="logo-uploader">
                <div class="logo-preview" data-invoice-stamp-preview>
                    <?php if (!empty($org['invoice_stamp_path'])): ?>
                        <img src="<?= e(media_url('invoice-stamp')) ?>" alt="Current invoice stamp">
                    <?php else: ?>
                        <span>Stamp</span>
                    <?php endif; ?>
                </div>
                <div class="logo-side">
                    <div class="logo-actions">
                        <label class="btn btn-secondary btn-sm" for="invoice_stamp">Upload or replace</label>
                        <input id="invoice_stamp" name="invoice_stamp" type="file" accept="image/png,image/jpeg" hidden>
                        <?php if (!empty($org['invoice_stamp_path'])): ?>
                            <button class="btn btn-danger btn-sm" type="submit" form="remove-invoice-stamp-form">Remove</button>
                        <?php endif; ?>
                    </div>
                    <p class="hint">Preview updates immediately. Save changes to store the file.</p>
                    <?php if (error('invoice_stamp')): ?><p class="error"><?= e(error('invoice_stamp')) ?></p><?php endif; ?>
                </div>
            </div>
        </div>
        <div class="stamp-block">
            <h3>Contract stamp</h3>
            <p class="section-copy">Optional PNG or JPG, up to 5 MB. It is printed on contracts (first party) only.</p>
            <div class="logo-uploader">
                <div class="logo-preview" data-contract-stamp-preview>
                    <?php if (!empty($org['contract_stamp_path'])): ?>
                        <img src="<?= e(media_url('contract-stamp')) ?>" alt="Current contract stamp">
                    <?php else: ?>
                        <span>Stamp</span>
                    <?php endif; ?>
                </div>
                <div class="logo-side">
                    <div class="logo-actions">
                        <label class="btn btn-secondary btn-sm" for="contract_stamp">Upload or replace</label>
                        <input id="contract_stamp" name="contract_stamp" type="file" accept="image/png,image/jpeg" hidden>
                        <?php if (!empty($org['contract_stamp_path'])): ?>
                            <button class="btn btn-danger btn-sm" type="submit" form="remove-contract-stamp-form">Remove</button>
                        <?php endif; ?>
                    </div>
                    <p class="hint">Preview updates immediately. Save changes to store the file.</p>
                    <?php if (error('contract_stamp')): ?><p class="error"><?= e(error('contract_stamp')) ?></p><?php endif; ?>
                </div>
            </div>
        </div>
</section>

    <section class="card">
        <h2>Company identity</h2>
        <p class="section-copy">Shown in the header and on documents: Arabic name on the first line, English name below it.</p>
        <div class="form-grid two">
            <?php
            $signupName = (string) ($org['signup_company_name'] ?? '');
            $name = 'company_name_en';
            $label = 'Company name (English)';
            $required = true;
            $value = $org['company_name_en'] ?: (!preg_match('/\p{Arabic}/u', $signupName) ? $signupName : '');
            $hint = 'Manual entry only. Not translated automatically.';
            include VIEW_PATH . '/partials/field.php';
            $name = 'company_name_ar';
            $label = 'Company name (Arabic)';
            $required = true;
            $value = $org['company_name_ar'] ?: (preg_match('/\p{Arabic}/u', $signupName) ? $signupName : '');
            $dir = 'rtl';
            $hint = 'أدخل الاسم كما يجب أن يظهر في الفواتير.';
            include VIEW_PATH . '/partials/field.php';
            ?>
        </div>
    </section>

    <section class="card">
        <h2>Business address</h2>
        <p class="section-copy">Short Saudi National Address codes such as JQJC6176 are accepted.</p>
        <div class="form-grid two">
            <?php
            $name = 'street_address'; $label = 'Street address'; $required = true; $value = $org['street_address']; $hint = 'Street, national address short code, or both.';
            include VIEW_PATH . '/partials/field.php';
            $name = 'address_ar'; $label = 'Street address (Arabic)'; $required = false; $value = $org['address_ar'] ?? ''; $dir = 'rtl'; $hint = 'Optional. Printed next to the English address on quotations.';
            include VIEW_PATH . '/partials/field.php';
            $name = 'building_number'; $label = 'Building number'; $required = true; $value = $org['building_number']; $inputmode = 'numeric'; $maxlength = 4; $hint = 'Exactly 4 digits (Saudi National Address).';
            include VIEW_PATH . '/partials/field.php';
            $name = 'district'; $label = 'District'; $required = true; $value = $org['district'];
            include VIEW_PATH . '/partials/field.php';
            $name = 'district_ar'; $label = 'District (Arabic)'; $required = false; $value = $org['district_ar'] ?? ''; $dir = 'rtl'; $hint = 'Optional. Printed on the Arabic side of documents.';
            include VIEW_PATH . '/partials/field.php';
            $dir = null; $hint = null;
            $name = 'city'; $label = 'City'; $required = true; $value = $org['city'];
            include VIEW_PATH . '/partials/field.php';
            $name = 'city_ar'; $label = 'City (Arabic)'; $required = false; $value = $org['city_ar'] ?? ''; $dir = 'rtl'; $hint = 'Optional. Printed on the Arabic side of documents.';
            include VIEW_PATH . '/partials/field.php';
            $dir = null; $hint = null;
            ?>
            <div class="field">
                <label for="country_code">Country <span class="req">*</span></label>
                <select id="country_code" name="country_code" required>
                    <?php foreach ($countries as $code => $label): ?>
                        <option value="<?= e($code) ?>" <?= $country === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (error('country_code')): ?><p class="error"><?= e(error('country_code')) ?></p><?php endif; ?>
            </div>
        </div>
    </section>

    <section class="card">
        <h2>Registration & tax information</h2>
        <div class="form-grid two">
            <?php
            $name = 'postal_code'; $label = 'Postal code'; $required = true; $value = $org['postal_code']; $inputmode = 'numeric'; $maxlength = 5; $hint = 'Exactly 5 digits.';
            include VIEW_PATH . '/partials/field.php';
            $name = 'crn'; $label = 'Commercial registration number (CRN)'; $required = true; $value = $org['crn']; $inputmode = 'numeric'; $maxlength = 10; $hint = 'Exactly 10 digits. Stored as text.';
            include VIEW_PATH . '/partials/field.php';
            $name = 'contact_email'; $label = 'Company email'; $required = false; $value = $org['contact_email'] ?? ''; $type = 'email'; $inputmode = null; $maxlength = 191; $dir = 'ltr'; $hint = 'Optional. Printed in the header of invoices and quotations.';
            include VIEW_PATH . '/partials/field.php';
            $name = 'contact_phone'; $label = 'Company phone'; $required = false; $value = $org['contact_phone'] ?? ''; $type = 'tel'; $inputmode = 'tel'; $maxlength = 25; $hint = 'Optional. Printed in the header of invoices and quotations.';
            include VIEW_PATH . '/partials/field.php';
            // Reset the shared field options for the fields below.
            $type = 'text'; $inputmode = null; $maxlength = null; $dir = null; $hint = null;
            ?>
            <label class="checkbox" style="align-items:center">
                <input type="checkbox" id="vat_registered" name="vat_registered" value="1" <?= old('vat_registered', (int) $org['vat_registered'] ? '1' : '') ? 'checked' : '' ?>>
                <span>This organization is VAT-registered</span>
            </label>
            <?php
            $name = 'vat_number'; $label = 'VAT registration number'; $required = false; $value = $org['vat_number']; $inputmode = 'numeric'; $maxlength = 15; $hint = 'Optional unless VAT-registered. 15 digits, starting and ending with 3.';
            include VIEW_PATH . '/partials/field.php';
            ?>
        </div>
    </section>

</form>

<form id="remove-logo-form" method="post" action="<?= e(url('/settings/organization/logo/remove')) ?>">
    <?= csrf_field() ?>
</form>

<form id="remove-stamp-form" method="post" action="<?= e(url('/settings/organization/stamp/remove')) ?>">
    <?= csrf_field() ?>
</form>

<form id="remove-invoice-stamp-form" method="post" action="<?= e(url('/settings/organization/invoice-stamp/remove')) ?>">
    <?= csrf_field() ?>
</form>
<form id="remove-contract-stamp-form" method="post" action="<?= e(url('/settings/organization/contract-stamp/remove')) ?>">
    <?= csrf_field() ?>
</form>
