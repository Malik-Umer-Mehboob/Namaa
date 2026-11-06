<div class="page-head">
    <div>
        <h1>Dashboard</h1>
        <p>Your organization workspace is ready. Company identity below is loaded from saved settings.</p>
    </div>
</div>

<?php $dueRefills = $dueRefills ?? []; ?>
<?php if ($dueRefills): ?>
<section class="ct-card cr-alert" role="alert" aria-labelledby="rf-alert-title">
    <header class="ct-card-head">
        <span class="cr-alert-icon" aria-hidden="true">!</span>
        <div>
            <h2 id="rf-alert-title"><?= count($dueRefills) ?> refill<?= count($dueRefills) === 1 ? '' : 's' ?> due in the next 10 days</h2>
            <p>These customers need their refill soon. Copy the invoice to make the next one.</p>
        </div>
        <a class="btn btn-secondary btn-sm" href="<?= e(url('/invoices/refills?show=soon')) ?>">Open refill tracking</a>
    </header>
    <ul class="cr-alert-list">
        <?php foreach ($dueRefills as $rf): ?>
            <?php $left = \App\Models\RefillTracker::daysLeft($rf); ?>
            <li>
                <span class="cr-days<?= $left <= 3 ? ' is-urgent' : '' ?>"><?= $left === 0 ? 'Today' : $left . ' day' . ($left === 1 ? '' : 's') ?></span>
                <a href="<?= e(url('/invoices?open=' . (int) $rf['id'])) ?>"><strong dir="auto"><?= e((string) ($rf['customer_name'] ?? '')) ?></strong></a>
                <span class="wf-muted"><?= e(\App\Models\Invoice::label($rf)) ?> · <?= e((string) ($rf['refill_items'] ?? '')) ?> · due <?= e((string) $rf['next_refill_date']) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>
<?php $endingContracts = $endingContracts ?? []; ?>
<?php if ($endingContracts): ?>
<section class="ct-card cr-alert" role="alert" aria-labelledby="cr-alert-title">
    <header class="ct-card-head">
        <span class="cr-alert-icon" aria-hidden="true">!</span>
        <div>
            <h2 id="cr-alert-title"><?= count($endingContracts) ?> contract<?= count($endingContracts) === 1 ? '' : 's' ?> ending in the next 10 days</h2>
            <p>Contact these companies to renew before the contract ends.</p>
        </div>
        <a class="btn btn-secondary btn-sm" href="<?= e(url('/contracts/report?show=expiring')) ?>#list">Open contract report</a>
    </header>
    <ul class="cr-alert-list">
        <?php foreach ($endingContracts as $ec): ?>
            <?php $left = \App\Models\Contract::daysLeft($ec); ?>
            <li>
                <span class="cr-days<?= $left <= 3 ? ' is-urgent' : '' ?>"><?= $left === 0 ? 'Today' : $left . ' day' . ($left === 1 ? '' : 's') ?></span>
                <a href="<?= e(url('/contracts/papers?open=' . (int) $ec['id'])) ?>"><strong dir="auto"><?= e((string) $ec['customer_name']) ?></strong></a>
                <span class="wf-muted"><?= e((string) $ec['contract_number']) ?> · <?= e((string) $ec['content_title']) ?> · ends <?= e((string) $ec['end_date']) ?></span>
                <?php if (!empty($ec['contact_phone'])): ?><a class="cr-phone" href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string) $ec['contact_phone'])) ?>" dir="ltr"><?= e((string) $ec['contact_phone']) ?></a><?php endif; ?>
                <a class="cr-btn is-green" href="<?= e(url('/contracts/renew?id=' . (int) $ec['id'])) ?>">Renew</a>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<div class="stat-grid">
    <article class="stat">
        <small>Company identity</small>
        <strong><?= e($organization['company_name_en']) ?></strong>
        <p class="dir-ar" dir="rtl" style="margin:6px 0 0"><?= e($organization['company_name_ar']) ?></p>
    </article>
    <article class="stat">
        <small>Commercial registration</small>
        <strong><?= e($organization['crn']) ?></strong>
        <p style="margin:6px 0 0"><?= e($organization['city']) ?>, <?= e($organization['country_code'] === 'SA' ? 'Kingdom of Saudi Arabia' : $organization['country_code']) ?></p>
    </article>
    <article class="stat">
        <small>Tax status</small>
        <strong><?= (int) $organization['vat_registered'] === 1 ? 'VAT registered' : 'Not VAT registered' ?></strong>
        <p style="margin:6px 0 0"><?= $organization['vat_number'] ? e($organization['vat_number']) : 'VAT number not provided' ?></p>
    </article>
</div>

<section class="card" style="margin-top:16px">
    <h2>Business address</h2>
    <p class="section-copy">
        <?= e($organization['street_address']) ?>,
        building <?= e($organization['building_number']) ?>,
        <?= e($organization['district']) ?>,
        <?= e($organization['city']) ?>
        <?= e($organization['postal_code']) ?>
    </p>
    <a class="btn btn-secondary btn-sm" href="<?= e(url('/settings/organization')) ?>">Open organization settings</a>
</section>
