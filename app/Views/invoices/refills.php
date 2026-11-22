<?php
/** @var array $rows */
/** @var array $counts */
/** @var string $from */
/** @var string $to */
/** @var string $search */
/** @var string $show */

use App\Core\Icon;
use App\Models\Invoice;

$pageClass = 'is-wide';
$q = static function (array $extra) use ($from, $to, $search, $show): string {
    $p = array_filter(array_merge(['from' => $from, 'to' => $to, 'q' => $search, 'show' => $show === 'open' ? '' : $show], $extra), static fn ($v) => $v !== '' && $v !== null);
    return url('/invoices/refills') . ($p ? '?' . http_build_query($p) : '');
};
$label = ['active' => 'Active', 'soon' => 'Due soon', 'expired' => 'Expired', 'refilled' => 'Refilled'];
$pill = ['active' => 'is-active', 'soon' => 'is-amber', 'expired' => 'is-red', 'refilled' => 'is-renewed'];
$dmy = static fn (?string $d): string => $d ? date('d/m/Y', strtotime($d)) : '';
?>
<div class="cr-head">
    <h1>Refill Invoices Tracking <span class="rf-ar" dir="rtl" lang="ar">سجل فواتير إعادة التعبئة</span></h1>
    <p>Invoices with a refill line come back every 6 months. Refills due within 10 days also show on the dashboard.</p>
</div>

<div class="cr-cards">
    <a class="cr-card" href="<?= e($q(['show' => 'active'])) ?>"><small>Active refills</small><strong><?= (int) $counts['active'] ?></strong><span>more than 10 days left</span></a>
    <a class="cr-card is-red" href="<?= e($q(['show' => 'soon'])) ?>"><small>Due within 10 days</small><strong><?= (int) $counts['soon'] ?></strong><span>contact these customers</span></a>
    <a class="cr-card" href="<?= e($q(['show' => 'expired'])) ?>"><small>Expired refills</small><strong><?= (int) $counts['expired'] ?></strong><span>date passed, not refilled</span></a>
    <a class="cr-card" href="<?= e($q(['show' => 'refilled'])) ?>"><small>Refilled</small><strong><?= (int) $counts['refilled'] ?></strong><span>a newer refill invoice exists</span></a>
</div>

<section class="ct-card cr-section">
    <form class="cr-tools" method="get" action="<?= e(url('/invoices/refills')) ?>">
        <nav class="wf-seg cr-seg" aria-label="Show">
            <?php foreach (['open' => 'Open', 'soon' => 'Due soon', 'expired' => 'Expired', 'refilled' => 'Refilled', 'all' => 'All'] as $k => $l): ?>
                <a href="<?= e($q(['show' => $k === 'open' ? '' : $k])) ?>" class="<?= $show === $k ? 'is-on' : '' ?>"><?= e($l) ?></a>
            <?php endforeach; ?>
        </nav>
        <?php if ($show !== 'open'): ?><input type="hidden" name="show" value="<?= e($show) ?>"><?php endif; ?>
        <span class="rf-range" title="Invoice date">
            <?= Icon::svg('nav-reports', 15) ?>
            <input type="date" name="from" value="<?= e($from) ?>" aria-label="From" onchange="this.form.submit()">
            <span aria-hidden="true">→</span>
            <input type="date" name="to" value="<?= e($to) ?>" aria-label="To" onchange="this.form.submit()">
        </span>
        <label class="ct-search cr-search"><?= Icon::svg('search', 16) ?><input type="search" name="q" value="<?= e($search) ?>" placeholder="Search invoice, company, salesman" aria-label="Search"></label>
    </form>

    <?php if (!$rows): ?>
        <p class="ct-empty">No refill invoices here. Choose “Refill” as the Type on an invoice line and finalize the invoice.</p>
    <?php else: ?>
        <div class="wf-table-wrap">
            <table class="wf-table cr-table rf-table">
                <thead>
                    <tr>
                        <th>Invoice no.<small>رقم الفاتورة</small></th>
                        <th>Refill item<small>نوع إعادة التعبئة</small></th>
                        <th>Company<small>اسم الشركة</small></th>
                        <th>Salesman<small>اسم المندوب</small></th>
                        <th>Invoice date<small>تاريخ الفاتورة</small></th>
                        <th>Expiry date<small>تاريخ الانتهاء</small></th>
                        <th class="num">Total value<small>القيمة الإجمالية</small></th>
                        <th>Days remaining<small>الأيام المتبقية</small></th>
                        <th>Status<small>الحالة</small></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr class="<?= $r['state'] === 'soon' ? 'rf-hot' : '' ?>">
                        <td><a class="wf-row-link" href="<?= e(url('/invoices?open=' . (int) $r['id'])) ?>"><?= e(Invoice::label($r)) ?></a><?php if (($r['status'] ?? '') === 'draft'): ?> <span class="cr-pill is-amber">Draft</span><?php endif; ?></td>
                        <td dir="auto" class="rf-items"><?= e((string) ($r['refill_items'] ?? '')) ?></td>
                        <td class="wf-name" dir="auto"><?= e((string) ($r['customer_name'] ?? '')) ?></td>
                        <td dir="auto"><?= e((string) ($r['salesman_name'] ?? '')) ?></td>
                        <td><?= e($dmy($r['invoice_date'])) ?></td>
                        <td><?= e($dmy($r['next_refill_date'])) ?></td>
                        <td class="num"><?= e(fmt_money($r['total'])) ?> SAR</td>
                        <td class="<?= $r['days'] <= 10 && $r['state'] !== 'refilled' ? 'rf-red' : '' ?>"><?= $r['state'] === 'refilled' ? '—' : (int) $r['days'] . ' days' ?></td>
                        <td><span class="cr-pill <?= e($pill[$r['state']]) ?>"><?= e($label[$r['state']]) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
