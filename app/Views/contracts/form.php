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

$pageClass = 'is-centered is-contract';
$renewalOf = (int) old('renewal_of', (string) ($contract['renewal_of'] ?? ''));
$topTitle = $isEdit ? 'Edit contract' : ($renewalOf > 0 ? 'Renew contract' : 'Create contract');
$topClose = url('/contracts/papers');
$topActions = '<button class="btn btn-primary" type="submit" form="contract-form">' . ($isEdit ? 'Save changes' : 'Save') . '</button>';

// One bilingual label: English on the left, Arabic on the right.
$label = static function (string $for, string $en, string $ar, bool $req = false): void {
    // Arabic screens show the Arabic label once; English screens show both languages.
    if (\App\Core\I18n::isArabic()) {
        ?>
        <label class="ct-bilabel" for="<?= e($for) ?>"><span dir="rtl" lang="ar" data-no-i18n><?= e($ar) ?><?= $req ? '*' : '' ?></span></label>
        <?php
        return;
    }
    ?>
    <label class="ct-bilabel" for="<?= e($for) ?>"><span><?= e($en) ?><?= $req ? '*' : '' ?></span><span dir="rtl" lang="ar"><?= e($ar) ?></span></label>
    <?php
};
// Section titles: Arabic once on Arabic screens.
$bar = static function (string $en, string $ar): string {
    return \App\Core\I18n::isArabic() ? e($ar) : e($en) . ' <span dir="rtl" lang="ar">' . e($ar) . '</span>';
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

    <?php
    // Language of the dropdown texts: Arabic screens show Arabic only, English screens English only.
    $isArUi = \App\Core\I18n::isArabic();
    $durationLabel = static fn (int $y): string => $isArUi ? Contract::durationArabic($y) : ($y === 1 ? '1 year' : $y . ' years');
    $tplVal = $val('template', '1');
    $numberVal = (string) old('contract_number', $isEdit ? (string) $contract['contract_number'] : '');
    ?>
    <section class="wf-section">
        <div class="wf-section-bar"><?= $bar('Contract details', 'تفاصيل العقد') ?></div>

        <div class="ct-rows">
            <div class="ct-row ct-r-number">
                <div class="field">
                    <?php $label('contract_number', 'Contract number', 'رقم العقد'); ?>
                    <div class="ct-number" data-ct-number>
                        <span class="ct-hash" aria-hidden="true">#</span>
                        <input id="contract_number" name="contract_number" type="text" maxlength="30" dir="ltr" value="<?= e($numberVal) ?>"
                               placeholder="<?= e($nextNumber) ?>" readonly aria-invalid="<?= error('contract_number') ? 'true' : 'false' ?>">
                        <button type="button" class="ct-number-edit" data-ct-number-edit title="Change the number" aria-label="Change the contract number"><?= Icon::svg('edit', 16) ?></button>
                    </div>
                    <p class="hint">The contract number can be changed if needed.</p>
                    <?php $err('contract_number'); ?>
                </div>
                <div class="field">
                    <?php $label('content_id', 'Contract content', 'محتوى العقد', true); ?>
                    <select id="content_id" name="content_id" aria-invalid="<?= error('content_id') ? 'true' : 'false' ?>">
                        <option value="">Choose saved content</option>
                        <?php foreach ($contents as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= $contentId === (string) $c['id'] ? 'selected' : '' ?>><?= e((string) $c['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php $err('content_id'); ?>
                </div>
            </div>

            <div class="field">
                <?php $label('template', 'Select contract layout', 'اختر تخطيط العقد', true); ?>
                <div class="ct-tpl ct-tpl-pics" role="radiogroup" aria-label="Contract layout">
                    <label class="ct-tpl-card">
                        <span class="ct-tpl-head"><input type="radio" name="template" value="1" data-ct-template <?= $tplVal !== '2' ? 'checked' : '' ?>>
                            <span><strong>Layout 1 <em>(Tabular header)</em></strong><small>Dates and parties in a table at the top.</small></span></span>
                        <span class="ct-tpl-pic" aria-hidden="true">
                            <svg viewBox="0 0 160 110"><rect x="0.5" y="0.5" width="159" height="109" rx="6" fill="#fff" stroke="#e4e7ec"/>
                                <rect x="55" y="9" width="50" height="5" rx="2" fill="#344054"/>
                                <g fill="none" stroke="#98a2b3" stroke-width="1"><rect x="12" y="20" width="136" height="22"/><path d="M46 20v22M80 20v22M114 20v22M12 31h136"/></g>
                                <g fill="#c7cbe0"><rect x="15" y="24" width="26" height="3" rx="1.5"/><rect x="49" y="24" width="26" height="3" rx="1.5"/><rect x="83" y="24" width="26" height="3" rx="1.5"/><rect x="117" y="24" width="26" height="3" rx="1.5"/></g>
                                <g fill="#d0d5dd"><rect x="12" y="52" width="136" height="3" rx="1.5"/><rect x="12" y="60" width="120" height="3" rx="1.5"/><rect x="12" y="68" width="130" height="3" rx="1.5"/><rect x="12" y="76" width="96" height="3" rx="1.5"/><rect x="12" y="84" width="124" height="3" rx="1.5"/></g>
                                <rect x="12" y="96" width="40" height="4" rx="2" fill="#a5b4fc"/><rect x="108" y="96" width="40" height="4" rx="2" fill="#a5b4fc"/></svg>
                        </span>
                    </label>
                    <label class="ct-tpl-card">
                        <span class="ct-tpl-head"><input type="radio" name="template" value="2" data-ct-template <?= $tplVal === '2' ? 'checked' : '' ?>>
                            <span><strong>Layout 2 <em>(Simple flow)</em></strong><small>“أنه في يوم …” line, both companies side by side, end date at the bottom.</small></span></span>
                        <span class="ct-tpl-pic" aria-hidden="true">
                            <svg viewBox="0 0 160 110"><rect x="0.5" y="0.5" width="159" height="109" rx="6" fill="#fff" stroke="#e4e7ec"/>
                                <rect x="55" y="9" width="50" height="5" rx="2" fill="#344054"/>
                                <rect x="30" y="20" width="100" height="3" rx="1.5" fill="#98a2b3"/>
                                <g fill="none" stroke="#c7cbe0"><rect x="12" y="29" width="64" height="20" rx="3"/><rect x="84" y="29" width="64" height="20" rx="3"/></g>
                                <g fill="#c7cbe0"><rect x="17" y="34" width="44" height="3" rx="1.5"/><rect x="17" y="41" width="34" height="3" rx="1.5"/><rect x="89" y="34" width="44" height="3" rx="1.5"/><rect x="89" y="41" width="34" height="3" rx="1.5"/></g>
                                <g fill="#d0d5dd"><rect x="12" y="58" width="136" height="3" rx="1.5"/><rect x="12" y="66" width="128" height="3" rx="1.5"/><rect x="12" y="74" width="136" height="3" rx="1.5"/><rect x="12" y="82" width="110" height="3" rx="1.5"/></g>
                                <rect x="56" y="95" width="48" height="4" rx="2" fill="#a5b4fc"/></svg>
                        </span>
                    </label>
                </div>
                <?php $err('template'); ?>
            </div>

            <div class="ct-row ct-r-3" data-t2-only>
                <div class="field">
                    <?php $label('first_party_mobile', 'First party mobile', 'هاتف جوال الطرف الأول'); ?>
                    <input id="first_party_mobile" name="first_party_mobile" type="tel" inputmode="tel" maxlength="30" value="<?= e($val('first_party_mobile')) ?>" placeholder="Company or salesman mobile" aria-invalid="<?= error('first_party_mobile') ? 'true' : 'false' ?>">
                    <?php $err('first_party_mobile'); ?>
                </div>
                <div class="field">
                    <?php $label('second_party_cr', 'CR number (second party)', 'السجل التجاري للطرف الثاني'); ?>
                    <input id="second_party_cr" name="second_party_cr" type="text" inputmode="numeric" maxlength="30" value="<?= e($val('second_party_cr')) ?>" placeholder="e.g. 4030224409" aria-invalid="<?= error('second_party_cr') ? 'true' : 'false' ?>">
                    <?php $err('second_party_cr'); ?>
                </div>
                <div class="field ct-check">
                    <span class="ct-bilabel"><?php if (\App\Core\I18n::isArabic()): ?><span dir="rtl" lang="ar">إظهار الترجمة الإنجليزية</span><?php else: ?><span>Print lines in English too</span><span dir="rtl" lang="ar">إظهار الترجمة الإنجليزية</span><?php endif; ?></span>
                    <label class="ct-switch"><input type="checkbox" name="show_english" value="1" <?= $val('show_english', '0') === '1' ? 'checked' : '' ?>> <span>English under the Arabic lines</span></label>
                </div>
            </div>
        </div>
    </section>

    <section class="wf-section">
        <div class="wf-section-bar"><?= $bar('Company, period and address', 'العميل والمدة والعنوان') ?></div>
        <div class="ct-rows">
            <?php // Row 1 (64 · 18 · 18): company, duration, salesman ?>
            <div class="ct-row ct-r-64">
                <div class="field ct-company">
                    <?php $label('customer_name', 'Company name', 'اسم الشركة', true); ?>
                    <input id="customer_name" name="customer_name" type="text" dir="auto" maxlength="191" autocomplete="off" value="<?= e($val('customer_name')) ?>"
                           placeholder="Choose a company or add a new one" data-ct-company data-ct-pick="companies" data-ct-add-label="Add company" aria-invalid="<?= error('customer_name') ? 'true' : 'false' ?>">
                    <input type="hidden" name="customer_id" value="<?= e($val('customer_id')) ?>" data-ct-customer-id>
                    <?php $err('customer_name'); ?>
                </div>
                <div class="field">
                    <?php $label('duration_years', 'Contract duration', 'مدة العقد', true); ?>
                    <select id="duration_years" name="duration_years" <?= $isArUi ? 'dir="rtl" lang="ar" class="ct-ar-select"' : '' ?> data-ct-years aria-invalid="<?= error('duration_years') ? 'true' : 'false' ?>">
                        <?php $durationVal = $val('duration_years', '1'); ?>
                        <?php for ($y = 1; $y <= 6; $y++): ?>
                            <option value="<?= $y ?>" <?= $durationVal === (string) $y ? 'selected' : '' ?> data-no-i18n><?= e($durationLabel($y)) ?></option>
                        <?php endfor; ?>
                    </select>
                    <?php $err('duration_years'); ?>
                </div>
                <div class="field ct-salesman">
                    <?php $salesmanRequired = true; include VIEW_PATH . '/partials/salesman_picker.php'; ?>
                </div>
            </div>

            <?php // Row 2 (33 · 33 · 33): starting dates and contract type ?>
            <div class="ct-row ct-r-3">
                <div class="field">
                    <?php $label('start_date', 'Starting date (English)', 'تاريخ البداية الميلادي', true); ?>
                    <input id="start_date" name="start_date" type="date" value="<?= e($val('start_date')) ?>" data-ct-start aria-invalid="<?= error('start_date') ? 'true' : 'false' ?>">
                    <?php $err('start_date'); ?>
                </div>
                <div class="field">
                    <?php $label('start_hijri', 'Starting date (Hijri)', 'تاريخ البداية الهجري'); ?>
                    <div class="ct-hijri">
                        <span class="ct-moon" aria-hidden="true">☾</span>
                        <input id="start_hijri" name="start_hijri" type="text" dir="ltr" maxlength="60" value="<?= e($val('start_hijri')) ?>" data-ct-start-hijri placeholder="20-05-1448">
                    </div>
                    <p class="hint" data-ct-start-hint></p>
                    <?php $err('start_hijri'); ?>
                </div>
                <div class="field">
                    <?php $label('contract_type', 'Contract type', 'نوع العقد'); ?>
                    <input id="contract_type" name="contract_type" type="text" dir="auto" maxlength="150" value="<?= e($val('contract_type')) ?>"
                           placeholder="Choose or type" autocomplete="off" data-ct-pick="types" data-ct-add-label="Add contract type" aria-invalid="<?= error('contract_type') ? 'true' : 'false' ?>">
                    <?php $err('contract_type'); ?>
                </div>
            </div>

            <?php // Row 3: neighborhood (a little narrower), city, street, region ?>
            <div class="ct-row ct-r-addr">
                <div class="field">
                    <?php $label('district', 'Neighborhood', 'الحي'); ?>
                    <input id="district" name="district" type="text" dir="auto" maxlength="150" autocomplete="off" value="<?= e($val('district')) ?>" placeholder="Choose or type" data-ct-district data-ct-pick="districts" data-ct-add-label="Add neighborhood">
                    <?php $err('district'); ?>
                </div>
                <div class="field">
                    <?php $label('city', 'City', 'المدينة'); ?>
                    <input id="city" name="city" type="text" dir="auto" maxlength="150" autocomplete="off" value="<?= e($val('city')) ?>" placeholder="Choose or type" data-ct-city data-ct-pick="cities" data-ct-add-label="Add city">
                    <?php $err('city'); ?>
                </div>
                <div class="field">
                    <?php $label('street', 'Street', 'الشارع'); ?>
                    <input id="street" name="street" type="text" dir="auto" maxlength="255" autocomplete="off" value="<?= e($val('street')) ?>" placeholder="Choose or type" data-ct-street data-ct-pick="streets" data-ct-add-label="Add street">
                    <?php $err('street'); ?>
                </div>
                <div class="field">
                    <?php $label('region', 'Region', 'المنطقة'); ?>
                    <select id="region" name="region" dir="rtl" lang="ar" class="ct-ar-select" aria-invalid="<?= error('region') ? 'true' : 'false' ?>">
                        <?php // Region names are always shown in Arabic (as on the contract paper), in both languages of the app. ?>
                        <option value="" data-no-i18n>اختر المنطقة</option>
                        <?php foreach (Contract::REGIONS as $key => [$en, $ar]): ?>
                            <option value="<?= e($key) ?>" <?= $val('region') === $key ? 'selected' : '' ?> data-no-i18n dir="rtl"><?= e($ar) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php $err('region'); ?>
                </div>
            </div>

            <?php // Row 4: ending dates (filled in from the start date and the duration) and contact number ?>
            <div class="ct-row ct-r-3">
                <div class="field">
                    <?php $label('end_date', 'Ending date (English)', 'تاريخ النهاية الميلادي', true); ?>
                    <input id="end_date" name="end_date" type="date" value="<?= e($val('end_date')) ?>" data-ct-end aria-invalid="<?= error('end_date') ? 'true' : 'false' ?>">
                    <?php $err('end_date'); ?>
                </div>
                <div class="field">
                    <?php $label('end_hijri', 'Ending date (Hijri)', 'تاريخ النهاية الهجري'); ?>
                    <div class="ct-hijri">
                        <span class="ct-moon" aria-hidden="true">☾</span>
                        <input id="end_hijri" name="end_hijri" type="text" dir="ltr" maxlength="60" value="<?= e($val('end_hijri')) ?>" data-ct-end-hijri placeholder="20-05-1449">
                    </div>
                    <p class="hint" data-ct-end-hint></p>
                    <?php $err('end_hijri'); ?>
                </div>
                <div class="field">
                    <?php $label('contact_phone', 'Contact number', 'رقم التواصل'); ?>
                    <input id="contact_phone" name="contact_phone" type="tel" inputmode="tel" maxlength="30" value="<?= e($val('contact_phone')) ?>" placeholder="Optional, e.g. 05XXXXXXXX" aria-invalid="<?= error('contact_phone') ? 'true' : 'false' ?>">
                    <p class="hint">Customer's number. Printed on Layout 2 only.</p>
                    <?php $err('contact_phone'); ?>
                </div>
            </div>
        </div>
    </section>
</form>
<script>
  // Pencil button: unlock the contract number so it can be changed (it must stay unique).
  (function () {
    var btn = document.querySelector('[data-ct-number-edit]');
    if (!btn) return;
    btn.addEventListener('click', function () {
      var input = document.getElementById('contract_number');
      input.readOnly = false;
      if (input.value === '') input.value = input.placeholder;
      input.focus(); input.select();
      btn.closest('[data-ct-number]').classList.add('is-editing');
    });
  })();
</script>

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
