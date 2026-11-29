<?php
/** @var array $vouchers */
/** @var string $search */
/** @var array|null $editing */
/** @var array $salesmen */
/** @var array $customers */
/** @var array $invoiceNumbers */
/** @var int $saved */
use App\Core\Icon;
use App\Models\CashVoucher;

$pageClass = 'is-wide';
$ed = $editing;
$ov = static fn (string $k, string $d = '') => (string) old($k, $ed !== null ? (string) ($ed[$k] ?? $d) : $d);
$method = $ov('method', 'cash');
$err = static function (string $k): void { if ($m = error($k)) { echo '<p class="error">' . e($m) . '</p>'; } };
?>
<div class="cr-head">
    <h1>Cash vouchers</h1>
    <p>Receipt vouchers for money received in cash, by cheque or by bank transfer, usually through a salesman. Every voucher is kept here and can be printed.</p>
</div>

<?php if ($saved > 0): ?>
    <div class="mb-issued">
        <span>✓ Voucher saved.</span>
        <?php $waType = 'cash'; $waId = $saved; $waClass = 'btn-sm'; include VIEW_PATH . '/partials/wa_button.php'; $waClass = ''; ?>
        <button type="button" class="btn btn-secondary btn-sm" data-print-url="<?= e(url('/cash-vouchers/voucher?id=' . $saved)) ?>"><?= Icon::svg('print', 16) ?> Print</button>
        <button type="button" class="btn btn-primary btn-sm" data-pdf-url="<?= e(url('/cash-vouchers/voucher?id=' . $saved . '&pdf=1')) ?>"><?= Icon::svg('download', 16) ?> <span data-pdf-label>Download PDF</span></button>
    </div>
<?php endif; ?>

<section class="ct-card cr-section">
    <header class="ct-card-head"><h2><?= $ed ? 'Edit voucher ' . e((string) $ed['voucher_number']) : 'New cash voucher' ?></h2><?php if ($ed): ?><a class="cr-btn" href="<?= e(url('/cash-vouchers')) ?>">Cancel edit</a><?php endif; ?></header>
    <form method="post" action="<?= e(url('/cash-vouchers')) ?>" class="mb-form cv-form<?= $ed ? ' is-editing' : '' ?>" data-cv-form>
        <?= csrf_field() ?>
        <?php if ($ed): ?><input type="hidden" name="id" value="<?= (int) $ed['id'] ?>"><?php endif; ?>
        <div class="cv-row cv-r3">
            <label class="field"><span>Date *</span><input type="date" name="voucher_date" value="<?= e($ov('voucher_date', date('Y-m-d'))) ?>" required><?php $err('voucher_date'); ?></label>
            <label class="field cv-wide"><span>Received from *</span><input name="received_from" list="cv-customers" dir="auto" maxlength="191" value="<?= e($ov('received_from')) ?>" placeholder="Customer or company"><?php $err('received_from'); ?></label>
            <label class="field"><span>Amount (SAR) *</span><input name="amount" inputmode="decimal" dir="ltr" value="<?= e($ov('amount')) ?>" placeholder="6000" data-cv-amount><?php $err('amount'); ?></label>
        </div>
        <p class="cv-words" data-cv-words></p>
        <div class="cv-row cv-r-method">
            <div class="field"><span>Received by *</span>
                <div class="mb-radios">
                    <?php foreach (CashVoucher::METHODS as $k => $l): ?><label class="mb-radio"><input type="radio" name="method" value="<?= e($k) ?>" data-cv-method <?= $method === $k ? 'checked' : '' ?>> <?= e($l) ?></label><?php endforeach; ?>
                </div>
            </div>
            <label class="field" data-cv-cheque><span>Cheque number</span><input name="cheque_number" dir="ltr" maxlength="40" value="<?= e($ov('cheque_number')) ?>"><?php $err('cheque_number'); ?></label>
            <label class="field" data-cv-bank><span>Bank</span><input name="bank_name" dir="auto" maxlength="120" value="<?= e($ov('bank_name')) ?>" placeholder="e.g. Alinma Bank"></label>
        </div>
        <div class="cv-row cv-r3">
            <label class="field cv-wide"><span>For (purpose)</span><input name="purpose" dir="auto" maxlength="255" value="<?= e($ov('purpose')) ?>" placeholder="e.g. Fire Alarm System"></label>
            <label class="field"><span>Salesman</span>
                <select name="salesman_id"><option value="">Choose salesman (optional)</option>
                    <?php foreach ($salesmen as $s): ?><option value="<?= (int) $s['id'] ?>" <?= $ov('salesman_id') === (string) $s['id'] ? 'selected' : '' ?>><?= e((string) $s['name']) ?> (<?= e((string) $s['code']) ?>)</option><?php endforeach; ?>
                </select><small class="hint">His iqama number is printed from the salesman's record.</small><?php $err('salesman_id'); ?>
            </label>
            <label class="field"><span>Invoice (optional)</span><input name="invoice_number" list="cv-invoices" dir="ltr" maxlength="30" value="<?= e($ed ? (string) ($ed['invoice_number'] ?? '') : (string) old('invoice_number')) ?>" placeholder="INV-000123"><small class="hint">That invoice is marked "payment received".</small><?php $err('invoice_number'); ?></label>
        </div>
        <div class="mb-actions"><button class="btn btn-primary" type="submit"><?= $ed ? 'Save changes' : 'Save voucher' ?></button></div>
        <datalist id="cv-customers"><?php foreach ($customers as $c): ?><option value="<?= e((string) $c) ?>"><?php endforeach; ?></datalist>
        <datalist id="cv-invoices"><?php foreach ($invoiceNumbers as $n): ?><option value="<?= e((string) $n) ?>"><?php endforeach; ?></datalist>
    </form>
</section>

<section class="ct-card cr-section">
    <header class="ct-card-head"><h2>Vouchers</h2><span class="ct-badge"><?= count($vouchers) ?></span>
        <form method="get" action="<?= e(url('/cash-vouchers')) ?>" class="it-search"><label class="ct-search"><?= Icon::svg('search', 16) ?><input type="search" name="q" value="<?= e($search) ?>" placeholder="Search voucher, customer, salesman"></label></form>
    </header>
    <?php if (!$vouchers): ?>
        <p class="ct-empty">No cash vouchers yet.</p>
    <?php else: ?>
        <div class="wf-table-wrap"><table class="wf-table">
            <thead><tr><th>Voucher</th><th>Date</th><th>Received from</th><th class="num">Amount</th><th>By</th><th>Salesman</th><th>Invoice</th><th class="col-actions"></th></tr></thead>
            <tbody>
            <?php foreach ($vouchers as $v): ?>
                <tr>
                    <td><strong><?= e((string) $v['voucher_number']) ?></strong></td>
                    <td><?= e((string) $v['voucher_date']) ?></td>
                    <td dir="auto"><?= e((string) $v['received_from']) ?></td>
                    <td class="num">SAR <?= e(fmt_money($v['amount'])) ?></td>
                    <td><?= e(CashVoucher::METHODS[$v['method']] ?? 'Cash') ?><?= $v['cheque_number'] ? ' · ' . e((string) $v['cheque_number']) : '' ?></td>
                    <td dir="auto"><?= e((string) ($v['salesman_name'] ?? '—')) ?></td>
                    <td><?= e((string) ($v['invoice_number'] ?? '—')) ?></td>
                    <td class="col-actions mb-acts">
                        <?php $waType = 'cash'; $waId = (int) $v['id']; $waClass = 'mb-ico is-wa'; include VIEW_PATH . '/partials/wa_button.php'; $waClass = ''; ?>
                        <a class="mb-ico" href="<?= e(url('/cash-vouchers?edit=' . (int) $v['id'])) ?>" title="Edit" aria-label="Edit"><?= Icon::svg('edit', 17) ?></a>
                        <a class="mb-ico" href="<?= e(url('/cash-vouchers/voucher?id=' . (int) $v['id'])) ?>" target="_blank" rel="noopener" title="View" aria-label="View"><?= Icon::svg('eye', 17) ?></a>
                        <button type="button" class="mb-ico" data-print-url="<?= e(url('/cash-vouchers/voucher?id=' . (int) $v['id'])) ?>" title="Print" aria-label="Print"><?= Icon::svg('print', 17) ?></button>
                        <button type="button" class="mb-ico" data-pdf-url="<?= e(url('/cash-vouchers/voucher?id=' . (int) $v['id'] . '&pdf=1')) ?>" title="Download PDF" aria-label="Download PDF"><?= Icon::svg('download', 17) ?></button>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>
<script src="<?= e(asset('js/pdf-download.js')) ?>" defer></script>
<script>
  // Cheque number only for cheques, bank only for cheque / bank transfer.
  (function () {
    var f = document.querySelector('[data-cv-form]');
    if (!f) return;
    function sync() {
      var m = (f.querySelector('[data-cv-method]:checked') || {}).value || 'cash';
      f.querySelector('[data-cv-cheque]').hidden = m !== 'cheque';
      f.querySelector('[data-cv-bank]').hidden = m === 'cash';
    }
    f.querySelectorAll('[data-cv-method]').forEach(function (r) { r.addEventListener('change', sync); });
    sync();
  })();
</script>
