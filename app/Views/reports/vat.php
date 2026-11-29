<?php
/** @var array $rows */
/** @var array $totals */
/** @var string $from */
/** @var string $to */
/** @var int $year */
/** @var int $q */
/** @var string $who */
/** @var bool $drafts */
/** @var array $salesmen */
/** @var bool $printView */
/** @var array $organization */

$pageClass = 'is-wide';
$t = $totals;
$money = static fn (float $v): string => fmt_money($v);
$keep = array_filter(['who' => $who, 'drafts' => $drafts ? '' : '0']);
$qUrl = static fn (int $y, int $qq): string => url('/reports/vat') . '?' . http_build_query($keep + ['year' => $y, 'q' => $qq]);
$params = $keep + ($q > 0 ? ['year' => $year, 'q' => $q] : ['from' => $from, 'to' => $to]);
$kindOf = static fn (array $r): string => ['credit_note' => 'Credit note', 'debit_note' => 'Debit note'][$r['document_type']] ?? (ucfirst((string) $r['invoice_type']) . ' invoice');
$period = $q > 0 ? 'Q' . $q . ' ' . $year : $from . ' to ' . $to;
?>
<?php if ($printView): ?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>VAT report <?= e($period) ?></title>
<style>
  body { font-family: Inter, system-ui, sans-serif; color: #1f2937; margin: 24px; font-size: 11.5px; }
  h1 { font-size: 18px; margin: 0; } .sub { color: #667085; margin: 2px 0 14px; }
  table { width: 100%; border-collapse: collapse; } th, td { border: 1px solid #dfe3ec; padding: 5px 7px; text-align: left; } th { background: #f5f6fb; }
  td.num, th.num { text-align: right; } .neg { color: #b42318; }
  .sum { margin-top: 14px; display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; } .sum div { border: 1px solid #dfe3ec; border-radius: 8px; padding: 8px 10px; } .sum b { display: block; font-size: 15px; }
  .bar { margin-bottom: 12px; } @media print { .bar { display: none; } @page { size: A4 landscape; margin: 10mm; } }
</style></head><body>
<div class="bar"><button onclick="window.print()">Print / Save as PDF</button></div>
<h1><?= e((string) ($organization['company_name_en'] ?? '')) ?> · VAT report</h1>
<p class="sub">Period <?= e($period) ?> · VAT number <?= e((string) ($organization['vat_number'] ?? '')) ?></p>
<?php else: ?>
<nav class="rp-tabs" aria-label="Reports">
    <a href="<?= e(url('/reports')) ?>">Salesman report</a>
    <a href="<?= e(url('/reports/vat')) ?>" class="is-on">VAT report · quarters</a>
</nav>
<div class="cr-head vr-head">
    <div><h1>VAT report</h1><p>Every invoice, credit note and debit note of a quarter or of any dates, from all salesmen and your own, with the totals for the VAT return.</p></div>
    <div class="vr-actions">
        <a class="btn btn-secondary btn-sm" href="<?= e(url('/reports/vat/export') . '?' . http_build_query($params)) ?>"><?= \App\Core\Icon::svg('download', 16) ?> Excel</a>
        <a class="btn btn-primary btn-sm" href="<?= e(url('/reports/vat') . '?' . http_build_query($params + ['print' => 1])) ?>" target="_blank" rel="noopener"><?= \App\Core\Icon::svg('print', 16) ?> Print / PDF</a>
    </div>
</div>

<section class="ct-card vr-filters">
    <div class="vr-quarters">
        <span class="vr-lbl">Quarter</span>
        <?php foreach ([1 => 'Q1 · Jan–Mar', 2 => 'Q2 · Apr–Jun', 3 => 'Q3 · Jul–Sep', 4 => 'Q4 · Oct–Dec'] as $qq => $ql): ?>
            <a href="<?= e($qUrl($year, $qq)) ?>" class="vr-q<?= $q === $qq ? ' is-on' : '' ?>"><?= e($ql) ?></a>
        <?php endforeach; ?>
        <span class="vr-years">
            <a href="<?= e($qUrl($year - 1, $q ?: 1)) ?>" aria-label="Previous year">‹</a><b><?= (int) $year ?></b><a href="<?= e($qUrl($year + 1, $q ?: 1)) ?>" aria-label="Next year">›</a>
        </span>
    </div>
    <form method="get" action="<?= e(url('/reports/vat')) ?>" class="vr-form">
        <label><span>From</span><input type="date" name="from" value="<?= e($from) ?>" required></label>
        <label><span>To</span><input type="date" name="to" value="<?= e($to) ?>" required></label>
        <label><span>Salesman</span>
            <select name="who">
                <option value="">Everyone</option>
                <option value="me" <?= $who === 'me' ? 'selected' : '' ?>>Made by me (no salesman)</option>
                <?php foreach ($salesmen as $s): ?><option value="<?= (int) $s['id'] ?>" <?= $who === (string) $s['id'] ? 'selected' : '' ?>><?= e((string) $s['name']) ?></option><?php endforeach; ?>
            </select>
        </label>
        <input type="hidden" name="drafts" value="0">
        <label class="vr-check"><input type="checkbox" name="drafts" value="1" <?= $drafts ? 'checked' : '' ?>> Include drafts</label>
        <button class="btn btn-primary btn-sm" type="submit">Show</button>
    </form>
</section>
<?php endif; ?>

<div class="<?= $printView ? 'sum' : 'vr-sum' ?>">
    <div class="vr-box"><small>Invoices</small><b><?= (int) $t['invoices'] ?></b><span><?= (int) $t['credit_notes'] ?> credit · <?= (int) $t['debit_notes'] ?> debit notes<?= $t['drafts'] ? ' · ' . (int) $t['drafts'] . ' drafts' : '' ?></span></div>
    <div class="vr-box"><small>Taxable amount</small><b>SAR <?= e($money($t['taxable'])) ?></b><span>after credit notes</span></div>
    <div class="vr-box is-vat"><small>Total VAT</small><b>SAR <?= e($money($t['vat'])) ?></b><span>for the VAT return</span></div>
    <div class="vr-box"><small>Total with VAT</small><b>SAR <?= e($money($t['total'])) ?></b><span><?= e($period) ?></span></div>
    <?php $pu = $purchases ?? ['count' => 0, 'vat' => 0.0, 'taxable' => 0.0]; ?>
    <div class="vr-box"><small>Purchases VAT (input)</small><b>SAR <?= e($money((float) $pu['vat'])) ?></b><span><?= (int) $pu['count'] ?> purchase invoices · SAR <?= e($money((float) $pu['taxable'])) ?> before VAT</span></div>
    <div class="vr-box is-net"><small>Net VAT to pay</small><b>SAR <?= e($money($t['vat'] - (float) $pu['vat'])) ?></b><span>sales VAT − purchases VAT</span></div>
    <div class="vr-box is-ok"><small>Payment received</small><b>SAR <?= e($money($t['received_total'])) ?></b><span>Cash <?= (int) $t['cash'] ?> · SAR <?= e($money($t['cash_total'])) ?> · Bank <?= (int) $t['bank'] ?> · SAR <?= e($money($t['bank_total'])) ?></span></div>
    <div class="vr-box is-due"><small>Not received</small><b>SAR <?= e($money($t['not_received_total'])) ?></b><span><?= (int) $t['not_received'] ?> invoices</span></div>
</div>

<?php if (!$printView): ?><section class="ct-card cr-section"><div class="wf-table-wrap"><?php endif; ?>
<table class="<?= $printView ? '' : 'wf-table vr-table' ?>">
    <thead><tr><th>Date</th><th>Number</th><th>Type</th><th>Customer</th><th>Salesman</th><th class="num">Taxable</th><th class="num">VAT</th><th class="num">Total</th><th>Payment</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="9">No invoices in this period.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): $sign = $r['document_type'] === 'credit_note' ? -1 : 1; ?>
        <tr class="<?= $sign < 0 ? 'neg' : '' ?>">
            <td><?= e((string) $r['invoice_date']) ?></td>
            <td><?= e((string) ($r['invoice_number'] ?: 'Draft #' . $r['id'])) ?><?= $r['status'] === 'draft' ? ' <span class="cr-pill is-amber">Draft</span>' : '' ?></td>
            <td><?= e($kindOf($r)) ?></td>
            <td dir="auto"><?= e((string) $r['customer']) ?></td>
            <td dir="auto"><?= e((string) ($r['salesman_name'] ?: 'Myself')) ?></td>
            <td class="num"><?= e($money($sign * ((float) $r['subtotal'] - (float) $r['discount_amount']))) ?></td>
            <td class="num"><?= e($money($sign * (float) $r['vat_total'])) ?></td>
            <td class="num"><?= e($money($sign * (float) $r['total'])) ?></td>
            <td><?= $r['document_type'] !== 'invoice' ? '' : ($r['payment_status'] === 'paid' ? 'Received ' . e(substr((string) $r['paid_at'], 0, 10)) . ' · ' . ($r['payment_method'] === 'bank' ? 'Bank' : 'Cash') : 'Not received') ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
    <?php if ($rows): ?>
    <tfoot><tr><th colspan="5">Total (<?= count($rows) ?> documents)</th><th class="num"><?= e($money($t['taxable'])) ?></th><th class="num"><?= e($money($t['vat'])) ?></th><th class="num"><?= e($money($t['total'])) ?></th><th></th></tr></tfoot>
    <?php endif; ?>
</table>
<?php if (!$printView): ?></div></section><?php else: ?>
</body></html>
<?php endif; ?>
