<?php
/**
 * Dashboard numbers: counts, values, a 12-month invoice chart and paid / unpaid circles.
 * @var array $stats
 * @var string $period
 * @var array|null $salesman
 */
use App\Services\DashboardStats;

$s = $stats;
$periodLabel = DashboardStats::PERIODS[$period] ?? 'Today';
$svg = static fn (string $body): string => '<svg viewBox="0 0 48 48" width="40" height="40" fill="none" aria-hidden="true">' . $body . '</svg>';
// Relevant icons (no dollar signs): invoice, quotation, contract paper, money, VAT receipt, contract value.
$icons = [
    'invoice' => $svg('<rect x="10" y="5" width="28" height="38" rx="4" fill="#eef0ff" stroke="#4f46e5" stroke-width="2"/><path d="M16 15h16M16 21h16M16 27h10" stroke="#4f46e5" stroke-width="2" stroke-linecap="round"/><circle cx="31" cy="34" r="6" fill="#4f46e5"/><path d="M29 34l1.6 1.6L33.5 32" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>'),
    'quote' => $svg('<path d="M12 5h17l9 9v29H12z" fill="#fff7e6" stroke="#f79009" stroke-width="2" stroke-linejoin="round"/><path d="M29 5v9h9" stroke="#f79009" stroke-width="2" stroke-linejoin="round"/><path d="M18 22h14M18 28h14M18 34h8" stroke="#f79009" stroke-width="2" stroke-linecap="round"/>'),
    'contract' => $svg('<path d="M14 8h22a3 3 0 0 1 3 3v29H17a3 3 0 0 1-3-3z" fill="#ecfdf3" stroke="#12b76a" stroke-width="2"/><path d="M20 16h13M20 22h13M20 28h8" stroke="#12b76a" stroke-width="2" stroke-linecap="round"/><path d="M22 35c2-3 4 2 6-1s3 1 5-1" stroke="#12b76a" stroke-width="2" stroke-linecap="round"/>'),
    'money' => $svg('<rect x="5" y="13" width="38" height="22" rx="4" fill="#eef0ff" stroke="#4f46e5" stroke-width="2"/><circle cx="24" cy="24" r="6" stroke="#4f46e5" stroke-width="2"/><path d="M10 19v10M38 19v10" stroke="#4f46e5" stroke-width="2" stroke-linecap="round"/>'),
    'vat' => $svg('<path d="M12 5h24v38l-4-3-4 3-4-3-4 3-4-3-4 3z" fill="#fef3f2" stroke="#f04438" stroke-width="2" stroke-linejoin="round"/><circle cx="19" cy="16" r="2.5" stroke="#f04438" stroke-width="2"/><circle cx="29" cy="27" r="2.5" stroke="#f04438" stroke-width="2"/><path d="M30 14L18 29" stroke="#f04438" stroke-width="2" stroke-linecap="round"/>'),
    'handshake' => $svg('<path d="M4 22l8-8 8 4 6-4 8 3 10 5" stroke="#12b76a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M12 14l-6 14 10 9 4-2 4 3 5-3 4 2 7-11" fill="#ecfdf3" stroke="#12b76a" stroke-width="2" stroke-linejoin="round"/><path d="M20 26l5 5M24 23l5 5" stroke="#12b76a" stroke-width="2" stroke-linecap="round"/>'),
];
$money = static fn (float $v): string => fmt_money($v);

// Line chart: last 12 months of invoice value.
$months = $s['months'];
$max = max(1.0, max($months));
$niceMax = (float) pow(10, floor(log10($max))) * ceil($max / pow(10, floor(log10($max))));
$W = 560; $H = 220; $padL = 56; $padB = 26; $padT = 12; $padR = 10;
$pts = [];
$n = count($months);
$k = 0;
foreach ($months as $ym => $v) {
    $x = $padL + ($n > 1 ? $k * ($W - $padL - $padR) / ($n - 1) : 0);
    $y = $padT + ($H - $padT - $padB) * (1 - $v / $niceMax);
    $pts[] = [$x, $y, $ym, $v];
    $k++;
}
$line = implode(' ', array_map(static fn ($p) => round($p[0], 1) . ',' . round($p[1], 1), $pts));
$area = $line . ' ' . round($pts[$n - 1][0], 1) . ',' . ($H - $padB) . ' ' . $padL . ',' . ($H - $padB);

// Circle (donut) with two parts.
$donut = static function (int $a, int $b, string $colA, string $colB, string $center): string {
    $total = $a + $b;
    $r = 52; $c = 2 * M_PI * $r;
    $pa = $total > 0 ? $a / $total : 0;
    $out = '<svg viewBox="0 0 140 140" width="150" height="150" role="img"><circle cx="70" cy="70" r="' . $r . '" fill="none" stroke="' . ($total > 0 ? $colB : '#eaecf0') . '" stroke-width="20"/>';
    if ($total > 0 && $a > 0) {
        $out .= '<circle cx="70" cy="70" r="' . $r . '" fill="none" stroke="' . $colA . '" stroke-width="20" stroke-dasharray="' . round($pa * $c, 2) . ' ' . round($c, 2) . '" transform="rotate(-90 70 70)" class="db-arc"/>';
    }
    $out .= '<text x="70" y="66" text-anchor="middle" class="db-donut-n">' . $total . '</text><text x="70" y="84" text-anchor="middle" class="db-donut-l">' . e($center) . '</text></svg>';
    return $out;
};
$pct = static fn (int $a, int $t): string => $t > 0 ? (string) round($a * 100 / $t) . '%' : '0%';
?>
<div class="db-cards">
    <article class="db-card"><span class="db-ico"><?= $icons['invoice'] ?></span><div><small>Invoices</small><strong><?= (int) $s['invoices'] ?></strong><span><?= e($periodLabel) ?><?= $s['invoiceDrafts'] ? ' · ' . (int) $s['invoiceDrafts'] . ' drafts' : '' ?></span></div></article>
    <article class="db-card"><span class="db-ico"><?= $icons['quote'] ?></span><div><small>Quotations</small><strong><?= (int) $s['quotations'] ?></strong><span><?= e($periodLabel) ?></span></div></article>
    <article class="db-card"><span class="db-ico"><?= $icons['contract'] ?></span><div><small>Contract papers</small><strong><?= (int) $s['contracts'] ?></strong><span><?= e($periodLabel) ?></span></div></article>
    <article class="db-card"><span class="db-ico"><?= $icons['money'] ?></span><div><small>Value of invoices</small><strong><span class="db-riyal"><?= riyal() ?></span><?= e($money($s['invoiceTotal'])) ?></strong><span>with VAT · <?= (int) $s['invoices'] ?> invoices</span></div></article>
    <article class="db-card is-vat"><span class="db-ico"><?= $icons['vat'] ?></span><div><small>VAT on invoices</small><strong><span class="db-riyal"><?= riyal() ?></span><?= e($money($s['invoiceVat'])) ?></strong><span>to declare to ZATCA</span></div></article>
    <article class="db-card"><span class="db-ico"><?= $icons['handshake'] ?></span><div><small>Value of contract papers</small><strong><span class="db-riyal"><?= riyal() ?></span><?= e($money($s['contractTotal'])) ?></strong><span><?= (int) $s['contracts'] ?> contract papers</span></div></article>
</div>

<div class="db-panels">
    <section class="ct-card db-chart">
        <header class="ct-card-head"><h2>Monthly invoice value</h2><span class="ct-badge">last 12 months</span></header>
        <svg viewBox="0 0 <?= $W ?> <?= $H ?>" class="db-line" role="img" aria-label="Monthly invoice value">
            <defs><linearGradient id="dbFill" x1="0" x2="0" y1="0" y2="1"><stop offset="0%" stop-color="#4f46e5" stop-opacity=".22"/><stop offset="100%" stop-color="#4f46e5" stop-opacity="0"/></linearGradient></defs>
            <?php for ($g = 0; $g <= 4; $g++): $gy = $padT + ($H - $padT - $padB) * $g / 4; ?>
                <line x1="<?= $padL ?>" x2="<?= $W - $padR ?>" y1="<?= round($gy, 1) ?>" y2="<?= round($gy, 1) ?>" class="db-grid"/>
                <text x="<?= $padL - 8 ?>" y="<?= round($gy + 4, 1) ?>" text-anchor="end" class="db-axis"><?= e(number_format($niceMax * (4 - $g) / 4, 0)) ?></text>
            <?php endfor; ?>
            <polygon points="<?= $area ?>" fill="url(#dbFill)"/>
            <polyline points="<?= $line ?>" class="db-path" fill="none"/>
            <?php foreach ($pts as [$x, $y, $ym, $v]): ?>
                <circle cx="<?= round($x, 1) ?>" cy="<?= round($y, 1) ?>" r="3.5" class="db-dot"><title><?= e(date('M Y', strtotime($ym . '-01'))) ?>: <?= e($money($v)) ?></title></circle>
                <text x="<?= round($x, 1) ?>" y="<?= $H - 6 ?>" text-anchor="middle" class="db-axis"><?= e(date('M', strtotime($ym . '-01'))) ?></text>
            <?php endforeach; ?>
        </svg>
    </section>

    <section class="ct-card db-donut">
        <header class="ct-card-head"><h2>Invoices paid</h2><span class="ct-badge"><?= e($periodLabel) ?></span></header>
        <div class="db-donut-body">
            <?= $donut($s['invoicesPaid'], $s['invoicesUnpaid'], '#12b76a', '#f04438', 'invoices') ?>
            <ul class="db-legend">
                <li><i style="background:#12b76a"></i>Paid <b><?= (int) $s['invoicesPaid'] ?></b> <small><?= $pct($s['invoicesPaid'], $s['invoices']) ?></small></li>
                <li><i style="background:#f04438"></i>Unpaid <b><?= (int) $s['invoicesUnpaid'] ?></b> <small><?= $pct($s['invoicesUnpaid'], $s['invoices']) ?></small></li>
            </ul>
        </div>
    </section>

    <section class="ct-card db-donut">
        <header class="ct-card-head"><h2>Contracts paid</h2><span class="ct-badge"><?= e($periodLabel) ?></span></header>
        <div class="db-donut-body">
            <?= $donut($s['contractsPaid'], $s['contractsPending'], '#4f46e5', '#f79009', 'contracts') ?>
            <ul class="db-legend">
                <li><i style="background:#4f46e5"></i>Paid <b><?= (int) $s['contractsPaid'] ?></b> <small><?= $pct($s['contractsPaid'], $s['contracts']) ?></small></li>
                <li><i style="background:#f79009"></i>Pending <b><?= (int) $s['contractsPending'] ?></b> <small><?= $pct($s['contractsPending'], $s['contracts']) ?></small></li>
            </ul>
        </div>
    </section>
</div>
