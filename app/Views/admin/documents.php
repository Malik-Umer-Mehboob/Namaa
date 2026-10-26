<?php
/** @var array $rows */
use App\Models\AdminClients;

$docWord = ['invoice' => 'Invoice', 'credit_note' => 'Credit note', 'debit_note' => 'Debit note'];
$q = static fn (array $extra) => url(admin_path('/documents')) . '?' . http_build_query(array_filter(['q' => $search, 'org' => $orgId ?: '', 'zatca' => $zatca] + $extra, static fn ($v) => $v !== '' && $v !== null));
?>
<div class="page-head">
    <h1>All documents</h1>
    <p>Invoices, credit notes and debit notes of every client, newest first.</p>
</div>
<section class="card">
    <form class="toolbar" method="get" action="<?= e(url(admin_path('/documents'))) ?>">
        <input type="search" name="q" value="<?= e($search) ?>" placeholder="Number or customer" aria-label="Search">
        <select name="org" aria-label="Client">
            <option value="">All clients</option>
            <?php foreach ($orgs as $o): ?>
                <option value="<?= (int) $o['id'] ?>" <?= (int) $o['id'] === $orgId ? 'selected' : '' ?>><?= e(AdminClients::name($o)) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="zatca" aria-label="ZATCA">
            <?php foreach (['' => 'Any ZATCA status', 'accepted' => 'Cleared / Reported', 'waiting' => 'Waiting / retry / failed', 'rejected' => 'Rejected', 'not_sent' => 'Issued, not sent'] as $k => $l): ?>
                <option value="<?= e($k) ?>" <?= $zatca === $k ? 'selected' : '' ?>><?= e($l) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-secondary btn-sm" type="submit">Filter</button>
        <span class="muted"><?= (int) $total ?> found</span>
    </form>
    <?php if (!$rows): ?>
        <div class="empty-state"><strong>No documents.</strong></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Client</th><th>Number</th><th>Document</th><th>Date</th><th>Customer</th><th class="num">Total</th><th>Status</th><th>ZATCA</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td dir="auto"><a href="<?= e(url(admin_path('/clients/view?id=') . (int) $r['organization_id'])) ?>"><?= e(AdminClients::name(['id' => $r['organization_id']] + $r)) ?></a></td>
                        <td><a href="<?= e(url(admin_path('/clients/document')) . '?' . http_build_query(['org' => (int) $r['organization_id'], 'id' => (int) $r['id']])) ?>" target="_blank" rel="noopener"><?= e((string) ($r['invoice_number'] ?: 'Draft #' . (int) $r['id'])) ?></a></td>
                        <td><?= e($docWord[$r['document_type']] ?? $r['document_type']) ?> · <?= e(ucfirst((string) $r['invoice_type'])) ?></td>
                        <td><?= e((string) $r['invoice_date']) ?></td>
                        <td dir="auto"><?= e((string) $r['customer_name']) ?></td>
                        <td class="num">SAR <?= e(fmt_money($r['total'])) ?></td>
                        <td><?= e(ucfirst((string) $r['status'])) ?></td>
                        <td><?php if ($r['zatca_status']): ?><span class="ad-badge <?= in_array($r['zatca_status'], ['CLEARED', 'REPORTED'], true) ? 'ad-active' : (in_array($r['zatca_status'], ['REJECTED', 'FAILED'], true) ? 'ad-blocked' : 'ad-pending') ?>"><?= e((string) $r['zatca_status']) ?></span> <span class="muted"><?= e((string) $r['zatca_env']) ?></span><?php else: ?>—<?php endif; ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($pages > 1): ?>
            <nav class="pagination" aria-label="Pagination">
                <?php if ($page > 1): ?><a class="btn btn-secondary btn-sm" href="<?= e($q(['page' => $page - 1])) ?>">← Previous</a><?php endif; ?>
                <span>Page <?= (int) $page ?> of <?= (int) $pages ?></span>
                <?php if ($page < $pages): ?><a class="btn btn-secondary btn-sm" href="<?= e($q(['page' => $page + 1])) ?>">Next →</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
