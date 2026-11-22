<?php
/** @var array $salesmen */
/** @var string $search */

use App\Core\Icon;
use App\Models\InvoiceLedger;

$pageClass = 'is-wide';
$pct = static fn ($v): string => $v === null ? '' : rtrim(rtrim(number_format((float) $v, 3, '.', ''), '0'), '.');
$cell = static fn ($v): string => $v !== null && (float) $v > 0 ? '<strong>' . e(rtrim(rtrim(number_format((float) $v, 3, '.', ''), '0'), '.')) . '%</strong>' : '<span class="wf-muted">0%</span>';
?>
<div class="cr-head">
    <h1>Salesman Invoice Rules</h1>
    <p>How much of each invoice belongs to the company, for every salesman. The salesman keeps the rest.</p>
</div>

<section class="ct-card cr-section">
    <header class="ct-card-head">
        <h2>Company share of each invoice</h2>
        <span class="ct-badge"><?= count($salesmen) ?></span>
    </header>
    <form class="cr-tools" method="get" action="<?= e(url('/invoices/rules')) ?>">
        <label class="ct-search cr-search"><?= Icon::svg('search', 16) ?><input type="search" name="q" value="<?= e($search) ?>" placeholder="Search salesman or ID" aria-label="Search"></label>
    </form>
    <?php if (!$salesmen): ?>
        <p class="ct-empty"><?= $search !== '' ? 'No salesman matches your search.' : 'No salesmen yet. Add them in Salesmen.' ?></p>
    <?php else: ?>
        <div class="wf-table-wrap">
            <table class="wf-table sp-table">
                <thead><tr><th>#</th><th>Salesman name</th><th>Salesman ID</th><th class="num">Subtotal %</th><th class="num">VAT %</th><th class="num">Total %</th><th>Last update</th><th class="num">Invoices</th><th class="col-actions"></th></tr></thead>
                <tbody>
                <?php foreach ($salesmen as $i => $s): ?>
                    <?php $has = InvoiceLedger::hasRule($s); ?>
                    <tr>
                        <td class="wf-muted"><?= $i + 1 ?></td>
                        <td class="wf-name" dir="auto"><strong><?= e((string) $s['name']) ?></strong></td>
                        <td><span class="wf-pill"><?= e((string) $s['code']) ?></span></td>
                        <?php if ($has): ?>
                            <td class="num"><?= $cell($s['inv_subtotal_pct']) ?></td>
                            <td class="num"><?= $cell($s['inv_vat_pct']) ?></td>
                            <td class="num"><?= $cell($s['inv_total_pct']) ?></td>
                        <?php else: ?>
                            <td class="num" colspan="3"><span class="cr-pill is-amber">No rule yet</span></td>
                        <?php endif; ?>
                        <td><?= $s['inv_rule_updated_at'] ? e(date('M j, Y', strtotime((string) $s['inv_rule_updated_at']))) : '<span class="wf-muted">—</span>' ?></td>
                        <td class="num"><?= (int) $s['invoices'] ?></td>
                        <td class="col-actions">
                            <div class="sp-edit" data-sp-edit>
                                <button type="button" class="cr-btn" data-sp-open><?= $has ? 'Update rule' : 'Set rule' ?></button>
                                <form class="sp-pop ir-pop" method="post" action="<?= e(url('/invoices/rules')) ?>" hidden data-sp-pop>
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="salesman_id" value="<?= (int) $s['id'] ?>">
                                    <span class="ir-title">Rule for <strong dir="auto"><?= e((string) $s['name']) ?></strong></span>
                                    <?php foreach (['subtotal_pct' => ['Subtotal', $s['inv_subtotal_pct'], '1, 2, 3'], 'vat_pct' => ['VAT', $s['inv_vat_pct'], ''], 'total_pct' => ['Total', $s['inv_total_pct'], '15, 16, 17']] as $f => [$l, $v, $hint]): ?>
                                        <?php if ($f === 'vat_pct'): ?>
                                            <?php
                                            // VAT: a share of the invoice's VAT amount (not a VAT rate), so a choice list avoids typing "15" by mistake.
                                            $vatNow = $v === null ? 0.0 : (float) $v;
                                            $vatChoices = [0 => 'None', 50 => '50% of the VAT', 75 => '75% of the VAT', 100 => '100% of the VAT (all of it)'];
                                            ?>
                                            <label class="ir-row"><span><?= e($l) ?></span>
                                                <select name="vat_pct" class="ir-select" aria-label="Share of the VAT amount">
                                                    <?php if (!isset($vatChoices[(int) $vatNow]) || (float) (int) $vatNow !== $vatNow): ?>
                                                        <option value="" selected><?= e($pct($vatNow)) ?>% (old value, choose again)</option>
                                                    <?php endif; ?>
                                                    <?php foreach ($vatChoices as $cv => $cl): ?>
                                                        <option value="<?= $cv ?>" <?= (float) $cv === $vatNow ? 'selected' : '' ?>><?= e($cl) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </label>
                                            <small class="ir-hint">Share of the invoice's VAT amount (the 15% VAT itself), not a VAT rate.</small>
                                        <?php else: ?>
                                        <label class="ir-row"><span><?= e($l) ?></span>
                                            <span class="sp-input"><input name="<?= e($f) ?>" type="text" inputmode="decimal" value="<?= e($pct($v)) ?>" placeholder="0" aria-label="<?= e($l) ?> percent"><span>%</span></span>
                                        </label>
                                        <small class="ir-hint">e.g. <?= e($hint) ?></small>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                    <div class="sp-actions"><button class="btn btn-primary btn-sm" type="submit">Save</button><button class="btn btn-secondary btn-sm" type="button" data-sp-close>Cancel</button></div>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<p class="wf-doc-note">An invoice keeps the rule that was set when it was issued. Changing a rule here only affects invoices issued after that.</p>
<script>
  (function () {
    document.querySelectorAll('[data-sp-edit]').forEach((wrap) => {
      const pop = wrap.querySelector('[data-sp-pop]');
      wrap.querySelector('[data-sp-open]').addEventListener('click', () => {
        document.querySelectorAll('[data-sp-pop]').forEach((p) => { if (p !== pop) p.hidden = true; });
        pop.hidden = !pop.hidden;
        if (!pop.hidden) pop.querySelector('input[type="text"]').select();
      });
      wrap.querySelector('[data-sp-close]').addEventListener('click', () => { pop.hidden = true; });
    });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') document.querySelectorAll('[data-sp-pop]').forEach((p) => { p.hidden = true; }); });
  })();
</script>
