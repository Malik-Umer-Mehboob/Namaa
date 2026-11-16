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

<?php
$svgI = static fn (string $body): string => '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $body . '</svg>';
// Icon and colour per box (same look as the dashboard tiles).
$tileIco = [
    '' => ['t-indigo', $svgI('<circle cx="9" cy="8" r="3"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6"/><path d="M16 11a3 3 0 1 0 0-6M21 20c0-2.6-1.6-4.8-4-5.6"/>')],
    'active' => ['t-green', $svgI('<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>')],
    'renewing' => ['t-indigo', $svgI('<path d="M20 12a8 8 0 1 1-2.3-5.6"/><path d="M20 4v5h-5"/>')],
    'expiring' => ['t-amber', $svgI('<circle cx="12" cy="13" r="8"/><path d="M12 9v4l2 2M9 2h6"/>')],
    'grace' => ['t-amber', $svgI('<path d="M12 3 2 20h20z"/><path d="M12 10v4M12 17h.01"/>')],
    'expired' => ['t-red', $svgI('<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>')],
    'no_end' => ['t-grey', $svgI('<path d="M7 12c0-2 1.5-3.5 3.5-3.5S14 12 14 12s1.5 3.5 3.5 3.5S21 14 21 12s-1.5-3.5-3.5-3.5S14 12 14 12s-1.5 3.5-3.5 3.5S7 14 7 12z"/>')],
];
?>
<div class="db2-tiles ad-subtiles">
    <a href="<?= e($q('')) ?>" class="db2-tile ad-subtile<?= $filter === '' ? ' is-on' : '' ?>"><span class="t-ico <?= $tileIco[''][0] ?>"><?= $tileIco[''][1] ?></span><small>All clients</small><strong><?= (int) $total ?></strong><em>Every company</em></a>
    <?php foreach ($labels as $k => [$l, $cls, $hint]): ?>
        <a href="<?= e($q($k)) ?>" class="db2-tile ad-subtile<?= $filter === $k ? ' is-on' : '' ?>"><span class="t-ico <?= $tileIco[$k][0] ?>"><?= $tileIco[$k][1] ?></span><small><?= e($l) ?></small><strong><?= (int) ($counts[$k] ?? 0) ?></strong><em><?= e($hint) ?></em></a>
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
    .ad-badge.ad-renew { background: #eef0ff; color: #4f46e5; } .ad-badge.ad-warn { background: #fffaeb; color: #b54708; } .ad-badge.ad-muted { background: #f2f4f7; color: #475467; }
    .ad-err { margin-top: 3px; font-size: 11.5px; color: #b42318; }
</style>
