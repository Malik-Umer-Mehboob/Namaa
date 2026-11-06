<?php
/** @var array $contract */
/** @var bool $isEdit */
/** @var string $nextNumber */
/** @var array $contents */
/** @var array $customers */
/** @var array $salesmanOptions */

use App\Core\Icon;
use App\Models\Contract;

$val = static fn (string $k, string $d = ''): string => (string) old($k, $contract[$k] ?? $d);
$salesmanId = $val('salesman_id');
$contentId = $val('content_id');

$pageClass = 'is-centered';
$renewalOf = (int) old('renewal_of', (string) ($contract['renewal_of'] ?? ''));
$topTitle = $isEdit ? 'Edit contract' : ($renewalOf > 0 ? 'Renew contract' : 'Create contract');
$topClose = url('/contracts/papers');
$topActions = '<button class="btn btn-primary" type="submit" form="contract-form">' . ($isEdit ? 'Save changes' : 'Save') . '</button>';

// One bilingual label: English on the left, Arabic on the right.
$label = static function (string $for, string $en, string $ar, bool $req = false): void {
    ?>
    <label class="ct-bilabel" for="<?= e($for) ?>"><span><?= e($en) ?><?= $req ? '*' : '' ?></span><span dir="rtl" lang="ar"><?= e($ar) ?></span></label>
    <?php
};
$err = static function (string $f): void {
    if (error($f)) {
        echo '<p class="error">' . e(error($f)) . '</p>';
    }
};
$customerJson = array_map(static fn (array $c): array => [
    'id' => (int) $c['id'], 'name' => (string) $c['contact_name'], 'city' => (string) ($c['city'] ?? ''),
    'district' => (string) ($c['district'] ?? ''), 'street' => (string) ($c['street_address'] ?? ''),
], $customers);
?>
<script src="<?= e(asset('js/customer-picker.js')) ?>" defer></script>
<script src="<?= e(asset('js/contract-form.js')) ?>" defer></script>

<div class="wf-doc-top">
    <h2 class="wf-doc-kind">Contract <span class="ct-ar-title" dir="rtl" lang="ar">عقد</span></h2>
    <span class="wf-doc-no"># <?= e($nextNumber) ?></span>
</div>
<p class="wf-doc-note"><?= $isEdit ? 'The contract number stays the same.' : 'The number is given when you save; every contract gets its own unique number.' ?></p>
<?php if (!$isEdit && $renewalOf > 0): ?>
    <div class="wf-alert ct-renew-note">Renewal of <strong><?= e((string) ($contract['renewal_of_number'] ?? '')) ?></strong>: starts the day after it ends, for the same duration. Check the details and press <strong>Save</strong>.</div>
<?php endif; ?>

<?php if (!$contents): ?>
    <div class="wf-alert">You have no contract content yet. <a href="<?= e(url('/contracts/content')) ?>">Add content</a> first, then create the contract.</div>
<?php endif; ?>

<form method="post" id="contract-form" action="<?= e(url($isEdit ? '/contracts/update' : '/contracts')) ?>" data-busy novalidate
      data-customers='<?= e(json_encode($customerJson, JSON_UNESCAPED_UNICODE)) ?>'
      data-suggest='<?= e(json_encode($suggest ?? [], JSON_UNESCAPED_UNICODE)) ?>'>
    <?= csrf_field() ?>
    <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $contract['id'] ?>"><?php endif; ?>
    <?php if (!$isEdit && $renewalOf > 0): ?><input type="hidden" name="renewal_of" value="<?= $renewalOf ?>"><?php endif; ?>

    <section class="wf-section">
        <div class="wf-section-bar">Contract details <span dir="rtl" lang="ar">تفاصيل العقد</span></div>
        <div class="ct-form-grid">
            <div class="field ct-span-2">
                <?php $label('template', 'Contract template', 'نموذج العقد', true); ?>
                <?php $tplVal = $val('template', '1'); ?>
                <div class="ct-tpl" role="radiogroup" aria-label="Contract template">
                    <label class="ct-tpl-card"><input type="radio" name="template" value="1" data-ct-template <?= $tplVal !== '2' ? 'checked' : '' ?>>
                        <span><strong>Template 1</strong><small>Dates and parties in one table at the top</small></span></label>
                    <label class="ct-tpl-card"><input type="radio" name="template" value="2" data-ct-template <?= $tplVal === '2' ? 'checked' : '' ?>>
                        <span><strong>Template 2</strong><small>“أنه في يوم …” line, both companies side by side, end date at the bottom</small></span></label>
                </div>
                <?php $err('template'); ?>
            </div>
            <div class="field" data-t2-only>
                <?php $label('first_party_mobile', 'First party mobile', 'هاتف جوال الطرف الأول'); ?>
                <input id="first_party_mobile" name="first_party_mobile" type="tel" inputmode="tel" maxlength="30" value="<?= e($val('first_party_mobile')) ?>" placeholder="Company or salesman mobile" aria-invalid="<?= error('first_party_mobile') ? 'true' : 'false' ?>">
                <?php $err('first_party_mobile'); ?>
            </div>
            <div class="field ct-check" data-t2-only>
                <span class="ct-bilabel"><span>Print lines in English too</span><span dir="rtl" lang="ar">إظهار الترجمة الإنجليزية</span></span>
                <label class="ct-switch"><input type="checkbox" name="show_english" value="1" <?= $val('show_english', '0') === '1' ? 'checked' : '' ?>> <span>Show the English translation under the Arabic system lines</span></label>
            </div>
            <div class="field ct-span-2">
                <?php $label('content_id', 'Contract content', 'محتوى العقد', true); ?>
                <select id="content_id" name="content_id" aria-invalid="<?= error('content_id') ? 'true' : 'false' ?>">
                    <option value="">Choose saved content</option>
                    <?php foreach ($contents as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= $contentId === (string) $c['id'] ? 'selected' : '' ?>><?= e((string) $c['title']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php $err('content_id'); ?>
            </div>
            <div class="ct-span-2">
                <?php $salesmanRequired = true; include VIEW_PATH . '/partials/salesman_picker.php'; ?>
                <p class="hint">Printed on the contract (top right) with the full name from the Salesmen list.</p>
            </div>
        </div>
    </section>

    <section class="wf-section">
        <div class="wf-section-bar">Contract period <span dir="rtl" lang="ar">مدة العقد</span></div>
        <div class="ct-form-grid">
            <div class="field">
                <?php $label('start_date', 'Starting date (Gregorian)', 'تاريخ البداية الميلادي', true); ?>
                <input id="start_date" name="start_date" type="date" value="<?= e($val('start_date')) ?>" data-ct-start aria-invalid="<?= error('start_date') ? 'true' : 'false' ?>">
                <?php $err('start_date'); ?>
            </div>
            <div class="field">
                <?php $label('start_hijri', 'Starting date (Hijri)', 'تاريخ البداية الهجري'); ?>
                <div class="ct-hijri">
                    <span class="ct-moon" aria-hidden="true">☾</span>
                    <input id="start_hijri" name="start_hijri" type="text" dir="ltr" maxlength="60" value="<?= e($val('start_hijri')) ?>" data-ct-start-hijri placeholder="1448/05/20">
                </div>
                <p class="hint" data-ct-start-hint></p>
                <?php $err('start_hijri'); ?>
            </div>
            <div class="field">
                <?php $label('duration_years', 'Duration of contract', 'مدة العقد'); ?>
                <select id="duration_years" name="duration_years" dir="rtl" lang="ar" class="ct-ar-select" data-ct-years aria-invalid="<?= error('duration_years') ? 'true' : 'false' ?>">
                    <?php $durationVal = $val('duration_years', '1'); ?>
                    <?php for ($y = 1; $y <= 6; $y++): ?>
                        <option value="<?= $y ?>" <?= $durationVal === (string) $y ? 'selected' : '' ?>><?= e(Contract::durationArabic($y)) ?></option>
                    <?php endfor; ?>
                </select>
                <?php $err('duration_years'); ?>
            </div>
            <div class="field">
                <?php $label('contract_type', 'Contract type', 'نوع العقد'); ?>
                <input id="contract_type" name="contract_type" type="text" dir="auto" maxlength="150" value="<?= e($val('contract_type')) ?>"
                       placeholder="Choose or type" autocomplete="off" data-ct-pick="types" data-ct-add-label="Add contract type" aria-invalid="<?= error('contract_type') ? 'true' : 'false' ?>">
                <p class="hint">What the contract covers, e.g. fire alarm, fire fighting, or both. Printed as “نوع العقد”.</p>
                <?php $err('contract_type'); ?>
            </div>

            <div class="field">
                <?php $label('end_date', 'Ending date (Gregorian)', 'تاريخ النهاية الميلادي', true); ?>
                <input id="end_date" name="end_date" type="date" value="<?= e($val('end_date')) ?>" data-ct-end aria-invalid="<?= error('end_date') ? 'true' : 'false' ?>">
                <?php $err('end_date'); ?>
            </div>
            <div class="field">
                <?php $label('end_hijri', 'Ending date (Hijri)', 'تاريخ النهاية الهجري'); ?>
                <div class="ct-hijri">
                    <span class="ct-moon" aria-hidden="true">☾</span>
                    <input id="end_hijri" name="end_hijri" type="text" dir="ltr" maxlength="60" value="<?= e($val('end_hijri')) ?>" data-ct-end-hijri placeholder="1449/05/20">
                </div>
                <p class="hint" data-ct-end-hint></p>
                <?php $err('end_hijri'); ?>
            </div>
        </div>
    </section>

    <section class="wf-section">
        <div class="wf-section-bar">Company / customer <span dir="rtl" lang="ar">بيانات العميل</span></div>
        <div class="ct-form-grid">
            <div class="field ct-span-2 ct-company">
                <?php $label('customer_name', 'Company name', 'اسم الشركة', true); ?>
                <input id="customer_name" name="customer_name" type="text" dir="auto" maxlength="191" autocomplete="off" value="<?= e($val('customer_name')) ?>"
                       placeholder="Choose a company or add a new one" data-ct-company data-ct-pick="companies" data-ct-add-label="Add company" aria-invalid="<?= error('customer_name') ? 'true' : 'false' ?>">
                <input type="hidden" name="customer_id" value="<?= e($val('customer_id')) ?>" data-ct-customer-id>
                <p class="hint">Click to see your companies; a customer fills its address. To add a new one, type the name and choose “+ Add company”.</p>
                <?php $err('customer_name'); ?>
            </div>
            <div class="field">
                <?php $label('region', 'Region', 'المنطقة'); ?>
                <select id="region" name="region" aria-invalid="<?= error('region') ? 'true' : 'false' ?>">
                    <option value="">Select region · اختر المنطقة</option>
                    <?php foreach (Contract::REGIONS as $key => [$en, $ar]): ?>
                        <option value="<?= e($key) ?>" <?= $val('region') === $key ? 'selected' : '' ?>><?= e($ar) ?> · <?= e($en) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php $err('region'); ?>
            </div>
            <div class="field">
                <?php $label('city', 'City', 'المدينة'); ?>
                <input id="city" name="city" type="text" dir="auto" maxlength="150" autocomplete="off" value="<?= e($val('city')) ?>" placeholder="Choose or type" data-ct-city data-ct-pick="cities" data-ct-add-label="Add city">
                <?php $err('city'); ?>
            </div>
            <div class="field">
                <?php $label('district', 'Neighborhood', 'الحي'); ?>
                <input id="district" name="district" type="text" dir="auto" maxlength="150" autocomplete="off" value="<?= e($val('district')) ?>" placeholder="Choose or type" data-ct-district data-ct-pick="districts" data-ct-add-label="Add neighborhood">
                <?php $err('district'); ?>
            </div>
            <div class="field">
                <?php $label('street', 'Street', 'الشارع'); ?>
                <input id="street" name="street" type="text" dir="auto" maxlength="255" autocomplete="off" value="<?= e($val('street')) ?>" placeholder="Choose or type" data-ct-street data-ct-pick="streets" data-ct-add-label="Add street">
                <?php $err('street'); ?>
            </div>
            <div class="field" data-t2-only>
                <?php $label('second_party_cr', 'CR number (second party)', 'السجل التجاري للطرف الثاني'); ?>
                <input id="second_party_cr" name="second_party_cr" type="text" inputmode="numeric" maxlength="30" value="<?= e($val('second_party_cr')) ?>" placeholder="e.g. 4030224409" aria-invalid="<?= error('second_party_cr') ? 'true' : 'false' ?>">
                <?php $err('second_party_cr'); ?>
            </div>
            <div class="field">
                <?php $label('contact_phone', 'Contact number', 'رقم التواصل'); ?>
                <input id="contact_phone" name="contact_phone" type="tel" inputmode="tel" maxlength="30" value="<?= e($val('contact_phone')) ?>" placeholder="Optional, e.g. 05XXXXXXXX" aria-invalid="<?= error('contact_phone') ? 'true' : 'false' ?>">
                <p class="hint">Template 2 prints it as the second party's mobile; Template 1 does not print it.</p>
                <?php $err('contact_phone'); ?>
            </div>
        </div>
    </section>
</form>

<dialog class="modal" id="salesman-dialog">
    <form data-ct-quick-salesman data-url="<?= e(url('/salesmen/quick')) ?>">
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
