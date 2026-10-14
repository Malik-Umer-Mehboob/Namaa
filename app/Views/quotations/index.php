<?php
/** @var array $quotations */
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
    return url('/quotations') . ($params ? '?' . http_build_query($params) : '');
};
$filtered = $search !== '' || $salesmanId > 0;
?>
<div class="page-head page-head-row">
    <div>
        <h1>Quotations</h1>
        <p><?= (int) $total ?> <?= $total === 1 ? 'quotation' : 'quotations' ?><?= $filtered ? ' found' : '' ?>.</p>
    </div>
    <a class="btn btn-primary btn-sm" href="<?= e(url('/quotations/create')) ?>">+ Create quotation</a>
</div>

<section class="card">
    <form class="toolbar" method="get" action="<?= e(url('/quotations')) ?>">
        <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search number, customer, project or salesman" aria-label="Search quotations">
        <select name="salesman" aria-label="Salesman">
            <option value="">All salesmen</option>
            <?php foreach ($salesmen as $s): ?>
                <option value="<?= (int) $s['id'] ?>" <?= $salesmanId === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?> (<?= e($s['code']) ?>)</option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-secondary btn-sm" type="submit">Search</button>
        <?php if ($filtered): ?>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('/quotations')) ?>">Reset</a>
        <?php endif; ?>
    </form>

    <?php if (!$quotations): ?>
        <div class="empty-state">
            <strong><?= $filtered ? 'No quotations match your search.' : 'No quotations yet.' ?></strong>
            <p><?= $filtered ? 'Try a different search or clear the filters.' : 'Create your first quotation for a customer.' ?></p>
            <?php if (!$filtered): ?>
                <a class="btn btn-primary btn-sm" href="<?= e(url('/quotations/create')) ?>">+ Create quotation</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Number</th>
                        <th>Customer</th>
                        <th>Status</th>
                        <th class="num">Amount</th>
                        <th>Project</th>
                        <th>Salesman</th>
                        <th class="col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($quotations as $q): ?>
                    <tr>
                        <td><?= e($q['quote_date']) ?></td>
                        <td><a href="<?= e(url('/quotations/view?id=' . (int) $q['id'])) ?>"><strong><?= e($q['quote_number']) ?></strong></a></td>
                        <td dir="auto"><?= e($q['customer_name']) ?></td>
                        <td><span class="badge badge-gray"><?= e(strtoupper($q['status'])) ?></span></td>
                        <td class="num"><span class="cur">SAR</span> <strong><?= e(fmt_money($q['total'])) ?></strong></td>
                        <td dir="auto"><?= $q['project_name'] !== null && $q['project_name'] !== '' ? e($q['project_name']) : '<span class="muted">—</span>' ?></td>
                        <td dir="auto"><?= e($q['salesman_name']) ?> <span class="muted">#<?= e($q['salesman_code']) ?></span></td>
                        <td class="col-actions">
                            <a class="btn btn-secondary btn-sm" href="<?= e(url('/quotations/view?id=' . (int) $q['id'])) ?>">View</a>
                            <a class="btn btn-secondary btn-sm" href="<?= e(url('/quotations/edit?id=' . (int) $q['id'])) ?>">Edit</a>
                            <form method="post" action="<?= e(url('/quotations/delete')) ?>" class="inline-form" onsubmit="return confirm('Delete quotation <?= e($q['quote_number']) ?>? This cannot be undone.');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $q['id'] ?>">
                                <button class="btn btn-danger btn-sm" type="submit">Delete</button>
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