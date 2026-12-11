<?php
/** @var array $rows */
/** @var array $f */
/** @var array $counts */
/** @var int $page */
/** @var int $pages */
/** @var array $clients */
/** @var array $templates */
$keep = array_filter($f, static fn ($v) => $v !== '' && $v !== 0);
$link = static fn (array $extra): string => url(admin_path('/emails/ledger')) . '?' . http_build_query(array_filter($extra + $keep, static fn ($v) => $v !== '' && $v !== 0 && $v !== null));
$dmy = static fn (string $d): string => $d !== '' ? date('d-m-Y', strtotime($d)) : '';
$tplTone = ['welcome' => 'el-t-welcome', 'invoice' => 'el-t-invoice', 'reminder' => 'el-t-reminder', 'account' => 'el-t-account', 'custom' => 'el-t-custom'];
?>
<div class="page-head em-head">
    <div>
        <h1>Email ledger</h1>
        <p class="section-copy">Every e-mail sent from Namaa: to whom, when, which template, and if it went out. Open any e-mail to read it.</p>
    </div>
    <a class="btn btn-primary" href="<?= e(url(admin_path('/emails'))) ?>">+ New e-mail</a>
</div>

<div class="el-tiles">
    <a class="el-tile <?= $f['status'] === '' && $f['type'] === '' ? 'is-on' : '' ?>" href="<?= e($link(['status' => '', 'type' => '', 'page' => ''])) ?>"><small>All e-mails</small><strong><?= (int) $counts['all'] ?></strong></a>
    <a class="el-tile el-ok <?= $f['status'] === 'sent' ? 'is-on' : '' ?>" href="<?= e($link(['status' => 'sent', 'page' => ''])) ?>"><small>Sent</small><strong><?= (int) $counts['sent'] ?></strong></a>
    <a class="el-tile el-bad <?= $f['status'] === 'failed' ? 'is-on' : '' ?>" href="<?= e($link(['status' => 'failed', 'page' => ''])) ?>"><small>Failed</small><strong><?= (int) $counts['failed'] ?></strong></a>
    <a class="el-tile el-oth <?= $f['type'] === 'other' ? 'is-on' : '' ?>" href="<?= e($link(['type' => 'other', 'page' => ''])) ?>"><small>To other people</small><strong><?= (int) $counts['other'] ?></strong></a>
</div>

<form method="get" action="<?= e(url(admin_path('/emails/ledger'))) ?>" class="card el-filters">
    <label>From<input type="date" name="from" value="<?= e($f['from']) ?>"></label>
    <label>To<input type="date" name="to" value="<?= e($f['to']) ?>"></label>
    <label>Client
        <select name="client">
            <option value="">All clients</option>
            <?php foreach ($clients as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $f['client'] === (int) $c['id'] ? 'selected' : '' ?>><?= e((string) $c['company']) ?></option><?php endforeach; ?>
        </select>
    </label>
    <label>Sent to
        <select name="type">
            <option value="">Everyone</option>
            <option value="client" <?= $f['type'] === 'client' ? 'selected' : '' ?>>Clients</option>
            <option value="other" <?= $f['type'] === 'other' ? 'selected' : '' ?>>Other people</option>
        </select>
    </label>
    <label>Template
        <select name="template">
            <option value="">All templates</option>
            <?php foreach ($templates as $k => $t): ?><option value="<?= e($k) ?>" <?= $f['template'] === $k ? 'selected' : '' ?>><?= e($t['label']) ?></option><?php endforeach; ?>
        </select>
    </label>
    <label>Result
        <select name="status">
            <option value="">Sent and failed</option>
            <option value="sent" <?= $f['status'] === 'sent' ? 'selected' : '' ?>>Sent</option>
            <option value="failed" <?= $f['status'] === 'failed' ? 'selected' : '' ?>>Failed</option>
        </select>
    </label>
    <label class="el-q">Search<input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Name, e-mail or subject"></label>
    <div class="el-fbtns">
        <button class="btn btn-primary" type="submit">Filter</button>
        <?php if ($keep): ?><a class="btn btn-secondary" href="<?= e(url(admin_path('/emails/ledger'))) ?>">Clear</a><?php endif; ?>
    </div>
</form>

<section class="card">
    <?php if (!$rows): ?>
        <div class="el-empty">
            <svg viewBox="0 0 24 24" width="40" height="40" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
            <p><?= $keep ? 'No e-mail matches these filters.' : 'No e-mail sent yet.' ?></p>
        </div>
    <?php else: ?>
        <div class="table-wrap"><table class="data-table el-table">
            <thead><tr><th>Date</th><th>To</th><th>Client</th><th>Template</th><th>Subject</th><th>Result</th><th class="el-act-h"></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $l):
                $isOther = ($l['recipient_type'] ?? 'client') === 'other' || $l['organization_id'] === null; ?>
                <tr>
                    <td class="el-date"><?= e(date('d-m-Y', strtotime((string) $l['created_at']))) ?><div class="muted"><?= e(date('H:i', strtotime((string) $l['created_at']))) ?></div></td>
                    <td dir="auto"><b><?= e((string) ($l['to_name'] ?? '')) ?></b><div class="muted" dir="ltr"><?= e((string) $l['to_email']) ?></div></td>
                    <td dir="auto"><?php if ($isOther): ?><span class="el-pill el-pill-other">Other person</span><?php elseif ($l['company']): ?><a href="<?= e(url(admin_path('/clients/view?id=' . (int) $l['organization_id']))) ?>"><?= e((string) $l['company']) ?></a><?php else: ?><span class="muted">Deleted client</span><?php endif; ?></td>
                    <td><span class="el-pill <?= e($tplTone[$l['template']] ?? 'el-t-custom') ?>"><?= e((string) ($templates[$l['template']]['label'] ?? $l['template'])) ?></span></td>
                    <td dir="auto" class="el-subj"><?= e((string) $l['subject']) ?></td>
                    <td><?= (int) $l['sent'] ? '<span class="ad-badge ad-active">Sent</span>' : '<span class="ad-badge ad-blocked" title="' . e((string) $l['error']) . '">Failed</span>' ?></td>
                    <td class="el-act">
                        <a class="el-ibtn" href="<?= e(url(admin_path('/emails/ledger/view?id=' . (int) $l['id']))) ?>" target="_blank" rel="noopener" title="Open the e-mail" aria-label="Open the e-mail">
                            <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        </a>
                        <?php if (trim((string) ($l['body'] ?? '')) !== ''): ?>
                        <form method="post" action="<?= e(url(admin_path('/emails/resend'))) ?>" data-confirm="Send this e-mail again to <?= e((string) $l['to_email']) ?>?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $l['id'] ?>">
                            <input type="hidden" name="back" value="<?= e(http_build_query($keep + ['page' => $page])) ?>">
                            <button class="el-ibtn" type="submit" title="Send again" aria-label="Send again">
                                <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-2.6-6.4"/><path d="M21 4v5h-5"/></svg>
                            </button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <?php if ($pages > 1): ?>
            <nav class="el-pages" aria-label="Pages">
                <?php if ($page > 1): ?><a class="btn btn-secondary btn-sm" href="<?= e($link(['page' => $page - 1])) ?>">← Newer</a><?php endif; ?>
                <span>Page <?= (int) $page ?> of <?= (int) $pages ?></span>
                <?php if ($page < $pages): ?><a class="btn btn-secondary btn-sm" href="<?= e($link(['page' => $page + 1])) ?>">Older →</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
