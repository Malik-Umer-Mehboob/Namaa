<?php
/** @var array $contracts */
/** @var int $total */
/** @var int $page */
/** @var int $pages */
/** @var string $search */
/** @var array|null $open */
/** @var int $contentCount */

use App\Core\Icon;
use App\Models\Contract;

$open = $open ?? null;
$query = static function (array $extra) use ($search): string {
    $params = array_filter(array_merge(['q' => $search], $extra), static fn ($v) => $v !== '' && $v !== null);
    return url('/contracts/papers') . ($params ? '?' . http_build_query($params) : '');
};
$icon = static fn (string $name, int $size = 17): string => Icon::svg($name, $size);
$extraJs = 'js/quotations-list.js';
$pageClass = 'is-flush' . ($open ? ' is-split' : '');
$topActions = $open ? '' : '<a class="btn btn-primary" href="' . e(url('/contracts/create')) . '">Create contract</a>';
$years = static fn ($y): string => (int) $y > 0 ? (int) $y . ' year' . ((int) $y > 1 ? 's' : '') : 'Custom';

$menu = static function (array $c) use ($icon): void {
    ?>
    <div class="row-menu" data-row-menu>
        <button type="button" class="icon-action" data-row-menu-toggle aria-haspopup="menu" aria-expanded="false" title="More actions" aria-label="More actions for <?= e($c['contract_number']) ?>"><?= $icon('more') ?></button>
        <div class="kebab-menu row-menu-list" role="menu" data-row-menu-list hidden>
            <a role="menuitem" href="<?= e(url('/contracts/edit?id=' . (int) $c['id'])) ?>"><span class="mi"><?= $icon('edit') ?>Edit</span></a>
            <?php if (empty($c['renewed_by_id'])): ?>
                <a role="menuitem" href="<?= e(url('/contracts/renew?id=' . (int) $c['id'])) ?>"><span class="mi"><?= $icon('issue') ?>Renew</span></a>
            <?php endif; ?>
            <a role="menuitem" href="<?= e(url('/contracts/view?id=' . (int) $c['id'] . '&print=1')) ?>" target="_blank" rel="noopener"><span class="mi"><?= $icon('print') ?>Print</span></a>
            <button type="button" role="menuitem" data-download-pdf data-url="<?= e(url('/contracts/view?id=' . (int) $c['id'] . '&pdf=1')) ?>"><span class="mi"><?= $icon('print') ?>Download PDF</span><small data-pdf-state></small></button>
            <div class="menu-sep" role="separator"></div>
            <form method="post" action="<?= e(url('/contracts/delete')) ?>" onsubmit="return confirm('Delete contract <?= e($c['contract_number']) ?>?');">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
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
    <div class="wf-split-head" <?= $open ? '' : 'hidden' ?>>
        <a class="btn btn-primary btn-sm" href="<?= e(url('/contracts/create')) ?>">Create contract</a>
    </div>
    <form class="wf-listbar" method="get" action="<?= e(url('/contracts/papers')) ?>" role="search">
        <label class="wf-search">
            <?= $icon('search', 20) ?>
            <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search" aria-label="Search number, company, content, city or salesman">
        </label>
    </form>

    <?php if (!$contracts): ?>
        <div class="wf-empty">
            <strong><?= $search !== '' ? 'No contracts match your search' : 'No contracts yet' ?></strong>
            <p><?= $search !== '' ? 'Try another search.' : ($contentCount > 0
                ? 'Create a contract from your saved content: company, dates and duration.'
                : 'First save your contract text in Add content, then create the contract here.') ?></p>
            <?php if ($search === ''): ?>
                <a class="btn btn-primary" href="<?= e(url($contentCount > 0 ? '/contracts/create' : '/contracts/content')) ?>"><?= $contentCount > 0 ? 'Create contract' : 'Add content' ?></a>
            <?php endif; ?>
        </div>
    <?php elseif ($open): ?>
        <ul class="wf-cards">
            <?php foreach ($contracts as $c): ?>
                <li>
                    <a class="wf-card<?= (int) $c['id'] === (int) $open['id'] ? ' is-active' : '' ?>" href="<?= e($query(['open' => (int) $c['id'], 'page' => $page > 1 ? $page : ''])) ?>">
                        <span class="wf-card-name" dir="auto"><?= e($c['customer_name']) ?></span>
                        <span class="wf-card-meta"><?= e((string) $c['start_date']) ?> → <?= e((string) $c['end_date']) ?> <i>|</i> <?= e($c['contract_number']) ?></span>
                        <span class="wf-card-foot"><span class="wf-status"><?= e(strtoupper($years($c['duration_years']))) ?></span><span class="wf-card-meta" dir="auto"><?= e((string) $c['content_title']) ?></span></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <div class="wf-table-wrap">
            <table class="wf-table wf-rows-click">
                <thead>
                    <tr>
                        <th>Number</th>
                        <th>Company</th>
                        <th>Content</th>
                        <th>Start</th>
                        <th>End</th>
                        <th>Duration</th>
                        <th>Status</th>
                        <th>Contact</th>
                        <th>Salesman</th>
                        <th class="col-actions"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($contracts as $c): ?>
                    <?php $openUrl = $query(['open' => (int) $c['id'], 'page' => $page > 1 ? $page : '']); ?>
                    <tr data-open-url="<?= e($openUrl) ?>">
                        <td><a class="wf-row-link" href="<?= e($openUrl) ?>"><?= e($c['contract_number']) ?></a></td>
                        <td class="wf-name" dir="auto"><?= e($c['customer_name']) ?></td>
                        <td dir="auto"><?= e((string) $c['content_title']) ?></td>
                        <td><?= e((string) $c['start_date']) ?><div class="wf-sub" dir="rtl"><?= e((string) ($c['start_hijri'] ?? '')) ?></div></td>
                        <td><?= e((string) $c['end_date']) ?><div class="wf-sub" dir="rtl"><?= e((string) ($c['end_hijri'] ?? '')) ?></div></td>
                        <td><span class="wf-pill"><?= e($years($c['duration_years'])) ?></span></td>
                        <?php $st = Contract::status($c); ?>
                        <td><span class="cr-pill is-<?= e($st) ?>"><?= e(['active' => 'Active', 'expiring' => 'Ending soon', 'expired' => 'Expired', 'renewed' => 'Renewed'][$st]) ?></span></td>
                        <td dir="ltr"><?= !empty($c['contact_phone']) ? e((string) $c['contact_phone']) : '<span class="wf-muted">—</span>' ?></td>
                        <td dir="auto"><?= $c['salesman_name'] ? e((string) $c['salesman_name']) : '<span class="wf-muted">—</span>' ?></td>
                        <td class="col-actions"><span class="wf-actions"><?php $menu($c); ?></span></td>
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
    <section class="wf-panel" aria-label="Contract <?= e($open['contract_number']) ?>">
        <header class="wf-panel-head">
            <a class="wf-top-close" href="<?= e($query(['page' => $page > 1 ? $page : ''])) ?>" aria-label="Close"><?= $icon('close', 20) ?></a>
            <div class="wf-panel-title">
                <h1>Contract <?= e($open['contract_number']) ?> <span class="wf-status"><?= e(strtoupper($years($open['duration_years']))) ?></span></h1>
                <span dir="auto"><?= e((string) $open['customer_name']) ?><?= !empty($open['contact_phone']) ? ' · ' . e((string) $open['contact_phone']) : '' ?></span>
            </div>
        </header>
        <div class="wf-panel-actions">
            <a class="btn btn-secondary" href="<?= e(url('/contracts/edit?id=' . (int) $open['id'])) ?>">Edit</a>
            <?php if (empty($open['renewed_by_id'])): ?>
                <a class="btn btn-secondary" href="<?= e(url('/contracts/renew?id=' . (int) $open['id'])) ?>">Renew</a>
            <?php endif; ?>
            <a class="btn btn-secondary" href="<?= e(url('/contracts/view?id=' . (int) $open['id'] . '&print=1')) ?>" target="_blank" rel="noopener"><?= $icon('print') ?> Print</a>
            <button type="button" class="btn btn-primary" data-pdf-url="<?= e(url('/contracts/view?id=' . (int) $open['id'] . '&pdf=1')) ?>"><span data-pdf-label>Download PDF</span></button>
            <?php $menu($open); ?>
        </div>
        <div class="wf-panel-body">
            <button type="button" class="wf-expand" data-panel-expand title="Open full screen" aria-label="Open full screen">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg>
            </button>
            <div class="wf-paper">
                <iframe title="Contract <?= e($open['contract_number']) ?>" src="<?= e(url('/contracts/view?id=' . (int) $open['id'] . '&embed=1')) ?>" data-auto-height loading="lazy"></iframe>
            </div>
        </div>
    </section>
    <?php
    $viewerTitle = 'Contract ' . $open['contract_number'];
    $viewerSrc = url('/contracts/view?id=' . (int) $open['id'] . '&embed=1');
    $viewerDownload = url('/contracts/view?id=' . (int) $open['id'] . '&print=1');
    include VIEW_PATH . '/partials/doc_viewer.php';
    ?>
<?php endif; ?>
</div>
