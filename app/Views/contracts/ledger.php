<?php
/** @var array $salesmen */
/** @var array|null $selected */
/** @var array $rows */
/** @var array $totals */
/** @var array $summary */
/** @var string $month */
/** @var string $status */

use App\Models\Contract;
use App\Models\ContractLedger;

$pageClass = 'is-wide';
$money = static fn ($v): string => '<span class="wf-cur">SAR</span>' . e(fmt_money($v));
$q = static function (array $extra) use ($selected, $month, $status): string {
    $p = array_filter(array_merge(['salesman' => $selected ? (int) $selected['id'] : '', 'month' => $month, 'status' => $status === 'all' ? '' : $status], $extra), static fn ($v) => $v !== '' && $v !== null);
    return url('/contracts/ledger') . ($p ? '?' . http_build_query($p) : '');
};
$back = '/contracts/ledger?' . http_build_query(array_filter(['salesman' => $selected ? (int) $selected['id'] : '', 'month' => $month, 'status' => $status === 'all' ? '' : $status]));
$monthLabel = $month === 'all' ? 'All time' : date('F Y', strtotime($month . '-01'));
?>
<div class="cr-head">
    <h1>Contract Statement</h1>
    <p>Contracts each salesman brought, and the amount due for them: paid or pending.</p>
</div>

<form class="lg-filters" method="get" action="<?= e(url('/contracts/ledger')) ?>">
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
    <div class="cr-cards lg-cards">
        <div class="cr-card is-grey">
            <small>Total contracts · <?= e($monthLabel) ?></small>
            <strong><?= (int) $totals['count'] ?></strong>
            <span><?= e($selected['name']) ?> · <?= $selected['contract_price'] !== null ? 'SAR ' . e(fmt_money($selected['contract_price'])) . ' / year' : 'no price set' ?></span>
        </div>
        <div class="cr-card is-green"><small>Total amount</small><strong><?= $money($totals['total']) ?></strong><span>for these contracts</span></div>
        <div class="cr-card is-green"><small>Paid</small><strong><?= $money($totals['paid']) ?></strong><span>received</span></div>
        <div class="cr-card is-red"><small>Total pending dues</small><strong><?= $money($totals['pending']) ?></strong><span>still to collect</span></div>
    </div>
    <?php if ($selected['contract_price'] === null): ?>
        <div class="wf-alert">This salesman has no contract paper price yet. <a href="<?= e(url('/contracts/prices')) ?>">Set the price</a> to see the amounts.</div>
    <?php endif; ?>

    <section class="ct-card cr-section">
        <header class="ct-card-head"><h2>Contracts of <span dir="auto"><?= e($selected['name']) ?></span><?php if ((int) ($selected['is_active'] ?? 1) === 0): ?> <span class="cr-pill is-amber">Inactive</span><?php endif; ?></h2><span class="ct-badge"><?= count($rows) ?></span></header>
        <?php if (!$rows): ?>
            <p class="ct-empty">No contracts for this salesman in <?= e($monthLabel) ?>.</p>
        <?php else: ?>
            <div class="wf-table-wrap">
                <table class="wf-table cr-table">
                    <thead><tr><th>Contract ID</th><th>Client name</th><th>Contract date</th><th>Duration</th><th>Contract type</th><th class="num">Amount</th><th>Payment status</th><th class="col-actions"></th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <?php $amount = ContractLedger::amount($r); $paid = $r['payment_status'] === 'paid'; ?>
                        <tr>
                            <td><a class="wf-row-link" href="<?= e(url('/contracts/papers?open=' . (int) $r['id'])) ?>"><?= e($r['contract_number']) ?></a></td>
                            <td class="wf-name" dir="auto"><?= e((string) $r['customer_name']) ?></td>
                            <td><?= e(date('M j, Y', strtotime((string) $r['created_at']))) ?></td>
                            <td dir="rtl"><?= e(Contract::durationArabic(ContractLedger::years($r))) ?></td>
                            <td dir="auto"><?= $r['contract_type'] ? e((string) $r['contract_type']) : '<span class="wf-muted">—</span>' ?></td>
                            <td class="num wf-amount"><?= $amount !== null ? $money($amount) : '<span class="wf-muted">No price</span>' ?></td>
                            <td><span class="cr-pill <?= $paid ? 'is-active' : 'is-amber' ?>"><?= $paid ? 'Paid' : 'Pending' ?></span><?php if ($paid && $r['paid_at']): ?><div class="wf-sub"><?= e(date('M j, Y', strtotime((string) $r['paid_at']))) ?><?= !empty($r['payment_method']) ? ' · ' . ($r['payment_method'] === 'bank' ? 'Bank' : 'Cash') : '' ?></div><?php endif; ?></td>
                            <td class="col-actions">
                                <form method="post" action="<?= e(url('/contracts/ledger/payment')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                    <input type="hidden" name="back" value="<?= e($back) ?>">
                                    <?php if ($paid): ?>
                                        <input type="hidden" name="status" value="pending">
                                        <button class="cr-btn" type="submit" onclick="return confirm('Mark <?= e($r['contract_number']) ?> as pending again?');">Mark pending</button>
                                    <?php else: ?>
                                        <?php if ($amount === null): ?>
                                            <a class="cr-btn" href="<?= e(url('/contracts/prices')) ?>" title="This salesman has no contract price yet">Set price first</a>
                                        <?php else: ?>
                                            <input type="hidden" name="status" value="paid">
                                            <span class="cl-pay">
                                                <input type="date" name="paid_on" value="<?= e(date('Y-m-d')) ?>" max="<?= e(date('Y-m-d')) ?>" aria-label="Date paid">
                                                <select name="method" aria-label="Paid by"><option value="cash">Cash</option><option value="bank">Bank</option></select>
                                                <button class="cr-btn is-green" type="submit">Mark paid</button>
                                            </span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr><td colspan="5"><strong>Total</strong></td><td class="num wf-amount"><?= $money($totals['total']) ?></td><td colspan="2"></td></tr>
                    </tfoot>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php else: ?>
    <section class="ct-card cr-section">
        <header class="ct-card-head"><h2>Ledger contract paper · <?= e($monthLabel) ?></h2><span class="ct-badge"><?= count($summary) ?></span></header>
        <?php if (!$summary): ?>
            <p class="ct-empty">No salesmen yet.</p>
        <?php else: ?>
            <?php $sum = ['n' => 0, 't' => 0.0, 'p' => 0.0, 'd' => 0.0]; ?>
            <div class="wf-table-wrap">
                <table class="wf-table">
                    <thead><tr><th>Salesman</th><th>ID</th><th class="num">Price / year</th><th class="num">Contracts</th><th class="num">Total</th><th class="num">Paid</th><th class="num">Pending</th><th class="col-actions"></th></tr></thead>
                    <tbody>
                    <?php foreach ($summary as $s): ?>
                        <?php $sum['n'] += $s['month_count']; $sum['t'] += $s['total']; $sum['p'] += $s['paid']; $sum['d'] += $s['pending']; ?>
                        <tr>
                            <td class="wf-name" dir="auto"><strong><?= e((string) $s['name']) ?></strong><?php if ((int) ($s['is_active'] ?? 1) === 0): ?> <span class="cr-pill is-amber" title="Salesman deactivated; his records are kept">Inactive</span><?php endif; ?></td>
                            <td><span class="wf-pill"><?= e((string) $s['code']) ?></span></td>
                            <td class="num"><?= $s['contract_price'] !== null ? $money($s['contract_price']) : '<span class="cr-pill is-amber">No price</span>' ?></td>
                            <td class="num"><strong><?= (int) $s['month_count'] ?></strong></td>
                            <td class="num wf-amount"><?= $money($s['total']) ?></td>
                            <td class="num"><?= $money($s['paid']) ?></td>
                            <td class="num"><?= $s['pending'] > 0 ? '<span class="lg-due">' . $money($s['pending']) . '</span>' : $money(0) ?></td>
                            <td class="col-actions"><a class="btn btn-secondary btn-sm" href="<?= e($q(['salesman' => (int) $s['id']])) ?>">Open ledger</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr><td colspan="3"><strong>Total</strong></td><td class="num"><strong><?= (int) $sum['n'] ?></strong></td><td class="num wf-amount"><?= $money($sum['t']) ?></td><td class="num"><?= $money($sum['p']) ?></td><td class="num"><strong><?= $money($sum['d']) ?></strong></td><td></td></tr>
                    </tfoot>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
