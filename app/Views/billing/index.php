<?php
/** @var array $organization */
/** @var array $plans */
/** @var array|null $current */
/** @var int|null $daysLeft */
/** @var array $history */
/** @var string $period */
/** @var string $chosen */
/** @var bool $configured */
/** @var int $graceDays */

use App\Core\I18n;
use App\Models\Billing;

$pageClass = 'is-wide';
$isAr = I18n::isArabic();
$org = $organization;
$ends = (string) ($org['subscription_ends_at'] ?? '');
$inGrace = $daysLeft !== null && $daysLeft < 0 && $daysLeft >= -$graceDays;
$expired = $daysLeft !== null && $daysLeft < -$graceDays;
$autoRenew = (int) ($org['auto_renew'] ?? 1) === 1;
$hasCard = !empty($org['card_last4']);
$status = $expired ? ['Expired', 'is-red'] : ($inGrace ? ['Grace period', 'is-amber'] : ($current ? ['Active', 'is-active'] : ($daysLeft === null ? ['Active', 'is-active'] : ['Free trial', 'is-amber'])));
?>
<div class="cr-head">
    <h1>Subscription</h1>
    <p>Your plan, saved card and automatic renewal. Payments by mada, Visa or Mastercard through Moyasar; prices include 15% VAT.</p>
</div>

<?php if ($expired): ?>
    <div class="wf-alert bl-alert">Your subscription has ended, so the software is locked. Your data is safe and kept. Choose a plan below to continue.</div>
<?php elseif ($inGrace): ?>
    <div class="wf-alert bl-alert">Your plan ended on <?= e($ends) ?>. You can keep working for <?= (int) ($graceDays + $daysLeft + 1) ?> more day(s); renew now to avoid interruption.</div>
<?php endif; ?>

<div class="bl-top">
    <section class="ct-card bl-box">
        <small>Status</small>
        <strong><span class="cr-pill <?= e($status[1]) ?>"><?= e($status[0]) ?></span></strong>
        <span><?= $current ? e($isAr ? $current['name_ar'] : $current['name_en']) . ' · ' . e(ucfirst((string) ($org['plan_period'] ?? ''))) : 'No paid plan yet' ?></span>
    </section>
    <section class="ct-card bl-box">
        <small><?= $autoRenew && $hasCard ? 'Renews on' : 'Valid until' ?></small>
        <strong><?= $ends !== '' ? e($ends) : '—' ?></strong>
        <span><?= $daysLeft === null ? 'No end date' : ($daysLeft >= 0 ? $daysLeft . ' days left' : 'Ended') ?></span>
    </section>
    <section class="ct-card bl-box">
        <small>Saved card</small>
        <strong><?= $hasCard ? e(strtoupper((string) $org['card_brand'])) . ' •••• ' . e((string) $org['card_last4']) : 'No card yet' ?></strong>
        <span>
            <?php if ($hasCard && $configured): ?>
                <a href="<?= e(url('/billing/card')) ?>" class="bl-link">Change card</a>
                <form method="post" action="<?= e(url('/billing/stop')) ?>" class="bl-inline" onsubmit="return confirm('Remove this card? Automatic renewal stops and the account is locked after today until you add a card and pay again. Your data is kept.');">
                    <?= csrf_field() ?><input type="hidden" name="what" value="card">
                    <button type="submit" class="bl-link bl-danger">Remove card</button>
                </form>
            <?php elseif ($hasCard): ?>
                <form method="post" action="<?= e(url('/billing/stop')) ?>" class="bl-inline" onsubmit="return confirm('Remove this card? The account is locked after today. Your data is kept.');">
                    <?= csrf_field() ?><input type="hidden" name="what" value="card">
                    <button type="submit" class="bl-link bl-danger">Remove card</button>
                </form>
            <?php else: ?>
                Saved when you pay for a plan
            <?php endif; ?>
        </span>
    </section>
    <section class="ct-card bl-box">
        <small>Automatic renewal</small>
        <form method="post" action="<?= e(url('/billing/auto-renew')) ?>" class="bl-switch-form">
            <?= csrf_field() ?>
            <input type="hidden" name="on" value="<?= $autoRenew ? '0' : '1' ?>">
            <button type="submit" class="bl-switch <?= $autoRenew ? 'is-on' : '' ?>" role="switch" aria-checked="<?= $autoRenew ? 'true' : 'false' ?>">
                <span class="bl-knob"></span>
            </button>
            <strong><?= $autoRenew ? 'On' : 'Off' ?></strong>
        </form>
        <span><?= $autoRenew ? 'Your card is charged at the end of each period.' : 'Your plan stops at its end date.' ?></span>
    </section>
</div>

<?php if (!$configured): ?>
    <div class="wf-alert">Online payment is not set up yet (Moyasar keys missing in .env). Plans are shown, but paying is disabled.</div>
<?php endif; ?>

<form method="post" action="<?= e(url('/billing/checkout')) ?>" class="ct-card cr-section" data-bl-form>
    <?= csrf_field() ?>
    <header class="ct-card-head">
        <h2><?= $current ? 'Change or renew your plan' : 'Choose a plan' ?></h2>
        <nav class="wf-seg cr-seg" aria-label="Billing period">
            <a href="<?= e(url('/billing?period=monthly')) ?>" class="<?= $period === 'monthly' ? 'is-on' : '' ?>">Monthly</a>
            <a href="<?= e(url('/billing?period=yearly')) ?>" class="<?= $period === 'yearly' ? 'is-on' : '' ?>">Yearly</a>
        </nav>
    </header>
    <input type="hidden" name="period" value="<?= e($period) ?>">
    <div class="bl-plans">
        <?php foreach ($plans as $p): ?>
            <?php $isChosen = $chosen !== '' ? $chosen === $p['code'] : ($current ? (int) $current['id'] === (int) $p['id'] : (int) $p['is_featured'] === 1); ?>
            <article class="bl-plan<?= $isChosen ? ' is-chosen' : '' ?>">
                <h3><?= e($isAr ? $p['name_ar'] : $p['name_en']) ?><?php if ($current && (int) $current['id'] === (int) $p['id']): ?> <span class="cr-pill is-active">Current plan</span><?php endif; ?></h3>
                <p class="bl-price"><span class="riyal">&#x20C1;</span> <b><?= e(fmt_money(Billing::price($p, $period))) ?></b> <small><?= $period === 'yearly' ? '/ year' : '/ month' ?></small></p>
                <ul><?php foreach (Billing::features($p, $isAr) as $f): ?><li dir="auto"><?= e($f) ?></li><?php endforeach; ?></ul>
                <button class="btn <?= $isChosen ? 'btn-primary' : 'btn-secondary' ?> bl-pay" type="submit" name="plan" value="<?= e((string) $p['code']) ?>" <?= $configured ? '' : 'disabled' ?>>
                    <?= $current && (int) $current['id'] === (int) $p['id'] ? 'Renew' : 'Subscribe' ?> · <span class="riyal">&#x20C1;</span> <?= e(fmt_money(Billing::price($p, $period))) ?>
                </button>
            </article>
        <?php endforeach; ?>
    </div>
    <div class="bl-agree">
        <?php $agreeName = 'agree'; $agreeChecked = !empty($org['terms_accepted_at']); include VIEW_PATH . '/partials/agreement.php'; ?>
    </div>
    <p class="wf-doc-note bl-note">Your card is saved securely by Moyasar for automatic renewal; Namaa never sees the card number. Paying before the end date adds the new period after the current one.</p>
</form>

<?php if ($current && !$expired): ?>
<section class="ct-card cr-section bl-stop">
    <div>
        <h2>Stop subscription</h2>
        <p>Stops automatic renewal and locks the account after today. Nothing is deleted: subscribe again with a card at any time and continue where you left off.</p>
    </div>
    <form method="post" action="<?= e(url('/billing/stop')) ?>" onsubmit="return confirm('Stop the subscription? The account is locked after today until you subscribe again. Your data is kept.');">
        <?= csrf_field() ?><input type="hidden" name="what" value="subscription">
        <button type="submit" class="btn btn-danger btn-sm">Stop subscription</button>
    </form>
</section>
<?php endif; ?>

<section class="ct-card cr-section">
    <header class="ct-card-head"><h2>Payments</h2></header>
    <?php $rows = array_values(array_filter($history, static fn ($h) => $h['status'] !== 'initiated')); ?>
    <?php if (!$rows): ?>
        <p class="ct-empty">No payments yet.</p>
    <?php else: ?>
        <div class="wf-table-wrap">
            <table class="wf-table">
                <thead><tr><th>Date</th><th>Type</th><th>Plan</th><th>Period</th><th>Card</th><th class="num">Amount</th><th>Status</th><th class="col-actions"></th></tr></thead>
                <tbody>
                <?php foreach ($rows as $h): ?>
                    <?php $kind = ['renewal' => 'Automatic renewal', 'card_update' => 'Card check (refunded)'][$h['purpose'] ?? ''] ?? 'Payment'; ?>
                    <tr>
                        <td><?= e(substr((string) ($h['paid_at'] ?? $h['updated_at']), 0, 16)) ?></td>
                        <td><?= e($kind) ?></td>
                        <td><?= e((string) $h['name_en']) ?></td>
                        <td><?= e($h['period_start'] ? $h['period_start'] . ' → ' . $h['period_end'] : '—') ?></td>
                        <td><?= $h['card_brand'] ? e(strtoupper((string) $h['card_brand'])) . ' •••• ' . e((string) $h['card_last4']) : '—' ?></td>
                        <td class="num wf-amount"><span class="riyal">&#x20C1;</span> <?= e(fmt_money($h['amount'])) ?></td>
                        <td><span class="cr-pill <?= $h['status'] === 'paid' ? 'is-active' : 'is-red' ?>"><?= $h['status'] === 'paid' ? 'Paid' : 'Failed' ?></span><?php if ($h['status'] !== 'paid' && $h['message']): ?><div class="wf-sub"><?= e((string) $h['message']) ?></div><?php endif; ?></td>
                        <td class="col-actions"><?php if ($h['status'] === 'paid' && ($h['purpose'] ?? '') !== 'card_update'): ?><a class="cr-btn" href="<?= e(url('/billing/receipt?id=' . (int) $h['id'])) ?>" target="_blank" rel="noopener">Receipt</a><?php endif; ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<script>
  // The agreement must be ticked before a plan button sends the form.
  document.querySelector('[data-bl-form]')?.addEventListener('submit', function (e) {
    var box = this.querySelector('input[name="agree"]');
    if (box && !box.checked) { e.preventDefault(); box.closest('.agree-box').classList.add('is-missing'); box.focus(); }
  });
</script>
