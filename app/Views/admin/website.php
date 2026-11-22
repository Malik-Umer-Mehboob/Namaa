<?php
/** @var array $values */
/** @var string $apiUrl */
use App\Models\SiteSettings;

$groups = [
    'Top of the website' => ['hero_title_en', 'hero_title_ar', 'hero_lead_en', 'hero_lead_ar', 'trial_days'],
    'Company details (website footer and payment receipts)' => ['company_name_en', 'company_name_ar', 'company_cr', 'company_vat', 'address_en', 'address_ar', 'email', 'phone', 'whatsapp', 'support_whatsapp'],
];
?>
<div class="page-head">
    <div>
        <h1>Website</h1>
        <p>Texts and contact details of the public website. Prices and plans are changed in <a href="<?= e(url(admin_path('/plans'))) ?>">Plans &amp; payments</a>. Leave a field empty to keep the website's own text.</p>
    </div>
</div>
<form method="post" action="<?= e(url(admin_path('/website'))) ?>">
    <?= csrf_field() ?>
    <?php foreach ($groups as $title => $keys): ?>
        <section class="card ad-web">
            <h2 class="ad-h2"><?= e($title) ?></h2>
            <div class="ad-web-grid">
                <?php foreach ($keys as $k): [$label, $multi] = SiteSettings::FIELDS[$k]; $rtl = str_ends_with($k, '_ar'); ?>
                    <label class="<?= $multi ? 'ad-web-wide' : '' ?>"><?= e($label) ?>
                        <?php if ($multi): ?>
                            <textarea name="<?= e($k) ?>" rows="3" <?= $rtl ? 'dir="rtl"' : '' ?>><?= e((string) ($values[$k] ?? '')) ?></textarea>
                        <?php else: ?>
                            <input name="<?= e($k) ?>" value="<?= e((string) ($values[$k] ?? '')) ?>" <?= $rtl ? 'dir="rtl"' : '' ?> <?= $k === 'trial_days' ? 'inputmode="numeric"' : '' ?>>
                        <?php endif; ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>
    <div class="ad-web-foot">
        <button class="btn btn-primary" type="submit">Save website content</button>
        <span class="muted">The website reads this from <code><?= e($apiUrl) ?></code></span>
    </div>
</form>
<style>
    .ad-h2 { font-size: 17px; margin: 0 0 14px; }
    .ad-web { margin-bottom: 14px; }
    .ad-web-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px 16px; }
    .ad-web-grid label { display: grid; gap: 5px; font-size: 13px; font-weight: 600; color: #344054; }
    .ad-web-grid input, .ad-web-grid textarea { font: inherit; font-weight: 400; padding: 8px 10px; border: 1px solid #d0d5dd; border-radius: 8px; }
    .ad-web-wide { grid-column: span 1; }
    .ad-web-foot { display: flex; align-items: center; gap: 14px; margin-bottom: 30px; }
</style>
