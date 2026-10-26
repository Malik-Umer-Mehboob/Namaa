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
<div class="page-head page-head-row">
    <div>
        <h1>Clients</h1>
        <p>Every company using Mash POS on this installation.</p>
    </div>
    <a class="btn btn-primary btn-sm" href="<?= e(url(admin_path('/clients/create'))) ?>">+ New client</a>
</div>

<div class="ad-stats">
    <div class="ad-stat"><small>Clients</small><strong><?= (int) $totals['clients'] ?></strong></div>
    <div class="ad-stat is-good"><small>Active</small><strong><?= (int) $totals['active'] ?></strong></div>
    <a class="ad-stat <?= $totals['pending'] ? 'is-warn' : '' ?>" href="<?= e(url(admin_path()) . '?filter=pending') ?>"><small>Waiting for approval</small><strong><?= (int) $totals['pending'] ?></strong><span>Sign-up approval is <?= $approvalOn ? 'ON' : 'OFF' ?></span></a>
    <div class="ad-stat <?= $totals['blocked'] ? 'is-bad' : '' ?>"><small>Blocked / expired</small><strong><?= (int) $totals['blocked'] ?></strong></div>
    <div class="ad-stat"><small>ZATCA connected</small><strong><?= (int) $totals['zatca_connected'] ?></strong><span><?= (int) $totals['zatca_production'] ?> in production</span></div>
    <div class="ad-stat <?= $totals['waiting'] ? 'is-warn' : '' ?>"><small>Documents waiting for ZATCA</small><strong><?= (int) $totals['waiting'] ?></strong></div>
    <div class="ad-stat"><small>Documents issued this month</small><strong><?= (int) $totals['issued_month'] ?></strong></div>
</div>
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

<section class="card">
    <h2>Recent super admin activity</h2>
    <?php if (!$log): ?>
        <p class="section-copy">Nothing yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Time</th><th>Action</th><th>Client</th><th>Details</th><th>IP</th></tr></thead>
                <tbody>
                <?php foreach ($log as $l): ?>
                    <tr>
                        <td><?= e((string) $l['created_at']) ?></td>
                        <td><?= e(str_replace(['.', '_'], [' · ', ' '], (string) $l['action'])) ?></td>
                        <td dir="auto"><?= e((string) ($l['company_name_en'] ?: ($l['signup_company_name'] ?? ''))) ?></td>
                        <td dir="auto"><?= e((string) $l['details']) ?></td>
                        <td><?= e((string) $l['ip_address']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
