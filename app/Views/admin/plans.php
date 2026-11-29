<?php
/** @var array $plans */
/** @var array $payments */
?>
<div class="page-head">
    <h1>Plans &amp; payments</h1>
    <p>Plans and prices on the website and the billing page (SAR, VAT included). Payments come from Moyasar.</p>
</div>

<section class="card">
    <h2 class="ad-h2">Plans</h2>
    <?php foreach ($plans as $p): ?>
        <form method="post" action="<?= e(url(admin_path('/plans'))) ?>" class="ad-plan">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
            <div class="ad-plan-row">
                <label>Name (English)<input name="name_en" value="<?= e((string) $p['name_en']) ?>" maxlength="60" required></label>
                <label>Name (Arabic)<input name="name_ar" value="<?= e((string) $p['name_ar']) ?>" maxlength="60" dir="rtl" required></label>
                <label>Monthly (SAR)<input name="price_monthly" value="<?= e((string) $p['price_monthly']) ?>" inputmode="decimal" required></label>
                <label>Yearly (SAR)<input name="price_yearly" value="<?= e((string) $p['price_yearly']) ?>" inputmode="decimal" required></label>
                <label>Order<input name="sort_order" value="<?= (int) $p['sort_order'] ?>" inputmode="numeric"></label>
            </div>
            <?php
            // Package features: switched on = in this package. Basic always has the core
            // (dashboard, customers, salesmen, items, Mode 1 quotations, invoices with ZATCA).
            $keys = $p['feature_keys'] !== null ? (array) json_decode((string) $p['feature_keys'], true) : array_keys(\App\Services\Features::ALL);
            ?>
            <div class="ad-feat">
                <div class="ad-feat-head"><strong>Features in this package</strong>
                    <label class="ad-limit">Invoices per month <input name="invoice_limit" value="<?= $p['invoice_limit'] !== null ? (int) $p['invoice_limit'] : '' ?>" inputmode="numeric" placeholder="Unlimited"></label></div>
                <div class="ad-feat-grid">
                    <?php foreach (\App\Services\Features::ALL as $fk => [$fl]): ?>
                        <label class="ad-toggle"><input type="checkbox" name="features[]" value="<?= e($fk) ?>" <?= in_array($fk, $keys, true) ? 'checked' : '' ?>><span class="ad-sw"></span><?= e($fl) ?></label>
                    <?php endforeach; ?>
                </div>
            </div>
            <details class="ad-more-text">
                <summary>Extra lines for the website card (optional)</summary>
                <div class="ad-plan-row">
                    <label class="ad-wide">Features (English, one per line)<textarea name="features_en" rows="3"><?= e((string) $p['features_en']) ?></textarea></label>
                    <label class="ad-wide">Features (Arabic, one per line)<textarea name="features_ar" rows="3" dir="rtl"><?= e((string) $p['features_ar']) ?></textarea></label>
                </div>
            </details>
            <div class="ad-plan-foot">
                <label class="ad-check"><input type="checkbox" name="is_featured" value="1" <?= (int) $p['is_featured'] === 1 ? 'checked' : '' ?>> Most popular</label>
                <label class="ad-check"><input type="checkbox" name="is_active" value="1" <?= (int) $p['is_active'] === 1 ? 'checked' : '' ?>> Shown on the website</label>
                <span class="ad-code">code: <?= e((string) $p['code']) ?></span>
                <button class="btn btn-primary btn-sm" type="submit">Save <?= e((string) $p['name_en']) ?></button>
            </div>
        </form>
    <?php endforeach; ?>
</section>

<section class="card">
    <h2 class="ad-h2">Payments</h2>
    <?php if (!$payments): ?>
        <p class="muted">No payments yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Date</th><th>Client</th><th>Plan</th><th>Period</th><th>Amount</th><th>Status</th><th>Card</th><th>Moyasar ID</th><th>Receipt</th></tr></thead>
                <tbody>
                <?php foreach ($payments as $r): ?>
                    <tr>
                        <td><?= e(substr((string) ($r['paid_at'] ?? $r['updated_at']), 0, 16)) ?></td>
                        <td dir="auto"><?= e((string) ($r['company_name_en'] ?: ($r['signup_company_name'] ?? ''))) ?></td>
                        <td><?= e((string) $r['name_en']) ?></td>
                        <td><?= e($r['period_start'] ? $r['period_start'] . ' → ' . $r['period_end'] : (string) $r['period']) ?></td>
                        <td>SAR <?= e(fmt_money($r['amount'])) ?></td>
                        <td><span class="ad-badge <?= $r['status'] === 'paid' ? 'ad-active' : 'ad-blocked' ?>"><?= e(ucfirst((string) $r['status'])) ?></span></td>
                        <td><?= $r['card_brand'] ? e(strtoupper((string) $r['card_brand'])) . ' ' . e((string) $r['card_last4']) : '—' ?></td>
                        <td><code><?= e((string) ($r['provider_payment_id'] ?? '')) ?></code></td>
                        <td><?= e((string) ($r['receipt_number'] ?? '')) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<style>
    .ad-h2 { font-size: 17px; margin: 0 0 14px; }
    .ad-plan { border: 1px solid #e4e7ec; border-radius: 10px; padding: 14px; margin-bottom: 12px; }
    .ad-plan-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; margin-bottom: 10px; }
    .ad-plan label { display: grid; gap: 4px; font-size: 12.5px; font-weight: 600; color: #344054; }
    .ad-plan input, .ad-plan textarea { font: inherit; font-weight: 400; padding: 7px 9px; border: 1px solid #d0d5dd; border-radius: 7px; }
    .ad-plan .ad-wide { grid-column: span 2; }
    .ad-plan-foot { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
    .ad-check { display: flex !important; align-items: center; gap: 6px; font-weight: 500 !important; }
    .ad-code { color: #667085; font-size: 12px; margin-left: auto; }
</style>
