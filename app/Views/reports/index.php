<?php
/** @var array $salesmen */
/** @var array|null $salesman */
/** @var array $rows */
/** @var array $totals */
/** @var string $from */
/** @var string $to */

$extraJs = 'js/reports.js';
$pageUrl = static function (array $params): string {
    $params = array_filter($params, static fn ($v) => $v !== '' && $v !== null);
    return url('/reports') . ($params ? '?' . http_build_query($params) : '');
};
$range = ['from' => $from, 'to' => $to];
$show = static fn (string $iso): string => date('d-m-Y', strtotime($iso));

// Quick choices in the date dropdown.
$presets = [
    'This month' => [date('Y-m-01'), date('Y-m-t')],
    'Last month' => [date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('last day of last month'))],
    'Last 3 months' => [date('Y-m-01', strtotime('first day of -2 months')), date('Y-m-t')],
    'This year' => [date('Y-01-01'), date('Y-12-31')],
];

// Small inline icons (stroke follows the text colour).
$svg = static function (string $name, int $size = 18): string {
    $paths = [
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'chevron' => '<path d="m9 6 6 6-6 6"/>',
        'back' => '<path d="M19 12H5"/><path d="m12 19-7-7 7-7"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
        'down' => '<path d="m6 9 6 6 6-6"/>',
        'doc' => '<path d="M7 3h7l4 4v14H7z"/><path d="M14 3v4h4M10 12h5M10 16h5"/>',
        'coins' => '<ellipse cx="12" cy="6" rx="7" ry="3"/><path d="M5 6v6c0 1.7 3.1 3 7 3s7-1.3 7-3V6"/><path d="M5 12v6c0 1.7 3.1 3 7 3s7-1.3 7-3v-6"/>',
        'percent' => '<path d="M19 5 5 19"/><circle cx="7" cy="7" r="2.5"/><circle cx="17" cy="17" r="2.5"/>',
        'dollar' => '<circle cx="12" cy="12" r="9"/><path d="M15 9.5c0-1.4-1.3-2.5-3-2.5s-3 1-3 2.3c0 3.2 6 1.8 6 5 0 1.4-1.3 2.7-3 2.7s-3-1.1-3-2.5M12 5.5V7M12 17v1.5"/>',
        'print' => '<path d="M7 9V3h10v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M7 14h10v7H7z"/>',
        'pdf' => '<path d="M7 3h7l4 4v14H7z"/><path d="M14 3v4h4"/><path d="M9.5 17v-4h1.3a1.2 1.2 0 0 1 0 2.4H9.5"/>',
        'download' => '<path d="M12 4v11"/><path d="m7 10 5 5 5-5"/><path d="M5 20h14"/>',
    ];
    return '<svg viewBox="0 0 24 24" width="' . $size . '" height="' . $size . '" fill="none" stroke="currentColor" stroke-width="1.8"'
        . ' stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
};
$person = '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="9" r="4" fill="currentColor"/><path d="M4.5 20.5c1.2-3.7 4.1-5.5 7.5-5.5s6.3 1.8 7.5 5.5" fill="currentColor"/></svg>';
?>
<link rel="stylesheet" href="<?= e(asset('css/reports.css')) ?>">

<?php // Report tabs: salesman sales and the VAT report (quarters, all invoices). ?>
<nav class="rp-tabs" aria-label="Reports">
    <a href="<?= e(url('/reports')) ?>" class="is-on">Salesman report</a>
    <a href="<?= e(url('/reports/vat')) ?>">VAT report · quarters</a>
</nav>
<div class="rp<?= $salesman ? ' has-salesman' : '' ?>" data-report>
    <!-- Left: salesmen -->
    <aside class="rp-side" aria-label="Salesmen">
        <div class="rp-side-head">
            <h2>Select Salesman</h2>
            <label class="rp-search">
                <?= $svg('search', 15) ?>
                <input type="search" placeholder="Search salesman..." aria-label="Search salesman" autocomplete="off" data-salesman-search>
            </label>
        </div>

        <?php if (!$salesmen): ?>
            <div class="rp-empty">
                <strong>No salesmen yet.</strong>
                <p>Add salesmen on the <a href="<?= e(url('/salesmen')) ?>">Salesmen</a> page; each one gets a datasheet here.</p>
            </div>
        <?php else: ?>
            <ul class="rp-salesmen" data-salesman-list>
                <?php foreach ($salesmen as $s): ?>
                    <?php $active = $salesman && (int) $salesman['id'] === (int) $s['id']; ?>
                    <li data-name="<?= e(mb_strtolower($s['name'] . ' ' . $s['code'])) ?>">
                        <a class="rp-salesman<?= $active ? ' is-active' : '' ?>" href="<?= e($pageUrl(['salesman' => (int) $s['id']] + $range)) ?>"
                           <?= $active ? 'aria-current="page"' : '' ?>>
                            <span class="rp-avatar"><?= $person ?></span>
                            <span class="rp-name" dir="auto"><?= e($s['name']) ?></span>
                            <span class="rp-chevron"><?= $svg('chevron', 16) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="rp-empty-line" data-salesman-empty hidden>No salesman matches your search.</p>
        <?php endif; ?>
    </aside>

    <!-- Right: the selected salesman's datasheet -->
    <section class="rp-main" aria-label="Salesman datasheet">
        <div class="rp-bar">
            <a class="rp-back" href="<?= e($pageUrl($range)) ?>" aria-label="Back to salesmen"><?= $svg('back', 18) ?></a>
            <h2>Salesman Datasheet</h2>
        </div>

        <?php if (!$salesman): ?>
            <div class="rp-placeholder">
                <span class="rp-avatar rp-avatar-lg"><?= $person ?></span>
                <strong>Select a salesman</strong>
                <p>Pick a salesman on the left to see every invoice they made, month by month.</p>
            </div>
        <?php else: ?>
            <div class="rp-body">
                <div class="rp-person">
                    <span class="rp-avatar rp-avatar-lg"><?= $person ?></span>
                    <div class="rp-person-text">
                        <strong dir="auto"><?= e($salesman['name']) ?></strong>
                        <span>Salesman <span class="rp-code">#<?= e($salesman['code']) ?></span></span>
                    </div>

                    <div class="rp-tools">
                        <div class="rp-range" data-range>
                            <button type="button" class="rp-range-btn" data-range-toggle aria-haspopup="dialog" aria-expanded="false">
                                <?= $svg('calendar', 16) ?>
                                <span><?= e($show($from)) ?></span>
                                <span class="rp-arrow">&rarr;</span>
                                <span><?= e($show($to)) ?></span>
                                <?= $svg('down', 15) ?>
                            </button>
                            <form class="rp-range-pop" method="get" action="<?= e(url('/reports')) ?>" data-range-pop hidden>
                                <input type="hidden" name="salesman" value="<?= (int) $salesman['id'] ?>">
                                <div class="rp-presets">
                                    <?php foreach ($presets as $label => [$pf, $pt]): ?>
                                        <button type="button" class="<?= $pf === $from && $pt === $to ? 'is-active' : '' ?>"
                                                data-preset-from="<?= e($pf) ?>" data-preset-to="<?= e($pt) ?>"><?= e($label) ?></button>
                                    <?php endforeach; ?>
                                </div>
                                <div class="rp-range-fields">
                                    <label>From <input type="date" name="from" value="<?= e($from) ?>" required></label>
                                    <label>To <input type="date" name="to" value="<?= e($to) ?>" required></label>
                                </div>
                                <button class="btn btn-primary btn-sm" type="submit">Apply</button>
                            </form>
                        </div>
                        <a class="rp-download" href="<?= e(url('/reports/export') . '?' . http_build_query(['salesman' => (int) $salesman['id']] + $range)) ?>"
                           title="Download this datasheet as an Excel file">
                            <?= $svg('download', 16) ?> Download
                        </a>
                    </div>
                </div>

                <div class="rp-stats">
                    <div class="rp-stat">
                        <span class="rp-stat-icon"><?= $svg('doc') ?></span>
                        <div><small>Total Invoices</small><strong><?= (int) $totals['count'] ?></strong></div>
                    </div>
                    <div class="rp-stat">
                        <span class="rp-stat-icon"><?= $svg('coins') ?></span>
                        <div><small>Total Sales Amount</small><strong>SAR <?= e(fmt_money($totals['subtotal'])) ?></strong></div>
                    </div>
                    <div class="rp-stat">
                        <span class="rp-stat-icon"><?= $svg('percent') ?></span>
                        <div><small>Total VAT</small><strong>SAR <?= e(fmt_money($totals['vat'])) ?></strong></div>
                    </div>
                    <div class="rp-stat">
                        <span class="rp-stat-icon"><?= $svg('dollar') ?></span>
                        <div><small>Grand Total</small><strong>SAR <?= e(fmt_money($totals['total'])) ?></strong></div>
                    </div>
                </div>

                <div class="rp-section-head">
                    <h3>Invoices</h3>
                    <label class="rp-search rp-search-sm">
                        <?= $svg('search', 14) ?>
                        <input type="search" placeholder="Search invoice..." aria-label="Search invoice" autocomplete="off" data-invoice-search>
                    </label>
                </div>

                <?php if (!$rows): ?>
                    <div class="rp-empty rp-empty-box">
                        <strong>No invoices in this period.</strong>
                        <p><?= e($salesman['name']) ?> has no invoices dated <?= e($show($from)) ?> to <?= e($show($to)) ?>. Try another date range.</p>
                    </div>
                <?php else: ?>
                    <div class="rp-table-wrap">
                        <table class="rp-table">
                            <thead>
                                <tr>
                                    <th>Company Name</th>
                                    <th>Invoice #</th>
                                    <th>Date</th>
                                    <th>Day</th>
                                    <th class="num">Sub Total</th>
                                    <th class="num">VAT (15%)</th>
                                    <th class="num">Total</th>
                                </tr>
                            </thead>
                            <tbody data-invoice-rows>
                                <?php foreach ($rows as $row): ?>
                                    <tr tabindex="0" data-invoice-id="<?= (int) $row['id'] ?>"
                                        data-search="<?= e(mb_strtolower($row['company'] . ' ' . $row['invoice_number'] . ' ' . $row['date'])) ?>">
                                        <td dir="auto"><?= e($row['company']) ?></td>
                                        <td><?= e($row['invoice_number']) ?></td>
                                        <td><?= e($row['date']) ?></td>
                                        <td><?= e($row['day']) ?></td>
                                        <td class="num"><?= e(fmt_money($row['subtotal'])) ?></td>
                                        <td class="num"><?= e(fmt_money($row['vat'])) ?></td>
                                        <td class="num"><?= e(fmt_money($row['total'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <p class="rp-empty-line" data-invoice-empty hidden>No invoice matches your search.</p>

                    <!-- Details of the selected invoice (filled in by script) -->
                    <div class="rp-detail" data-detail data-detail-url="<?= e(url('/reports/invoice')) ?>" hidden aria-live="polite">
                        <div class="rp-detail-top">
                            <dl class="rp-meta">
                                <div><dt>Company Name</dt><dd><strong data-f="company"></strong></dd></div>
                                <div><dt>Invoice Number</dt><dd data-f="invoice_number"></dd></div>
                                <div><dt>Date</dt><dd data-f="date"></dd></div>
                                <div><dt>Day</dt><dd data-f="day"></dd></div>
                            </dl>
                            <dl class="rp-sum">
                                <div><dt>Sub Total</dt><dd>SAR <span data-f="subtotal"></span></dd></div>
                                <div data-discount-row hidden><dt>Discount</dt><dd>&minus; SAR <span data-f="discount"></span></dd></div>
                                <div><dt>VAT (15%)</dt><dd>SAR <span data-f="vat"></span></dd></div>
                                <div class="is-total"><dt>Total</dt><dd>SAR <span data-f="total"></span></dd></div>
                            </dl>
                        </div>
                        <h4>Items</h4>
                        <div class="rp-table-wrap">
                            <table class="rp-items">
                                <thead>
                                    <tr>
                                        <th class="c-n">#</th>
                                        <th>Item Description</th>
                                        <th class="num">Qty</th>
                                        <th class="num">Unit Price</th>
                                        <th class="num">Total</th>
                                    </tr>
                                </thead>
                                <tbody data-items></tbody>
                            </table>
                        </div>
                        <div class="rp-detail-actions">
                            <a class="btn btn-primary btn-sm rp-btn-icon" href="#" target="_blank" rel="noopener" data-print-link><?= $svg('print', 16) ?> Print Invoice</a>
                            <button type="button" class="btn btn-secondary btn-sm rp-btn-icon" data-export-pdf><?= $svg('pdf', 16) ?> <span data-pdf-label>Export PDF</span></button>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
