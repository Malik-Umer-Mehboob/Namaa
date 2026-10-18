<?php
/** @var array $quotations */
/** @var int $total */
/** @var int $page */
/** @var int $pages */
/** @var string $search */
/** @var int $salesmanId */
/** @var array $salesmen */
/** @var int $mode */

$query = static function (array $extra) use ($search, $salesmanId, $mode): string {
    $params = array_filter(
        array_merge(['mode' => $mode === 2 ? 2 : '', 'q' => $search, 'salesman' => $salesmanId ?: ''], $extra),
        static fn ($v) => $v !== '' && $v !== null
    );
    return url('/quotations') . ($params ? '?' . http_build_query($params) : '');
};
$filtered = $search !== '' || $salesmanId > 0;
// Links keep the current mode.
$listUrl = url($mode === 2 ? '/quotations?mode=2' : '/quotations');
$createUrl = url($mode === 2 ? '/quotations/create?mode=2' : '/quotations/create');
$extraJs = 'js/quotations-list.js';

$icon = static fn (string $name): string => \App\Core\Icon::svg($name);
?>
<link rel="stylesheet" href="<?= e(asset('css/quotations.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/invoices.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/quotations-list.css')) ?>">
<div class="page-head page-head-row">
    <div>
        <h1>Quotations <?php if ($mode === 2): ?><span class="mode-badge">Mode 2</span><?php endif; ?></h1>
        <p><?= (int) $total ?> <?= $total === 1 ? 'quotation' : 'quotations' ?><?= $filtered ? ' found' : '' ?>.</p>
    </div>
    <a class="btn btn-primary btn-sm" href="<?= e($createUrl) ?>">+ Create quotation</a>
</div>

<nav class="mode-tabs" aria-label="Quotation mode">
    <a href="<?= e(url('/quotations')) ?>" class="<?= $mode === 1 ? 'is-active' : '' ?>">
        <strong>Mode 1</strong><small>Price on every line</small>
    </a>
    <a href="<?= e(url('/quotations?mode=2')) ?>" class="<?= $mode === 2 ? 'is-active' : '' ?>">
        <strong>Mode 2</strong><small>Free quantity, optional prices</small>
    </a>
</nav>

<section class="card">
    <form class="toolbar" method="get" action="<?= e(url('/quotations')) ?>">
        <?php if ($mode === 2): ?><input type="hidden" name="mode" value="2"><?php endif; ?>
        <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search number, customer, project or salesman" aria-label="Search quotations">
        <select name="salesman" aria-label="Salesman">
            <option value="">All salesmen</option>
            <?php foreach ($salesmen as $s): ?>
                <option value="<?= (int) $s['id'] ?>" <?= $salesmanId === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?> (<?= e($s['code']) ?>)</option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-secondary btn-sm" type="submit">Search</button>
        <?php if ($filtered): ?>
            <a class="btn btn-ghost btn-sm" href="<?= e($listUrl) ?>">Reset</a>
        <?php endif; ?>
    </form>

    <?php if (!$quotations): ?>
        <div class="empty-state">
            <strong><?= $filtered ? 'No quotations match your search.' : 'No quotations yet.' ?></strong>
            <p><?= $filtered ? 'Try a different search or clear the filters.' : 'Create your first quotation for a customer.' ?></p>
            <?php if (!$filtered): ?>
                <a class="btn btn-primary btn-sm" href="<?= e($createUrl) ?>">+ Create quotation</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <!-- Actions for the ticked quotations. More actions (e.g. delivery note) go into this menu. -->
        <div class="bulk-bar" data-bulk-bar data-mode="<?= (int) $mode ?>">
            <span class="bulk-status" data-bulk-status aria-live="polite">Tick a quotation to see actions.</span>
            <button type="button" class="link-btn" data-bulk-clear hidden>Clear</button>
            <div class="kebab" data-kebab>
                <button type="button" class="icon-action kebab-toggle" data-kebab-toggle aria-haspopup="menu" aria-expanded="false" aria-label="Actions for selected quotations" title="Actions" disabled>
                    <?= $icon('more') ?>
                </button>
                <div class="kebab-menu" role="menu" data-kebab-menu hidden>
                    <button type="button" role="menuitem" data-action="to-invoice">
                        <span>To invoice</span>
                        <small data-hint="to-invoice"></small>
                    </button>
                    <button type="button" role="menuitem" data-action="delivery-note" disabled>
                        <span>Delivery note</span>
                        <small>Coming soon</small>
                    </button>
                </div>
            </div>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="col-check">
                            <input type="checkbox" class="row-check" data-check-all aria-label="Select all quotations on this page">
                        </th>
                        <th>Number</th>
                        <th>Date</th>
                        <th>Customer</th>
                        <th class="num">Subtotal</th>
                        <th class="num">VAT</th>
                        <th class="num">Total</th>
                        <th>Salesman</th>
                        <th>Status</th>
                        <th class="col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($quotations as $q): ?>
                    <tr data-row>
                        <td class="col-check">
                            <input type="checkbox" class="row-check" data-row-check
                                   data-number="<?= e($q['quote_number']) ?>"
                                   data-convert-url="<?= e(url('/invoices/convert?quotation_id=' . (int) $q['id'])) ?>"
                                   aria-label="Select <?= e($q['quote_number']) ?>">
                        </td>
                        <td><a href="<?= e(url('/quotations/view?id=' . (int) $q['id'])) ?>"><strong><?= e($q['quote_number']) ?></strong></a></td>
                        <td><?= e($q['quote_date']) ?></td>
                        <td dir="auto"><?= e($q['customer_name']) ?></td>
                        <td class="num"><?= e(fmt_money($q['subtotal'])) ?></td>
                        <td class="num">
                            <?php if ($mode === 2 && (int) ($q['vat_enabled'] ?? 1) === 0): ?>
                                <span class="muted" title="VAT is off on this quotation">—</span>
                            <?php else: ?>
                                <?= e(fmt_money($q['vat_total'])) ?>
                            <?php endif; ?>
                        </td>
                        <td class="num"><span class="cur">SAR</span> <strong><?= e(fmt_money($q['total'])) ?></strong></td>
                        <td dir="auto">
                            <?php if (!empty($q['salesman_name'])): ?>
                                <?= e($q['salesman_name']) ?> <span class="muted">#<?= e($q['salesman_code']) ?></span>
                            <?php else: ?>
                                <span class="muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge badge-gray"><?= e(strtoupper($q['status'])) ?></span></td>
                        <td class="col-actions">
                            <a class="icon-action" href="<?= e(url('/quotations/view?id=' . (int) $q['id'])) ?>" title="View" aria-label="View <?= e($q['quote_number']) ?>"><?= $icon('view') ?></a>
                            <a class="icon-action" href="<?= e(url('/quotations/edit?id=' . (int) $q['id'])) ?>" title="Edit" aria-label="Edit <?= e($q['quote_number']) ?>"><?= $icon('edit') ?></a>
                            <form method="post" action="<?= e(url('/quotations/delete')) ?>" class="inline-form" onsubmit="return confirm('Delete quotation <?= e($q['quote_number']) ?>? This cannot be undone.');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $q['id'] ?>">
                                <input type="hidden" name="mode" value="<?= (int) $mode ?>">
                                <button class="icon-action icon-danger" type="submit" title="Delete" aria-label="Delete <?= e($q['quote_number']) ?>"><?= $icon('delete') ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pages > 1): ?>
            <nav class="pagination" aria-label="Pagination">
                <?php if ($page > 1): ?>
                    <a class="btn btn-secondary btn-sm" href="<?= e($query(['page' => $page - 1])) ?>">← Previous</a>
                <?php endif; ?>
                <span>Page <?= (int) $page ?> of <?= (int) $pages ?></span>
                <?php if ($page < $pages): ?>
                    <a class="btn btn-secondary btn-sm" href="<?= e($query(['page' => $page + 1])) ?>">Next →</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
