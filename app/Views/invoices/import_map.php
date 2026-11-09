<?php
/** @var string $token */
/** @var string $fileName */
/** @var array $headers */
/** @var int $totalRows */
/** @var array $map */
/** @var array $missing */
/** @var array $prepared */

use App\Services\InvoiceImport;

$pageClass = 'is-wide';
$ok = count($prepared['rows']);
$bad = count($prepared['errors']);
$preview = array_slice($prepared['rows'], 0, 15, true);
$money = static fn ($v): string => $v === null ? '—' : e(fmt_money($v));
?>
<div class="cr-head">
    <h1>Import invoices <span class="im-file" dir="auto"><?= e($source) ?> · <?= e($fileName) ?></span></h1>
    <p>Match each field to a column of your file, then check the rows. Nothing is saved until you press Import.</p>
</div>

<form method="get" action="<?= e(url('/invoices/import/map')) ?>" id="im-map">
    <input type="hidden" name="t" value="<?= e($token) ?>">
    <section class="ct-card cr-section">
        <header class="ct-card-head"><h2>1. Match the columns</h2><span class="ct-badge"><?= count($headers) ?> columns</span></header>
        <div class="im-grid">
            <?php foreach (InvoiceImport::FIELDS as $key => $f): ?>
                <label class="field im-field">
                    <span><?= e($f['label']) ?><?= $f['required'] ? '<b class="req">*</b>' : '' ?></span>
                    <select name="map[<?= e($key) ?>]" onchange="this.form.submit()" aria-invalid="<?= in_array($key, $missing, true) ? 'true' : 'false' ?>">
                        <option value="">— Not in the file —</option>
                        <?php foreach ($headers as $i => $h): ?>
                            <option value="<?= (int) $i ?>" <?= $map[$key] === $i ? 'selected' : '' ?>><?= e($h !== '' ? $h : 'Column ' . ($i + 1)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            <?php endforeach; ?>
        </div>
        <?php if ($missing): ?>
            <p class="error im-missing">Choose a column for every field marked *.</p>
        <?php endif; ?>
    </section>
</form>

<div class="cr-cards">
    <div class="cr-card"><small>Rows in the file</small><strong><?= (int) $totalRows ?></strong><span>header row not counted</span></div>
    <div class="cr-card"><small>Ready to import</small><strong><?= (int) $ok ?></strong><span>numbers already imported are skipped</span></div>
    <div class="cr-card<?= $bad ? ' is-red' : '' ?>"><small>Rows with problems</small><strong><?= (int) $bad ?></strong><span><?= $bad ? 'will not be imported' : 'none' ?></span></div>
</div>

<section class="ct-card cr-section">
    <header class="ct-card-head"><h2>2. Check the rows</h2><span class="ct-badge">first <?= count($preview) ?> of <?= (int) $ok ?></span></header>
    <?php if (!$preview): ?>
        <p class="ct-empty">No row is ready yet. Check the column choices above.</p>
    <?php else: ?>
        <div class="wf-table-wrap">
            <table class="wf-table">
                <thead><tr><th>Row</th><th>Invoice date</th><th>Invoice number</th><th>Company</th><th class="num">Subtotal</th><th class="num">VAT</th><th class="num">Grand total</th></tr></thead>
                <tbody>
                <?php foreach ($preview as $line => $r): ?>
                    <tr>
                        <td class="wf-muted"><?= (int) $line ?></td>
                        <td><?= e($r['date']) ?></td>
                        <td><strong><?= e($r['number']) ?></strong></td>
                        <td dir="auto"><?= e($r['customer']) ?></td>
                        <td class="num"><?= $money($r['subtotal']) ?></td>
                        <td class="num"><?= $money($r['vat']) ?></td>
                        <td class="num"><strong><?= $money($r['total']) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?php if ($bad): ?>
        <details class="im-errors" open>
            <summary><?= (int) $bad ?> rows with problems (not imported)</summary>
            <ul>
                <?php foreach (array_slice($prepared['errors'], 0, 50, true) as $line => $msg): ?>
                    <li><strong>Row <?= (int) $line ?>:</strong> <?= e($msg) ?></li>
                <?php endforeach; ?>
                <?php if ($bad > 50): ?><li>… and <?= $bad - 50 ?> more</li><?php endif; ?>
            </ul>
        </details>
    <?php endif; ?>
</section>

<form method="post" action="<?= e(url('/invoices/import/run')) ?>" class="im-actions" data-busy>
    <?= csrf_field() ?>
    <input type="hidden" name="t" value="<?= e($token) ?>">
    <?php foreach ($map as $k => $v): ?><input type="hidden" name="map[<?= e($k) ?>]" value="<?= $v === null ? '' : (int) $v ?>"><?php endforeach; ?>
    <a class="btn btn-secondary" href="<?= e(url('/invoices/imported')) ?>">Cancel</a>
    <button class="btn btn-primary" type="submit" <?= ($missing || !$ok) ? 'disabled' : '' ?>>Import <?= (int) $ok ?> invoices</button>
</form>
