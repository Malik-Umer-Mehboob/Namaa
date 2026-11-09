<?php
/** @var array $list */
/** @var array $batches */
/** @var string $search */
/** @var int $page */
/** @var int $pages */

use App\Core\Icon;
use App\Services\InvoiceImport;

$pageClass = 'is-wide';
$q = static function (array $extra) use ($search): string {
    $p = array_filter(array_merge(['q' => $search], $extra), static fn ($v) => $v !== '' && $v !== null);
    return url('/invoices/imported') . ($p ? '?' . http_build_query($p) : '');
};
$money = static fn ($v): string => $v === null ? '<span class="wf-muted">—</span>' : e(fmt_money($v));
?>
<div class="cr-head">
    <h1>Imported invoices</h1>
    <p>Invoices brought in from Wafeq, Zoho or another program. They are kept for history only: they are not sent to ZATCA again and do not change Mash POS invoice numbers.</p>
</div>

<div class="im-two">
    <section class="ct-card cr-section im-upload">
        <header class="ct-card-head"><h2>1. Import the invoice list</h2></header>
        <form method="post" action="<?= e(url('/invoices/import')) ?>" enctype="multipart/form-data" class="im-form" data-busy>
            <?= csrf_field() ?>
            <label class="field im-source">
                <span>From</span>
                <select name="source">
                    <?php foreach (InvoiceImport::SOURCES as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label class="im-drop">
                <input type="file" name="file" accept=".csv,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required data-im-file>
                <span class="im-drop-icon"><?= Icon::svg('upload', 22) ?></span>
                <span><strong data-im-name>Choose the export file</strong><small>CSV or Excel (.xlsx), up to 10 MB</small></span>
            </label>
            <button class="btn btn-primary" type="submit">Upload and check</button>
        </form>
        <p class="hint im-hint">Read from the file: company, invoice number, invoice date, subtotal, VAT and grand total. You check every row before it is saved.</p>
    </section>

    <section class="ct-card cr-section im-upload">
        <header class="ct-card-head"><h2>2. Attach the invoice PDFs</h2></header>
        <form method="post" action="<?= e(url('/invoices/imported/pdfs')) ?>" enctype="multipart/form-data" class="im-form" data-busy>
            <?= csrf_field() ?>
            <label class="im-drop">
                <input type="file" name="pdfs[]" accept="application/pdf,.pdf" multiple required data-im-pdfs>
                <span class="im-drop-icon"><?= Icon::svg('paper', 22) ?></span>
                <span><strong data-im-pdfs-name>Choose PDF files</strong><small>Several at once (up to 20). The file name must contain the invoice number, e.g. INV-002424.pdf</small></span>
            </label>
            <button class="btn btn-secondary" type="submit">Attach PDFs</button>
        </form>
        <p class="hint im-hint">Each PDF goes to the invoice whose number is in its file name. One PDF can also be attached in the invoice's row below.</p>
    </section>
</div>

<div class="cr-cards">
    <div class="cr-card"><small>Imported invoices</small><strong><?= (int) $list['count'] ?></strong><span><?= (int) $list['pdfs'] ?> with PDF</span></div>
    <div class="cr-card"><small>Grand total</small><strong><span class="wf-cur">SAR</span><?= e(fmt_money($list['total'])) ?></strong><span>with VAT</span></div>
    <div class="cr-card"><small>VAT</small><strong><span class="wf-cur">SAR</span><?= e(fmt_money($list['vat'])) ?></strong><span>where the file had a VAT column</span></div>
</div>

<section class="ct-card cr-section">
    <form class="cr-tools" method="get" action="<?= e(url('/invoices/imported')) ?>">
        <label class="ct-search cr-search"><?= Icon::svg('search', 16) ?><input type="search" name="q" value="<?= e($search) ?>" placeholder="Search number or company" aria-label="Search"></label>
    </form>
    <?php if (!$list['rows']): ?>
        <p class="ct-empty"><?= $search !== '' ? 'Nothing matches your search.' : 'No imported invoices yet. Upload an export file above.' ?></p>
    <?php else: ?>
        <div class="wf-table-wrap">
            <table class="wf-table">
                <thead><tr><th>Invoice date</th><th>Invoice number</th><th>Company</th><th class="num">Subtotal</th><th class="num">VAT</th><th class="num">Grand total</th><th>PDF</th></tr></thead>
                <tbody>
                <?php foreach ($list['rows'] as $r): ?>
                    <tr>
                        <td><?= e((string) $r['invoice_date']) ?></td>
                        <td><strong><?= e((string) $r['external_number']) ?></strong><div class="wf-sub"><?= e(InvoiceImport::SOURCES[$r['source']] ?? 'Imported') ?></div></td>
                        <td class="wf-name" dir="auto"><?= e((string) $r['customer_name']) ?></td>
                        <td class="num"><?= $money($r['subtotal']) ?></td>
                        <td class="num"><?= $money($r['vat_total']) ?></td>
                        <td class="num wf-amount"><span class="wf-cur">SAR</span><?= e(fmt_money($r['total'])) ?></td>
                        <td class="im-pdf">
                            <?php if (!empty($r['pdf_path'])): ?>
                                <a class="cr-btn is-green" href="<?= e(url('/invoices/imported/pdf?id=' . (int) $r['id'])) ?>" target="_blank" rel="noopener"><?= Icon::svg('view', 15) ?> View PDF</a>
                            <?php endif; ?>
                            <form method="post" action="<?= e(url('/invoices/imported/pdf')) ?>" enctype="multipart/form-data" class="im-row-pdf">
                                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                <label class="cr-btn"><?= Icon::svg('upload', 15) ?> <?= empty($r['pdf_path']) ? 'Upload PDF' : 'Replace' ?>
                                    <input type="file" name="pdf" accept="application/pdf,.pdf" onchange="this.form.submit()" hidden>
                                </label>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($pages > 1): ?>
            <nav class="wf-pager im-pager" aria-label="Pagination">
                <?php if ($page > 1): ?><a href="<?= e($q(['page' => $page - 1])) ?>">← Previous</a><?php endif; ?>
                <span>Page <?= (int) $page ?> of <?= (int) $pages ?></span>
                <?php if ($page < $pages): ?><a href="<?= e($q(['page' => $page + 1])) ?>">Next →</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php if ($batches): ?>
<section class="ct-card cr-section">
    <header class="ct-card-head"><h2>Import history</h2></header>
    <div class="wf-table-wrap">
        <table class="wf-table">
            <thead><tr><th>Date</th><th>From</th><th>File</th><th class="num">Imported</th><th class="num">Skipped</th><th class="num">New customers</th><th class="col-actions"></th></tr></thead>
            <tbody>
            <?php foreach ($batches as $b): ?>
                <tr>
                    <td><?= e(substr((string) $b['created_at'], 0, 16)) ?></td>
                    <td><?= e(InvoiceImport::SOURCES[$b['source']] ?? (string) $b['source']) ?></td>
                    <td dir="auto"><?= e((string) $b['file_name']) ?></td>
                    <td class="num"><?= (int) $b['imported_count'] ?></td>
                    <td class="num"><?= (int) $b['skipped_count'] ?></td>
                    <td class="num"><?= (int) $b['customers_created'] ?></td>
                    <td class="col-actions">
                        <form method="post" action="<?= e(url('/invoices/import/delete')) ?>" onsubmit="return confirm('Remove the <?= (int) $b['imported_count'] ?> invoices of this import? Customers stay.');">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                            <button class="cr-btn" type="submit">Remove import</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>
<script>
  document.querySelector('[data-im-file]')?.addEventListener('change', (e) => {
    const f = e.target.files[0];
    if (f) document.querySelector('[data-im-name]').textContent = f.name;
  });
  document.querySelector('[data-im-pdfs]')?.addEventListener('change', (e) => {
    const n = e.target.files.length;
    if (n) document.querySelector('[data-im-pdfs-name]').textContent = n === 1 ? e.target.files[0].name : n + ' PDF files chosen';
  });
</script>
