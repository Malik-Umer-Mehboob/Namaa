<?php
/** @var array $notes */
/** @var int $total */
/** @var int $page */
/** @var int $pages */
/** @var string $search */
/** @var array|null $open */

use App\Core\Icon;

$open = $open ?? null;
$query = static function (array $extra) use ($search): string {
    $p = array_filter(array_merge(['q' => $search], $extra), static fn ($v) => $v !== '' && $v !== null);
    return url('/delivery-notes') . ($p ? '?' . http_build_query($p) : '');
};
$icon = static fn (string $name, int $size = 17): string => Icon::svg($name, $size);
$extraJs = 'js/quotations-list.js';
$pageClass = 'is-flush' . ($open ? ' is-split' : '');
$topActions = $open ? '' : '<a class="btn btn-primary" href="' . e(url('/delivery-notes/create')) . '">Create</a>';
$typeLabel = static fn (array $d): string => (int) $d['show_prices'] === 1 ? 'With prices' : 'Without prices';
$menu = static function (array $d) use ($icon): void {
    ?>
    <div class="row-menu" data-row-menu>
        <button type="button" class="icon-action" data-row-menu-toggle aria-haspopup="menu" aria-expanded="false" title="More actions" aria-label="More actions for <?= e($d['note_number']) ?>"><?= $icon('more') ?></button>
        <div class="kebab-menu row-menu-list" role="menu" data-row-menu-list hidden>
            <a role="menuitem" href="<?= e(url('/delivery-notes/edit?id=' . (int) $d['id'])) ?>"><span class="mi"><?= $icon('edit') ?>Edit</span></a>
            <button type="button" role="menuitem" data-print-url="<?= e(url('/delivery-notes/view?id=' . (int) $d['id'] . '')) ?>"><span class="mi"><?= $icon('print') ?>Print</span></button>
            <button type="button" role="menuitem" data-download-pdf data-url="<?= e(url('/delivery-notes/view?id=' . (int) $d['id'] . '&pdf=1')) ?>"><span class="mi"><?= $icon('download') ?>Download PDF</span><small data-pdf-state></small></button>
            <div class="menu-sep" role="separator"></div>
            <form method="post" action="<?= e(url('/delivery-notes/delete')) ?>" onsubmit="return confirm('Delete <?= e($d['note_number']) ?>?');">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                <button type="submit" role="menuitem" class="is-danger"><span class="mi"><?= $icon('delete') ?>Delete</span></button>
            </form>
        </div>
    </div>
    <?php
};
?>
<link rel="stylesheet" href="<?= e(asset('css/quotations-list.css')) ?>">
<script src="<?= e(asset('js/pdf-download.js')) ?>" defer></script>

<div class="<?= $open ? 'wf-split' : 'wf-split-off' ?>">
<div class="wf-split-list">
    <div class="wf-split-head" <?= $open ? '' : 'hidden' ?>><a class="btn btn-primary btn-sm" href="<?= e(url('/delivery-notes/create')) ?>">Create</a></div>
    <form class="wf-listbar" method="get" action="<?= e(url('/delivery-notes')) ?>" role="search">
        <label class="wf-search"><?= $icon('search', 20) ?><input type="search" name="q" value="<?= e($search) ?>" placeholder="Search" aria-label="Search number, customer or reference"></label>
    </form>
    <?php if (!$notes): ?>
        <div class="wf-empty">
            <strong><?= $search !== '' ? 'Nothing matches your search' : 'No delivery notes yet' ?></strong>
            <p>Create one here, or from a quotation or an invoice with “To delivery note”.</p>
            <a class="btn btn-primary" href="<?= e(url('/delivery-notes/create')) ?>">Create delivery note</a>
        </div>
    <?php elseif ($open): ?>
        <ul class="wf-cards">
            <?php foreach ($notes as $d): ?>
                <li><a class="wf-card<?= (int) $d['id'] === (int) $open['id'] ? ' is-active' : '' ?>" href="<?= e($query(['open' => (int) $d['id'], 'page' => $page > 1 ? $page : ''])) ?>">
                    <span class="wf-card-name" dir="auto"><?= e($d['customer_name']) ?></span>
                    <span class="wf-card-meta"><?= e((string) $d['note_date']) ?> <i>|</i> <?= e($d['note_number']) ?></span>
                    <span class="wf-card-foot"><span class="wf-status"><?= e($typeLabel($d)) ?></span><?php if ((int) $d['show_prices'] === 1): ?><span class="wf-amount"><span class="wf-cur">SAR</span><?= e(fmt_money($d['total'])) ?></span><?php endif; ?></span>
                </a></li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <div class="wf-table-wrap">
            <table class="wf-table wf-rows-click">
                <thead><tr><th>Date</th><th>Number</th><th>Customer</th><th>Type</th><th>Made from</th><th>Reference</th><th class="num">Amount</th><th class="col-actions"></th></tr></thead>
                <tbody>
                <?php foreach ($notes as $d): ?>
                    <?php $openUrl = $query(['open' => (int) $d['id'], 'page' => $page > 1 ? $page : '']); ?>
                    <tr data-open-url="<?= e($openUrl) ?>">
                        <td><?= e((string) $d['note_date']) ?></td>
                        <td><a class="wf-row-link" href="<?= e($openUrl) ?>"><?= e($d['note_number']) ?></a></td>
                        <td class="wf-name" dir="auto"><?= e($d['customer_name']) ?></td>
                        <td><span class="wf-pill"><?= e($typeLabel($d)) ?></span></td>
                        <td><?= $d['source_number'] ? e((string) $d['source_number']) : '<span class="wf-muted">—</span>' ?></td>
                        <td dir="auto"><?= $d['reference'] ? e((string) $d['reference']) : '<span class="wf-muted">—</span>' ?></td>
                        <td class="num wf-amount"><?= (int) $d['show_prices'] === 1 ? '<span class="wf-cur">SAR</span>' . e(fmt_money($d['total'])) : '<span class="wf-muted">—</span>' ?></td>
                        <td class="col-actions"><span class="wf-actions"><?php $menu($d); ?></span></td>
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
</div>

<?php if ($open): ?>
    <section class="wf-panel" aria-label="Delivery note <?= e($open['note_number']) ?>">
        <header class="wf-panel-head">
            <a class="wf-top-close" href="<?= e($query(['page' => $page > 1 ? $page : ''])) ?>" aria-label="Close"><?= $icon('close', 20) ?></a>
            <div class="wf-panel-title">
                <h1>Delivery note <?= e($open['note_number']) ?> <span class="wf-status"><?= e($typeLabel($open)) ?></span></h1>
                <span dir="auto"><?= e((string) $open['customer_name']) ?></span>
            </div>
        </header>
        <div class="wf-panel-actions">
            <?php $waType = 'delivery'; $waId = (int) $open['id']; include VIEW_PATH . '/partials/wa_button.php'; ?>
            <a class="btn btn-secondary" href="<?= e(url('/delivery-notes/edit?id=' . (int) $open['id'])) ?>">Edit</a>
            <button type="button" class="btn btn-secondary" data-print-url="<?= e(url('/delivery-notes/view?id=' . (int) $open['id'] . '')) ?>"><?= $icon('print') ?> Print</button>
            <button type="button" class="btn btn-primary" data-pdf-url="<?= e(url('/delivery-notes/view?id=' . (int) $open['id'] . '&pdf=1')) ?>"><span data-pdf-label>Download PDF</span></button>
            <?php $menu($open); ?>
        </div>
        <div class="wf-panel-body">
            <div class="wf-paper"><iframe title="Delivery note <?= e($open['note_number']) ?>" src="<?= e(url('/delivery-notes/view?id=' . (int) $open['id'] . '&embed=1')) ?>" data-auto-height loading="lazy"></iframe></div>
        </div>
    </section>
<?php endif; ?>
</div>
