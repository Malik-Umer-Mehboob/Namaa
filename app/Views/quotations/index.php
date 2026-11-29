<?php
/** @var array $quotations */
/** @var int $total */
/** @var int $page */
/** @var int $pages */
/** @var string $search */
/** @var int $salesmanId */
/** @var array $salesmen */
/** @var int $mode */
/** @var array|null $open */

use App\Core\Icon;

$open = $open ?? null;
// quotation, purchase_order or proforma (purchase orders / proforma invoices are made from Mode 1 quotations).
$kind = $kind ?? 'quotation';
$isQuote = $kind === 'quotation';
$fOrg = \App\Core\Auth::organization();
$fOn = static fn (string $k): bool => \App\Services\Features::on($fOrg, $k);
$listUrl = url(\App\Controllers\QuotationController::kindPath($kind));
$docTitle = \App\Models\Quotation::KINDS[$kind][0];
$query = static function (array $extra) use ($search, $salesmanId, $mode, $listUrl): string {
    $params = array_filter(
        array_merge(['mode' => $mode > 1 ? $mode : '', 'q' => $search, 'salesman' => $salesmanId ?: ''], $extra),
        static fn ($v) => $v !== '' && $v !== null
    );
    return $listUrl . ($params ? '?' . http_build_query($params) : '');
};
$filtered = $search !== '' || $salesmanId > 0;
$createUrl = url($mode > 1 ? '/quotations/create?mode=' . $mode : '/quotations/create');
$extraJs = 'js/quotations-list.js';
$icon = static fn (string $name, int $size = 17): string => Icon::svg($name, $size);
$money = static fn ($v): string => '<span class="wf-cur">SAR</span>' . e(fmt_money($v));

// Full-width page; "Create" sits in the top bar.
$pageClass = 'is-flush' . ($open ? ' is-split' : '');
$topActions = $open || !$isQuote ? '' : '<a class="btn btn-primary" href="' . e($createUrl) . '">Create</a>';

// The ⋮ menu of one quotation (list rows and the side panel share it).
$menu = static function (array $q) use ($icon, $mode, $isQuote, $fOn): void {
    ?>
    <div class="row-menu" data-row-menu>
        <button type="button" class="icon-action" data-row-menu-toggle aria-haspopup="menu" aria-expanded="false" title="More actions" aria-label="More actions for <?= e($q['quote_number']) ?>"><?= $icon('more') ?></button>
        <div class="kebab-menu row-menu-list" role="menu" data-row-menu-list hidden>
            <a role="menuitem" href="<?= e(url('/quotations/edit?id=' . (int) $q['id'])) ?>"><span class="mi"><?= $icon('edit') ?>Edit</span></a>
            <?php if ($mode === 1 && $isQuote): ?>
                <a role="menuitem" href="<?= e(url('/invoices/convert?quotation_id=' . (int) $q['id'])) ?>"><span class="mi"><?= $icon('invoice') ?>To invoice</span></a>
                <?php foreach ($fOn('po_proforma') ? ['purchase_order' => 'To purchase order', 'proforma' => 'To proforma invoice'] : [] as $toKind => $toLabel): ?>
                <form method="post" action="<?= e(url('/quotations/convert')) ?>" data-confirm="<?= e($toLabel . ': make a copy of ' . $q['quote_number'] . '? The quotation stays as it is.') ?>" data-confirm-ok="Convert">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $q['id'] ?>"><input type="hidden" name="kind" value="<?= e($toKind) ?>">
                    <button type="submit" role="menuitem"><span class="mi"><?= $icon('paper') ?><?= e($toLabel) ?></span></button>
                </form>
                <?php endforeach; ?>
            <?php elseif (!$isQuote): ?>
            <?php else: ?>
                <button type="button" role="menuitem" disabled><span class="mi"><?= $icon('invoice') ?>To invoice</span><small>Mode 1 only</small></button>
            <?php endif; ?>
            <?php if ($fOn('delivery_notes')): ?><a role="menuitem" href="<?= e(url('/delivery-notes/create?from=quotation&id=' . (int) $q['id'])) ?>"><span class="mi"><?= $icon('paper') ?>To delivery note</span></a><?php endif; ?>
            <div class="menu-sep" role="separator"></div>
            <button type="button" role="menuitem" data-print-url="<?= e(url('/quotations/view?id=' . (int) $q['id'] . '')) ?>"><span class="mi"><?= $icon('print') ?>Print</span></button>
            <button type="button" role="menuitem" data-download-pdf data-url="<?= e(url('/quotations/view?id=' . (int) $q['id'] . '&pdf=1')) ?>"><span class="mi"><?= $icon('download') ?>Download PDF</span><small data-pdf-state></small></button>
            <form method="post" action="<?= e(url('/quotations/copy')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $q['id'] ?>">
                <button type="submit" role="menuitem"><span class="mi"><?= $icon('copy') ?>Make a copy</span></button>
            </form>
            <div class="menu-sep" role="separator"></div>
            <form method="post" action="<?= e(url('/quotations/delete')) ?>" onsubmit="return confirm('Delete quotation <?= e($q['quote_number']) ?>? This cannot be undone.');">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $q['id'] ?>">
                <input type="hidden" name="mode" value="<?= (int) $mode ?>">
                <button type="submit" role="menuitem" class="is-danger"><span class="mi"><?= $icon('delete') ?>Delete</span></button>
            </form>
        </div>
    </div>
    <?php
};
$dateCell = static function (array $q): string {
    return (int) ($q['date_pending'] ?? 0) === 1
        ? '<a class="date-pending" href="' . e(url('/quotations/edit?id=' . (int) $q['id'])) . '" title="This copy has no date yet. Open it and pick the date of issue.">Pick date</a>'
        : e((string) $q['quote_date']);
};
?>
<link rel="stylesheet" href="<?= e(asset('css/quotations.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/invoices.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/quotations-list.css')) ?>">

<div class="<?= $open ? 'wf-split' : 'wf-split-off' ?>">
<div class="wf-split-list">
    <div class="wf-split-head" <?= $open && $isQuote ? '' : 'hidden' ?>>
        <a class="btn btn-primary btn-sm" href="<?= e($createUrl) ?>">Create</a>
    </div>
    <form class="wf-listbar" method="get" action="<?= e($listUrl) ?>" role="search">
        <?php if ($mode > 1): ?><input type="hidden" name="mode" value="<?= (int) $mode ?>"><?php endif; ?>
        <label class="wf-search">
            <?= $icon('search', 20) ?>
            <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search" aria-label="Search number, customer, project or salesman">
        </label>
        <span class="wf-listbar-sep" aria-hidden="true"></span>
        <label class="wf-filter <?= $salesmanId > 0 ? 'is-on' : '' ?>">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M7 12h10M10 17h4"/></svg>
            <select name="salesman" aria-label="Salesman" onchange="this.form.submit()">
                <option value="">Salesman</option>
                <?php foreach ($salesmen as $s): ?>
                    <option value="<?= (int) $s['id'] ?>" <?= $salesmanId === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?> (<?= e($s['code']) ?>)</option>
                <?php endforeach; ?>
            </select>
            <?php if ($salesmanId > 0): ?><a class="wf-chip-clear" href="<?= e($query(['salesman' => ''])) ?>" aria-label="Clear salesman"><?= $icon('close', 14) ?></a><?php endif; ?>
        </label>
        <?php if ($isQuote && $fOn('quote_modes')): ?>
        <nav class="wf-seg" aria-label="Quotation mode">
            <a href="<?= e(url('/quotations')) ?>" class="<?= $mode === 1 ? 'is-on' : '' ?>" title="Price on every line">Mode 1</a>
            <a href="<?= e(url('/quotations?mode=2')) ?>" class="<?= $mode === 2 ? 'is-on' : '' ?>" title="Free quantity, optional prices">Mode 2</a>
            <a href="<?= e(url('/quotations?mode=3')) ?>" class="<?= $mode === 3 ? 'is-on' : '' ?>" title="Options with their own price, no total">Mode 3</a>
        </nav>
        <?php endif; ?>
    </form>

    <?php if (!$quotations): ?>
        <div class="wf-empty">
            <strong><?= $filtered ? 'No quotations match your search' : 'No quotations yet' ?></strong>
            <p><?= $filtered ? 'Try another search or clear the filter.' : 'Create your first quotation for a customer.' ?></p>
            <?php if (!$filtered && $isQuote): ?><a class="btn btn-primary" href="<?= e($createUrl) ?>">Create quotation</a><?php endif; ?>
            <?php if (!$isQuote): ?><p class="hint">Open a Mode 1 quotation and choose ⋮ → <?= e($kind === 'proforma' ? 'To proforma invoice' : 'To purchase order') ?>.</p><?php endif; ?>
        </div>
    <?php elseif ($open): ?>
        <ul class="wf-cards">
            <?php foreach ($quotations as $q): ?>
                <li>
                    <a class="wf-card<?= (int) $q['id'] === (int) $open['id'] ? ' is-active' : '' ?>" href="<?= e($query(['open' => (int) $q['id'], 'page' => $page > 1 ? $page : ''])) ?>">
                        <span class="wf-card-name" dir="auto"><?= e($q['customer_name']) ?></span>
                        <span class="wf-card-meta"><?= (int) ($q['date_pending'] ?? 0) === 1 ? 'No date yet' : e((string) $q['quote_date']) ?> <i>|</i> <?= e($q['quote_number']) ?></span>
                        <span class="wf-card-foot"><span class="wf-status"><?= e(strtoupper($q['status'])) ?></span><span class="wf-amount"><?= $mode === 3 ? 'Options' : $money($q['total']) ?></span></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <div class="wf-table-wrap">
            <table class="wf-table wf-rows-click">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Number</th>
                        <th>Customer</th>
                        <th>Status</th>
                        <th class="num">Amount</th>
                        <th>Project</th>
                        <th>Salesman</th>
                        <th class="col-actions"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($quotations as $q): ?>
                    <tr<?= !empty($newId) && (int) $q['id'] === (int) $newId ? ' class="is-new"' : '' ?> data-open-url="<?= e($query(['open' => (int) $q['id'], 'page' => $page > 1 ? $page : ''])) ?>">
                        <td><?= $dateCell($q) ?></td>
                        <td><a class="wf-row-link" href="<?= e($query(['open' => (int) $q['id'], 'page' => $page > 1 ? $page : ''])) ?>"><?= e($q['quote_number']) ?></a></td>
                        <td class="wf-name" dir="auto"><?= e($q['customer_name']) ?></td>
                        <td><span class="wf-status"><?= e(strtoupper($q['status'])) ?></span></td>
                        <td class="num wf-amount"><?= $mode === 3 ? '<span class="wf-muted">Options</span>' : $money($q['total']) ?></td>
                        <td dir="auto"><?= !empty($q['project_name']) ? e($q['project_name']) : '<span class="wf-muted">—</span>' ?></td>
                        <td dir="auto"><?= !empty($q['salesman_name']) ? e($q['salesman_name']) : '<span class="wf-muted">—</span>' ?></td>
                        <td class="col-actions"><span class="wf-actions"><?php $menu($q); ?></span></td>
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
                <?php if ($page > 1): ?><a href="<?= e($query(['page' => $page - 1, 'open' => $open ? (int) $open['id'] : ''])) ?>">← Previous</a><?php endif; ?>
                <span>Page <?= (int) $page ?> of <?= (int) $pages ?></span>
                <?php if ($page < $pages): ?><a href="<?= e($query(['page' => $page + 1, 'open' => $open ? (int) $open['id'] : ''])) ?>">Next →</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>
</div>

<?php if ($open): ?>
    <section class="wf-panel" aria-label="Quotation <?= e($open['quote_number']) ?>">
        <header class="wf-panel-head">
            <a class="wf-top-close" href="<?= e($query(['page' => $page > 1 ? $page : ''])) ?>" aria-label="Close"><?= $icon('close', 20) ?></a>
            <div class="wf-panel-title">
                <h1><?= e($docTitle) ?> <?= e($open['quote_number']) ?> <span class="wf-status"><?= e(strtoupper($open['status'])) ?></span></h1>
                <span dir="auto"><?= e((string) ($open['customer_name'] ?? '')) ?></span>
            </div>
        </header>
        <div class="wf-panel-actions">
            <?php $waType = 'quotation'; $waId = (int) $open['id']; include VIEW_PATH . '/partials/wa_button.php'; ?>
            <a class="btn btn-secondary" href="<?= e(url('/quotations/edit?id=' . (int) $open['id'])) ?>">Edit</a>
            <?php if ((int) $open['quote_mode'] === 1 && $isQuote): ?>
                <a class="btn btn-primary" href="<?= e(url('/invoices/convert?quotation_id=' . (int) $open['id'])) ?>"><?= $icon('invoice') ?> To invoice</a>
            <?php endif; ?>
            <?php $menu($open); ?>
        </div>
        <div class="wf-panel-body">
            <button type="button" class="wf-expand" data-panel-expand title="Open full screen" aria-label="Open full screen">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg>
            </button>
            <div class="wf-paper">
                <iframe title="Quotation <?= e($open['quote_number']) ?>" src="<?= e(url('/quotations/view?id=' . (int) $open['id'] . '&embed=1')) ?>" data-auto-height loading="lazy"></iframe>
            </div>
        </div>
    </section>
    <?php
    $viewerTitle = 'Quote ' . $open['quote_number'];
    $viewerSrc = url('/quotations/view?id=' . (int) $open['id'] . '&embed=1');
    $viewerDownload = url('/quotations/view?id=' . (int) $open['id'] . '&pdf=1');
    include VIEW_PATH . '/partials/doc_viewer.php';
    ?>
<?php endif; ?>
</div>
