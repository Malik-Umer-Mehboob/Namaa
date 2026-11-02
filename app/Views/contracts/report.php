<?php
/** @var array $totals */
/** @var array $byCustomer */
/** @var array $rows */
/** @var int $total */
/** @var int $page */
/** @var int $pages */
/** @var string $filter */
/** @var string $search */
/** @var string $customer */

use App\Core\Icon;
use App\Models\Contract;

$q = static function (array $extra) use ($filter, $search, $customer): string {
    $p = array_filter(array_merge(['show' => $filter === 'all' ? '' : $filter, 'q' => $search, 'customer' => $customer], $extra), static fn ($v) => $v !== '' && $v !== null);
    return url('/contracts/report') . ($p ? '?' . http_build_query($p) : '');
};
$statusLabel = ['active' => 'Active', 'expiring' => 'Ending soon', 'expired' => 'Expired', 'renewed' => 'Renewed'];
$pageClass = 'is-wide';
$topActions = '<a class="btn btn-primary" href="' . e(url('/contracts/create')) . '">Create contract</a>';
?>
<script src="<?= e(asset('js/pdf-download.js')) ?>" defer></script>

<div class="cr-head">
    <h1>Contract Expiry Report</h1>
    <p>Contracts ending soon, expired contracts, and how many contracts each company has.</p>
</div>

<div class="cr-cards">
    <a class="cr-card is-red" href="<?= e($q(['show' => 'expiring', 'page' => ''])) ?>">
        <small>Ending in the next 30 days</small>
        <strong><?= (int) $totals['next30'] ?></strong><span>Contracts</span>
    </a>
    <a class="cr-card is-amber" href="<?= e($q(['show' => 'active', 'page' => ''])) ?>">
        <small>Ending in the next 90 days</small>
        <strong><?= (int) $totals['next90'] ?></strong><span>Contracts</span>
    </a>
    <a class="cr-card is-grey" href="<?= e($q(['show' => 'expired', 'page' => ''])) ?>">
        <small>Already expired (this year)</small>
        <strong><?= (int) $totals['expired_year'] ?></strong><span>Contracts · <?= (int) $totals['expired'] ?> in total</span>
    </a>
    <a class="cr-card is-green" href="<?= e($q(['show' => 'active', 'page' => ''])) ?>">
        <small>Active</small>
        <strong><?= (int) $totals['active'] ?></strong><span>Contracts · <?= (int) $totals['renewed'] ?> renewed</span>
    </a>
</div>

<section class="ct-card cr-section">
    <header class="ct-card-head"><h2>Contracts by company</h2><span class="ct-badge"><?= count($byCustomer) ?></span></header>
    <?php if (!$byCustomer): ?>
        <p class="ct-empty">No contracts yet.</p>
    <?php else: ?>
        <div class="wf-table-wrap">
            <table class="wf-table">
                <thead><tr><th>Company</th><th class="num">Contracts</th><th class="num">Active</th><th class="num">Ending soon</th><th class="num">Expired</th><th>Latest end date</th><th>Contact</th><th class="col-actions"></th></tr></thead>
                <tbody>
                <?php foreach ($byCustomer as $b): ?>
                    <tr<?= $customer === (string) $b['customer_name'] ? ' class="is-picked"' : '' ?>>
                        <td class="wf-name" dir="auto"><strong><?= e((string) $b['customer_name']) ?></strong></td>
                        <td class="num"><strong><?= (int) $b['total'] ?></strong></td>
                        <td class="num"><?= (int) $b['active'] ?></td>
                        <td class="num"><?= (int) $b['expiring'] > 0 ? '<span class="cr-pill is-amber">' . (int) $b['expiring'] . '</span>' : '0' ?></td>
                        <td class="num"><?= (int) $b['expired'] > 0 ? '<span class="cr-pill is-red">' . (int) $b['expired'] . '</span>' : '0' ?></td>
                        <td><?= e((string) $b['last_end']) ?></td>
                        <td dir="ltr"><?= $b['phone'] ? e((string) $b['phone']) : '<span class="wf-muted">—</span>' ?></td>
                        <td class="col-actions"><a class="btn btn-secondary btn-sm" href="<?= e($q(['customer' => (string) $b['customer_name'], 'show' => '', 'page' => ''])) ?>">Show contracts</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="ct-card cr-section" id="list">
    <header class="ct-card-head">
        <h2>Detailed expiry list<?= $customer !== '' ? ' · <span dir="auto">' . e($customer) . '</span>' : '' ?></h2>
        <?php if ($customer !== ''): ?><a class="btn btn-ghost btn-sm" href="<?= e($q(['customer' => '', 'page' => ''])) ?>">All companies</a><?php endif; ?>
    </header>
    <form class="cr-tools" method="get" action="<?= e(url('/contracts/report')) ?>#list">
        <span class="cr-show">Show:</span>
        <nav class="wf-seg cr-seg" aria-label="Filter">
            <?php foreach (['all' => 'All', 'active' => 'Active', 'expiring' => 'Ending soon', 'expired' => 'Expired', 'renewed' => 'Renewed'] as $k => $l): ?>
                <a href="<?= e($q(['show' => $k === 'all' ? '' : $k, 'page' => ''])) ?>#list" class="<?= $filter === $k ? 'is-on' : '' ?>"><?= e($l) ?></a>
            <?php endforeach; ?>
        </nav>
        <?php if ($filter !== 'all'): ?><input type="hidden" name="show" value="<?= e($filter) ?>"><?php endif; ?>
        <?php if ($customer !== ''): ?><input type="hidden" name="customer" value="<?= e($customer) ?>"><?php endif; ?>
        <label class="ct-search cr-search"><?= Icon::svg('search', 16) ?><input type="search" name="q" value="<?= e($search) ?>" placeholder="Search number, company, phone" aria-label="Search"></label>
    </form>

    <?php if (!$rows): ?>
        <p class="ct-empty">No contracts here.</p>
    <?php else: ?>
        <div class="wf-table-wrap">
            <table class="wf-table cr-table">
                <thead>
                    <tr><th>Contract ID</th><th>Company</th><th>Content</th><th>Start</th><th>Expiry</th><th>Status</th><th>Salesman</th><th>Contact</th><th class="col-actions">Actions</th></tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $c): ?>
                    <?php $st = Contract::status($c); $left = Contract::daysLeft($c); ?>
                    <tr>
                        <td><a class="wf-row-link" href="<?= e(url('/contracts/papers?open=' . (int) $c['id'])) ?>"><?= e($c['contract_number']) ?></a></td>
                        <td class="wf-name" dir="auto"><?= e((string) $c['customer_name']) ?></td>
                        <td dir="auto"><?= e((string) $c['content_title']) ?></td>
                        <td><?= e((string) $c['start_date']) ?></td>
                        <td><?= e((string) $c['end_date']) ?><div class="wf-sub"><?= e((string) ($c['end_hijri'] ?? '')) ?></div></td>
                        <td>
                            <span class="cr-pill is-<?= e($st) ?>"><?= e($statusLabel[$st]) ?></span>
                            <?php if ($st === 'expiring'): ?><div class="wf-sub"><?= $left === 0 ? 'ends today' : $left . ' day' . ($left === 1 ? '' : 's') . ' left' ?></div>
                            <?php elseif ($st === 'expired'): ?><div class="wf-sub"><?= abs($left) ?> day<?= abs($left) === 1 ? '' : 's' ?> ago</div><?php endif; ?>
                        </td>
                        <td dir="auto"><?= !empty($c['salesman_name']) ? e((string) $c['salesman_name']) : '<span class="wf-muted">—</span>' ?></td>
                        <td dir="ltr"><?= !empty($c['contact_phone']) ? e((string) $c['contact_phone']) : '<span class="wf-muted">—</span>' ?></td>
                        <td class="col-actions">
                            <span class="cr-actions">
                                <a class="cr-btn" href="<?= e(url('/contracts/papers?open=' . (int) $c['id'])) ?>">View</a>
                                <?php if ($st !== 'renewed'): ?><a class="cr-btn is-green" href="<?= e(url('/contracts/renew?id=' . (int) $c['id'])) ?>">Renew</a><?php endif; ?>
                                <a class="cr-btn" href="<?= e(url('/contracts/edit?id=' . (int) $c['id'])) ?>">Edit</a>
                                <button type="button" class="cr-btn" data-pdf-url="<?= e(url('/contracts/view?id=' . (int) $c['id'] . '&pdf=1')) ?>"><span data-pdf-label>Download</span></button>
                                <form method="post" action="<?= e(url('/contracts/delete')) ?>" onsubmit="return confirm('Delete contract <?= e($c['contract_number']) ?>?');">
                                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><input type="hidden" name="back" value="report">
                                    <button type="submit" class="cr-btn is-red">Delete</button>
                                </form>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="wf-foot cr-foot">
            <span><strong>Total records:</strong> <?= (int) $total ?></span>
            <?php if ($pages > 1): ?>
                <nav class="wf-pager" aria-label="Pagination">
                    <?php if ($page > 1): ?><a href="<?= e($q(['page' => $page - 1])) ?>#list">← Previous</a><?php endif; ?>
                    <span>Page <?= (int) $page ?> of <?= (int) $pages ?></span>
                    <?php if ($page < $pages): ?><a href="<?= e($q(['page' => $page + 1])) ?>#list">Next →</a><?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>
