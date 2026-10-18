<?php
/** @var array $salesmen */
/** @var string $search */

$openAdd = (bool) error('name');
$extraJs = 'js/salesman.js';
?>
<link rel="stylesheet" href="<?= e(asset('css/quotations-list.css')) ?>">
<div class="page-head page-head-row">
    <div>
        <h1>Salesmen</h1>
        <p><?= count($salesmen) ?> <?= count($salesmen) === 1 ? 'salesman' : 'salesmen' ?><?= $search !== '' ? ' found' : '' ?>. Each salesman gets a unique 4-digit ID.</p>
    </div>
    <button class="btn btn-primary btn-sm" type="button" data-open-dialog="salesman-add-dialog">+ Add salesman</button>
</div>

<section class="card">
    <form class="toolbar" method="get" action="<?= e(url('/salesmen')) ?>">
        <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search name or ID" aria-label="Search salesmen">
        <button class="btn btn-secondary btn-sm" type="submit">Search</button>
        <?php if ($search !== ''): ?>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('/salesmen')) ?>">Reset</a>
        <?php endif; ?>
    </form>

    <?php if (!$salesmen): ?>
        <div class="empty-state">
            <strong><?= $search !== '' ? 'No salesmen match your search.' : 'No salesmen yet.' ?></strong>
            <p><?= $search !== '' ? 'Try a different name or ID.' : 'Add a salesman to tag the quotations they requested.' ?></p>
            <?php if ($search === ''): ?>
                <button class="btn btn-primary btn-sm" type="button" data-open-dialog="salesman-add-dialog">+ Add salesman</button>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Quotations</th>
                        <th class="col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($salesmen as $s): ?>
                    <tr>
                        <td><span class="badge badge-blue">#<?= e($s['code']) ?></span></td>
                        <td><strong dir="auto"><?= e($s['name']) ?></strong></td>
                        <td><?= (int) $s['quotation_count'] ?></td>
                        <td class="col-actions">
                            <button class="icon-action" type="button" title="Edit" aria-label="Edit <?= e($s['name']) ?>"
                                    data-edit-salesman data-id="<?= (int) $s['id'] ?>" data-name="<?= e($s['name']) ?>"><?= \App\Core\Icon::svg('edit') ?></button>
                            <form method="post" action="<?= e(url('/salesmen/delete')) ?>" class="inline-form" onsubmit="return confirm('Delete this salesman? Existing quotations keep their name.');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                <button class="icon-action icon-danger" type="submit" title="Delete" aria-label="Delete <?= e($s['name']) ?>"><?= \App\Core\Icon::svg('delete') ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<dialog class="modal" id="salesman-add-dialog" <?= $openAdd ? 'data-open' : '' ?>>
    <form method="post" action="<?= e(url('/salesmen')) ?>" data-busy>
        <?= csrf_field() ?>
        <h2>Add salesman</h2>
        <p class="section-copy">Enter the name. The system gives the salesman a unique 4-digit ID.</p>
        <div class="field">
            <label for="salesman_name">Salesman name <span class="req">*</span></label>
            <input id="salesman_name" name="name" type="text" maxlength="150" dir="auto" required
                   value="<?= e((string) old('name', '')) ?>" aria-invalid="<?= error('name') ? 'true' : 'false' ?>">
            <?php if (error('name')): ?><p class="error"><?= e(error('name')) ?></p><?php endif; ?>
        </div>
        <div class="modal-actions">
            <button class="btn btn-secondary btn-sm" type="button" data-close-dialog>Cancel</button>
            <button class="btn btn-primary btn-sm" type="submit">Add salesman</button>
        </div>
    </form>
</dialog>

<dialog class="modal" id="salesman-edit-dialog">
    <form method="post" action="<?= e(url('/salesmen/update')) ?>" data-busy>
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="edit_salesman_id" value="">
        <h2>Edit salesman</h2>
        <p class="section-copy">The ID cannot be changed.</p>
        <div class="field">
            <label for="edit_salesman_name">Salesman name <span class="req">*</span></label>
            <input id="edit_salesman_name" name="name" type="text" maxlength="150" dir="auto" required>
        </div>
        <div class="modal-actions">
            <button class="btn btn-secondary btn-sm" type="button" data-close-dialog>Cancel</button>
            <button class="btn btn-primary btn-sm" type="submit">Save changes</button>
        </div>
    </form>
</dialog>
