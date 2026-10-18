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
        <div class="table-wrap">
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
                        <th class="col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($invoices as $inv): ?>
                    <tr>
                        <td>
                            <a href="<?= e(url('/invoices/view?id=' . (int) $inv['id'])) ?>"><strong><?= e($inv['invoice_number']) ?></strong></a>
                            <?php if (!empty($inv['quotation_number'])): ?>
                                <div class="muted ref-line">from <?= e($inv['quotation_number']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= e($inv['invoice_date']) ?></td>
                        <td dir="auto"><?= e($inv['customer_name']) ?></td>
                        <td class="num"><?= e(fmt_money($inv['subtotal'])) ?></td>
                        <td class="num"><?= e(fmt_money($inv['vat_total'])) ?></td>
                        <td class="num"><span class="cur">SAR</span> <strong><?= e(fmt_money($inv['total'])) ?></strong></td>
                        <td dir="auto"><?= e($inv['salesman_name']) ?> <span class="muted">#<?= e($inv['salesman_code']) ?></span></td>
                        <td class="col-actions">
                            <a class="icon-action" href="<?= e(url('/invoices/view?id=' . (int) $inv['id'])) ?>" title="View" aria-label="View <?= e($inv['invoice_number']) ?>"><?= $icon('view') ?></a>
                            <a class="icon-action" href="<?= e(url('/invoices/edit?id=' . (int) $inv['id'])) ?>" title="Edit" aria-label="Edit <?= e($inv['invoice_number']) ?>"><?= $icon('edit') ?></a>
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
