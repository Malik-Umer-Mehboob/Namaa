<?php
/** @var array $rows */
/** @var array $totals */
/** @var string $status */
/** @var string $q */
use App\Models\ClientBilling;

$money = static fn (float $v): string => fmt_money($v);
$badge = [
    'paid' => ['Paid', 'cp-b-paid'], 'credit' => ['Paid (extra)', 'cp-b-paid'], 'unpaid' => ['Unpaid', 'cp-b-unpaid'],
    'overdue' => ['Overdue', 'cp-b-overdue'], 'none' => ['No record', 'cp-b-none'],
];
$link = static fn (string $s): string => url(admin_path('/payments')) . '?' . http_build_query(array_filter(['status' => $s, 'q' => $q]));
$svg = static fn (string $b): string => '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $b . '</svg>';
?>
<div class="page-head em-head">
    <div>
        <h1>Client payments</h1>
        <p class="section-copy">Keep a record of what every client has to pay and what he paid in cash or by bank. Send a reminder to a client who has not paid.</p>
    </div>
</div>

<div class="cp-tiles">
    <a class="cp-tile cp-red <?= $status === 'unpaid' ? 'is-on' : '' ?>" href="<?= e($link('unpaid')) ?>">
        <span class="cp-ico"><?= $svg('<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>') ?></span>
        <small>Unpaid clients</small><strong><?= (int) $totals['unpaid'] ?></strong>
        <em><?= riyal() ?> <?= e($money($totals['outstanding'])) ?> still to receive</em>
    </a>
    <a class="cp-tile cp-amber <?= $status === 'overdue' ? 'is-on' : '' ?>" href="<?= e($link('overdue')) ?>">
        <span class="cp-ico"><?= $svg('<path d="M12 3 2 20h20z"/><path d="M12 10v4M12 17h.01"/>') ?></span>
        <small>Overdue</small><strong><?= (int) $totals['overdue'] ?></strong>
        <em>Due date has passed</em>
    </a>
    <a class="cp-tile cp-green <?= $status === 'paid' ? 'is-on' : '' ?>" href="<?= e($link('paid')) ?>">
        <span class="cp-ico"><?= $svg('<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>') ?></span>
        <small>Paid clients</small><strong><?= (int) $totals['paid'] ?></strong>
        <em>Nothing left to pay</em>
    </a>
    <div class="cp-tile cp-blue">
        <span class="cp-ico"><?= $svg('<rect x="3" y="7" width="18" height="11" rx="2"/><circle cx="12" cy="12.5" r="2.5"/>') ?></span>
        <small>Received this month</small><strong><?= riyal() ?> <?= e($money($totals['monthCash'] + $totals['monthBank'] + $totals['monthOther'])) ?></strong>
        <em>Cash <?= e($money($totals['monthCash'])) ?> · Bank <?= e($money($totals['monthBank'])) ?></em>
    </div>
</div>

<form method="get" action="<?= e(url(admin_path('/payments'))) ?>" class="card cp-filter">
    <nav class="cp-seg" aria-label="Status">
        <?php foreach (['' => 'All', 'unpaid' => 'Unpaid', 'overdue' => 'Overdue', 'paid' => 'Paid', 'none' => 'No record'] as $k => $l): ?>
            <a href="<?= e($link($k)) ?>" class="<?= $status === $k ? 'is-on' : '' ?>"><?= e($l) ?></a>
        <?php endforeach; ?>
    </nav>
    <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search company, name or e-mail" aria-label="Search">
    <button class="btn btn-primary" type="submit">Search</button>
</form>

<section class="card">
    <?php if (!$rows): ?>
        <div class="el-empty"><p>No client here.</p></div>
    <?php else: ?>
    <div class="table-wrap"><table class="data-table cp-table">
        <thead><tr><th>Client</th><th>Plan</th><th class="num">To pay</th><th class="num">Paid</th><th class="num">Balance</th><th>Last payment</th><th>Status</th><th class="el-act-h"></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): [$bl, $bc] = $badge[$r['status']]; ?>
            <tr>
                <td dir="auto"><a class="cp-name" href="<?= e(url(admin_path('/payments/client?id=' . (int) $r['id']))) ?>"><?= e((string) $r['company']) ?></a><div class="muted" dir="ltr"><?= e((string) $r['email']) ?></div></td>
                <td><?= (int) ($r['billing_auto'] ?? 0) === 1 ? '<span class="cp-m cp-auto-chip" title="Added on its own every month">Auto</span> ' : '' ?><?= $r['plan_name'] ? e((string) $r['plan_name']) . ($r['plan_period'] ? ' <span class="muted">· ' . e((string) $r['plan_period']) . '</span>' : '') : '<span class="muted">—</span>' ?></td>
                <td class="num"><?= e($money($r['charged'])) ?></td>
                <td class="num"><?= e($money($r['paid'])) ?></td>
                <td class="num"><b class="<?= $r['balance'] > 0 ? 'cp-due' : '' ?>"><?= e($money($r['balance'])) ?></b></td>
                <td><?= $r['last_paid'] ? e(date('d-m-Y', strtotime((string) $r['last_paid']))) . ' <span class="cp-m">' . e(ClientBilling::METHODS[$r['last_method']] ?? '') . '</span>' : '<span class="muted">—</span>' ?></td>
                <td><span class="cp-badge <?= e($bc) ?>"><?= e($bl) ?></span></td>
                <td class="el-act">
                    <a class="btn btn-secondary btn-sm" href="<?= e(url(admin_path('/payments/client?id=' . (int) $r['id']))) ?>#payment">+ Payment</a>
                    <?php if ($r['balance'] > 0): ?>
                    <form method="post" action="<?= e(url(admin_path('/payments/remind'))) ?>" data-confirm="Send a payment reminder (SAR <?= e($money($r['balance'])) ?>) to <?= e((string) $r['email']) ?>?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="organization_id" value="<?= (int) $r['id'] ?>">
                        <input type="hidden" name="back" value="list">
                        <button class="btn btn-primary btn-sm" type="submit">Send reminder</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</section>
