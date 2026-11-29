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
                        <th>Records</th>
                        <th>Status</th>
                        <th class="col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($salesmen as $s): ?>
                    <tr>
                        <td><span class="badge badge-blue">#<?= e($s['code']) ?></span></td>
                        <td><strong dir="auto"><?= e($s['name']) ?></strong></td>
                        <?php
                        $active = (int) ($s['is_active'] ?? 1) === 1;
                        $total = (int) $s['quotation_count'] + (int) $s['invoice_count'] + (int) $s['contract_count'] + (int) $s['memo_count'];
                        ?>
                        <td class="sm-records">
                            <?php if (!empty($s['iqama_number']) || !empty($s['whatsapp'])): ?><div class="sm-iqama"><?= !empty($s['iqama_number']) ? 'Iqama ' . e((string) $s['iqama_number']) : '' ?><?= !empty($s['whatsapp']) ? ' · WhatsApp ' . e((string) $s['whatsapp']) : '' ?></div><?php endif; ?>
                            <span title="Quotations"><?= (int) $s['quotation_count'] ?> quotations</span> ·
                            <span title="Invoices"><?= (int) $s['invoice_count'] ?> invoices</span> ·
                            <span title="Contract papers"><?= (int) $s['contract_count'] ?> contracts</span><?php if ((int) $s['memo_count'] > 0): ?> · <span><?= (int) $s['memo_count'] ?> memo books</span><?php endif; ?>
                        </td>
                        <td><span class="cr-pill <?= $active ? 'is-active' : 'is-red' ?>"><?= $active ? 'Active' : 'Inactive' ?></span></td>
                        <td class="col-actions">
                            <button class="icon-action" type="button" title="Edit" aria-label="Edit <?= e($s['name']) ?>"
                                    data-edit-salesman data-id="<?= (int) $s['id'] ?>" data-name="<?= e($s['name']) ?>" data-iqama="<?= e((string) ($s['iqama_number'] ?? '')) ?>" data-wa="<?= e((string) ($s['whatsapp'] ?? '')) ?>"><?= \App\Core\Icon::svg('edit') ?></button>
                            <form method="post" action="<?= e(url('/salesmen/status')) ?>" class="inline-form"
                                  data-confirm="<?= $active ? e('Deactivate ' . $s['name'] . '? No new quotation, invoice, contract paper or memo book can be made in his name. All his records stay.') : e('Activate ' . $s['name'] . ' again?') ?>"
                                  data-confirm-ok="<?= $active ? 'Deactivate' : 'Activate' ?>" data-confirm-danger="<?= $active ? '1' : '0' ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                <input type="hidden" name="active" value="<?= $active ? '0' : '1' ?>">
                                <button class="sm-toggle <?= $active ? 'is-off' : 'is-on' ?>" type="submit"><?= $active ? 'Deactivate' : 'Activate' ?></button>
                            </form>
                            <?php if ($total === 0): ?>
                            <form method="post" action="<?= e(url('/salesmen/delete')) ?>" class="inline-form" data-confirm="<?= e('Delete ' . $s['name'] . '? He has no records, so he can be removed completely.') ?>" data-confirm-ok="Delete" data-confirm-danger="1">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                                <button class="icon-action icon-danger" type="submit" title="Delete" aria-label="Delete <?= e($s['name']) ?>"><?= \App\Core\Icon::svg('delete') ?></button>
                            </form>
                            <?php else: ?>
                            <button class="icon-action is-locked" type="button" title="Has records: deactivate instead" aria-label="Cannot delete"
                                    data-notice="error" data-notice-text="<?= e($s['name'] . ' cannot be deleted: ' . (int) $s['quotation_count'] . ' quotations, ' . (int) $s['invoice_count'] . ' invoices, ' . (int) $s['contract_count'] . ' contract papers and ' . (int) $s['memo_count'] . ' memo books are in his name. Deactivate him instead; all his records stay.') ?>"><?= \App\Core\Icon::svg('delete') ?></button>
                            <?php endif; ?>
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
        <div class="field">
            <label for="salesman_iqama">Iqama number</label>
            <input id="salesman_iqama" name="iqama_number" type="text" inputmode="numeric" maxlength="10" dir="ltr" placeholder="10 digits (optional)" value="<?= e((string) old('iqama_number', '')) ?>">
        </div>
        <div class="field">
            <label for="salesman_wa">WhatsApp number</label>
            <input id="salesman_wa" name="whatsapp" type="tel" inputmode="tel" maxlength="20" dir="ltr" placeholder="05X XXX XXXX (optional)" value="<?= e((string) old('whatsapp', '')) ?>">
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
        <div class="field">
            <label for="edit_salesman_iqama">Iqama number</label>
            <input id="edit_salesman_iqama" name="iqama_number" type="text" inputmode="numeric" maxlength="10" dir="ltr" placeholder="10 digits (optional)">
        </div>
        <div class="field">
            <label for="edit_salesman_wa">WhatsApp number</label>
            <input id="edit_salesman_wa" name="whatsapp" type="tel" inputmode="tel" maxlength="20" dir="ltr" placeholder="05X XXX XXXX (optional)">
        </div>
        <div class="modal-actions">
            <button class="btn btn-secondary btn-sm" type="button" data-close-dialog>Cancel</button>
            <button class="btn btn-primary btn-sm" type="submit">Save changes</button>
        </div>
    </form>
</dialog>
