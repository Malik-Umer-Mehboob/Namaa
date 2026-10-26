<?php
/** @var array $rows */
use App\Models\AdminClients;
use App\Models\ZatcaDevice;
?>
<div class="page-head">
    <h1>ZATCA</h1>
    <p>E-invoicing of every client. Only super admins can connect, change or reset ZATCA; clients only see the result on their invoices.</p>
</div>
<?php if (empty($retryLastRun) || (time() - strtotime((string) $retryLastRun)) > 1800): ?>
    <p class="ad-alert">The retry job has <?= empty($retryLastRun) ? 'never run' : 'not run since ' . e((string) $retryLastRun) ?>. Schedule <code>cron/zatca_retry.php</code> every 10–15 minutes.</p>
<?php endif; ?>
<section class="card">
    <div class="table-wrap">
        <table class="data-table ad-table">
            <thead><tr><th>Client</th><th>VAT</th><th>Environment</th><th>Status</th><th class="num">Sent</th><th class="num">Accepted</th><th class="num">Waiting</th><th class="num">Rejected</th><th>Certificate until</th><th class="col-actions">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td dir="auto"><a href="<?= e(url(admin_path('/clients/view?id=') . (int) $r['id'])) ?>"><strong><?= e(AdminClients::name($r)) ?></strong></a>
                        <?php if (AdminClients::state($r) !== 'active'): ?><div><span class="ad-badge ad-blocked"><?= e(ucfirst(AdminClients::state($r))) ?></span></div><?php endif; ?></td>
                    <td><?= e((string) ($r['vat_number'] ?: '—')) ?></td>
                    <td><?= $r['environment'] ? e(ZatcaDevice::ENVIRONMENTS[$r['environment']] ?? $r['environment']) : '<span class="muted">Not set up</span>' ?></td>
                    <td>
                        <?php if ($r['device_status']): ?>
                            <span class="ad-badge <?= $r['device_status'] === 'connected' ? 'ad-active' : 'ad-pending' ?>"><?= e(ZatcaDevice::STATUSES[$r['device_status']] ?? $r['device_status']) ?></span>
                            <?php if (!empty($r['last_error'])): ?><div class="muted" title="<?= e((string) $r['last_error']) ?>">Last error: <?= e(mb_substr((string) $r['last_error'], 0, 60)) ?>…</div><?php endif; ?>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                    <td class="num"><?= (int) ($r['icv_counter'] ?? 0) ?></td>
                    <td class="num"><?= (int) $r['accepted'] ?></td>
                    <td class="num"><?= (int) $r['waiting'] > 0 ? '<strong style="color:#b54708">' . (int) $r['waiting'] . '</strong>' : '0' ?></td>
                    <td class="num"><?= (int) $r['rejected'] > 0 ? '<strong style="color:#b42318">' . (int) $r['rejected'] . '</strong>' : '0' ?></td>
                    <td><?= e((string) ($r['certificate_expires_at'] ?: '—')) ?></td>
                    <td class="col-actions">
                        <a class="btn btn-secondary btn-sm" href="<?= e(url(admin_path('/clients/zatca?org=') . (int) $r['id'])) ?>">Settings</a>
                        <?php if ((int) $r['waiting'] > 0): ?>
                            <form method="post" action="<?= e(url(admin_path('/clients/zatca-send'))) ?>" style="display:inline" data-busy>
                                <?= csrf_field() ?><input type="hidden" name="org" value="<?= (int) $r['id'] ?>"><input type="hidden" name="back" value="zatca">
                                <button class="btn btn-primary btn-sm" type="submit">Send waiting</button>
                            </form>
                        <?php endif; ?>
                        <a class="btn btn-ghost btn-sm" href="<?= e(url(admin_path('/documents')) . '?' . http_build_query(['org' => (int) $r['id'], 'zatca' => 'waiting'])) ?>">Documents</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
