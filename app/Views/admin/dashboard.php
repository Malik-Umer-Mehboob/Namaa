<?php
/** @var array $totals */
/** @var array $clients */
/** @var int $total */
/** @var int $page */
/** @var int $pages */
/** @var string $search */
/** @var array $log */

use App\Models\AdminClients;

$q = static fn (array $extra) => url(admin_path()) . '?' . http_build_query(array_filter(['q' => $search, 'filter' => $filter ?? ''] + $extra, static fn ($v) => $v !== '' && $v !== null));
$zLabel = ['new' => 'Not connected', 'keys_ready' => 'Key ready', 'compliance_csid' => 'Compliance cert', 'compliance_passed' => 'Checks passed', 'connected' => 'Connected'];
?>
<?php
/** @var array $revenue */
/** @var array $subCounts */
$rv = $revenue;
$money = static fn (float $v): string => fmt_money($v);
$svgI = static fn (string $body): string => '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $body . '</svg>';
$ico = [
    'rev' => $svgI('<rect x="3" y="7" width="18" height="11" rx="2"/><circle cx="12" cy="12.5" r="2.5"/><path d="M6 10v5M18 10v5"/>'),
    'month' => $svgI('<rect x="4" y="5" width="16" height="16" rx="2"/><path d="M8 3v4M16 3v4M4 10h16"/>'),
    'mrr' => $svgI('<path d="M20 12a8 8 0 1 1-2.3-5.6"/><path d="M20 4v5h-5"/>'),
    'clients' => $svgI('<circle cx="9" cy="8" r="3"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6"/><path d="M16 11a3 3 0 1 0 0-6M21 20c0-2.6-1.6-4.8-4-5.6"/>'),
    'card' => $svgI('<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18M7 15h3"/>'),
    'zatca' => $svgI('<path d="M12 3l8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7z"/><path d="m9 12 2 2 4-4"/>'),
];
$active = (int) ($subCounts['active'] ?? 0) + (int) ($subCounts['renewing'] ?? 0) + (int) ($subCounts['no_end'] ?? 0);
$soon = (int) ($subCounts['expiring'] ?? 0) + (int) ($subCounts['grace'] ?? 0);
$exp = (int) ($subCounts['expired'] ?? 0);
$allC = max(1, $active + $soon + $exp);
$ring = static function (float $r, float $share, string $cls): string {
    $c = 2 * M_PI * $r;
    return '<circle cx="80" cy="80" r="' . $r . '" class="ring-bg"/><circle cx="80" cy="80" r="' . $r . '" class="' . $cls . '" stroke-dasharray="' . round($c * $share, 2) . ' ' . round($c, 2) . '" transform="rotate(-90 80 80)"/>';
};
$diff = $rv['lastMonth']['t'] > 0 ? round(($rv['month']['t'] - $rv['lastMonth']['t']) * 100 / $rv['lastMonth']['t']) : null;
?>
<div class="db2-head">
    <div>
        <h1>Dashboard</h1>
        <p class="db2-date"><span><?= e(date('l, F j, Y')) ?></span><span class="db2-dot">·</span><span>Revenue, payments and every company using Namaa</span></p>
    </div>
    <a class="btn btn-primary btn-sm" href="<?= e(url(admin_path('/clients/create'))) ?>">+ New client</a>
</div>

<div class="db2-split">
    <div class="db2-tiles">
        <article class="db2-tile"><span class="t-ico t-green"><?= $ico['rev'] ?></span><small>Total revenue</small><strong><?= riyal() ?> <?= e($money($rv['all']['t'])) ?></strong><em><?= (int) $rv['all']['n'] ?> payments · <?= (int) $rv['payingClients'] ?> paying clients</em></article>
        <article class="db2-tile"><span class="t-ico t-indigo"><?= $ico['month'] ?></span><small>This month</small><strong><?= riyal() ?> <?= e($money($rv['month']['t'])) ?></strong><em><?= (int) $rv['month']['n'] ?> payments<?= $diff !== null ? ' · ' . ($diff >= 0 ? '+' : '') . $diff . '% vs last month' : '' ?></em></article>
        <article class="db2-tile"><span class="t-ico t-indigo"><?= $ico['mrr'] ?></span><small>Monthly recurring</small><strong><?= riyal() ?> <?= e($money($rv['mrr'])) ?></strong><em>Running plans per month</em></article>
        <article class="db2-tile"><span class="t-ico t-indigo"><?= $ico['clients'] ?></span><small>Clients</small><strong><?= (int) $totals['clients'] ?></strong><em><?= (int) $totals['active'] ?> active · <?= (int) $totals['pending'] ?> waiting approval</em></article>
        <article class="db2-tile"><span class="t-ico t-green"><?= $ico['card'] ?></span><small>Saved cards</small><strong><?= (int) $rv['cards'] ?></strong><em><?= $rv['failed'] ? (int) $rv['failed'] . ' renewal failed' : 'No failed renewals' ?></em></article>
        <article class="db2-tile"><span class="t-ico t-indigo"><?= $ico['zatca'] ?></span><small>ZATCA connected</small><strong><?= (int) $totals['zatca_connected'] ?></strong><em><?= (int) $totals['zatca_production'] ?> production · <?= (int) $totals['waiting'] ?> docs waiting</em></article>
    </div>
    <aside class="db2-card db2-me">
        <header><h2>Today</h2><span class="db2-muted"><?= e(date('M j')) ?></span></header>
        <div class="db2-me-nums">
            <div><strong><?= (int) $rv['today']['n'] ?></strong><span>Payments</span></div>
            <div><strong class="db2-sm-num"><?= riyal() ?> <?= e($money($rv['today']['t'])) ?></strong><span>Received</span></div>
        </div>
        <div class="db2-me-nums">
            <div><strong><?= (int) $rv['renewSoon']['n'] ?></strong><span>Renew in 7 days</span></div>
            <div><strong class="db2-sm-num"><?= riyal() ?> <?= e($money($rv['renewSoon']['t'])) ?></strong><span>Expected</span></div>
        </div>
        <div class="db2-quick">
            <a href="<?= e(url(admin_path('/subscriptions'))) ?>"><?= $ico['card'] ?>Subscriptions &amp; cards</a>
            <a href="<?= e(url(admin_path('/plans'))) ?>"><?= $ico['rev'] ?>All payments &amp; plans</a>
        </div>
    </aside>
</div>

<?php if (!empty($cash)): ?>
<section class="db2-card cp-dash">
    <header><h2>Client payments</h2><span class="db2-muted">Cash and bank, kept by you</span><a class="cp-dash-link" href="<?= e(url(admin_path('/payments'))) ?>">Open client payments →</a></header>
    <div class="cp-tiles cp-tiles-dash">
        <a class="cp-tile cp-red" href="<?= e(url(admin_path('/payments?status=unpaid'))) ?>"><small>Unpaid clients</small><strong><?= (int) $cash['unpaid'] ?></strong><em><?= riyal() ?> <?= e($money($cash['outstanding'])) ?> to receive</em></a>
        <a class="cp-tile cp-amber" href="<?= e(url(admin_path('/payments?status=overdue'))) ?>"><small>Overdue</small><strong><?= (int) $cash['overdue'] ?></strong><em>Due date passed</em></a>
        <a class="cp-tile cp-green" href="<?= e(url(admin_path('/payments?status=paid'))) ?>"><small>Paid clients</small><strong><?= (int) $cash['paid'] ?></strong><em>Nothing left to pay</em></a>
        <div class="cp-tile cp-blue"><small>Received this month</small><strong><?= riyal() ?> <?= e($money($cash['monthCash'] + $cash['monthBank'] + $cash['monthOther'])) ?></strong><em>Cash <?= e($money($cash['monthCash'])) ?> · Bank <?= e($money($cash['monthBank'])) ?></em></div>
    </div>
</section>
<?php endif; ?>

<div class="db2-row db2-row-top">
    <section class="db2-card db2-perf">
        <header><h2>Revenue</h2><span class="db2-muted">Payments received · last 12 months</span><strong class="db2-perf-total"><?= riyal() ?> <?= e($money(array_sum($rv['months']))) ?></strong></header>
        <?php $chartMonths = $rv['months']; $chartId = 'adRev'; include VIEW_PATH . '/partials/line_chart.php'; ?>
    </section>
    <section class="db2-card db2-status">
        <header><h2>Subscriptions</h2><span class="db2-muted">All clients</span></header>
        <div class="db2-rings">
            <svg viewBox="0 0 160 160" width="170" height="170" role="img" aria-label="Clients by subscription">
                <?= $ring(66, $active / $allC, 'ring-paid') ?>
                <?= $ring(48, $soon / $allC, 'ring-all') ?>
                <?= $ring(30, $exp / $allC, 'ring-unpaid') ?>
            </svg>
            <ul class="db2-legend">
                <li><i class="lg-paid"></i><span>Active</span><b><?= $active ?></b></li>
                <li><i class="lg-all"></i><span>Ending soon</span><b><?= $soon ?></b></li>
                <li><i class="lg-unpaid"></i><span>Expired</span><b><?= $exp ?></b></li>
            </ul>
        </div>
    </section>
</div>

<section class="db2-card ad-pay">
    <header><h2>Latest payments</h2><span class="db2-muted">With card details</span><a class="ad-more" href="<?= e(url(admin_path('/plans'))) ?>">See all →</a></header>
    <?php if (!$rv['recent']): ?>
        <p class="db2-empty">No payments yet. They appear here as soon as a client pays by card.</p>
    <?php else: ?>
        <table class="db2-table">
            <thead><tr><th>Date</th><th>Client</th><th>Plan</th><th>Type</th><th>Card</th><th>Moyasar ID</th><th class="num">Amount</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($rv['recent'] as $p): ?>
                <?php $kind = ['renewal' => 'Auto renewal', 'card_update' => 'Card check'][$p['purpose'] ?? ''] ?? 'Payment'; ?>
                <tr>
                    <td><?= e(substr((string) ($p['paid_at'] ?? $p['updated_at']), 0, 16)) ?></td>
                    <td><a href="<?= e(url(admin_path('/clients/view?id=' . (int) $p['organization_id']))) ?>"><?= e((string) ($p['company_name_en'] ?: $p['signup_company_name'])) ?></a></td>
                    <td><?= e((string) $p['plan_name']) ?> · <?= e(ucfirst((string) $p['period'])) ?></td>
                    <td><?= e($kind) ?></td>
                    <td><?= $p['card_brand'] ? '<span class="ad-cardchip">' . e(strtoupper((string) $p['card_brand'])) . '</span> •••• ' . e((string) $p['card_last4']) : '—' ?></td>
                    <td><code class="ad-code-sm"><?= e((string) ($p['provider_payment_id'] ?? '—')) ?></code></td>
                    <td class="num"><?= riyal() ?> <?= e($money((float) $p['amount'])) ?><?= $p['refunded_at'] ? '<div class="muted">refunded</div>' : '' ?></td>
                    <td><span class="ad-badge <?= $p['status'] === 'paid' ? 'ad-active' : 'ad-blocked' ?>"><?= $p['status'] === 'paid' ? 'Paid' : 'Failed' ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<h2 class="ad-sec-title">Clients</h2>
<?php if (empty($retryLastRun) || (time() - strtotime((string) $retryLastRun)) > 1800): ?>
    <p class="ad-alert">The ZATCA retry job has <?= empty($retryLastRun) ? 'never run' : 'not run since ' . e((string) $retryLastRun) ?>. Schedule <code>cron/zatca_retry.php</code> every 10–15 minutes.</p>
<?php endif; ?>

<section class="card">
    <form class="toolbar" method="get" action="<?= e(url(admin_path())) ?>">
        <select name="filter" aria-label="Show">
            <option value="">All clients</option>
            <option value="pending" <?= ($filter ?? '') === 'pending' ? 'selected' : '' ?>>Waiting for approval</option>
        </select>
        <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search company, VAT or e-mail" aria-label="Search clients">
        <button class="btn btn-secondary btn-sm" type="submit">Search</button>
        <?php if ($search !== ''): ?><a class="btn btn-ghost btn-sm" href="<?= e(url(admin_path())) ?>">Reset</a><?php endif; ?>
    </form>

    <?php if (!$clients): ?>
        <div class="empty-state"><strong><?= $search !== '' ? 'No client matches.' : 'No clients yet.' ?></strong><p>Create the first one with “New client”.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table ad-table">
                <thead>
                    <tr>
                        <th>Company</th>
                        <th>Owner</th>
                        <th class="num">Users</th>
                        <th class="num">Issued docs</th>
                        <th>Last sign-in</th>
                        <th>Account</th>
                        <th>ZATCA</th>
                        <th class="col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($clients as $c): ?>
                    <?php
                    $state = AdminClients::state($c);
                    [$zEnv, $zStatus] = array_pad(explode('|', (string) ($c['zatca'] ?? '')), 2, '');
                    ?>
                    <tr>
                        <td>
                            <a href="<?= e(url(admin_path('/clients/view?id=') . (int) $c['id'])) ?>"><strong dir="auto"><?= e(AdminClients::name($c)) ?></strong></a>
                            <div class="muted">VAT <?= e((string) ($c['vat_number'] ?: '—')) ?></div>
                            <?php if (\App\Services\Tenancy::enabled() && !empty($c['subdomain'])): ?><div class="muted" dir="ltr">🌐 <?= e((string) $c['subdomain']) ?>.<?= e(\App\Services\Tenancy::mainHost()) ?></div><?php endif; ?>
                        </td>
                        <td><?= e((string) ($c['owner_name'] ?? '')) ?><div class="muted"><?= e((string) ($c['owner_email'] ?? '')) ?></div></td>
                        <td class="num"><?= (int) $c['users_count'] ?></td>
                        <td class="num"><?= (int) $c['issued_count'] ?></td>
                        <td><?= e((string) ($c['last_login'] ?: '—')) ?></td>
                        <td>
                            <span class="ad-badge ad-<?= e($state) ?>"><?= e(ucfirst($state)) ?></span>
                            <?php if (!empty($c['subscription_ends_at'])): ?><div class="muted">until <?= e((string) $c['subscription_ends_at']) ?></div><?php endif; ?>
                        </td>
                        <td>
                            <?php if ($zStatus === ''): ?>
                                <span class="muted">Not set up</span>
                            <?php else: ?>
                                <span class="ad-badge <?= $zStatus === 'connected' ? 'ad-active' : 'ad-pending' ?>"><?= e($zLabel[$zStatus] ?? $zStatus) ?></span>
                                <div class="muted"><?= e(ucfirst($zEnv)) ?><?= (int) $c['zatca_waiting'] > 0 ? ' · ' . (int) $c['zatca_waiting'] . ' waiting' : '' ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="col-actions">
                            <?php if ($state === 'pending'): ?>
                                <form method="post" action="<?= e(url(admin_path('/clients/approval'))) ?>" style="display:inline">
                                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><input type="hidden" name="back" value="list">
                                    <button class="btn btn-primary btn-sm" type="submit" name="decision" value="approve">✓ Approve</button>
                                </form>
                                <form method="post" action="<?= e(url(admin_path('/clients/approval'))) ?>" style="display:inline" onsubmit="return confirm('Reject this company? It will not be able to sign in.');">
                                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><input type="hidden" name="back" value="list">
                                    <button class="btn btn-danger btn-sm" type="submit" name="decision" value="reject">Reject</button>
                                </form>
                            <?php endif; ?>
                            <a class="btn btn-secondary btn-sm" href="<?= e(url(admin_path('/clients/view?id=') . (int) $c['id'])) ?>">Open</a>
                            <a class="btn btn-ghost btn-sm" href="<?= e(url(admin_path('/clients/zatca?org=') . (int) $c['id'])) ?>">ZATCA</a>
                            <?php $bcId = (int) $c['id']; $bcActive = (int) ($c['is_active'] ?? 1) === 1; $bcBack = '/'; include VIEW_PATH . '/admin/_block_btns.php'; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($pages > 1): ?>
            <nav class="pagination" aria-label="Pagination">
                <?php if ($page > 1): ?><a class="btn btn-secondary btn-sm" href="<?= e($q(['page' => $page - 1])) ?>">← Previous</a><?php endif; ?>
                <span>Page <?= (int) $page ?> of <?= (int) $pages ?></span>
                <?php if ($page < $pages): ?><a class="btn btn-secondary btn-sm" href="<?= e($q(['page' => $page + 1])) ?>">Next →</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php // The super admin activity list was removed (it is still recorded for safety). ?>
