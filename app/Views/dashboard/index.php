<?php
/**
 * Company dashboard (or one salesman's dashboard).
 * @var array $stats
 * @var array $salesmen
 * @var array|null $salesman
 * @var array $organization
 */
use App\Services\DashboardStats as DS;

$pageClass = 'is-wide';
$s = $stats;
// Period chosen above the boxes (default: today; quotations 15 days, contract papers 10 days).
$rangeKey = $rangeKey ?? '';
$hasRange = !empty($range);
$fmtD = static fn (string $d): string => date('j M Y', strtotime($d));
$periodLabel = match ($rangeKey) {
    'week' => 'This week', 'month' => 'This month', 'year' => 'This year',
    'custom' => $hasRange ? ($range['from'] === $range['to'] ? $fmtD($range['from']) : $fmtD($range['from']) . ' – ' . $fmtD($range['to'])) : 'Today',
    default => 'Today',
};
$smKeep = $salesman ? ['salesman' => (int) $salesman['id']] : [];
$rangeUrl = static fn (string $k): string => url('/dashboard') . '?' . http_build_query(array_filter($smKeep + ['range' => $k]));
$money = static fn (float $v): string => fmt_money($v);
$svg = static fn (string $body): string => '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $body . '</svg>';
$ic = [
    'invoice' => $svg('<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h3"/>'),
    'quote' => $svg('<path d="M7 3h7l4 4v14H7z"/><path d="M14 3v4h4"/><path d="M10 12h5M10 16h5"/>'),
    'contract' => $svg('<path d="M6 3h9l3 3v15H6z"/><path d="M9 10h6M9 14h6"/><path d="M9 18c1-1.5 2 1 3-.5s1.5.5 2.5-.5"/>'),
    'value' => $svg('<rect x="3" y="7" width="18" height="11" rx="2"/><circle cx="12" cy="12.5" r="2.5"/><path d="M6 10v5M18 10v5"/>'),
    'vat' => $svg('<path d="M6 3h12v18l-2-1.5-2 1.5-2-1.5-2 1.5-2-1.5L6 21z"/><path d="M9.5 9.5h.01M14.5 14.5h.01M15 9l-6 6"/>'),
    'cvalue' => $svg('<path d="m3 12 4-4 4 2 3-2 4 1.5 3 2.5"/><path d="M7 8l-3 7 5 4 2-1 2 1.5 2.5-1.5 2 1 3.5-5"/>'),
    'me' => $svg('<circle cx="12" cy="8" r="3.5"/><path d="M5 20c0-3.9 3.1-7 7-7s7 3.1 7 7"/>'),
];

// Smooth line through the 12 monthly values (Catmull-Rom curve as cubic Béziers).
$months = $s['months'];
$max = max(1.0, max($months));
$step = pow(10, floor(log10($max)));
$top = $step * ceil($max / $step);
$W = 640; $H = 230; $L = 54; $R = 14; $T = 16; $B = 28;
$pts = [];
$i = 0;
$n = count($months);
foreach ($months as $ym => $v) {
    $pts[] = [$L + $i * ($W - $L - $R) / ($n - 1), $T + ($H - $T - $B) * (1 - $v / $top), $ym, $v];
    $i++;
}
$path = 'M' . round($pts[0][0], 1) . ',' . round($pts[0][1], 1);
for ($k = 0; $k < $n - 1; $k++) {
    $p0 = $pts[max(0, $k - 1)]; $p1 = $pts[$k]; $p2 = $pts[$k + 1]; $p3 = $pts[min($n - 1, $k + 2)];
    $c1x = $p1[0] + ($p2[0] - $p0[0]) / 6; $c1y = $p1[1] + ($p2[1] - $p0[1]) / 6;
    $c2x = $p2[0] - ($p3[0] - $p1[0]) / 6; $c2y = $p2[1] - ($p3[1] - $p1[1]) / 6;
    // Keep the curve inside the chart (no dip below zero or above the top line).
    $c1y = min(max($c1y, $T), $H - $B); $c2y = min(max($c2y, $T), $H - $B);
    // A flat stretch stays flat.
    if ($p1[3] == 0.0 && $p2[3] == 0.0) { $c1y = $c2y = $H - $B; }
    $path .= sprintf(' C%.1f,%.1f %.1f,%.1f %.1f,%.1f', $c1x, $c1y, $c2x, $c2y, $p2[0], $p2[1]);
}
$area = $path . sprintf(' L%.1f,%.1f L%.1f,%.1f Z', $pts[$n - 1][0], $H - $B, $L, $H - $B);
$monthTotal = array_sum($months);

// Rings: paid (green) and unpaid (red) invoices this month, like the reference design.
$tot = $s['paid'] + $s['unpaid'];
$ring = static function (float $r, float $share, string $cls): string {
    $c = 2 * M_PI * $r;
    return '<circle cx="80" cy="80" r="' . $r . '" class="ring-bg"/><circle cx="80" cy="80" r="' . $r . '" class="' . $cls . '" stroke-dasharray="' . round($c * $share, 2) . ' ' . round($c, 2) . '" transform="rotate(-90 80 80)"/>';
};
$pct = static fn (int $a, int $t): string => $t > 0 ? round($a * 100 / $t) . '%' : '0%';

// Salesmen this month (bars scaled to the biggest value).
$people = $s['people'];
$peopleMax = max(1.0, ...array_map(static fn ($p) => (float) $p['t'], $people ?: [['t' => 1]]));
?>
<div class="db2-head">
    <div>
        <h1><?= $salesman ? e((string) $salesman['name']) : 'Dashboard' ?></h1>
        <p class="db2-date">
            <span data-date-en><?= e(date('l d-m-Y')) ?></span>
            <span class="db2-dot">·</span>
            <span dir="rtl" class="db2-ar" data-date-ar></span>
            <span class="db2-dot" data-date-hijri-sep hidden>·</span>
            <span dir="rtl" class="db2-ar" data-date-hijri></span>
        </p>
    </div>
    <?php $salesDash = \App\Services\Features::on($organization ?? null, 'salesman_dashboard'); ?>
    <?php if ($salesDash): ?>
    <form method="get" action="<?= e(url('/dashboard')) ?>" class="db2-sm">
        <?php if ($rangeKey !== ''): ?><input type="hidden" name="range" value="<?= e($rangeKey) ?>"><?php endif; ?>
        <?php if ($rangeKey === 'custom' && $hasRange): ?><input type="hidden" name="from" value="<?= e($range['from']) ?>"><input type="hidden" name="to" value="<?= e($range['to']) ?>"><?php endif; ?>
        <label for="db-salesman" class="sr-only">Salesman</label>
        <span class="db2-sm-ico"><?= $ic['me'] ?></span>
        <select id="db-salesman" name="salesman" onchange="this.form.submit()">
            <option value="">All salesmen (company)</option>
            <?php foreach ($salesmen as $sm): ?>
                <option value="<?= (int) $sm['id'] ?>" <?= $salesman && (int) $salesman['id'] === (int) $sm['id'] ? 'selected' : '' ?>><?= e((string) $sm['name']) ?> (<?= e((string) $sm['code']) ?>)</option>
            <?php endforeach; ?>
        </select>
    </form>
    <?php endif; ?>
</div>

<?php // Period of the boxes: quick choices and a date range. ?>
<div class="db2-range">
    <nav class="db2-range-quick" aria-label="Period">
        <?php foreach (['' => 'Today', 'week' => 'This week', 'month' => 'This month', 'year' => 'This year'] as $k => $l): ?>
            <a href="<?= e($rangeUrl($k)) ?>" class="<?= $rangeKey === $k ? 'is-on' : '' ?>"><?= e($l) ?></a>
        <?php endforeach; ?>
    </nav>
    <form method="get" action="<?= e(url('/dashboard')) ?>" class="db2-range-form<?= $rangeKey === 'custom' ? ' is-on' : '' ?>">
        <?php if ($salesman): ?><input type="hidden" name="salesman" value="<?= (int) $salesman['id'] ?>"><?php endif; ?>
        <input type="hidden" name="range" value="custom">
        <label><span>From</span><input type="date" name="from" value="<?= e($rangeKey === 'custom' && $hasRange ? $range['from'] : date('Y-m-01')) ?>" required></label>
        <label><span>To</span><input type="date" name="to" value="<?= e($rangeKey === 'custom' && $hasRange ? $range['to'] : date('Y-m-d')) ?>" required></label>
        <button class="btn btn-primary btn-sm" type="submit">Show</button>
    </form>
</div>

<div class="db2-split">
    <div class="db2-tiles">
        <article class="db2-tile"><span class="t-ico t-indigo"><?= $ic['invoice'] ?></span><small>Invoices</small><strong><?= (int) $s['invoicesToday'] ?></strong><em><?= e($periodLabel) ?></em></article>
        <article class="db2-tile"><span class="t-ico t-indigo"><?= $ic['quote'] ?></span><small>Quotations</small><strong><?= (int) $s['quotes'] ?></strong><em><?= e($periodLabel) ?></em></article>
        <article class="db2-tile"><span class="t-ico t-indigo"><?= $ic['contract'] ?></span><small>Contract papers</small><strong><?= (int) $s['contracts'] ?></strong><em><?= e($periodLabel) ?></em></article>
        <article class="db2-tile"><span class="t-ico t-green"><?= $ic['value'] ?></span><small>Invoice value</small><strong><?= riyal() ?> <?= e($money($s['invoiceValueToday'])) ?></strong><em><?= e($periodLabel) ?></em></article>
        <article class="db2-tile"><span class="t-ico t-red"><?= $ic['vat'] ?></span><small>VAT on invoices</small><strong><?= riyal() ?> <?= e($money($s['invoiceVatToday'])) ?></strong><em><?= e($periodLabel) ?></em></article>
        <article class="db2-tile"><span class="t-ico t-green"><?= $ic['cvalue'] ?></span><small>Contract value</small><strong><?= riyal() ?> <?= e($money($s['contractValueToday'])) ?></strong><em><?= e($periodLabel) ?></em></article>
    </div>
    <aside class="db2-card db2-me">
        <?php if (!$salesman): ?>
            <header><h2>Made by you</h2><span class="db2-muted"><?= e($periodLabel) ?> · without salesman</span></header>
            <div class="db2-me-nums">
                <div><strong><?= (int) $s['ownInvoicesToday'] ?></strong><span>Invoices</span></div>
                <div><strong><?= (int) $s['ownContractsToday'] ?></strong><span>Contract papers</span></div>
            </div>
        <?php else: ?>
            <header><h2><?= e((string) $salesman['name']) ?></h2><span class="db2-muted">Salesman · <?= e((string) $salesman['code']) ?></span></header>
            <p class="db2-me-text">All numbers on this page are for this salesman only.</p>
            <a class="db2-back" href="<?= e(url('/dashboard')) ?>">← Back to the company dashboard</a>
        <?php endif; ?>
        <div class="db2-quick">
            <a href="<?= e(url('/invoices/create')) ?>"><?= $ic['invoice'] ?>New invoice</a>
            <a href="<?= e(url('/quotations/create')) ?>"><?= $ic['quote'] ?>New quotation</a>
            <a href="<?= e(url('/contracts/create')) ?>"><?= $ic['contract'] ?>New contract</a>
        </div>
    </aside>
</div>

<?php if (!$salesman): ?>
<?php
// Every salesman (also those without invoices this month), biggest value first; the user's own as "You".
$byId = [];
foreach ($people as $p) { $byId[(int) ($p['salesman_id'] ?? 0)] = $p; }
$cards = [];
foreach ($salesmen as $sm) {
    $row = $byId[(int) $sm['id']] ?? ['n' => 0, 't' => 0];
    $cards[] = ['id' => (int) $sm['id'], 'name' => (string) $sm['name'], 'code' => (string) $sm['code'], 'n' => (int) $row['n'], 't' => (float) $row['t']];
}
usort($cards, static fn ($a, $b) => $b['t'] <=> $a['t']);
$own = $byId[0] ?? null;
$initials = static function (string $name): string {
    $parts = preg_split('/\s+/u', trim($name)) ?: [''];
    return mb_strtoupper(mb_substr($parts[0], 0, 1) . (isset($parts[1]) ? mb_substr($parts[1], 0, 1) : ''));
};
$tones = ['#6366f1', '#0ea5a4', '#f59e0b', '#ef6f6c', '#8b5cf6', '#22a06b'];
?>
<section class="db2-card db2-sales">
    <header>
        <h2>Salesmen</h2><span class="db2-muted">Invoices this month</span>
        <?php if ($salesDash): ?><span class="db2-hint"><?= $ic['me'] ?> Click a salesman to open his own dashboard</span><?php endif; ?>
    </header>
    <?php if (!$cards && !$own): ?>
        <p class="db2-empty">No salesmen yet.</p>
    <?php else: ?>
        <div class="db2-scards">
            <?php foreach ($cards as $k => $c): ?>
 <a class="db2-scard<?= $salesDash ? '' : ' is-static' ?>" href="<?= e($salesDash ? url('/dashboard?salesman=' . $c['id']) : '#') ?>" title="Open the dashboard of <?= e($c['name']) ?>">
                    <span class="db2-av" style="--tone: <?= e($tones[$k % count($tones)]) ?>"><?= e($initials($c['name'])) ?></span>
                    <span class="db2-sinfo"><b><?= e($c['name']) ?></b><small><?= e($c['code']) ?></small></span>
                    <span class="db2-snums"><b><?= (int) $c['n'] ?></b><small>invoices</small></span>
                    <span class="db2-snums"><b><?= riyal() ?> <?= e($money($c['t'])) ?></b><small>value</small></span>
                    <span class="db2-open">Open dashboard <span aria-hidden="true">→</span></span>
                </a>
            <?php endforeach; ?>
            <?php if ($own): ?>
                <div class="db2-scard is-own">
                    <span class="db2-av" style="--tone: #98a2b3"><?= $ic['me'] ?></span>
                    <span class="db2-sinfo"><b>You</b><small>no salesman</small></span>
                    <span class="db2-snums"><b><?= (int) $own['n'] ?></b><small>invoices</small></span>
                    <span class="db2-snums"><b><?= riyal() ?> <?= e($money((float) $own['t'])) ?></b><small>value</small></span>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>

<div class="db2-row db2-row-bottom">
    <section class="db2-card">
        <header><h2>Contract papers ending</h2><span class="db2-muted">Next <?= DS::EXPIRY_DAYS ?> days</span></header>
        <?php if (!$s['expiring']): ?>
            <p class="db2-empty">No contract paper ends in the next <?= DS::EXPIRY_DAYS ?> days.</p>
        <?php else: ?>
            <table class="db2-table">
                <thead><tr><th>Contract</th><th>Company</th><th>Made by</th><th>Ends</th></tr></thead>
                <tbody>
                <?php foreach ($s['expiring'] as $c): ?>
                    <tr>
                        <td><a href="<?= e(url('/contracts/view?id=' . (int) $c['id'])) ?>"><?= e((string) $c['contract_number']) ?></a></td>
                        <td dir="auto"><?= e((string) $c['customer_name']) ?></td>
                        <td dir="auto"><?= $c['salesman_name'] ? e((string) $c['salesman_name']) : 'You' ?></td>
                        <td class="db2-due"><?= e((string) $c['end_date']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <section class="db2-card">
        <header><h2>Refilling due</h2><span class="db2-muted">Next <?= DS::REFILL_DAYS ?> days</span></header>
        <?php if (!$s['refills']): ?>
            <p class="db2-empty">No fire extinguisher refill is due in the next <?= DS::REFILL_DAYS ?> days.</p>
        <?php else: ?>
            <table class="db2-table">
                <thead><tr><th>Invoice</th><th>Company</th><th>Salesman</th><th>Due</th></tr></thead>
                <tbody>
                <?php foreach ($s['refills'] as $r): ?>
                    <tr>
                        <td><a href="<?= e(url('/invoices?open=' . (int) $r['id'])) ?>"><?= e((string) $r['invoice_number']) ?></a></td>
                        <td dir="auto"><?= e((string) $r['customer_name']) ?></td>
                        <td dir="auto"><?= $r['salesman_name'] ? e((string) $r['salesman_name']) : 'You' ?></td>
                        <td class="db2-due"><?= e((string) $r['next_refill_date']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>
<div class="db2-row db2-row-top">
    <section class="db2-card db2-perf">
        <header><h2>Performance</h2><span class="db2-muted">Invoice value · last 12 months</span><strong class="db2-perf-total"><?= riyal() ?> <?= e($money($monthTotal)) ?></strong></header>
        <svg viewBox="0 0 <?= $W ?> <?= $H ?>" class="db2-chart" role="img" aria-label="Invoice value per month">
            <defs><linearGradient id="db2fill" x1="0" x2="0" y1="0" y2="1"><stop offset="0%" stop-color="#4f46e5" stop-opacity=".16"/><stop offset="100%" stop-color="#4f46e5" stop-opacity="0"/></linearGradient></defs>
            <?php for ($g = 0; $g <= 4; $g++): $gy = $T + ($H - $T - $B) * $g / 4; ?>
                <line x1="<?= $L ?>" x2="<?= $W - $R ?>" y1="<?= round($gy, 1) ?>" y2="<?= round($gy, 1) ?>" class="db2-grid"/>
                <text x="<?= $L - 10 ?>" y="<?= round($gy + 4, 1) ?>" text-anchor="end" class="db2-axis"><?= e(number_format($top * (4 - $g) / 4)) ?></text>
            <?php endfor; ?>
            <path d="<?= e($area) ?>" fill="url(#db2fill)"/>
            <path d="<?= e($path) ?>" class="db2-line"/>
            <?php foreach ($pts as $k => [$x, $y, $ym, $v]): ?>
                <circle cx="<?= round($x, 1) ?>" cy="<?= round($y, 1) ?>" r="<?= $k === $n - 1 ? 4.5 : 3 ?>" class="db2-pt<?= $k === $n - 1 ? ' is-last' : '' ?>"><title><?= e(date('M Y', strtotime($ym . '-01'))) ?>: <?= e($money($v)) ?></title></circle>
                <text x="<?= round($x, 1) ?>" y="<?= $H - 8 ?>" text-anchor="middle" class="db2-axis<?= $k === $n - 1 ? ' is-now' : '' ?>"><?= e(date('M', strtotime($ym . '-01'))) ?></text>
            <?php endforeach; ?>
        </svg>
    </section>

    <section class="db2-card db2-status">
        <header><h2>Invoice status</h2><span class="db2-muted">This month</span></header>
        <div class="db2-rings">
            <svg viewBox="0 0 160 160" width="170" height="170" role="img" aria-label="Paid and unpaid invoices">
                <?= $ring(66, 1.0, 'ring-all') ?>
                <?= $ring(48, $tot ? $s['paid'] / $tot : 0, 'ring-paid') ?>
                <?= $ring(30, $tot ? $s['unpaid'] / $tot : 0, 'ring-unpaid') ?>
            </svg>
            <ul class="db2-legend">
                <li><i class="lg-all"></i><span>All invoices</span><b><?= (int) $tot ?></b></li>
                <li><i class="lg-paid"></i><span>Paid</span><b><?= (int) $s['paid'] ?></b><small><?= $pct($s['paid'], $tot) ?> · <?= riyal() ?> <?= e($money($s['paidTotal'])) ?></small></li>
                <li><i class="lg-unpaid"></i><span>Unpaid</span><b><?= (int) $s['unpaid'] ?></b><small><?= $pct($s['unpaid'], $tot) ?> · <?= riyal() ?> <?= e($money($s['unpaidTotal'])) ?></small></li>
            </ul>
        </div>
    </section>
</div>

<script>
  // Today's date in Arabic (Gregorian) and Hijri (Umm al-Qura), drawn by the browser: day-month-year in digits.
  (function () {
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
  })();
</script>
