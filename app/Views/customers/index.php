<?php
/** @var array $customers */
/** @var int $total */
/** @var int $page */
/** @var int $pages */
/** @var string $search */
/** @var string $type */
/** @var array $countries */

use App\Core\Icon;

$query = static function (array $extra) use ($search, $type): string {
    $params = array_filter(
        array_merge(['q' => $search, 'type' => $type], $extra),
        static fn ($v) => $v !== '' && $v !== null
    );
    return url('/customers') . ($params ? '?' . http_build_query($params) : '');
};
$filtered = $search !== '' || $type !== '';

// Full-width page with the "Add" button in the top bar (see layouts/app.php).
$pageClass = 'is-flush';
$topActions = '<a class="btn btn-primary" href="' . e(url('/customers/create')) . '">Add</a>';
?>
<form class="wf-listbar" method="get" action="<?= e(url('/customers')) ?>" role="search">
    <label class="wf-search">
        <?= Icon::svg('search', 20) ?>
        <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search" aria-label="Search customers by name, city or district">
    </label>
    <span class="wf-listbar-sep" aria-hidden="true"></span>
    <label class="wf-filter <?= $type !== '' ? 'is-on' : '' ?>">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M7 12h10M10 17h4"/></svg>
        <select name="type" aria-label="Contact type" onchange="this.form.submit()">
            <option value="">Contact type</option>
            <option value="business" <?= $type === 'business' ? 'selected' : '' ?>>Contact type is Business</option>
            <option value="individual" <?= $type === 'individual' ? 'selected' : '' ?>>Contact type is Individual</option>
        </select>
        <?php if ($type !== ''): ?>
            <a class="wf-chip-clear" href="<?= e($query(['type' => ''])) ?>" aria-label="Clear contact type"><?= Icon::svg('close', 14) ?></a>
        <?php endif; ?>
    </label>
    <?php if ($search !== ''): ?>
        <a class="wf-filter" href="<?= e(url('/customers')) ?>">Clear search</a>
    <?php endif; ?>
</form>

<?php if (!$customers): ?>
    <div class="wf-empty">
        <strong><?= $filtered ? 'No customers match your search' : 'No customers yet' ?></strong>
        <p><?= $filtered ? 'Try another name or clear the filter.' : 'Add your first customer to start creating quotations and invoices.' ?></p>
        <?php if (!$filtered): ?>
            <a class="btn btn-primary" href="<?= e(url('/customers/create')) ?>">Add customer</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="wf-table-wrap">
        <table class="wf-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Contact type</th>
                    <th>VAT treatment</th>
                    <th>City</th>
                    <th>Country</th>
                    <th class="col-actions"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($customers as $c): ?>
                <tr>
                    <td class="wf-name" dir="auto"><a href="<?= e(url('/customers/edit?id=' . (int) $c['id'])) ?>"><?= e($c['contact_name']) ?></a></td>
                    <td><span class="wf-pill"><?= $c['contact_type'] === 'business' ? 'Business' : 'Individual' ?></span></td>
                    <td><span class="wf-pill"><?= $c['vat_treatment'] === 'vat_registered' ? 'VAT registered' : 'Not VAT registered' ?></span></td>
                    <td dir="auto"><?= $c['city'] ? e($c['city']) : '<span class="wf-muted">—</span>' ?></td>
                    <td><?= e($countries[$c['country_code']] ?? $c['country_code']) ?></td>
                    <td class="col-actions">
                        <span class="wf-actions">
                            <a class="icon-action" href="<?= e(url('/customers/edit?id=' . (int) $c['id'])) ?>" title="Edit" aria-label="Edit <?= e($c['contact_name']) ?>"><?= Icon::svg('edit') ?></a>
                            <form method="post" action="<?= e(url('/customers/delete')) ?>" class="inline-form" onsubmit="return confirm('Delete this customer? This cannot be undone.');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                <button class="icon-action icon-danger" type="submit" title="Delete" aria-label="Delete <?= e($c['contact_name']) ?>"><?= Icon::svg('delete') ?></button>
                            </form>
                        </span>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<div class="wf-foot">
    <span><strong>Total records:</strong> <?= (int) $total ?></span>
    <?php if ($pages > 1): ?>
        <nav class="wf-pager" aria-label="Pagination">
            <?php if ($page > 1): ?><a href="<?= e($query(['page' => $page - 1])) ?>">← Previous</a><?php endif; ?>
            <span>Page <?= (int) $page ?> of <?= (int) $pages ?></span>
            <?php if ($page < $pages): ?><a href="<?= e($query(['page' => $page + 1])) ?>">Next →</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</div>
