<?php
/** @var array $invoices */
/** @var int $total */
/** @var int $page */
/** @var int $pages */
/** @var string $search */
/** @var int $salesmanId */
/** @var array $salesmen */

use App\Core\Icon;
use App\Models\Invoice;

$docType = $docType ?? 'invoice';
$zatcaStatuses = $zatcaStatuses ?? [];
$open = $open ?? null;
$openZatca = $openZatca ?? null;
$isNoteTab = $docType !== 'invoice';
$docWord = ['invoice' => 'invoice', 'credit_note' => 'credit note', 'debit_note' => 'debit note'][$docType];
$docTitle = ['invoice' => 'Invoice', 'credit_note' => 'Credit note', 'debit_note' => 'Debit note'];
$query = static function (array $extra) use ($search, $salesmanId, $docType): string {
    $params = array_filter(
        array_merge(['doc' => $docType === 'invoice' ? '' : $docType, 'q' => $search, 'salesman' => $salesmanId ?: ''], $extra),
        static fn ($v) => $v !== '' && $v !== null
    );
    return url('/invoices') . ($params ? '?' . http_build_query($params) : '');
};
$filtered = $search !== '' || $salesmanId > 0;
$icon = static fn (string $name, int $size = 17): string => Icon::svg($name, $size);
$money = static fn ($v): string => '<span class="wf-cur">SAR</span>' . e(fmt_money($v));
$zLabel = ['CLEARED' => 'Cleared', 'REPORTED' => 'Reported', 'PENDING' => 'Pending', 'RETRY_REQUIRED' => 'Retry', 'REJECTED' => 'Rejected', 'FAILED' => 'Failed'];
$extraJs = 'js/quotations-list.js';

$pageClass = 'is-flush' . ($open ? ' is-split' : '');
$topActions = ($open || $isNoteTab) ? '' : '<a class="btn btn-primary" href="' . e(url('/invoices/create')) . '">Create</a>';

$statusPill = static function (array $inv) use ($zatcaStatuses, $zLabel): string {
    $out = Invoice::isIssued($inv) ? '<span class="wf-status is-issued">ISSUED</span>' : '<span class="wf-status">DRAFT</span>';
    $z = $zatcaStatuses[(int) $inv['id']] ?? null;
    if ($z) {
        $out .= ' <span class="zatca-badge zb-' . e(strtolower($z['status'])) . '" title="ZATCA (' . e($z['environment']) . ')">' . e($zLabel[$z['status']] ?? $z['status']) . '</span>';
    }
    // Payment received (the company's own records, not ZATCA): drafts too.
    if (($inv['document_type'] ?? 'invoice') === 'invoice') {
        if (($inv['payment_status'] ?? 'unpaid') === 'paid') {
            $how = ['cash' => 'Cash', 'bank' => 'Bank'][$inv['payment_method'] ?? ''] ?? '';
            $out .= ' <span class="pay-badge is-paid" title="Payment received">Received' . (!empty($inv['paid_at']) ? ' ' . e(date('Y-m-d', strtotime((string) $inv['paid_at']))) : '') . ($how !== '' ? ' · ' . e($how) : '') . '</span>';
        } else {
            $out .= ' <span class="pay-badge" title="Payment not received yet">Not received</span>';
        }
    }
    return $out;
};

// The ⋮ menu of one document (list rows and the side panel share it).
$menu = static function (array $inv) use ($icon, $isNoteTab, $docWord): void {
    $label = Invoice::label($inv);
    $issued = Invoice::isIssued($inv);
    ?>
    <div class="row-menu" data-row-menu>
        <button type="button" class="icon-action" data-row-menu-toggle aria-haspopup="menu" aria-expanded="false" title="More actions" aria-label="More actions for <?= e($label) ?>"><?= $icon('more') ?></button>
        <div class="kebab-menu row-menu-list" role="menu" data-row-menu-list hidden>
            <?php if (!$issued): ?>
                <a role="menuitem" href="<?= e(url('/invoices/edit?id=' . (int) $inv['id'])) ?>"><span class="mi"><?= $icon('edit') ?>Edit</span></a>
                <form method="post" action="<?= e(url('/invoices/issue')) ?>"
                      onsubmit="return confirm('Finalize <?= e($label) ?> now? It is locked and, for companies connected to ZATCA, sent to ZATCA. It can no longer be edited.');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $inv['id'] ?>">
                    <button type="submit" role="menuitem" class="is-primary"><span class="mi"><?= $icon('issue') ?>Finalize</span></button>
                </form>
                <div class="menu-sep" role="separator"></div>
            <?php endif; ?>
            <?php if ($issued && !$isNoteTab): ?>
                <a role="menuitem" href="<?= e(url('/invoices/credit-note?invoice_id=' . (int) $inv['id'])) ?>"><span class="mi"><?= $icon('credit') ?>Credit note</span></a>
                <a role="menuitem" href="<?= e(url('/invoices/debit-note?invoice_id=' . (int) $inv['id'])) ?>"><span class="mi"><?= $icon('debit') ?>Debit note</span></a>
                <div class="menu-sep" role="separator"></div>
            <?php endif; ?>
            <?php if (!$isNoteTab): ?>
                <?php $isPaid = ($inv['payment_status'] ?? 'unpaid') === 'paid'; ?>
                <?php if ($isPaid): ?>
                <form method="post" action="<?= e(url('/invoices/payment-status')) ?>" data-confirm="Mark <?= e(Invoice::label($inv)) ?> as payment not received?" data-confirm-ok="Not received">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $inv['id'] ?>">
                    <input type="hidden" name="status" value="unpaid">
                    <button type="submit" role="menuitem"><span class="mi"><?= $icon('issue') ?>Not received</span></button>
                </form>
                <?php else: ?>
                <button type="button" role="menuitem" data-pay-dialog data-id="<?= (int) $inv['id'] ?>" data-label="<?= e(Invoice::label($inv)) ?>"><span class="mi"><?= $icon('issue') ?>Payment received</span></button>
                <?php endif; ?>
                <div class="menu-sep" role="separator"></div>
            <?php endif; ?>
            <?php if (!$isNoteTab): ?>
                <?php if (\App\Services\Features::on(\App\Core\Auth::organization(), 'delivery_notes')): ?><a role="menuitem" href="<?= e(url('/delivery-notes/create?from=invoice&id=' . (int) $inv['id'])) ?>"><span class="mi"><?= $icon('paper') ?>To delivery note</span></a><?php endif; ?>
            <?php endif; ?>
            <button type="button" role="menuitem" data-print-url="<?= e(url('/invoices/view?id=' . (int) $inv['id'] . '')) ?>"><span class="mi"><?= $icon('print') ?>Print</span></button>
            <button type="button" role="menuitem" data-download-pdf data-url="<?= e(url('/invoices/view?id=' . (int) $inv['id'] . '&pdf=1')) ?>"><span class="mi"><?= $icon('download') ?>Download PDF</span><small data-pdf-state></small></button>
            <?php if ($issued): ?>
                <a role="menuitem" href="<?= e(url('/invoices/zatca-xml?id=' . (int) $inv['id'])) ?>"><span class="mi"><?= $icon('invoice') ?>ZATCA XML</span></a>
            <?php endif; ?>
            <?php if (!$isNoteTab): ?>
                <form method="post" action="<?= e(url('/invoices/copy')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $inv['id'] ?>">
                    <button type="submit" role="menuitem"><span class="mi"><?= $icon('copy') ?>Make a copy</span></button>
                </form>
            <?php endif; ?>
            <div class="menu-sep" role="separator"></div>
            <?php // Invoices are never deleted: drafts are edited, issued ones are corrected with a credit note. ?>
            <button type="button" role="menuitem" disabled><span class="mi"><?= $icon('delete') ?>Delete</span><small><?= $issued ? 'Issued: use a credit note' : 'Not allowed: edit the draft' ?></small></button>
        </div>
    </div>
    <?php
};
$dateCell = static function (array $inv): string {
    return (int) ($inv['date_pending'] ?? 0) === 1
        ? '<a class="date-pending" href="' . e(url('/invoices/edit?id=' . (int) $inv['id'])) . '" title="This copy has no date yet. Open it and pick the date of issue.">Pick date</a>'
        : e((string) $inv['invoice_date']);
};
?>
<link rel="stylesheet" href="<?= e(asset('css/quotations.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/invoices.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/quotations-list.css')) ?>">

<div class="<?= $open ? 'wf-split' : 'wf-split-off' ?>">
<div class="wf-split-list">
    <div class="wf-split-head" <?= $open && !$isNoteTab ? '' : 'hidden' ?>>
        <a class="btn btn-primary btn-sm" href="<?= e(url('/invoices/create')) ?>">Create</a>
    </div>
    <?php
    // Basic package: invoices used this month out of the monthly limit.
    $usage = \App\Services\Features::invoiceUsage(\App\Core\Auth::organization() ?? ['id' => 0]);
    ?>
    <?php if ($usage['limit'] !== null): ?>
        <div class="inv-usage<?= $usage['left'] === 0 ? ' is-full' : ($usage['left'] <= 10 ? ' is-low' : '') ?>">
            <span>This month <b><?= (int) $usage['used'] ?> / <?= (int) $usage['limit'] ?></b> invoices (your package)</span>
            <span class="inv-usage-bar"><i style="width: <?= min(100, (int) round($usage['used'] * 100 / max(1, $usage['limit']))) ?>%"></i></span>
        </div>
    <?php endif; ?>
    <form class="wf-listbar" method="get" action="<?= e(url('/invoices')) ?>" role="search">
        <?php if ($isNoteTab): ?><input type="hidden" name="doc" value="<?= e($docType) ?>"><?php endif; ?>
        <label class="wf-search">
            <?= $icon('search', 20) ?>
            <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search" aria-label="Search invoice, quotation, customer or salesman">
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
        <nav class="wf-seg" aria-label="Document type">
            <a href="<?= e(url('/invoices')) ?>" class="<?= $docType === 'invoice' ? 'is-on' : '' ?>">Invoices</a>
            <a href="<?= e(url('/invoices?doc=credit_note')) ?>" class="<?= $docType === 'credit_note' ? 'is-on' : '' ?>">Credit notes</a>
            <a href="<?= e(url('/invoices?doc=debit_note')) ?>" class="<?= $docType === 'debit_note' ? 'is-on' : '' ?>">Debit notes</a>
        </nav>
    </form>

    <?php if (!$invoices): ?>
        <div class="wf-empty">
            <strong><?= $filtered ? 'Nothing matches your search' : 'No ' . e($docWord) . 's yet' ?></strong>
            <p><?= $filtered ? 'Try a different search or clear the filter.' : ($isNoteTab
                ? 'Open an issued invoice and choose “' . e(ucfirst($docWord)) . '” in its ⋮ menu.'
                : 'Create one here, or convert a Mode 1 quotation with “To invoice”.') ?></p>
            <?php if (!$filtered && !$isNoteTab): ?><a class="btn btn-primary" href="<?= e(url('/invoices/create')) ?>">Create invoice</a><?php endif; ?>
        </div>
    <?php elseif ($open): ?>
        <ul class="wf-cards">
            <?php foreach ($invoices as $inv): ?>
                <li>
                    <a class="wf-card<?= (int) $inv['id'] === (int) $open['id'] ? ' is-active' : '' ?>" href="<?= e($query(['open' => (int) $inv['id'], 'page' => $page > 1 ? $page : ''])) ?>">
                        <span class="wf-card-name" dir="auto"><?= e($inv['customer_name']) ?></span>
                        <span class="wf-card-meta"><?= (int) ($inv['date_pending'] ?? 0) === 1 ? 'No date yet' : e((string) $inv['invoice_date']) ?> <i>|</i> <?= e(Invoice::label($inv)) ?></span>
                        <span class="wf-card-foot"><span><?= $statusPill($inv) ?></span><span class="wf-amount"><?= $money($inv['total']) ?></span></span>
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
                        <th>Type</th>
                        <th>Status</th>
                        <th class="num">VAT</th>
                        <th class="num">Amount</th>
                        <th>Salesman</th>
                        <th class="col-actions"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($invoices as $inv): ?>
                    <?php $openUrl = $query(['open' => (int) $inv['id'], 'page' => $page > 1 ? $page : '']); ?>
                    <tr<?= !empty($newId) && (int) $inv['id'] === (int) $newId ? ' class="is-new"' : '' ?> data-open-url="<?= e($openUrl) ?>">
                        <td><?= $dateCell($inv) ?></td>
                        <td>
                            <a class="wf-row-link<?= Invoice::isIssued($inv) ? '' : ' wf-draft-no' ?>" href="<?= e($openUrl) ?>"><?= e(Invoice::label($inv)) ?></a>
                            <?php if (!empty($inv['quotation_number']) || !empty($inv['original_invoice_number'])): ?>
                                <div class="wf-sub"><?= !empty($inv['quotation_number']) ? 'from ' . e($inv['quotation_number']) : 'for ' . e($inv['original_invoice_number']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="wf-name" dir="auto"><?= e($inv['customer_name']) ?></td>
                        <td><span class="wf-pill"><?= ($inv['invoice_type'] ?? 'standard') === 'simplified' ? 'Simplified' : 'Standard' ?></span></td>
                        <td><?= $statusPill($inv) ?></td>
                        <td class="num"><?= e(fmt_money($inv['vat_total'])) ?></td>
                        <td class="num wf-amount"><?= $money($inv['total']) ?></td>
                        <td dir="auto"><?= e((string) $inv['salesman_name']) ?></td>
                        <td class="col-actions"><span class="wf-actions"><?php $menu($inv); ?></span></td>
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
    <?php
    $oIssued = Invoice::isIssued($open);
    $oTitle = ($docTitle[Invoice::docType($open)] ?? 'Invoice') . ' ' . Invoice::label($open);
    $oZ = $openZatca['status'] ?? null;
    $oMsgs = $openZatca && !empty($openZatca['messages']) ? (json_decode((string) $openZatca['messages'], true) ?: []) : [];
    ?>
    <section class="wf-panel" aria-label="<?= e($oTitle) ?>">
        <header class="wf-panel-head">
            <a class="wf-top-close" href="<?= e($query(['page' => $page > 1 ? $page : ''])) ?>" aria-label="Close"><?= $icon('close', 20) ?></a>
            <div class="wf-panel-title">
                <h1><?= e($oTitle) ?> <?= $oIssued ? '<span class="wf-status is-issued">ISSUED</span>' : '<span class="wf-status">DRAFT</span>' ?>
                    <?php if ($oZ): ?><span class="zatca-badge zb-<?= e(strtolower($oZ)) ?>"><?= e($zLabel[$oZ] ?? $oZ) ?></span><?php endif; ?></h1>
                <span dir="auto"><?= e((string) ($open['customer_name'] ?? '')) ?></span>
            </div>
        </header>
        <div class="wf-panel-actions">
            <?php $waType = 'invoice'; $waId = (int) $open['id']; include VIEW_PATH . '/partials/wa_button.php'; ?>
            <?php if (!$oIssued): ?>
                <a class="btn btn-secondary" href="<?= e(url('/invoices/edit?id=' . (int) $open['id'])) ?>">Edit</a>
                <form method="post" action="<?= e(url('/invoices/issue')) ?>" onsubmit="return confirm('Finalize <?= e(Invoice::label($open)) ?> now? It is locked and, for companies connected to ZATCA, sent to ZATCA. It can no longer be edited.');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $open['id'] ?>">
                    <button class="btn btn-primary" type="submit"><?= $icon('issue') ?> Finalize</button>
                </form>
            <?php elseif (!Invoice::isNote($open)): ?>
                <a class="btn btn-secondary" href="<?= e(url('/invoices/credit-note?invoice_id=' . (int) $open['id'])) ?>">Credit note</a>
                <a class="btn btn-secondary" href="<?= e(url('/invoices/debit-note?invoice_id=' . (int) $open['id'])) ?>">Debit note</a>
            <?php endif; ?>
            <?php if (in_array($oZ, ['PENDING', 'RETRY_REQUIRED', 'FAILED'], true)): ?>
                <form method="post" action="<?= e(url('/invoices/zatca-retry')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $open['id'] ?>">
                    <input type="hidden" name="back" value="panel">
                    <button class="btn btn-primary" type="submit">Send to ZATCA again</button>
                </form>
            <?php endif; ?>
            <?php $menu($open); ?>
        </div>
        <?php if ($oMsgs && (!empty($oMsgs['errors']) || !empty($oMsgs['warnings']))): ?>
            <div class="wf-zmsg <?= $oZ === 'REJECTED' || $oZ === 'FAILED' ? 'is-bad' : 'is-warn' ?>">
                <?php foreach (($oMsgs['errors'] ?? []) as $m): ?><div><?= e((string) $m) ?></div><?php endforeach; ?>
                <?php foreach (($oMsgs['warnings'] ?? []) as $m): ?><div><?= e((string) $m) ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div class="wf-panel-body">
            <button type="button" class="wf-expand" data-panel-expand title="Open full screen" aria-label="Open full screen">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg>
            </button>
            <div class="wf-paper">
                <iframe title="<?= e($oTitle) ?>" src="<?= e(url('/invoices/view?id=' . (int) $open['id'] . '&embed=1')) ?>" data-auto-height loading="lazy"></iframe>
            </div>
        </div>
    </section>
    <?php
    $viewerTitle = $oTitle;
    $viewerSrc = url('/invoices/view?id=' . (int) $open['id'] . '&embed=1');
    $viewerDownload = url('/invoices/view?id=' . (int) $open['id'] . '&pdf=1');
    include VIEW_PATH . '/partials/doc_viewer.php';
    ?>
<?php endif; ?>
</div>

<?php // "Payment received" dialog: date and cash / bank transfer (the company's own records, not ZATCA). ?>
<dialog class="modal pay-dialog" id="pay-dialog">
    <form method="post" action="<?= e(url('/invoices/payment-status')) ?>" data-busy>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="" data-pay-id>
        <input type="hidden" name="status" value="paid">
        <h2>Payment received</h2>
        <p class="section-copy" data-pay-label></p>
        <div class="field">
            <label for="pay_date">Date received</label>
            <input id="pay_date" name="paid_on" type="date" value="<?= e(date('Y-m-d')) ?>" max="<?= e(date('Y-m-d')) ?>" required>
        </div>
        <div class="field">
            <span class="pay-lbl">Received by</span>
            <div class="pay-methods">
                <label class="pay-method"><input type="radio" name="method" value="cash" checked> <span>Cash</span></label>
                <label class="pay-method"><input type="radio" name="method" value="bank"> <span>Bank transfer</span></label>
            </div>
        </div>
        <div class="modal-actions">
            <button class="btn btn-secondary btn-sm" type="button" data-close-dialog>Cancel</button>
            <button class="btn btn-primary btn-sm" type="submit">Save</button>
        </div>
    </form>
</dialog>
<script>
  (function () {
    var dlg = document.getElementById('pay-dialog');
    if (!dlg) return;
    document.addEventListener('click', function (e) {
      var b = e.target.closest && e.target.closest('[data-pay-dialog]');
      if (b) {
        e.preventDefault();
        dlg.querySelector('[data-pay-id]').value = b.getAttribute('data-id');
        dlg.querySelector('[data-pay-label]').textContent = b.getAttribute('data-label');
        dlg.showModal();
      }
      if (e.target.closest && e.target.closest('[data-close-dialog]') && dlg.open) dlg.close();
    }, true);
  })();
</script>
