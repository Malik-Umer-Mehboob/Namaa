<?php
/** @var array $customers */
/** @var int $total */
/** @var int $page */
/** @var int $pages */
/** @var string $search */
/** @var string $type */
/** @var array $countries */

$query = static function (array $extra) use ($search, $type): string {
    $params = array_filter(
        array_merge(['q' => $search, 'type' => $type], $extra),
        static fn ($v) => $v !== '' && $v !== null
    );
    return url('/customers') . ($params ? '?' . http_build_query($params) : '');
};
?>
<link rel="stylesheet" href="<?= e(asset('css/quotations-list.css')) ?>">
<div class="page-head page-head-row">
    <div>
        <h1>Customers</h1>
        <p><?= (int) $total ?> <?= $total === 1 ? 'customer' : 'customers' ?><?= ($search !== '' || $type !== '') ? ' found' : '' ?>.</p>
    </div>
    <a class="btn btn-primary btn-sm" href="<?= e(url('/customers/create')) ?>">+ Add customer</a>
</div>

<section class="card">
    <form class="toolbar" method="get" action="<?= e(url('/customers')) ?>">
        <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search name, city or district" aria-label="Search customers">
        <select name="type" aria-label="Contact type">
            <option value="">All types</option>
            <option value="business" <?= $type === 'business' ? 'selected' : '' ?>>Business</option>
            <option value="individual" <?= $type === 'individual' ? 'selected' : '' ?>>Individual</option>
        </select>
        <button class="btn btn-secondary btn-sm" type="submit">Search</button>
        <?php if ($search !== '' || $type !== ''): ?>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('/customers')) ?>">Reset</a>
        <?php endif; ?>
    </form>

    <?php if (!$customers): ?>
        <div class="empty-state">
            <strong><?= ($search !== '' || $type !== '') ? 'No customers match your search.' : 'No customers yet.' ?></strong>
            <p><?= ($search !== '' || $type !== '') ? 'Try a different name or clear the filters.' : 'Add your first customer to start creating invoices.' ?></p>
            <?php if ($search === '' && $type === ''): ?>
                <a class="btn btn-primary btn-sm" href="<?= e(url('/customers/create')) ?>">+ Add customer</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Contact name</th>
                        <th>Type</th>
                        <th>Country</th>
                        <th>City</th>
                        <th>VAT treatment</th>
                        <th class="col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($customers as $c): ?>
                    <tr>
                        <td><strong dir="auto"><?= e($c['contact_name']) ?></strong></td>
                        <td><span class="badge <?= $c['contact_type'] === 'business' ? 'badge-blue' : 'badge-violet' ?>"><?= $c['contact_type'] === 'business' ? 'Business' : 'Individual' ?></span></td>
                        <td><?= e($countries[$c['country_code']] ?? $c['country_code']) ?></td>
                        <td><?= $c['city'] ? e($c['city']) : '<span class="muted">—</span>' ?></td>
                        <td><span class="badge <?= $c['vat_treatment'] === 'vat_registered' ? 'badge-green' : 'badge-gray' ?>"><?= $c['vat_treatment'] === 'vat_registered' ? 'VAT registered' : 'Not VAT registered' ?></span></td>
                        <td class="col-actions">
                            <a class="icon-action" href="<?= e(url('/customers/edit?id=' . (int) $c['id'])) ?>" title="Edit" aria-label="Edit <?= e($c['contact_name']) ?>"><?= \App\Core\Icon::svg('edit') ?></a>
                            <form method="post" action="<?= e(url('/customers/delete')) ?>" class="inline-form" onsubmit="return confirm('Delete this customer? This cannot be undone.');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                <button class="icon-action icon-danger" type="submit" title="Delete" aria-label="Delete <?= e($c['contact_name']) ?>"><?= \App\Core\Icon::svg('delete') ?></button>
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