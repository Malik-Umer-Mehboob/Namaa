<?php
/** @var array $salesmen */
/** @var array|null $selected */
/** @var array $rows */
/** @var array $totals */
/** @var array $summary */
/** @var string $month */
/** @var string $status */

use App\Models\Invoice;
use App\Models\InvoiceLedger;

$pageClass = 'is-wide';
$money = static fn ($v): string => '<span class="wf-cur">SAR</span>' . e(fmt_money($v));
$q = static function (array $extra) use ($selected, $month, $status): string {
    $p = array_filter(array_merge(['salesman' => $selected ? (int) $selected['id'] : '', 'month' => $month, 'status' => $status === 'all' ? '' : $status], $extra), static fn ($v) => $v !== '' && $v !== null);
    return url('/invoices/ledger') . ($p ? '?' . http_build_query($p) : '');
};
$back = '/invoices/ledger?' . http_build_query(array_filter(['salesman' => $selected ? (int) $selected['id'] : '', 'month' => $month, 'status' => $status === 'all' ? '' : $status]));
$monthLabel = $month === 'all' ? 'All time' : date('F Y', strtotime($month . '-01'));
?>
<div class="cr-head">
    <h1>Salesman Invoice Ledger</h1>
    <p>Issued invoices of each salesman: the company's share and the salesman's share, paid or pending.</p>
</div>

<form class="lg-filters" method="get" action="<?= e(url('/invoices/ledger')) ?>">
    <label class="lg-field">
        <span>Select salesman</span>
        <select name="salesman" onchange="this.form.submit()">
            <option value="">All salesmen (summary)</option>
            <?php foreach ($salesmen as $s): ?>
                <option value="<?= (int) $s['id'] ?>" <?= $selected && (int) $selected['id'] === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?><?= (int) ($s['is_active'] ?? 1) === 0 ? ' [inactive]' : '' ?> (<?= e($s['code']) ?>)</option>
            <?php endforeach; ?>
        </select>
    </label>
    <label class="lg-field">
        <span>Month</span>
        <input type="month" name="month" value="<?= $month === 'all' ? '' : e($month) ?>" onchange="this.form.submit()">
    </label>
    <a class="btn btn-ghost btn-sm" href="<?= e($q(['month' => 'all'])) ?>">All time</a>
    <?php if ($selected): ?>
        <nav class="wf-seg cr-seg" aria-label="Payment">
            <?php foreach (['all' => 'All', 'pending' => 'Pending', 'paid' => 'Paid'] as $k => $l): ?>
                <a href="<?= e($q(['status' => $k === 'all' ? '' : $k])) ?>" class="<?= $status === $k || ($k === 'all' && !in_array($status, ['paid', 'pending'], true)) ? 'is-on' : '' ?>"><?= e($l) ?></a>
            <?php endforeach; ?>
        </nav>
        <input type="hidden" name="status" value="<?= e($status) ?>">
    <?php endif; ?>
</form>

<?php if ($selected): ?>
    <?php $hasRule = InvoiceLedger::hasRule($selected); ?>
    <div class="cr-cards lg-cards">
        <div class="cr-card"><small>Invoices · <?= e($monthLabel) ?></small><strong><?= (int) $totals['count'] ?></strong>
            <?php if (!empty($totals['notes'])): ?><span><?= (int) $totals['notes'] ?> credit / debit note(s) also listed</span><?php endif; ?>
            <span><?= $hasRule ? e(InvoiceLedger::ruleText((float) $selected['inv_subtotal_pct'], (float) $selected['inv_vat_pct'], (float) $selected['inv_total_pct'])) : 'no rule set' ?></span></div>
        <div class="cr-card"><small>Total sales</small><strong><?= $money($totals['sales']) ?></strong><span>salesman’s share <?= e(fmt_money($totals['salesman'])) ?></span></div>
        <div class="cr-card"><small>Company share · paid</small><strong><?= $money($totals['paid']) ?></strong><span>of <?= e(fmt_money($totals['company'])) ?></span></div>
        <div class="cr-card is-red"><small>Total pending dues</small><strong><?= $money($totals['pending']) ?></strong><span>still to collect</span></div>
    </div>
    <?php if (!$hasRule): ?>
        <div class="wf-alert">This salesman has no invoice rule yet. <a href="<?= e(url('/invoices/rules')) ?>">Set the rule</a> to see the shares.</div>
    <?php endif; ?>

    <section class="ct-card cr-section">
        <header class="ct-card-head"><h2>Invoices of <span dir="auto"><?= e($selected['name']) ?></span><?php if ((int) ($selected['is_active'] ?? 1) === 0): ?> <span class="cr-pill is-amber">Inactive</span><?php endif; ?></h2><span class="ct-badge"><?= count($rows) ?></span></header>
        <?php if (!$rows): ?>
            <p class="ct-empty">No issued invoices for this salesman in <?= e($monthLabel) ?>.</p>
        <?php else: ?>
            <div class="wf-table-wrap">
                <table class="wf-table cr-table">
                    <thead><tr><th>Invoice</th><th>Customer</th><th>Date</th><th class="num">Subtotal</th><th class="num">VAT</th><th class="num">Total</th><th class="num">Company share</th><th class="num">Salesman share</th><th>Payment</th><th class="col-actions"></th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <?php
                        $sign = InvoiceLedger::sign($r);
                        $share = InvoiceLedger::companyShare($r);
                        $paid = $r['share_status'] === 'paid';
                        $taxable = (float) $r['subtotal'] - (float) $r['discount_amount'];
                        ?>
                        <tr>
                            <td><a class="wf-row-link" href="<?= e(url('/invoices?' . http_build_query(array_filter(['doc' => $r['document_type'] === 'invoice' ? '' : $r['document_type'], 'open' => (int) $r['id']])))) ?>"><?= e(Invoice::label($r)) ?></a>
                                <?php if ($r['document_type'] === 'credit_note'): ?><div class="wf-sub">Credit note</div><?php elseif ($r['document_type'] === 'debit_note'): ?><div class="wf-sub">Debit note</div><?php endif; ?>
                                <?php if (($r['status'] ?? '') === 'draft'): ?><div><span class="cr-pill is-amber" title="Not finalized yet; the company share uses the salesman's current rule">Draft</span></div><?php endif; ?></td>
                            <td class="wf-name" dir="auto"><?= e((string) ($r['customer_name'] ?? '')) ?></td>
                            <td><?= e((string) $r['invoice_date']) ?></td>
                            <td class="num"><?= e(fmt_money($sign * $taxable)) ?></td>
                            <td class="num"><?= e(fmt_money($sign * (float) $r['vat_total'])) ?></td>
                            <td class="num"><?= e(fmt_money($sign * (float) $r['total'])) ?></td>
                            <td class="num wf-amount"><?= $share !== null ? $money($share) : '<span class="wf-muted">No rule</span>' ?></td>
                            <td class="num"><?= $share !== null ? e(fmt_money($sign * (float) $r['total'] - $share)) : '—' ?></td>
                            <td><span class="cr-pill <?= $paid ? 'is-active' : 'is-amber' ?>"><?= $paid ? 'Paid' : 'Pending' ?></span><?php if ($paid && $r['share_paid_at']): ?><div class="wf-sub"><?= e(date('M j, Y', strtotime((string) $r['share_paid_at']))) ?></div><?php endif; ?></td>
                            <td class="col-actions">
                                <form method="post" action="<?= e(url('/invoices/ledger/payment')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                    <input type="hidden" name="back" value="<?= e($back) ?>">
                                    <?php if ($paid): ?>
                                        <input type="hidden" name="status" value="pending">
                                        <button class="cr-btn" type="submit" onclick="return confirm('Mark <?= e(Invoice::label($r)) ?> as pending again?');">Mark pending</button>
                                    <?php else: ?>
                                        <?php if ($share === null): ?>
                                            <?php // No rule yet: nothing to mark paid, so lead to the rules page instead. ?>
                                            <a class="cr-btn" href="<?= e(url('/invoices/rules')) ?>" title="This salesman has no invoice rule yet">Set rule first</a>
                                        <?php else: ?>
                                            <input type="hidden" name="status" value="paid">
                                            <button class="cr-btn is-green" type="submit">Mark paid</button>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr><td colspan="5"><strong>Total</strong></td><td class="num"><?= e(fmt_money($totals['sales'])) ?></td><td class="num wf-amount"><?= $money($totals['company']) ?></td><td class="num"><?= e(fmt_money($totals['salesman'])) ?></td><td colspan="2"></td></tr>
                    </tfoot>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php else: ?>
    <section class="ct-card cr-section">
        <header class="ct-card-head"><h2>All salesmen · <?= e($monthLabel) ?></h2><span class="ct-badge"><?= count($summary) ?></span></header>
        <?php if (!$summary): ?>
            <p class="ct-empty">No salesmen yet.</p>
        <?php else: ?>
            <?php $sum = ['n' => 0, 's' => 0.0, 'c' => 0.0, 'p' => 0.0, 'd' => 0.0]; ?>
            <div class="wf-table-wrap">
                <table class="wf-table">
                    <thead><tr><th>Salesman</th><th>ID</th><th>Rule</th><th class="num">Invoices</th><th class="num">Sales</th><th class="num">Company share</th><th class="num">Paid</th><th class="num">Pending</th><th class="col-actions"></th></tr></thead>
                    <tbody>
                    <?php foreach ($summary as $s): ?>
                        <?php $t = $s['t']; $sum['n'] += $t['count']; $sum['s'] += $t['sales']; $sum['c'] += $t['company']; $sum['p'] += $t['paid']; $sum['d'] += $t['pending']; ?>
                        <tr>
                            <td class="wf-name" dir="auto"><strong><?= e((string) $s['name']) ?></strong><?php if ((int) ($s['is_active'] ?? 1) === 0): ?> <span class="cr-pill is-amber" title="Salesman deactivated; his records are kept">Inactive</span><?php endif; ?></td>
                            <td><span class="wf-pill"><?= e((string) $s['code']) ?></span></td>
                            <td><?= InvoiceLedger::hasRule($s) ? e(InvoiceLedger::ruleText((float) $s['inv_subtotal_pct'], (float) $s['inv_vat_pct'], (float) $s['inv_total_pct'])) : '<span class="cr-pill is-amber">No rule</span>' ?></td>
                            <td class="num"><strong><?= (int) $t['count'] ?></strong></td>
                            <td class="num"><?= $money($t['sales']) ?></td>
                            <td class="num wf-amount"><?= $money($t['company']) ?></td>
                            <td class="num"><?= $money($t['paid']) ?></td>
                            <td class="num"><?= $t['pending'] > 0 ? '<span class="lg-due">' . $money($t['pending']) . '</span>' : $money(0) ?></td>
                            <td class="col-actions"><a class="btn btn-secondary btn-sm" href="<?= e($q(['salesman' => (int) $s['id']])) ?>">Open ledger</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr><td colspan="3"><strong>Total</strong></td><td class="num"><strong><?= (int) $sum['n'] ?></strong></td><td class="num"><?= $money($sum['s']) ?></td><td class="num wf-amount"><?= $money($sum['c']) ?></td><td class="num"><?= $money($sum['p']) ?></td><td class="num"><strong><?= $money($sum['d']) ?></strong></td><td></td></tr>
                    </tfoot>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
