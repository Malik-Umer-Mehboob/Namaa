<?php
/** @var array $invoices */
/** @var int $total */
/** @var int $page */
/** @var int $pages */
/** @var string $search */
/** @var int $salesmanId */
/** @var array $salesmen */

$query = static function (array $extra) use ($search, $salesmanId): string {
    $params = array_filter(
        array_merge(['q' => $search, 'salesman' => $salesmanId ?: ''], $extra),
        static fn ($v) => $v !== '' && $v !== null
    );
    return url('/invoices') . ($params ? '?' . http_build_query($params) : '');
};
$filtered = $search !== '' || $salesmanId > 0;
$icon = static fn (string $name): string => \App\Core\Icon::svg($name);
$extraJs = 'js/quotations-list.js';
?>
<link rel="stylesheet" href="<?= e(asset('css/quotations.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/invoices.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/quotations-list.css')) ?>">
<div class="page-head page-head-row">
    <div>
        <h1>Invoices</h1>
        <p><?= (int) $total ?> <?= $total === 1 ? 'invoice' : 'invoices' ?><?= $filtered ? ' found' : '' ?>.</p>
    </div>
    <a class="btn btn-primary btn-sm" href="<?= e(url('/invoices/create')) ?>">+ Create invoice</a>
</div>

<section class="card">
    <form class="toolbar" method="get" action="<?= e(url('/invoices')) ?>">
        <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search invoice, quotation, customer or salesman" aria-label="Search invoices">
        <select name="salesman" aria-label="Salesman">
            <option value="">All salesmen</option>
            <?php foreach ($salesmen as $s): ?>
                <option value="<?= (int) $s['id'] ?>" <?= $salesmanId === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?> (<?= e($s['code']) ?>)</option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-secondary btn-sm" type="submit">Search</button>
        <?php if ($filtered): ?>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('/invoices')) ?>">Reset</a>
        <?php endif; ?>
    </form>

    <?php if (!$invoices): ?>
        <div class="empty-state">
            <strong><?= $filtered ? 'No invoices match your search.' : 'No invoices yet.' ?></strong>
            <p><?= $filtered ? 'Try a different search or clear the filters.' : 'Create one here, or convert a Mode 1 quotation with “To invoice”.' ?></p>
            <?php if (!$filtered): ?>
                <a class="btn btn-primary btn-sm" href="<?= e(url('/invoices/create')) ?>">+ Create invoice</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap fit-table">
            <table class="data-table">
                <thead>
                    <tr>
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
                <?php foreach ($invoices as $inv): ?>
                    <?php
                    $label = \App\Models\Invoice::label($inv);
                    $issued = \App\Models\Invoice::isIssued($inv);
                    ?>
                    <tr<?= !empty($newId) && (int) $inv['id'] === (int) $newId ? ' class="is-new"' : '' ?>>
                        <td>
                            <a href="<?= e(url('/invoices/view?id=' . (int) $inv['id'])) ?>"><strong class="<?= $issued ? '' : 'draft-label' ?>"><?= e($label) ?></strong></a>
                            <div class="muted ref-line">
                                <?= ($inv['invoice_type'] ?? 'standard') === 'simplified' ? 'Simplified' : 'Standard' ?>
                                <?php if (!empty($inv['quotation_number'])): ?> · from <?= e($inv['quotation_number']) ?><?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <?php if ((int) ($inv['date_pending'] ?? 0) === 1): ?>
                                <a class="date-pending" href="<?= e(url('/invoices/edit?id=' . (int) $inv['id'])) ?>" title="This copy has no date yet. Open it and pick the date of issue.">Pick date</a>
                            <?php else: ?>
                                <?= e($inv['invoice_date']) ?>
                            <?php endif; ?>
                        </td>
                        <td dir="auto"><?= e($inv['customer_name']) ?></td>
                        <td class="num"><?= e(fmt_money($inv['subtotal'])) ?></td>
                        <td class="num"><?= e(fmt_money($inv['vat_total'])) ?></td>
                        <td class="num"><span class="cur">SAR</span> <strong><?= e(fmt_money($inv['total'])) ?></strong></td>
                        <td dir="auto"><?= e($inv['salesman_name']) ?> <span class="muted">#<?= e($inv['salesman_code']) ?></span></td>
                        <td>
                            <?php if ($issued): ?>
                                <span class="status-badge status-issued" title="Issued <?= e((string) $inv['issued_at']) ?>">ISSUED</span>
                            <?php else: ?>
                                <span class="status-badge status-draft">DRAFT</span>
                            <?php endif; ?>
                        </td>
                        <td class="col-actions">
                            <a class="icon-action" href="<?= e(url('/invoices/view?id=' . (int) $inv['id'])) ?>" title="View" aria-label="View <?= e($label) ?>"><?= $icon('view') ?></a>
                            <?php if ($issued): ?>
                                <span class="icon-action is-locked" title="Issued invoices are locked" aria-label="<?= e($label) ?> is locked"><?= $icon('lock') ?></span>
                            <?php else: ?>
                                <a class="icon-action" href="<?= e(url('/invoices/edit?id=' . (int) $inv['id'])) ?>" title="Edit" aria-label="Edit <?= e($label) ?>"><?= $icon('edit') ?></a>
                            <?php endif; ?>
                            <div class="row-menu" data-row-menu>
                                <button type="button" class="icon-action" data-row-menu-toggle aria-haspopup="menu" aria-expanded="false" title="More actions" aria-label="More actions for <?= e($label) ?>"><?= $icon('more') ?></button>
                                <div class="kebab-menu row-menu-list" role="menu" data-row-menu-list hidden>
                                    <?php if (!$issued): ?>
                                        <form method="post" action="<?= e(url('/invoices/issue')) ?>"
                                              onsubmit="return confirm('Issue <?= e($label) ?> now? It gets its invoice number and the ZATCA QR code, and can no longer be edited or deleted.');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int) $inv['id'] ?>">
                                            <input type="hidden" name="back" value="list">
                                            <button type="submit" role="menuitem" class="is-primary"><span class="mi"><?= $icon('issue') ?>Issue invoice</span></button>
                                        </form>
                                        <div class="menu-sep" role="separator"></div>
                                    <?php endif; ?>
                                    <button type="button" role="menuitem" data-download-pdf data-url="<?= e(url('/invoices/view?id=' . (int) $inv['id'] . '&pdf=1')) ?>"><span class="mi"><?= $icon('print') ?>Print / Download</span><small data-pdf-state></small></button>
                                    <form method="post" action="<?= e(url('/invoices/copy')) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $inv['id'] ?>">
                                        <button type="submit" role="menuitem"><span class="mi"><?= $icon('copy') ?>Make a copy</span></button>
                                    </form>
                                    <div class="menu-sep" role="separator"></div>
                                    <?php if ($issued): ?>
                                        <button type="button" role="menuitem" disabled><span class="mi"><?= $icon('delete') ?>Delete</span><small>Issued: use a credit note</small></button>
                                    <?php else: ?>
                                        <form method="post" action="<?= e(url('/invoices/delete')) ?>" onsubmit="return confirm('Delete <?= e($label) ?>?<?= !empty($inv['quotation_number']) ? ' Quotation ' . e($inv['quotation_number']) . ' will go back to the quotation list.' : '' ?>');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int) $inv['id'] ?>">
                                            <button type="submit" role="menuitem" class="is-danger"><span class="mi"><?= $icon('delete') ?>Delete</span></button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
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
