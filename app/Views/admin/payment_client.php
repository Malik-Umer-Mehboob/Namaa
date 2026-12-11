<?php
/** @var array $client */
/** @var array $entries */
/** @var float $balance */
/** @var string $status */
/** @var array $open */
/** @var array $mails */
/** @var array|null $plan */
/** @var array $auto */
use App\Models\ClientBilling;
use App\Controllers\AdminPaymentController;

$money = static fn (float $v): string => fmt_money($v);
$orgId = (int) $client['id'];
$badge = [
    'paid' => ['Paid', 'cp-b-paid'], 'credit' => ['Paid (extra)', 'cp-b-paid'], 'unpaid' => ['Unpaid', 'cp-b-unpaid'],
    'overdue' => ['Overdue', 'cp-b-overdue'], 'none' => ['No record yet', 'cp-b-none'],
][$status];
$charged = 0.0;
$paid = 0.0;
foreach ($entries as $en) {
    $en['kind'] === 'charge' ? $charged += (float) $en['amount'] : $paid += (float) $en['amount'];
}
$suggest = '';
$suggestDesc = '';
if ($plan && $plan['name_en']) {
    $yearly = ($plan['plan_period'] ?? '') === 'yearly';
    $suggest = number_format((float) ($yearly ? $plan['price_yearly'] : $plan['price_monthly']), 2, '.', '');
    $suggestDesc = $plan['name_en'] . ' plan, ' . ($yearly ? date('Y') : date('F Y'));
}
$rem = AdminPaymentController::reminderValues($orgId);
$editUrl = url(admin_path('/emails')) . '?' . http_build_query(['client' => $orgId, 'template' => 'reminder', 'amount' => $rem['amount'], 'period' => $rem['period'], 'due_date' => $rem['due_date']]);
?>
<div class="page-head em-head">
    <div>
        <h1 dir="auto"><?= e((string) $client['company']) ?></h1>
        <p class="section-copy"><?= e((string) $client['name']) ?> · <span dir="ltr"><?= e((string) $client['email']) ?></span><?= $plan && $plan['name_en'] ? ' · ' . e((string) $plan['name_en']) . ' plan' : '' ?></p>
    </div>
    <a class="btn btn-secondary" href="<?= e(url(admin_path('/clients/view?id=' . $orgId))) ?>">Open client</a>
</div>

<div class="cp-sum">
    <div class="cp-sum-box"><small>To pay (total)</small><strong><?= riyal() ?> <?= e($money($charged)) ?></strong></div>
    <div class="cp-sum-box"><small>Paid (total)</small><strong><?= riyal() ?> <?= e($money($paid)) ?></strong></div>
    <div class="cp-sum-box cp-sum-bal <?= $balance > 0 ? 'is-due' : 'is-ok' ?>"><small>Balance</small><strong><?= riyal() ?> <?= e($money($balance)) ?></strong><span class="cp-badge <?= e($badge[1]) ?>"><?= e($badge[0]) ?></span></div>
    <?php if ($balance > 0): ?>
    <div class="cp-sum-act">
        <form method="post" action="<?= e(url(admin_path('/payments/remind'))) ?>" data-confirm="Send a payment reminder (SAR <?= e($rem['amount']) ?>) to <?= e((string) $client['email']) ?>?">
            <?= csrf_field() ?>
            <input type="hidden" name="organization_id" value="<?= $orgId ?>">
            <button class="btn btn-primary" type="submit">
                <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                Send payment reminder</button>
        </form>
        <a class="cp-edit" href="<?= e($editUrl) ?>">Edit the reminder before sending →</a>
    </div>
    <?php endif; ?>
</div>

<div class="cp-forms">
    <section class="card cp-form cp-form-pay" id="payment">
        <h2><span class="cp-dot cp-dot-green"></span>Payment received</h2>
        <p class="muted">The client paid you. Write how much, the date and if it was cash or bank.</p>
        <form method="post" action="<?= e(url(admin_path('/payments'))) ?>" data-busy>
            <?= csrf_field() ?>
            <input type="hidden" name="organization_id" value="<?= $orgId ?>">
            <input type="hidden" name="kind" value="payment">
            <div class="cp-grid">
                <label>Amount (SAR) *<input name="amount" inputmode="decimal" required placeholder="<?= e($balance > 0 ? number_format($balance, 2, '.', '') : '0.00') ?>" value="<?= $balance > 0 ? e(number_format($balance, 2, '.', '')) : '' ?>"></label>
                <label>Date *<input type="date" name="entry_date" value="<?= e(date('Y-m-d')) ?>" required></label>
                <fieldset class="cp-method"><legend>Paid by</legend>
                    <?php foreach (ClientBilling::METHODS as $k => $l): ?>
                        <label><input type="radio" name="method" value="<?= e($k) ?>" <?= $k === 'cash' ? 'checked' : '' ?>><span><?= e($l) ?></span></label>
                    <?php endforeach; ?>
                </fieldset>
                <label class="cp-span">Note<input name="description" maxlength="255" placeholder="e.g. Cash given to Imran / bank reference 12345"></label>
            </div>
            <button class="btn btn-primary" type="submit">Save payment</button>
        </form>
    </section>

    <section class="card cp-form" id="charge">
        <h2><span class="cp-dot cp-dot-red"></span>Amount to pay</h2>
        <p class="muted">What the client has to pay you (e.g. this month's subscription).</p>
        <form method="post" action="<?= e(url(admin_path('/payments'))) ?>" data-busy>
            <?= csrf_field() ?>
            <input type="hidden" name="organization_id" value="<?= $orgId ?>">
            <input type="hidden" name="kind" value="charge">
            <div class="cp-grid">
                <label>Amount (SAR) *<input name="amount" inputmode="decimal" required value="<?= e($suggest) ?>" placeholder="199.00"></label>
                <label>Date<input type="date" name="entry_date" value="<?= e(date('Y-m-d')) ?>"></label>
                <label>Pay by (due date)<input type="date" name="due_date" value="<?= e(date('Y-m-d', strtotime('+7 days'))) ?>"></label>
                <label class="cp-span">For *<input name="description" maxlength="255" required value="<?= e($suggestDesc) ?>" placeholder="e.g. Premium plan, December 2026"></label>
            </div>
            <button class="btn btn-secondary" type="submit">Add amount to pay</button>
        </form>
    </section>
</div>

<section class="card cp-auto <?= $auto['on'] ? 'is-on' : '' ?>" id="auto">
    <div class="cp-auto-head">
        <h2><span class="cp-dot <?= $auto['on'] ? 'cp-dot-green' : 'cp-dot-grey' ?>"></span>Automatic charge</h2>
        <span class="cp-badge <?= $auto['on'] ? 'cp-b-paid' : 'cp-b-none' ?>"><?= $auto['on'] ? 'On' : 'Off' ?></span>
    </div>
    <p class="muted">When it is on, the subscription is added as <b>"To pay"</b> on its own every <?= $auto['every'] === 'year' ? 'year' : 'month' ?>. You can still add amounts and payments by hand.
        <?php if ($auto['on'] && $auto['next']): ?><br>Next amount: <b><?= e(date('d-m-Y', strtotime(substr((string) $auto['next'], 0, 8) . str_pad((string) $auto['day'], 2, '0', STR_PAD_LEFT)))) ?></b>.<?php endif; ?></p>
    <form method="post" action="<?= e(url(admin_path('/payments/auto'))) ?>" data-busy>
        <?= csrf_field() ?>
        <input type="hidden" name="organization_id" value="<?= $orgId ?>">
        <div class="cp-auto-grid">
            <fieldset class="cp-method cp-onoff"><legend>Automatic charge</legend>
                <label><input type="radio" name="billing_auto" value="1" <?= $auto['on'] ? 'checked' : '' ?>><span>On</span></label>
                <label><input type="radio" name="billing_auto" value="0" <?= $auto['on'] ? '' : 'checked' ?>><span>Off</span></label>
            </fieldset>
            <label>Amount (SAR)<input name="billing_amount" inputmode="decimal" value="<?= $auto['amount'] !== null ? e(number_format($auto['amount'], 2, '.', '')) : '' ?>" placeholder="<?= $auto['plan_price'] > 0 ? 'Plan price ' . e(number_format($auto['plan_price'], 2, '.', '')) : 'e.g. 199.00' ?>"><small>Empty = plan price<?= $auto['plan_name'] !== '' ? ' (' . e($auto['plan_name']) . ')' : '' ?></small></label>
            <label>Every
                <select name="billing_every">
                    <option value="month" <?= $auto['every'] === 'month' ? 'selected' : '' ?>>Month</option>
                    <option value="year" <?= $auto['every'] === 'year' ? 'selected' : '' ?>>Year</option>
                </select></label>
            <label>On day<select name="billing_day"><?php for ($d = 1; $d <= 28; $d++): ?><option value="<?= $d ?>" <?= $auto['day'] === $d ? 'selected' : '' ?>><?= $d ?></option><?php endfor; ?></select><small>of the month</small></label>
            <label>Start from<input type="month" name="billing_start" value="<?= e($auto['on'] ? '' : date('Y-m')) ?>"><small><?= $auto['on'] ? 'Leave empty to keep going' : 'First month to add' ?></small></label>
        </div>
        <button class="btn btn-primary" type="submit">Save</button>
    </form>
</section>

<section class="card">
    <h2>History</h2>
    <?php if (!$entries): ?>
        <p class="section-copy">Nothing yet. Add the amount to pay, then save each payment when the client pays.</p>
    <?php else: ?>
    <div class="table-wrap"><table class="data-table cp-table">
        <thead><tr><th>Date</th><th>What</th><th>Details</th><th class="num">To pay</th><th class="num">Paid</th><th class="num">Balance</th><th class="el-act-h"></th></tr></thead>
        <tbody>
        <?php foreach ($entries as $en): $isPay = $en['kind'] === 'payment'; ?>
            <tr>
                <td><?= e(date('d-m-Y', strtotime((string) $en['entry_date']))) ?></td>
                <td><?= $isPay ? '<span class="cp-badge cp-b-paid">Payment · ' . e(ClientBilling::METHODS[$en['method']] ?? 'Cash') . '</span>' : '<span class="cp-badge cp-b-unpaid">To pay</span>' . ((int) ($en['is_auto'] ?? 0) === 1 ? ' <span class="cp-m">Auto</span>' : '') ?></td>
                <td dir="auto"><?= e((string) ($en['description'] ?? '')) ?><?php if (!$isPay && $en['due_date']): ?><div class="muted">Pay by <?= e(date('d-m-Y', strtotime((string) $en['due_date']))) ?></div><?php endif; ?></td>
                <td class="num"><?= $isPay ? '' : e($money((float) $en['amount'])) ?></td>
                <td class="num"><?= $isPay ? e($money((float) $en['amount'])) : '' ?></td>
                <td class="num"><b><?= e($money((float) $en['balance'])) ?></b></td>
                <td class="el-act">
                    <form method="post" action="<?= e(url(admin_path('/payments/delete'))) ?>" data-confirm="Remove this line (SAR <?= e($money((float) $en['amount'])) ?>, <?= e(date('d-m-Y', strtotime((string) $en['entry_date']))) ?>)? Only do this if it was written by mistake." data-confirm-danger="1" data-confirm-ok="Remove">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $en['id'] ?>">
                        <button class="el-ibtn el-ibtn-danger" type="submit" title="Remove (written by mistake)" aria-label="Remove">
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/></svg>
                        </button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</section>

<section class="card">
    <div class="cp-mh"><h2>E-mails to this client</h2><a href="<?= e(url(admin_path('/emails/ledger?client=' . $orgId))) ?>">All in the e-mail ledger →</a></div>
    <?php if (!$mails): ?>
        <p class="section-copy">No e-mail sent yet.</p>
    <?php else: ?>
        <ul class="cp-mails">
            <?php foreach ($mails as $m): ?>
                <li>
                    <span class="cp-m-date"><?= e(date('d-m-Y H:i', strtotime((string) $m['created_at']))) ?></span>
                    <a href="<?= e(url(admin_path('/emails/ledger/view?id=' . (int) $m['id']))) ?>" target="_blank" rel="noopener" dir="auto"><?= e((string) $m['subject']) ?></a>
                    <?= (int) $m['sent'] ? '<span class="ad-badge ad-active">Sent</span>' : '<span class="ad-badge ad-blocked">Failed</span>' ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
