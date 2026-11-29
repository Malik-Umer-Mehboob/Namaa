<?php
/** @var array $rows */
/** @var string $search */
use App\Core\Icon;

$pageClass = 'is-wide';
$sum = ['sub' => 0.0, 'vat' => 0.0, 'tot' => 0.0];
foreach ($rows as $r) { $sum['sub'] += (float) $r['subtotal']; $sum['vat'] += (float) $r['vat_total']; $sum['tot'] += (float) $r['total']; }
?>
<div class="cr-head vr-head">
    <div><h1>Purchase invoices</h1><p>Bills from your suppliers. Upload the PDF or a photo (or take it with your phone) and the form fills itself; their VAT is taken off in the VAT report.</p></div>
    <a class="btn btn-primary" href="<?= e(url('/purchases/edit')) ?>">New purchase invoice</a>
</div>
<section class="ct-card cr-section">
    <header class="ct-card-head"><h2>Purchases</h2><span class="ct-badge"><?= count($rows) ?></span>
        <form method="get" action="<?= e(url('/purchases')) ?>" class="it-search"><label class="ct-search"><?= Icon::svg('search', 16) ?><input type="search" name="q" value="<?= e($search) ?>" placeholder="Search supplier, number, VAT number"></label></form>
    </header>
    <?php if (!$rows): ?>
        <p class="ct-empty">No purchase invoices yet. Press <b>New purchase invoice</b> and upload a PDF or a photo.</p>
    <?php else: ?>
        <div class="wf-table-wrap"><table class="wf-table">
            <thead><tr><th>Date</th><th>Supplier</th><th>Invoice no.</th><th class="num">Before VAT</th><th class="num">VAT</th><th class="num">Total</th><th>Paid by</th><th>Bought by</th><th class="col-actions"></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e((string) $r['invoice_date']) ?></td>
                    <td dir="auto"><strong><?= e((string) $r['supplier_name']) ?></strong><?php if ($r['supplier_vat']): ?><div class="wf-sub">VAT <?= e((string) $r['supplier_vat']) ?></div><?php endif; ?></td>
                    <td><?= e((string) ($r['invoice_number'] ?? '—')) ?></td>
                    <td class="num"><?= e(fmt_money($r['subtotal'])) ?></td>
                    <td class="num"><?= e(fmt_money($r['vat_total'])) ?></td>
                    <td class="num"><strong><?= e(fmt_money($r['total'])) ?></strong></td>
                    <td><?= e(['cash' => 'Cash', 'bank' => 'Bank', 'credit' => 'Credit'][$r['payment_method'] ?? ''] ?? '—') ?></td>
                    <td dir="auto"><?= e((string) ($r['salesman_name'] ?? 'Myself')) ?></td>
                    <td class="col-actions mb-acts">
                        <a class="mb-ico" href="<?= e(url('/purchases/edit?id=' . (int) $r['id'])) ?>" title="Edit" aria-label="Edit"><?= Icon::svg('edit', 17) ?></a>
                        <?php if ($r['attachment_path']): ?><a class="mb-ico" href="<?= e(url('/purchases/file?id=' . (int) $r['id'])) ?>" target="_blank" rel="noopener" title="Original invoice" aria-label="Original invoice"><?= Icon::svg('eye', 17) ?></a><?php endif; ?>
                        <form method="post" action="<?= e(url('/purchases/delete')) ?>" data-confirm="Remove this purchase invoice?" data-confirm-ok="Remove" data-confirm-danger="1">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <button class="mb-ico" type="submit" title="Remove" aria-label="Remove"><?= Icon::svg('delete', 16) ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot><tr><th colspan="3">Total</th><th class="num"><?= e(fmt_money($sum['sub'])) ?></th><th class="num"><?= e(fmt_money($sum['vat'])) ?></th><th class="num"><?= e(fmt_money($sum['tot'])) ?></th><th colspan="3"></th></tr></tfoot>
        </table></div>
    <?php endif; ?>
</section>
