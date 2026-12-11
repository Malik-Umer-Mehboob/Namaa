<?php
/**
 * Company dashboard (or one salesman's dashboard), colourful design (client's option 2).
 * @var array $stats
 * @var array $salesmen
 * @var array|null $salesman
 * @var array $organization
 */
use App\Services\DashboardStats as DS;

$pageClass = 'is-wide';
$s = $stats;
$rangeKey = $rangeKey ?? '';
$hasRange = !empty($range);
$fmtD = static fn (string $d): string => date('d-m-Y', strtotime($d));
$periodLabel = match ($rangeKey) {
    'week' => 'This week', 'month' => 'This month', 'year' => 'This year',
    'custom' => $hasRange ? ($range['from'] === $range['to'] ? $fmtD($range['from']) : $fmtD($range['from']) . ' – ' . $fmtD($range['to'])) : 'Today',
    default => 'Today',
};
$workedLabel = match ($rangeKey) {
    'week' => 'Salesmen who worked this week', 'month' => 'Salesmen who worked this month', 'year' => 'Salesmen who worked this year',
    'custom' => 'Salesmen who worked in these dates',
    default => 'Salesmen who worked today',
};
$topLabel = match ($rangeKey) {
    'week' => 'Top this week', 'month' => 'Top this month', 'year' => 'Top this year', 'custom' => 'Top in these dates', default => 'Top today',
};
$smKeep = $salesman ? ['salesman' => (int) $salesman['id']] : [];
$rangeUrl = static fn (string $k): string => url('/dashboard') . '?' . http_build_query(array_filter($smKeep + ['range' => $k]));
$money = static fn (float $v): string => fmt_money($v);
$num = static fn (float $v): string => number_format($v, (abs($v - round($v)) > 0.004) ? 2 : 0);
$svg = static fn (string $body, int $sz = 22): string => '<svg viewBox="0 0 24 24" width="' . $sz . '" height="' . $sz . '" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $body . '</svg>';
$ic = [
    'dash' => $svg('<rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="4.5" rx="1.5"/><rect x="13.5" y="11" width="7" height="9.5" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/>', 26),
    'quote' => $svg('<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M9 12.5h6M9 16h6M9 9h2"/>', 34),
    'invoice' => $svg('<path d="M6 3h12v18l-2.2-1.5L13.6 21 12 19.5 10.4 21l-2.2-1.5L6 21z"/><path d="M9 8h6M9 11.5h6M9 15h4"/>', 34),
    'contract' => $svg('<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h4"/><path d="M14 3v5h5v3"/><circle cx="16.5" cy="15.5" r="2.5"/><path d="m15 17.7-.8 3.3 2.3-1.2 2.3 1.2-.8-3.3"/>', 34),
    'total' => $svg('<rect x="3" y="6" width="15" height="11" rx="2"/><path d="M7 20h12a2 2 0 0 0 2-2V9"/><circle cx="10.5" cy="11.5" r="2.2"/>', 20),
    'vat' => $svg('<path d="m19 5-14 14"/><circle cx="7" cy="7" r="2"/><circle cx="17" cy="17" r="2"/>', 20),
    'cvalue' => $svg('<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M13.5 11.5H11a1.2 1.2 0 0 0 0 2.5h2a1.2 1.2 0 0 1 0 2.5h-2.6M12 10.5v1M12 16.5v1"/>', 20),
    'earn' => $svg('<path d="m3 17 6-6 4 4 8-8"/><path d="M15 7h6v6"/>', 20),
    'paid' => $svg('<circle cx="12" cy="12" r="9"/><path d="m8.5 12 2.5 2.5 4.5-5"/>', 22),
    'unpaid' => $svg('<path d="M21 12a9 9 0 1 1-9-9"/><path d="M12 7v5l3 2"/><path d="M18 3v4M18 10h.01"/>', 22),
    'bell' => $svg('<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/><path d="M4 2C2.8 3.7 2 5.7 2 8M22 8c0-2.3-.8-4.3-2-6"/>', 22),
    'glass' => $svg('<path d="M6 2h12M6 22h12"/><path d="M7 2v4a5 5 0 0 0 10 0V2M7 22v-4a5 5 0 0 1 10 0v4"/>', 22),
    'team' => $svg('<circle cx="9" cy="8" r="3.2"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6"/><path d="M16 4.5a3.2 3.2 0 0 1 0 6.2M21 20c0-2.7-1.6-5-4-5.8"/>', 22),
    'trophy' => $svg('<path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0z"/><path d="M17 5h3v2a3 3 0 0 1-3 3M7 5H4v2a3 3 0 0 0 3 3"/>', 15),
    'me' => $svg('<circle cx="12" cy="8" r="3.5"/><path d="M5 20c0-3.9 3.1-7 7-7s7 3.1 7 7"/>', 18),
];
$days = static function (string $d): int {
    return (int) floor((strtotime($d) - strtotime(date('Y-m-d'))) / 86400);
};
$dayBadge = static function (int $n): string {
    $txt = $n <= 0 ? '<span>Today</span>' : '<b>' . $n . '</b> <span>' . ($n === 1 ? 'day' : 'days') . '</span>';
    return '<span class="cd3-days ' . ($n <= 7 ? 'is-red' : 'is-amber') . '">' . $txt . '</span>';
};
$initials = static function (string $name): string {
    $parts = preg_split('/\s+/u', trim($name)) ?: [''];
    return mb_strtoupper(mb_substr($parts[0], 0, 1) . (isset($parts[1]) ? mb_substr($parts[1], 0, 1) : ''));
};
$avatarTones = ['cd3-av-amber', 'cd3-av-blue', 'cd3-av-green', 'cd3-av-purple', 'cd3-av-red'];
$salesDash = \App\Services\Features::on($organization ?? null, 'salesman_dashboard');

// Salesmen who worked in the period (every active one is counted in "N active").
$smById = [];
foreach ($salesmen as $sm) {
    $smById[(int) $sm['id']] = $sm;
}
$activeCount = count(array_filter($salesmen, static fn ($x) => (int) ($x['is_active'] ?? 1) === 1));
$worked = [];
foreach ($s['team'] as $id => $t) {
    if ($id === 0 || !isset($smById[$id])) {
        continue;
    }
    $worked[] = $t + ['name' => (string) $smById[$id]['name'], 'code' => (string) $smById[$id]['code'], 'sum' => $t['q'] + $t['c'] + $t['i']];
}
usort($worked, static fn ($a, $b) => [$b['sum'], $b['i']] <=> [$a['sum'], $a['i']] ?: strcmp($a['name'], $b['name']));
$own = $s['team'][0] ?? null;
$toneOf = [];
foreach (array_values($salesmen) as $k => $sm) {
    $toneOf[(int) $sm['id']] = $avatarTones[$k % count($avatarTones)];
}
$earn = $s['invoiceValueToday'] + $s['contractValueToday'];
?>
<div class="cd3">
    <header class="cd3-card cd3-head">
        <div class="cd3-title">
            <span class="cd3-hicon"><?= $ic['dash'] ?></span>
            <div>
                <h1><?= $salesman ? e((string) $salesman['name']) : 'Dashboard' ?></h1>
                <p class="cd3-date">
                    <span data-date-en><?= e(date('l, d-m-Y')) ?></span>
                    <span class="cd3-sep">·</span><span dir="rtl" data-date-ar></span>
                    <span class="cd3-sep" data-date-hijri-sep hidden>·</span><span dir="rtl" data-date-hijri></span>
                </p>
            </div>
        </div>
        <div class="cd3-controls">
            <?php if ($salesDash && $salesmen): ?>
            <form method="get" action="<?= e(url('/dashboard')) ?>" class="cd3-sm">
                <?php if ($rangeKey !== ''): ?><input type="hidden" name="range" value="<?= e($rangeKey) ?>"><?php endif; ?>
                <?php if ($rangeKey === 'custom' && $hasRange): ?><input type="hidden" name="from" value="<?= e($range['from']) ?>"><input type="hidden" name="to" value="<?= e($range['to']) ?>"><?php endif; ?>
                <label for="db-salesman" class="sr-only">Salesman</label>
                <span class="cd3-sm-ico"><?= $ic['me'] ?></span>
                <select id="db-salesman" name="salesman" onchange="this.form.submit()">
                    <option value="">All salesmen (company)</option>
                    <?php foreach ($salesmen as $sm): ?>
                        <option value="<?= (int) $sm['id'] ?>" <?= $salesman && (int) $salesman['id'] === (int) $sm['id'] ? 'selected' : '' ?>><?= e((string) $sm['name']) ?> (<?= e((string) $sm['code']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </form>
            <?php endif; ?>
            <nav class="cd3-pills" aria-label="Period">
                <?php foreach (['' => 'Today', 'week' => 'Week', 'month' => 'Month', 'year' => 'Year'] as $k => $l): ?>
                    <a href="<?= e($rangeUrl($k)) ?>" class="<?= $rangeKey === $k ? 'is-on' : '' ?>"><?= e($l) ?></a>
                <?php endforeach; ?>
                <button type="button" class="<?= $rangeKey === 'custom' ? 'is-on' : '' ?>" data-cd3-custom aria-expanded="<?= $rangeKey === 'custom' ? 'true' : 'false' ?>">Custom dates</button>
            </nav>
        </div>
        <form method="get" action="<?= e(url('/dashboard')) ?>" class="cd3-range" data-cd3-range <?= $rangeKey === 'custom' ? '' : 'hidden' ?>>
            <?php if ($salesman): ?><input type="hidden" name="salesman" value="<?= (int) $salesman['id'] ?>"><?php endif; ?>
            <input type="hidden" name="range" value="custom">
            <label><span>From</span><input type="date" name="from" value="<?= e($rangeKey === 'custom' && $hasRange ? $range['from'] : date('Y-m-01')) ?>" required></label>
            <label><span>To</span><input type="date" name="to" value="<?= e($rangeKey === 'custom' && $hasRange ? $range['to'] : date('Y-m-d')) ?>" required></label>
            <button class="btn btn-primary btn-sm" type="submit">Show</button>
        </form>
    </header>

    <?php if ($salesman): ?>
        <div class="cd3-note"><?= $ic['me'] ?><span>All numbers on this page are for this salesman only.</span><a href="<?= e(url('/dashboard')) ?>">← Back to the company dashboard</a></div>
    <?php endif; ?>

    <div class="cd3-big">
        <a class="cd3-bigbox cd3-blue" href="<?= e(url('/quotations')) ?>">
            <span><small>Quotations</small><strong><?= (int) $s['quotes'] ?></strong></span>
            <i class="cd3-bigico"><?= $ic['quote'] ?></i>
        </a>
        <a class="cd3-bigbox cd3-green" href="<?= e(url('/invoices')) ?>">
            <span><small>Invoices</small><strong><?= (int) $s['invoicesToday'] ?></strong></span>
            <i class="cd3-bigico"><?= $ic['invoice'] ?></i>
        </a>
        <a class="cd3-bigbox cd3-purple" href="<?= e(url('/contracts/papers')) ?>">
            <span><small>Contracts</small><strong><?= (int) $s['contracts'] ?></strong></span>
            <i class="cd3-bigico"><?= $ic['contract'] ?></i>
        </a>
    </div>

    <div class="cd3-money">
        <article class="cd3-mbox cd3-m-blue"><header><i><?= $ic['total'] ?></i><span>Invoice total</span></header><strong><?= e($num($s['invoiceValueToday'])) ?> <small>SAR</small></strong></article>
        <article class="cd3-mbox cd3-m-amber"><header><i><?= $ic['vat'] ?></i><span>VAT</span></header><strong><?= e($num($s['invoiceVatToday'])) ?> <small>SAR</small></strong></article>
        <article class="cd3-mbox cd3-m-purple"><header><i><?= $ic['cvalue'] ?></i><span>Contract value</span></header><strong><?= e($num($s['contractValueToday'])) ?> <small>SAR</small></strong></article>
        <article class="cd3-mbox cd3-m-green"><header><i><?= $ic['earn'] ?></i><span>Expected earnings</span></header><strong><?= e($num($earn)) ?> <small>SAR</small></strong></article>
    </div>

    <div class="cd3-grid">
        <div class="cd3-col">
            <div class="cd3-pay">
                <a class="cd3-paybox cd3-paid" href="<?= e(url('/invoices')) ?>">
                    <header><?= $ic['paid'] ?><span>Paid</span></header>
                    <strong><?= (int) $s['paidR'] ?></strong>
                    <small><?= e($num($s['paidTotalR'])) ?> SAR</small>
                </a>
                <a class="cd3-paybox cd3-unpaid" href="<?= e(url('/invoices')) ?>">
                    <header><?= $ic['unpaid'] ?><span>Unpaid</span></header>
                    <strong><?= (int) $s['unpaidR'] ?></strong>
                    <small><?= e($num($s['unpaidTotalR'])) ?> SAR</small>
                </a>
            </div>

            <section class="cd3-card cd3-list">
                <header><span class="cd3-sico cd3-g-red"><?= $ic['bell'] ?></span><h2>Contracts ending soon</h2></header>
                <?php if (!$s['expiring']): ?>
                    <p class="cd3-empty">No contract paper ends in the next <?= DS::EXPIRY_DAYS ?> days.</p>
                <?php else: ?>
                    <ul>
                        <?php foreach ($s['expiring'] as $c): ?>
                            <li><a href="<?= e(url('/contracts/view?id=' . (int) $c['id'])) ?>" dir="auto"><?= e((string) $c['customer_name']) ?><small><?= e((string) $c['contract_number']) ?></small></a><?= $dayBadge($days((string) $c['end_date'])) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>

            <section class="cd3-card cd3-list">
                <header><span class="cd3-sico cd3-g-amber"><?= $ic['glass'] ?></span><h2>Invoices ending soon</h2><span class="cd3-sub">Refill due</span></header>
                <?php if (!$s['refills']): ?>
                    <p class="cd3-empty">No fire extinguisher refill is due in the next <?= DS::REFILL_DAYS ?> days.</p>
                <?php else: ?>
                    <ul>
                        <?php foreach ($s['refills'] as $r): ?>
                            <li><a href="<?= e(url('/invoices?open=' . (int) $r['id'])) ?>"><?= e((string) $r['invoice_number']) ?><small dir="auto"><?= e((string) $r['customer_name']) ?></small></a><?= $dayBadge($days((string) $r['next_refill_date'])) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </div>

        <section class="cd3-card cd3-team">
            <header>
                <span class="cd3-sico cd3-g-blue"><?= $ic['team'] ?></span>
                <h2><?= e($salesman ? $periodLabel : $workedLabel) ?></h2>
                <?php if (!$salesman): ?><span class="cd3-active"><b><?= (int) $activeCount ?></b> <span>active</span></span><?php endif; ?>
            </header>
            <?php if ($salesman): ?>
                <?php $mine = $s['team'][(int) $salesman['id']] ?? ['q' => 0, 'c' => 0, 'i' => 0]; ?>
                <div class="cd3-mine">
                    <div><b class="cd3-chip cd3-c-q"><?= (int) $mine['q'] ?></b><span>Quotations</span></div>
                    <div><b class="cd3-chip cd3-c-c"><?= (int) $mine['c'] ?></b><span>Contracts</span></div>
                    <div><b class="cd3-chip cd3-c-i"><?= (int) $mine['i'] ?></b><span>Invoices</span></div>
                </div>
                <div class="cd3-quick">
                    <a href="<?= e(url('/invoices/create')) ?>">+ New invoice</a>
                    <a href="<?= e(url('/quotations/create')) ?>">+ New quotation</a>
                    <a href="<?= e(url('/contracts/create')) ?>">+ New contract</a>
                </div>
            <?php elseif (!$worked && !$own): ?>
                <p class="cd3-empty cd3-empty-big"><?= $salesmen ? 'No salesman made a quotation, contract or invoice in this period.' : 'No salesmen yet.' ?></p>
            <?php else: ?>
                <div class="cd3-thead"><span>Salesman</span><span class="cd3-h-q">Quote</span><span class="cd3-h-c">Contract</span><span class="cd3-h-i">Invoice</span></div>
                <div class="cd3-rows">
                    <?php foreach ($worked as $k => $w): $isTop = $k === 0 && $w['sum'] > 0 && (count($worked) === 1 || [$w['sum'], $w['i']] > [$worked[1]['sum'], $worked[1]['i']]); ?>
                        <<?= $salesDash ? 'a href="' . e(url('/dashboard?salesman=' . $w['id'])) . '"' : 'div' ?> class="cd3-row<?= $isTop ? ' is-top' : '' ?>" title="<?= $salesDash ? e('Open the dashboard of ' . $w['name']) : '' ?>">
                            <span class="cd3-who">
                                <span class="cd3-av <?= e($toneOf[$w['id']] ?? 'cd3-av-blue') ?>"><?= e($initials($w['name'])) ?></span>
                                <span><b dir="auto"><?= e($w['name']) ?></b><?php if ($isTop): ?><small class="cd3-top"><?= $ic['trophy'] ?> <?= e($topLabel) ?></small><?php endif; ?></span>
                            </span>
                            <?php foreach (['q', 'c', 'i'] as $kk): ?>
                                <span class="cd3-cell"><?= $w[$kk] > 0 ? '<b class="cd3-chip cd3-c-' . $kk . '">' . (int) $w[$kk] . '</b>' : '<b class="cd3-zero">0</b>' ?></span>
                            <?php endforeach; ?>
                        </<?= $salesDash ? 'a' : 'div' ?>>
                    <?php endforeach; ?>
                    <?php if ($own && ($own['q'] + $own['c'] + $own['i']) > 0): ?>
                        <div class="cd3-row is-own">
                            <span class="cd3-who"><span class="cd3-av cd3-av-grey"><?= $ic['me'] ?></span><span><b>You</b><small>No salesman</small></span></span>
                            <?php foreach (['q', 'c', 'i'] as $kk): ?>
                                <span class="cd3-cell"><?= $own[$kk] > 0 ? '<b class="cd3-chip cd3-c-' . $kk . '">' . (int) $own[$kk] . '</b>' : '<b class="cd3-zero">0</b>' ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <section class="cd3-card cd3-perf">
        <header><span class="cd3-sico cd3-g-purple"><?= $ic['earn'] ?></span><h2>Performance</h2><span class="cd3-sub">Invoice value · last 12 months</span><strong class="cd3-perf-total"><?= riyal() ?> <?= e($money(array_sum($s['months']))) ?></strong></header>
        <?php $chartMonths = $s['months']; $chartId = 'cd3perf'; include VIEW_PATH . '/partials/line_chart.php'; ?>
    </section>
</div>

<script>
  (function () {
    // Today's date in Arabic (Gregorian) and Hijri (Umm al-Qura): day-month-year in digits.
    try {
      var now = new Date();
      var dmy = function (locale) {
        var p = {};
        new Intl.DateTimeFormat(locale, { day: '2-digit', month: '2-digit', year: 'numeric' }).formatToParts(now).forEach(function (x) { p[x.type] = x.value; });
        return p.day + '-' + p.month + '-' + String(p.year).replace(/[^\d٠-٩]/g, '');
      };
      var wd = new Intl.DateTimeFormat('ar-SA', { weekday: 'long' }).format(now);
      document.querySelector('[data-date-ar]').textContent = wd + '، ' + dmy('ar-SA-u-ca-gregory-nu-arab');
      document.querySelector('[data-date-hijri]').textContent = dmy('ar-SA-u-ca-islamic-umalqura-nu-arab') + ' هـ';
      document.querySelector('[data-date-hijri-sep]').hidden = false;
    } catch (e) {}
    // "Custom dates" opens the two date fields.
    var b = document.querySelector('[data-cd3-custom]'), f = document.querySelector('[data-cd3-range]');
    if (b && f) b.addEventListener('click', function () {
      f.hidden = !f.hidden; b.setAttribute('aria-expanded', f.hidden ? 'false' : 'true');
      if (!f.hidden) { var i = f.querySelector('input:not([type=hidden])'); if (i) i.focus(); }
    });
  })();
</script>
