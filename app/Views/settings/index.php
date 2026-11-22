<div class="page-head">
    <div>
        <h1>Settings</h1>
        <p>Manage workspace identity, tax details, and your sign-in profile.</p>
    </div>
</div>
<div class="settings-grid">
    <a class="settings-link" href="<?= e(url('/settings/organization')) ?>">
        <div class="ico">ORG</div>
        <div>
            <strong>Organization settings</strong>
            <p style="margin:4px 0 0">Branding, bilingual names, address, CRN, and VAT.</p>
        </div>
    </a>
    <a class="settings-link" href="<?= e(url('/settings/contract-footer')) ?>">
        <div class="ico">CTR</div>
        <div>
            <strong>Contract footer</strong>
            <p style="margin:4px 0 0">Bank details, bank logo, QR code and contact lines on contract papers.</p>
        </div>
    </a>
    <a class="settings-link" href="<?= e(url('/settings/profile')) ?>">
        <div class="ico">ME</div>
        <div>
            <strong>Profile</strong>
            <p style="margin:4px 0 0">Contact person name and password.</p>
        </div>
    </a>
</div>
<?php if (empty($setupComplete)): ?>
    <div class="card" style="margin-top:16px">
        <h2>Setup required</h2>
        <p class="section-copy">Finish the organization profile before unlocking the full dashboard.</p>
        <a class="btn btn-primary btn-sm" href="<?= e(url('/settings/organization')) ?>">Continue setup</a>
    </div>
<?php endif; ?>
