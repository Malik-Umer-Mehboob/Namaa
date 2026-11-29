<?php
/** @var string $kind contracts|invoices */
/** @var string $label */
/** @var array $salesmen */
/** @var array|null $salesman */
/** @var array $rows */
/** @var array $totals */
/** @var string $from */
/** @var string $to */
/** @var bool $printView */
/** @var array $organization */
$pageClass = 'is-wide';
$t = $totals;
$money = static fn (float $v): string => fmt_money($v);
$isC = $kind === 'contracts';
$base = url($isC ? '/reports/statement/contracts' : '/reports/statement/invoices');
$params = ['salesman' => $salesman ? (int) $salesman['id'] : '', 'from' => $from, 'to' => $to];
$payCell = static function (array $r) use ($isC): string {
    if (!$r['_paid']) {
        return '<span class="cr-pill is-amber">' . ($isC ? 'Unpaid' : 'Not received') . '</span>';
    }
    return '<span class="cr-pill is-active">' . ($isC ? 'Paid' : 'Received') . '</span><div class="wf-sub">' . e(substr((string) $r['paid_at'], 0, 10)) . ' · ' . ($r['payment_method'] === 'bank' ? 'Bank' : 'Cash') . '</div>';
};
?>
<?php if ($printView): ?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title><?= e($label) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=IBM+Plex+Sans+Arabic:wght@400;600&display=swap" rel="stylesheet">
<style>
  body { font-family: Inter, 'IBM Plex Sans Arabic', system-ui, sans-serif; color: #1f2937; margin: 24px; font-size: 11.5px; }
  h1 { font-size: 18px; margin: 0; } .sub { color: #667085; margin: 3px 0 14px; }
  table { width: 100%; border-collapse: collapse; } th, td { border: 1px solid #dfe3ec; padding: 6px 8px; text-align: left; vertical-align: top; } th { background: #f5f6fb; }
  .num { text-align: right; } .wf-sub { font-size: 10px; color: #667085; } .cr-pill { font-weight: 600; } .is-amber { color: #b54708; } .is-active { color: #067647; }
  .sum { margin-top: 14px; display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; } .sum div { border: 1px solid #dfe3ec; border-radius: 8px; padding: 8px 10px; } .sum b { display: block; font-size: 15px; }
  .bar { margin-bottom: 12px; } @media print { .bar { display: none; } @page { size: A4 landscape; margin: 10mm; } }
</style></head><body>
<div class="bar"><button onclick="window.print()">Print / Save as PDF</button></div>
<h1><?= e((string) ($organization['company_name_en'] ?? '')) ?> · <?= e($label) ?></h1>
<p class="sub">Salesman <b><?= e((string) ($salesman['name'] ?? '')) ?></b><?= !empty($salesman['code']) ? ' (' . e((string) $salesman['code']) . ')' : '' ?> · <?= e($from) ?> to <?= e($to) ?></p>
<?php else: ?>
<nav class="rp-tabs" aria-label="Statements">
    <a href="<?= e(url('/reports/statement/contracts') . '?' . http_build_query($params)) ?>" class="<?= $isC ? 'is-on' : '' ?>">Contract statement of account</a>
    <a href="<?= e(url('/reports/statement/invoices') . '?' . http_build_query($params)) ?>" class="<?= !$isC ? 'is-on' : '' ?>">Invoice statement of account</a>
</nav>
<div class="cr-head vr-head">
    <div><h1><?= e($label) ?></h1><p>Choose a salesman and the dates: every <?= $isC ? 'contract paper' : 'invoice' ?> he made in that time, with its price and whether it is paid, and the totals.</p></div>
    <?php if ($salesman): ?>
    <div class="vr-actions">
        <a class="btn btn-secondary btn-sm" href="<?= e($base . '?' . http_build_query($params + ['export' => 1])) ?>"><?= \App\Core\Icon::svg('download', 16) ?> Excel</a>
        <a class="btn btn-primary btn-sm" href="<?= e($base . '?' . http_build_query($params + ['print' => 1])) ?>" target="_blank" rel="noopener"><?= \App\Core\Icon::svg('print', 16) ?> Print / PDF</a>
    </div>
    <?php endif; ?>
</div>
<section class="ct-card vr-filters">
    <form method="get" action="<?= e($base) ?>" class="vr-form">
        <label><span>Salesman *</span>
            <select name="salesman" required>
                <option value="">Choose salesman</option>
                <?php foreach ($salesmen as $s): ?><option value="<?= (int) $s['id'] ?>" <?= $salesman && (int) $salesman['id'] === (int) $s['id'] ? 'selected' : '' ?>><?= e((string) $s['name']) ?> (<?= e((string) $s['code']) ?>)<?= (int) ($s['is_active'] ?? 1) === 0 ? ' [inactive]' : '' ?></option><?php endforeach; ?>
            </select>
        </label>
        <label><span>From</span><input type="date" name="from" value="<?= e($from) ?>" required></label>
        <label><span>To</span><input type="date" name="to" value="<?= e($to) ?>" required></label>
        <button class="btn btn-primary btn-sm" type="submit">Show statement</button>
    </form>
</section>
<?php endif; ?>

<?php if (!$salesman): ?>
    <?php if (!$printView): ?><section class="ct-card cr-section"><p class="ct-empty">Choose a salesman to see his statement.</p></section><?php endif; ?>
<?php else: ?>
<div class="<?= $printView ? 'sum' : 'vr-sum st-sum' ?>">
    <div class="vr-box"><small><?= $isC ? 'Contract papers' : 'Invoices' ?></small><b><?= (int) $t['count'] ?></b><span><?= e($from) ?> – <?= e($to) ?></span></div>
    <div class="vr-box"><small>Total</small><b>SAR <?= e($money($t['total'])) ?></b><span><?= $isC ? 'price of the contracts' : 'with VAT' ?></span></div>
    <div class="vr-box is-ok"><small><?= $isC ? 'Paid' : 'Received' ?></small><b>SAR <?= e($money($t['paid'])) ?></b><span>Cash SAR <?= e($money($t['cash'])) ?> · Bank SAR <?= e($money($t['bank'])) ?></span></div>
    <div class="vr-box is-due"><small><?= $isC ? 'Unpaid' : 'Not received' ?></small><b>SAR <?= e($money($t['unpaid'])) ?></b><span>still to come</span></div>
</div>
<?php if (!$printView): ?><section class="ct-card cr-section"><header class="ct-card-head"><h2><?= e((string) $salesman['name']) ?></h2><span class="ct-badge"><?= (int) $t['count'] ?></span></header><div class="wf-table-wrap"><?php endif; ?>
<table class="<?= $printView ? '' : 'wf-table vr-table' ?>">
    <?php if ($isC): ?>
    <thead><tr><th>#</th><th>Company</th><th>Contract number</th><th>Duration</th><th>Made on</th><th>Expires on</th><th class="num">Price</th><th>Status</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="8">No contract papers in these dates.</td></tr><?php endif; ?>
    <?php foreach ($rows as $i => $r): ?>
        <tr><td><?= $i + 1 ?></td><td dir="auto"><?= e((string) $r['customer_name']) ?></td><td><?= e((string) $r['contract_number']) ?></td>
            <td><?= (int) $r['duration_years'] ?> <?= (int) $r['duration_years'] === 1 ? 'year' : 'years' ?></td><td><?= e(substr((string) $r['created_at'], 0, 10)) ?></td><td><?= e((string) $r['end_date']) ?></td>
            <td class="num"><?= e($money($r['_amount'])) ?></td><td><?= $payCell($r) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr><th colspan="6">Total (<?= (int) $t['count'] ?> contract papers)</th><th class="num"><?= e($money($t['total'])) ?></th><th>Paid <?= e($money($t['paid'])) ?> · Unpaid <?= e($money($t['unpaid'])) ?></th></tr></tfoot>
    <?php else: ?>
    <thead><tr><th>#</th><th>Invoice</th><th>Customer</th><th>Date</th><th class="num">VAT</th><th class="num">Total</th><th>Payment</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="7">No invoices in these dates.</td></tr><?php endif; ?>
    <?php foreach ($rows as $i => $r): ?>
        <tr><td><?= $i + 1 ?></td><td><?= e((string) $r['number']) ?><?= $r['status'] === 'draft' ? ' <span class="cr-pill is-amber">Draft</span>' : '' ?></td><td dir="auto"><?= e((string) $r['customer']) ?></td>
            <td><?= e((string) $r['invoice_date']) ?></td><td class="num"><?= e($money((float) $r['vat_total'])) ?></td><td class="num"><?= e($money($r['_amount'])) ?></td><td><?= $payCell($r) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr><th colspan="4">Total (<?= (int) $t['count'] ?> invoices)</th><th class="num"><?= e($money($t['vat'])) ?></th><th class="num"><?= e($money($t['total'])) ?></th><th>Received <?= e($money($t['paid'])) ?> · Not received <?= e($money($t['unpaid'])) ?></th></tr></tfoot>
    <?php endif; ?>
</table>
<?php if (!$printView): ?></div></section><?php endif; ?>
<?php endif; ?>
<?php if ($printView): ?></body></html><?php endif; ?>
