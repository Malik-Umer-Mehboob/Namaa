<?php
/** @var array|null $purchase */
/** @var array $salesmen */
/** @var array $organization */
$p = $purchase;
$v = static fn (string $k, string $d = '') => (string) old($k, $p !== null ? (string) ($p[$k] ?? $d) : $d);
$err = static function (string $k): void { if ($m = error($k)) { echo '<p class="error">' . e($m) . '</p>'; } };
$items = $p['items'] ?? [];
if (!$items) {
    $items = [['description' => '', 'quantity' => '1', 'unit_price' => '', 'vat_rate' => '15']];
}
$pageClass = 'is-wide';
$row = static function ($i, array $it): void { ?>
    <tr data-line>
        <td class="c-sn"><span class="line-no" data-line-no></span></td>
        <td><textarea name="items[<?= e((string) $i) ?>][description]" rows="1" dir="auto" placeholder="Description"><?= e((string) ($it['description'] ?? '')) ?></textarea></td>
        <td><input name="items[<?= e((string) $i) ?>][quantity]" inputmode="decimal" value="<?= e(rtrim(rtrim((string) ($it['quantity'] ?? '1'), '0'), '.') ?: '1') ?>" data-q></td>
        <td><input name="items[<?= e((string) $i) ?>][unit_price]" inputmode="decimal" value="<?= e((string) ($it['unit_price'] ?? '')) ?>" placeholder="0.00" data-p></td>
        <td><select name="items[<?= e((string) $i) ?>][vat_rate]" data-r><option value="15" <?= (string) (int) (float) ($it['vat_rate'] ?? 15) === '15' ? 'selected' : '' ?>>15%</option><option value="0" <?= (string) (int) (float) ($it['vat_rate'] ?? 15) === '0' ? 'selected' : '' ?>>0%</option></select></td>
        <td class="num"><span data-amt>—</span></td>
        <td><button type="button" class="mb-ico" data-del aria-label="Remove line">✕</button></td>
    </tr>
<?php };
?>
<div class="cr-head vr-head">
    <div><h1><?= $p ? 'Edit purchase invoice' : 'New purchase invoice' ?></h1><p>Upload the supplier's invoice (PDF or photo) or take a photo with your phone: the form fills itself. Check it, then save.</p></div>
    <a class="btn btn-secondary" href="<?= e(url('/purchases')) ?>">Back to purchases</a>
</div>

<section class="ct-card pu-drop" data-pu-drop>
    <div class="pu-drop-in">
        <div class="pu-drop-ico">📄</div>
        <div class="pu-drop-txt"><strong>Fill from the invoice</strong><span>Drop a PDF or a photo here, or choose one. Reading is free and happens on this computer.</span></div>
        <div class="pu-drop-btns">
            <label class="btn btn-primary">Upload PDF / photo<input type="file" accept="application/pdf,image/*" data-pu-file hidden></label>
            <label class="btn btn-secondary">Take photo<input type="file" accept="image/*" capture="environment" data-pu-file hidden></label>
            <button type="button" class="btn btn-secondary" data-pu-phone>Scan with phone</button>
        </div>
    </div>
    <div class="pu-status" data-pu-status hidden></div>
</section>

<form method="post" action="<?= e(url('/purchases')) ?>" enctype="multipart/form-data" class="ct-card cr-section pu-form" data-pu-form data-own-vat="<?= e((string) ($organization['vat_number'] ?? '')) ?>">
    <?= csrf_field() ?>
    <?php if ($p): ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><?php endif; ?>
    <input type="hidden" name="scan_token" value="" data-pu-scan-token>
    <input type="file" name="attachment" accept="application/pdf,image/*" hidden data-pu-attach>
    <div class="pu-grid">
        <label class="field pu-wide"><span>Supplier *</span><input name="supplier_name" dir="auto" maxlength="191" value="<?= e($v('supplier_name')) ?>" data-f="supplier_name"><?php $err('supplier_name'); ?></label>
        <label class="field"><span>Supplier VAT number</span><input name="supplier_vat" dir="ltr" inputmode="numeric" maxlength="15" value="<?= e($v('supplier_vat')) ?>" placeholder="3XXXXXXXXXXXXX3" data-f="supplier_vat"><?php $err('supplier_vat'); ?></label>
        <label class="field"><span>Invoice number</span><input name="invoice_number" dir="ltr" maxlength="60" value="<?= e($v('invoice_number')) ?>" data-f="invoice_number"></label>
        <label class="field"><span>Invoice date *</span><input type="date" name="invoice_date" value="<?= e($v('invoice_date', date('Y-m-d'))) ?>" data-f="invoice_date"><?php $err('invoice_date'); ?></label>
        <label class="field pu-wide"><span>Supplier address</span><input name="supplier_address" dir="auto" maxlength="255" value="<?= e($v('supplier_address')) ?>"></label>
        <label class="field"><span>Bought by</span>
            <select name="salesman_id"><option value="">Myself (company)</option>
                <?php foreach ($salesmen as $s): ?><option value="<?= (int) $s['id'] ?>" <?= $v('salesman_id') === (string) $s['id'] ? 'selected' : '' ?>><?= e((string) $s['name']) ?></option><?php endforeach; ?>
            </select></label>
        <label class="field"><span>Paid by</span>
            <select name="payment_method"><option value="">—</option>
                <?php foreach (['cash' => 'Cash', 'bank' => 'Bank transfer', 'credit' => 'On credit (not paid yet)'] as $k => $l): ?><option value="<?= $k ?>" <?= $v('payment_method') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
            </select></label>
    </div>

    <div class="wf-table-wrap"><table class="wf-table pu-lines">
        <thead><tr><th>#</th><th>Description</th><th>Qty</th><th>Price</th><th>VAT</th><th class="num">Amount</th><th></th></tr></thead>
        <tbody data-lines><?php foreach ($items as $i => $it) { $row($i, $it); } ?></tbody>
    </table></div>
    <template data-pu-tpl><?php $row('__I__', ['quantity' => '1', 'vat_rate' => '15']); ?></template>
    <?php $err('items'); ?>
    <div class="pu-foot">
        <button type="button" class="btn btn-secondary btn-sm" data-pu-add>+ Add line</button>
        <dl class="totals-box pu-totals">
            <div><dt>Subtotal</dt><dd>SAR <span data-t-sub>0.00</span></dd></div>
            <div><dt>VAT</dt><dd>SAR <span data-t-vat>0.00</span></dd></div>
            <div class="grand"><dt>Total</dt><dd>SAR <span data-t-tot>0.00</span></dd></div>
        </dl>
    </div>
    <p class="pu-check" data-pu-check hidden></p>
    <label class="field"><span>Notes</span><textarea name="notes" rows="2" dir="auto"><?= e($v('notes')) ?></textarea></label>
    <p class="hint" data-pu-file-name><?= $p && $p['attachment_path'] ? 'Original attached. A new file replaces it.' : 'The file you read is attached to the purchase automatically.' ?></p>
    <div class="mb-actions"><button class="btn btn-primary" type="submit">Save purchase invoice</button></div>
</form>

<dialog class="modal pu-phone-dlg" data-pu-phone-dlg>
    <h2>Scan with your phone</h2>
    <p class="section-copy">Scan this code with the phone camera (or send the link on WhatsApp). Take a photo of the invoice on the phone: this form fills itself. The link works for 30 minutes.</p>
    <div class="pu-qr" data-pu-qr></div>
    <div class="pu-link"><input readonly data-pu-link><button type="button" class="btn btn-secondary btn-sm" data-pu-copy>Copy</button><a class="btn btn-wa-send btn-sm" data-pu-wa target="_blank" rel="noopener">WhatsApp</a></div>
    <p class="pu-wait" data-pu-wait>Waiting for the photo…</p>
    <div class="modal-actions"><button class="btn btn-secondary btn-sm" type="button" data-pu-close>Close</button></div>
</dialog>
<script src="<?= e(asset('vendor/qrcode.js')) ?>"></script>
<script src="<?= e(asset('js/purchase-reader.js')) ?>"></script>
<script src="<?= e(asset('js/purchase-form.js')) ?>"></script>
