<?php
/**
 * Renamable quantity column header for the line tables of quotations and invoices.
 * @var array $doc  the quotation / invoice (or [])
 */
use App\Services\DocExtras;

$qlCur = (string) old('qty_label', (string) ($doc['qty_label'] ?? ''));
$qlCurAr = (string) old('qty_label_custom_ar', (string) ($doc['qty_label_ar'] ?? ''));
$qlIsCustom = $qlCur !== '' && $qlCur !== '__custom' && !isset(DocExtras::QTY_LABELS[$qlCur]);
$qlSel = $qlCur === '' ? 'Qty' : ($qlIsCustom ? '__custom' : $qlCur);
?>
<span class="ql" data-qty-label-box>
    <select name="qty_label" data-qty-label aria-label="Name of the quantity column" title="Rename this column (e.g. Hours)">
        <?php foreach (DocExtras::QTY_LABELS as $en => $ar): ?>
            <option value="<?= e($en) ?>" <?= $qlSel === $en ? 'selected' : '' ?>><?= e($en) ?></option>
        <?php endforeach; ?>
        <option value="__custom" <?= $qlSel === '__custom' ? 'selected' : '' ?>>Other…</option>
    </select>
    <span class="ql-custom" data-qty-label-custom <?= $qlSel === '__custom' ? '' : 'hidden' ?>>
        <input name="qty_label_custom" maxlength="30" placeholder="English" value="<?= e($qlIsCustom ? $qlCur : '') ?>">
        <input name="qty_label_custom_ar" maxlength="30" placeholder="عربي" dir="rtl" value="<?= e($qlIsCustom ? $qlCurAr : '') ?>">
    </span>
</span>
<script>
  (function () {
    var box = document.currentScript.previousElementSibling;
    var sel = box.querySelector('[data-qty-label]');
    var custom = box.querySelector('[data-qty-label-custom]');
    sel.addEventListener('change', function () {
      custom.hidden = sel.value !== '__custom';
      if (!custom.hidden) custom.querySelector('input').focus();
    });
  })();
</script>
