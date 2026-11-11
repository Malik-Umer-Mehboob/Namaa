<?php
/**
 * Salesman picker: searchable list with "+ Create salesman" inside the drop-down.
 * The real <select name="salesman_id"> stays (hidden) so saving and validation work as before.
 *
 * @var array  $salesmanOptions
 * @var string $salesmanId
 * @var bool   $salesmanRequired
 */
use App\Core\Icon;

$salesmanRequired = $salesmanRequired ?? false;
$selectedSalesman = '';
foreach ($salesmanOptions as $s) {
    if ((string) $s['id'] === (string) $salesmanId) {
        $selectedSalesman = $s['name'] . ' (' . $s['code'] . ')';
    }
}
$salesmanError = error('salesman_id');
$salesmanPlaceholder = $salesmanRequired ? 'Select salesman' : 'Myself (no salesman)';
?>
<div class="field wf-field-top">
    <label for="salesman_picker_button">Salesman<?= $salesmanRequired ? '*' : '' ?></label>
    <div class="wf-combo" data-combo data-combo-target="salesman_id" data-combo-placeholder="<?= e($salesmanPlaceholder) ?>"<?= $salesmanRequired ? '' : ' data-combo-allow-empty' ?>>
        <button type="button" id="salesman_picker_button" class="wf-combo-button<?= $selectedSalesman === '' ? ' is-empty' : '' ?>" data-combo-toggle
                aria-haspopup="listbox" aria-expanded="false" aria-invalid="<?= $salesmanError ? 'true' : 'false' ?>">
            <?= Icon::svg('nav-salesmen', 19) ?>
            <span class="wf-combo-label" data-combo-label dir="auto"><?= $selectedSalesman !== '' ? e($selectedSalesman) : e($salesmanPlaceholder) ?></span>
            <span class="wf-combo-chev" aria-hidden="true"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m6 9 6 6 6-6"/></svg></span>
        </button>
        <div class="wf-combo-pop" data-combo-pop hidden>
            <div class="wf-combo-search"><?= Icon::svg('search', 16) ?><input type="search" placeholder="Search salesmen" aria-label="Search salesmen" autocomplete="off" data-combo-search></div>
            <ul class="wf-combo-list" role="listbox" data-combo-list></ul>
            <p class="wf-combo-empty" data-combo-empty hidden>No salesman found.</p>
            <button type="button" class="wf-combo-create" data-open-dialog="salesman-dialog" data-combo-create>+ Create salesman</button>
        </div>
        <select id="salesman_id" name="salesman_id" class="wf-combo-native" tabindex="-1" aria-hidden="true" <?= $salesmanRequired ? 'data-required' : '' ?>>
            <option value=""><?= e($salesmanPlaceholder) ?></option>
            <?php foreach ($salesmanOptions as $s): ?>
                <option value="<?= (int) $s['id'] ?>" <?= (string) $salesmanId === (string) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?> (<?= e($s['code']) ?>)</option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php if ($salesmanError): ?><p class="error"><?= e($salesmanError) ?></p><?php endif; ?>
</div>
