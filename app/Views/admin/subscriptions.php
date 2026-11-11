<?php
/** @var array $rows */
/** @var array $counts */
/** @var int $total */
/** @var string $filter */
/** @var int $graceDays */

$labels = [
    'active' => ['Active', 'ad-active', 'More than 7 days left'],
    'renewing' => ['Renews soon', 'ad-renew', 'Ends within 7 days · card will be charged'],
    'expiring' => ['Expiring soon', 'ad-warn', 'Ends within 7 days · no automatic renewal'],
    'grace' => ['Grace period', 'ad-warn', 'Ended, still working for ' . $graceDays . ' days'],
    'expired' => ['Expired', 'ad-blocked', 'Locked · data kept'],
    'no_end' => ['No end date', 'ad-muted', 'Free / set by super admin'],
];
$q = static fn (string $s): string => url(admin_path('/subscriptions')) . ($s !== '' ? '?status=' . $s : '');
?>
<div class="page-head">
    <div>
        <h1>Subscriptions</h1>
        <p>Which plan each client bought, since when they pay, when it renews or ends, and their card.</p>
    </div>
</div>

<div class="ad-subcards">
    <a href="<?= e($q('')) ?>" class="ad-subcard<?= $filter === '' ? ' is-on' : '' ?>"><small>All clients</small><strong><?= (int) $total ?></strong></a>
    <?php foreach ($labels as $k => [$l, $cls, $hint]): ?>
        <a href="<?= e($q($k)) ?>" class="ad-subcard <?= e($cls) ?><?= $filter === $k ? ' is-on' : '' ?>"><small><?= e($l) ?></small><strong><?= (int) ($counts[$k] ?? 0) ?></strong><span><?= e($hint) ?></span></a>
    <?php endforeach; ?>
</div>

<section class="card">
    <?php if (!$rows): ?>
        <p class="muted">No clients here.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Client</th><th>Plan</th><th>Paying since</th><th>Months</th><th>Paid</th><th>Ends / renews</th><th>Auto renewal</th><th>Card</th><th>Status</th><th>Account</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <?php [$l, $cls] = $labels[$r['status']]; $name = trim((string) $r['company_name_en']) ?: (string) $r['signup_company_name']; ?>
                    <tr>
                        <td><a href="<?= e(url(admin_path('/clients/view?id=' . (int) $r['id']))) ?>"><?= e($name) ?></a><?php if (!empty($r['company_name_ar'])): ?><div class="muted" dir="rtl"><?= e((string) $r['company_name_ar']) ?></div><?php endif; ?></td>
                        <td><?= $r['plan_name'] ? e((string) $r['plan_name']) . ' · ' . e(ucfirst((string) $r['plan_period'])) : '<span class="muted">Trial / none</span>' ?></td>
                        <td><?= $r['subscription_started_at'] ? e((string) $r['subscription_started_at']) : '—' ?></td>
                        <td><?= (int) $r['months_paying'] ?: '—' ?></td>
                        <td><?= (int) $r['paid_count'] ?> × · SAR <?= e(fmt_money($r['paid_total'])) ?><?php if ($r['last_paid']): ?><div class="muted">last <?= e(substr((string) $r['last_paid'], 0, 10)) ?></div><?php endif; ?></td>
                        <td><?= $r['subscription_ends_at'] ? e((string) $r['subscription_ends_at']) : '—' ?><?php if ($r['days_left'] !== null): ?><div class="muted"><?= $r['days_left'] >= 0 ? (int) $r['days_left'] . ' days left' : abs((int) $r['days_left']) . ' days ago' ?></div><?php endif; ?></td>
                        <td><?= (int) $r['auto_renew'] === 1 ? '<span class="ad-badge ad-active">On</span>' : '<span class="ad-badge ad-muted">Off</span>' ?><?php if ($r['renew_last_error']): ?><div class="ad-err" title="<?= e((string) $r['renew_last_error']) ?>">Last try failed (<?= (int) $r['renew_attempts'] ?>×)</div><?php endif; ?></td>
                        <td><?= $r['card_last4'] ? e(strtoupper((string) $r['card_brand'])) . ' •••• ' . e((string) $r['card_last4']) : '<span class="muted">—</span>' ?></td>
                        <td><span class="ad-badge <?= e($cls) ?>"><?= e($l) ?></span><?php if ((int) $r['is_active'] !== 1): ?><div><span class="ad-badge ad-blocked">Blocked</span></div><?php endif; ?></td>
                        <td><?php $bcId = (int) $r['id']; $bcActive = (int) $r['is_active'] === 1; $bcBack = '/subscriptions'; include VIEW_PATH . '/admin/_block_btns.php'; ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<style>
    .ad-subcards { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
    .ad-subcard { display: grid; gap: 2px; padding: 14px 16px; background: #fff; border: 1px solid var(--wf-border); border-radius: 12px; text-decoration: none; color: var(--wf-text); position: relative; transition: border-color 150ms ease, box-shadow 150ms ease; }
    .ad-subcard::before { content: ""; position: absolute; left: 0; top: 12px; bottom: 12px; width: 3px; border-radius: 0 3px 3px 0; background: var(--wf-primary); }
    .ad-subcard.ad-active::before { background: #12b76a; } .ad-subcard.ad-renew::before { background: #6366f1; } .ad-subcard.ad-warn::before { background: #f79009; } .ad-subcard.ad-blocked::before { background: #f04438; } .ad-subcard.ad-muted::before { background: #98a2b3; }
    .ad-subcard small { font-size: 12.5px; color: var(--wf-muted); }
    .ad-subcard strong { font-size: 22px; font-weight: 600; }
    .ad-subcard span { font-size: 11.5px; color: #98a2b3; }
    .ad-subcard:hover { border-color: #c9cdfa; }
    .ad-subcard.is-on { border-color: var(--wf-primary); box-shadow: 0 0 0 3px rgba(79, 70, 229, .1); }
    .ad-badge.ad-renew { background: #eef0ff; color: #4f46e5; } .ad-badge.ad-warn { background: #fffaeb; color: #b54708; } .ad-badge.ad-muted { background: #f2f4f7; color: #475467; }
    .ad-err { margin-top: 3px; font-size: 11.5px; color: #b42318; }
    @media (max-width: 1300px) { .ad-subcards { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
</style>
