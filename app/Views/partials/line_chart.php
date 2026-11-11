<?php
/**
 * Smooth 12-month line chart (SVG). Used on the super admin dashboard.
 * @var array<string,float> $chartMonths  'Y-m' => value
 * @var string $chartId
 */
$cm = $chartMonths;
$cmax = max(1.0, max($cm));
$cstep = pow(10, floor(log10($cmax)));
$ctop = $cstep * ceil($cmax / $cstep);
$W = 640; $H = 230; $L = 54; $R = 14; $T = 16; $B = 28;
$cp = [];
$ci = 0;
$cn = count($cm);
foreach ($cm as $ym => $v) {
    $cp[] = [$L + $ci * ($W - $L - $R) / ($cn - 1), $T + ($H - $T - $B) * (1 - $v / $ctop), $ym, (float) $v];
    $ci++;
}
$cpath = 'M' . round($cp[0][0], 1) . ',' . round($cp[0][1], 1);
for ($k = 0; $k < $cn - 1; $k++) {
    $p0 = $cp[max(0, $k - 1)]; $p1 = $cp[$k]; $p2 = $cp[$k + 1]; $p3 = $cp[min($cn - 1, $k + 2)];
    $c1y = min(max($p1[1] + ($p2[1] - $p0[1]) / 6, $T), $H - $B);
    $c2y = min(max($p2[1] - ($p3[1] - $p1[1]) / 6, $T), $H - $B);
    if ($p1[3] == 0.0 && $p2[3] == 0.0) { $c1y = $c2y = $H - $B; }
    $cpath .= sprintf(' C%.1f,%.1f %.1f,%.1f %.1f,%.1f', $p1[0] + ($p2[0] - $p0[0]) / 6, $c1y, $p2[0] - ($p3[0] - $p1[0]) / 6, $c2y, $p2[0], $p2[1]);
}
$carea = $cpath . sprintf(' L%.1f,%.1f L%.1f,%.1f Z', $cp[$cn - 1][0], $H - $B, $L, $H - $B);
?>
<svg viewBox="0 0 <?= $W ?> <?= $H ?>" class="db2-chart" role="img">
    <defs><linearGradient id="<?= e($chartId) ?>" x1="0" x2="0" y1="0" y2="1"><stop offset="0%" stop-color="#4f46e5" stop-opacity=".16"/><stop offset="100%" stop-color="#4f46e5" stop-opacity="0"/></linearGradient></defs>
    <?php for ($g = 0; $g <= 4; $g++): $gy = $T + ($H - $T - $B) * $g / 4; ?>
        <line x1="<?= $L ?>" x2="<?= $W - $R ?>" y1="<?= round($gy, 1) ?>" y2="<?= round($gy, 1) ?>" class="db2-grid"/>
        <text x="<?= $L - 10 ?>" y="<?= round($gy + 4, 1) ?>" text-anchor="end" class="db2-axis"><?= e(number_format($ctop * (4 - $g) / 4)) ?></text>
    <?php endfor; ?>
    <path d="<?= e($carea) ?>" fill="url(#<?= e($chartId) ?>)"/>
    <path d="<?= e($cpath) ?>" class="db2-line"/>
    <?php foreach ($cp as $k => [$x, $y, $ym, $v]): ?>
        <circle cx="<?= round($x, 1) ?>" cy="<?= round($y, 1) ?>" r="<?= $k === $cn - 1 ? 4.5 : 3 ?>" class="db2-pt<?= $k === $cn - 1 ? ' is-last' : '' ?>"><title><?= e(date('M Y', strtotime($ym . '-01'))) ?>: <?= e(fmt_money($v)) ?></title></circle>
        <text x="<?= round($x, 1) ?>" y="<?= $H - 8 ?>" text-anchor="middle" class="db2-axis<?= $k === $cn - 1 ? ' is-now' : '' ?>"><?= e(date('M', strtotime($ym . '-01'))) ?></text>
    <?php endforeach; ?>
</svg>
