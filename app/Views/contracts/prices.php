<?php
/** @var array $salesmen */
/** @var string $search */

use App\Core\Icon;

$pageClass = 'is-wide';
?>
<div class="cr-head">
    <h1>All Salesmen Price List</h1>
    <p>Price of a one-year contract paper for each salesman. A 2-year contract counts twice, a 3-year contract three times.</p>
</div>

<section class="ct-card cr-section">
    <header class="ct-card-head">
        <h2>Standard annual contract paper price by salesman</h2>
        <span class="ct-badge"><?= count($salesmen) ?></span>
    </header>
    <form class="cr-tools" method="get" action="<?= e(url('/contracts/prices')) ?>">
        <label class="ct-search cr-search"><?= Icon::svg('search', 16) ?><input type="search" name="q" value="<?= e($search) ?>" placeholder="Search salesman or ID" aria-label="Search"></label>
    </form>
    <?php if (!$salesmen): ?>
        <p class="ct-empty"><?= $search !== '' ? 'No salesman matches your search.' : 'No salesmen yet. Add them in Salesmen, or with “+ Create salesman” while making a contract.' ?></p>
    <?php else: ?>
        <div class="wf-table-wrap">
            <table class="wf-table sp-table">
                <thead><tr><th>#</th><th>Salesman name</th><th>Salesman ID</th><th class="num">One-year contract paper price</th><th>Last price update</th><th class="num">Contracts</th><th class="col-actions"></th></tr></thead>
                <tbody>
                <?php foreach ($salesmen as $i => $s): ?>
                    <tr>
                        <td class="wf-muted"><?= $i + 1 ?></td>
                        <td class="wf-name" dir="auto"><strong><?= e((string) $s['name']) ?></strong></td>
                        <td><span class="wf-pill"><?= e((string) $s['code']) ?></span></td>
                        <td class="num">
                            <?php if ($s['contract_price'] !== null): ?>
                                <span class="wf-amount"><span class="wf-cur">SAR</span><?= e(fmt_money($s['contract_price'])) ?></span>
                            <?php else: ?>
                                <span class="cr-pill is-amber">No price yet</span>
                            <?php endif; ?>
                        </td>
                        <td><?= $s['contract_price_updated_at'] ? e(date('M j, Y', strtotime((string) $s['contract_price_updated_at']))) : '<span class="wf-muted">—</span>' ?></td>
                        <td class="num"><?= (int) $s['contracts'] ?></td>
                        <td class="col-actions">
                            <div class="sp-edit" data-sp-edit>
                                <button type="button" class="cr-btn" data-sp-open><?= $s['contract_price'] !== null ? 'Update price' : 'Set price' ?></button>
                                <form class="sp-pop" method="post" action="<?= e(url('/contracts/prices')) ?>" hidden data-sp-pop>
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="salesman_id" value="<?= (int) $s['id'] ?>">
                                    <label for="sp-<?= (int) $s['id'] ?>">Update price for <strong dir="auto"><?= e((string) $s['name']) ?></strong>: one-year contract paper</label>
                                    <div class="sp-input"><span>SAR</span><input id="sp-<?= (int) $s['id'] ?>" name="price" type="text" inputmode="decimal" required value="<?= $s['contract_price'] !== null ? e(number_format((float) $s['contract_price'], 2, '.', '')) : '' ?>" placeholder="100.00"></div>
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
<p class="wf-doc-note">A contract keeps the price that was set when it was made. Changing a price here only affects new contracts.</p>
<script>
  // Small "update price" box under each row's button.
  (function () {
    document.querySelectorAll('[data-sp-edit]').forEach((wrap) => {
      const pop = wrap.querySelector('[data-sp-pop]');
      wrap.querySelector('[data-sp-open]').addEventListener('click', () => {
        document.querySelectorAll('[data-sp-pop]').forEach((p) => { if (p !== pop) p.hidden = true; });
        pop.hidden = !pop.hidden;
        if (!pop.hidden) pop.querySelector('input[name="price"]').select();
      });
      wrap.querySelector('[data-sp-close]').addEventListener('click', () => { pop.hidden = true; });
    });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') document.querySelectorAll('[data-sp-pop]').forEach((p) => { p.hidden = true; }); });
  })();
</script>
