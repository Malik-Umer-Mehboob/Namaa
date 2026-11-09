<?php
/** @var array|null $device */
/** @var array $checklist */
/** @var bool $sellerReady */
/** @var array $events */
/** @var string $apiUrl */

use App\Models\ZatcaDevice;

$extraJs = 'js/zatca.js';
// Managed by the super admin for one client company.
$zBase = $zBase ?? admin_path('/clients/zatca');
$orgId = (int) ($orgId ?? 0);
$orgField = '<input type="hidden" name="org" value="' . $orgId . '">';
$status = $device['status'] ?? 'new';
$env = (string) old('environment', $device['environment'] ?? 'sandbox');
$locked = $device && $status !== 'new';
$code = (string) ($device['invoice_type_code'] ?? '1100');
$typeStd = (string) old('type_standard', $code[0] === '1' ? '1' : '0') === '1';
$typeSimp = (string) old('type_simplified', ($code[1] ?? '1') === '1' ? '1' : '0') === '1';
$orgName = trim((string) ($organization['company_name_en'] ?? '')) ?: (string) ($organization['company_name_ar'] ?? '');

$stepOrder = ['new' => 0, 'keys_ready' => 1, 'compliance_csid' => 2, 'compliance_passed' => 3, 'connected' => 4];
$reached = $stepOrder[$status] ?? 0;
$steps = [
    ['title' => 'Private key & CSR', 'text' => 'Made on this server for this device and stored encrypted. Never leaves the server.'],
    ['title' => 'Compliance certificate (CSID)', 'text' => 'ZATCA issues a test certificate in exchange for the OTP and the CSR.'],
    ['title' => 'Compliance checks', 'text' => 'A sample invoice, credit note and debit note for each invoice type are built, signed and checked by ZATCA.'],
    ['title' => 'Production certificate (CSID)', 'text' => 'The certificate used for clearance and reporting of real documents.'],
];
$envNotes = [
    'sandbox' => 'ZATCA Developer Portal. For building and testing; nothing counts as a real invoice.',
    'simulation' => 'Live-like test with the client’s real VAT number and an OTP from the FATOORA simulation portal.',
    'production' => 'Real e-invoicing. Invoices are cleared/reported to ZATCA. Needs an OTP from the client’s FATOORA portal.',
];
$f = static fn (string $name, string $default = '') => (string) old($name, $device[$name] ?? $default);
?>
<link rel="stylesheet" href="<?= e(asset('css/zatca.css')) ?>">

<div class="page-head page-head-row">
    <div>
        <h1>ZATCA e-invoicing <span class="muted" style="font-weight:500">· <?= e((string) ($clientName ?? '')) ?></span></h1>
        <p>Connect this installation to ZATCA (FATOORA) so issued invoices can be cleared and reported.</p>
    </div>
    <?php if ($device): ?>
        <span class="zt-env zt-env-<?= e($device['environment']) ?>"><?= e(ZatcaDevice::ENVIRONMENTS[$device['environment']] ?? $device['environment']) ?></span>
    <?php endif; ?>
</div>

<div class="zt-grid">
    <!-- Seller details -->
    <section class="card zt-card">
        <div class="zt-card-head">
            <h2>1. Seller details</h2>
            <span class="zt-pill <?= $sellerReady ? 'is-ok' : 'is-warn' ?>"><?= $sellerReady ? 'Ready' : 'Incomplete' ?></span>
        </div>
        <p class="section-copy">The client’s company details (Settings → Organization in the client’s account; use “Login as client” to fix them), written into the certificate request.</p>
        <ul class="zt-checklist">
            <?php foreach ($checklist as $item): ?>
                <li class="<?= $item['ok'] ? 'is-ok' : 'is-missing' ?>">
                    <span class="zt-tick" aria-hidden="true"><?= $item['ok'] ? '✓' : '!' ?></span>
                    <span><?= e($item['label']) ?></span>
                    <?php if (!$item['ok']): ?><small><?= e($item['hint']) ?></small><?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <!-- Environment & device -->
    <section class="card zt-card">
        <div class="zt-card-head">
            <h2>2. Environment &amp; device</h2>
            <?php if ($locked): ?><span class="zt-pill">Locked</span><?php endif; ?>
        </div>
        <form method="post" action="<?= e(url($zBase)) ?>" class="zt-form" data-busy>
            <?= csrf_field() ?><?= $orgField ?>
            <fieldset <?= $locked ? 'disabled' : '' ?>>
                <div class="zt-envs" role="radiogroup" aria-label="Environment">
                    <?php foreach (ZatcaDevice::ENVIRONMENTS as $key => $label): ?>
                        <label class="zt-env-option">
                            <input type="radio" name="environment" value="<?= e($key) ?>" <?= $env === $key ? 'checked' : '' ?>>
                            <span class="zt-env-card">
                                <strong><?= e($label) ?></strong>
                                <small><?= e($envNotes[$key]) ?></small>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?php if (error('environment')): ?><p class="error"><?= e(error('environment')) ?></p><?php endif; ?>

                <div class="form-grid two">
                    <div class="field">
                        <label for="common_name">Device name <span class="req">*</span></label>
                        <input id="common_name" name="common_name" value="<?= e($f('common_name', 'Mash-POS-01')) ?>" maxlength="64" aria-invalid="<?= error('common_name') ? 'true' : 'false' ?>">
                        <?php if (error('common_name')): ?><p class="error"><?= e(error('common_name')) ?></p><?php else: ?><p class="hint">Name of this POS/server, e.g. Mash-POS-01.</p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="branch_name">Branch <span class="req">*</span></label>
                        <input id="branch_name" name="branch_name" value="<?= e($f('branch_name', 'Main Branch')) ?>" maxlength="100" aria-invalid="<?= error('branch_name') ? 'true' : 'false' ?>">
                        <?php if (error('branch_name')): ?><p class="error"><?= e(error('branch_name')) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="location">Location <span class="req">*</span></label>
                        <input id="location" name="location" value="<?= e($f('location', (string) ($organization['city'] ?? ''))) ?>" maxlength="100" aria-invalid="<?= error('location') ? 'true' : 'false' ?>">
                        <?php if (error('location')): ?><p class="error"><?= e(error('location')) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="industry">Industry <span class="req">*</span></label>
                        <input id="industry" name="industry" value="<?= e($f('industry', 'Trading')) ?>" maxlength="100" aria-invalid="<?= error('industry') ? 'true' : 'false' ?>">
                        <?php if (error('industry')): ?><p class="error"><?= e(error('industry')) ?></p><?php endif; ?>
                    </div>
                </div>

                <div class="field">
                    <label>Invoice types this device issues <span class="req">*</span></label>
                    <div class="zt-types">
                        <label class="choice"><input type="hidden" name="type_standard" value="0"><input type="checkbox" name="type_standard" value="1" <?= $typeStd ? 'checked' : '' ?>> Standard (B2B)</label>
                        <label class="choice"><input type="hidden" name="type_simplified" value="0"><input type="checkbox" name="type_simplified" value="1" <?= $typeSimp ? 'checked' : '' ?>> Simplified (B2C)</label>
                    </div>
                    <?php if (error('types')): ?><p class="error"><?= e(error('types')) ?></p><?php endif; ?>
                </div>

                <?php if ($device): ?>
                    <p class="zt-serial"><span>Device serial</span> <code><?= e($device['serial_number']) ?></code></p>
                <?php endif; ?>

                <?php if (!$locked): ?>
                    <button class="btn btn-primary btn-sm" type="submit">Save settings</button>
                <?php endif; ?>
            </fieldset>
        </form>
        <?php if ($locked): ?>
            <p class="hint">These details are inside the certificate request, so they cannot change now. To change them or the environment, start over (a new device with new keys; the current one is kept in the history).</p>
            <form method="post" action="<?= e(url($zBase . '/reset')) ?>" class="zt-reset" data-reset-form>
                <?= csrf_field() ?><?= $orgField ?>
                <input type="hidden" name="confirm" value="" data-reset-confirm>
                <button class="btn btn-secondary btn-sm" type="submit">Start over…</button>
            </form>
        <?php endif; ?>
    </section>
</div>

<!-- Onboarding -->
<section class="card zt-card">
    <div class="zt-card-head">
        <h2>3. Connect to ZATCA</h2>
        <span class="zt-pill <?= $status === 'connected' ? 'is-ok' : ($reached > 0 ? 'is-progress' : '') ?>"><?= e(ZatcaDevice::STATUSES[$status] ?? $status) ?></span>
    </div>

    <ol class="zt-steps">
        <?php foreach ($steps as $i => $step): ?>
            <?php
            $n = $i + 1;
            $state = $reached >= $n ? 'done' : ($reached === $n - 1 ? 'current' : 'pending');
            ?>
            <li class="zt-step is-<?= $state ?>">
                <span class="zt-step-dot" aria-hidden="true"><?= $state === 'done' ? '✓' : $n ?></span>
                <div>
                    <strong><?= e($step['title']) ?></strong>
                    <small><?= e($step['text']) ?></small>
                </div>
            </li>
        <?php endforeach; ?>
    </ol>

    <?php if (!$device): ?>
        <p class="zt-note">Save the environment and device details first.</p>
    <?php elseif (in_array($status, ['new', 'keys_ready'], true)): ?>
        <form method="post" action="<?= e(url($zBase . '/connect')) ?>" class="zt-connect" data-connect-form>
            <?= csrf_field() ?><?= $orgField ?>
            <div class="field">
                <label for="otp">OTP from the FATOORA portal <span class="req">*</span></label>
                <input id="otp" name="otp" inputmode="numeric" autocomplete="one-time-code" maxlength="10" placeholder="e.g. 6 digits" required <?= $sellerReady ? '' : 'disabled' ?>>
                <p class="hint">
                    <?php if ($device['environment'] === 'sandbox'): ?>
                        Use the test OTP published in ZATCA’s Developer Portal documentation for the sandbox.
                    <?php else: ?>
                        Generate it in the client’s FATOORA portal (Onboard new solution unit/device). It is valid for one hour and is not stored.
                    <?php endif; ?>
                </p>
            </div>
            <button class="btn btn-primary" type="submit" data-connect-btn <?= $sellerReady ? '' : 'disabled' ?>>
                <span data-connect-label>Connect to ZATCA</span>
            </button>
            <?php if (!$sellerReady): ?><p class="error">Complete the seller details first.</p><?php endif; ?>
            <?php if (!empty($device['last_error'])): ?>
                <div class="zt-error"><strong>Last attempt failed:</strong> <?= e($device['last_error']) ?></div>
            <?php endif; ?>
        </form>
    <?php else: ?>
        <?php if (in_array($status, ['compliance_csid', 'compliance_passed'], true)): ?>
            <form method="post" action="<?= e(url($zBase . '/finish')) ?>" class="zt-connect" data-connect-form>
                <?= csrf_field() ?><?= $orgField ?>
                <button class="btn btn-primary" type="submit" data-connect-btn>
                    <span data-connect-label><?= $status === 'compliance_csid' ? 'Run compliance checks & get production certificate' : 'Get production certificate' ?></span>
                </button>
                <p class="hint">Takes up to a minute: each sample document is signed here and checked by ZATCA. Every result appears under Activity.</p>
                <?php if (!empty($device['last_error'])): ?>
                    <div class="zt-error"><strong>Last attempt failed:</strong> <?= e($device['last_error']) ?></div>
                <?php endif; ?>
            </form>
        <?php endif; ?>
        <?php if ($status === 'connected' && $device['environment'] === 'sandbox'): ?>
            <p class="zt-note">Sandbox note: ZATCA’s Developer Portal gives every developer the same sample production certificate, not one made for this device. Real per-device certificates come from Simulation and Production.</p>
        <?php endif; ?>
        <div class="zt-cert">
            <div><span>Certificate</span><strong><?= e((string) ($device['certificate_subject'] ?: 'Issued')) ?></strong></div>
            <div><span>Valid until</span><strong><?= e((string) ($device['certificate_expires_at'] ?: '—')) ?></strong></div>
            <div><span>Compliance request ID</span><strong><?= e((string) $device['compliance_request_id']) ?></strong></div>
            <div><span>VAT number</span><strong><?= e((string) $device['vat_number']) ?></strong></div>
        </div>
    <?php endif; ?>
    <p class="zt-api"><span>ZATCA address</span> <code><?= e($apiUrl) ?></code></p>
    <?php if ($locked): ?>
        <?php // Moving to another environment (Sandbox → Simulation → Production) needs a new device and a new OTP. ?>
        <div class="zt-switch">
            <div>
                <strong>Move to Simulation or Production</strong>
                <p>Start over to choose another environment and connect with a new OTP. Documents already sent keep their ZATCA status; the current device is kept in the history.</p>
            </div>
            <form method="post" action="<?= e(url($zBase . '/reset')) ?>" data-reset-form>
                <?= csrf_field() ?><?= $orgField ?>
                <input type="hidden" name="confirm" value="" data-reset-confirm>
                <button class="btn btn-primary zt-switch-btn" type="submit">Start over…</button>
            </form>
        </div>
    <?php endif; ?>
</section>

<div class="zt-grid">
<section class="card zt-card">
    <h2>System check</h2>
    <p class="section-copy">Run on this installation. Fix anything red before going live.</p>
    <ul class="zt-health">
        <?php foreach (($health ?? []) as $h): ?>
            <li class="is-<?= e($h['state']) ?>">
                <span class="zt-tick" aria-hidden="true"><?= $h['state'] === 'ok' ? '✓' : '!' ?></span>
                <span><strong><?= e($h['label']) ?></strong><small><?= e($h['detail']) ?></small></span>
            </li>
        <?php endforeach; ?>
    </ul>
</section>

<section class="card zt-card">
    <h2>Going live</h2>
    <ol class="zt-golive">
        <li class="<?= ($device['environment'] ?? '') === 'sandbox' && ($device['status'] ?? '') === 'connected' ? 'is-done' : '' ?>">
            <strong>Sandbox</strong> — connect, issue test invoices and notes, all Cleared/Reported.
        </li>
        <li class="<?= ($device['environment'] ?? '') === 'simulation' && ($device['status'] ?? '') === 'connected' ? 'is-done' : '' ?>">
            <strong>Simulation</strong> — client’s real VAT, CR and address in Settings → Organization; OTP from the FATOORA <em>simulation</em> portal; “Start over”, choose Simulation, connect, test again.
        </li>
        <li class="<?= ($device['environment'] ?? '') === 'production' && ($device['status'] ?? '') === 'connected' ? 'is-done' : '' ?>">
            <strong>Production</strong> — OTP from the client’s FATOORA portal (Onboard new solution unit/device); “Start over”, choose Production, connect. From then on every issued document goes to ZATCA.
        </li>
        <li><strong>Retry job</strong> — schedule <code>cron/zatca_retry.php</code> every 10–15 minutes (see docs/ZATCA-SETUP.md).</li>
        <li><strong>Backup</strong> — back up the database and the <code>.env</code> file (APP_KEY) together; one without the other cannot open the stored certificates.</li>
    </ol>
</section>
</div>

<section class="card zt-card">
    <h2>Activity</h2>
    <?php if (!$events): ?>
        <p class="section-copy">Nothing yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table zt-events">
                <thead><tr><th>Time</th><th>Event</th><th>HTTP</th><th>Details</th></tr></thead>
                <tbody>
                <?php foreach ($events as $ev): ?>
                    <tr>
                        <td><?= e($ev['created_at']) ?></td>
                        <td><span class="zt-event <?= str_contains($ev['event'], 'failed') ? 'is-bad' : 'is-good' ?>"><?= e(str_replace('_', ' ', $ev['event'])) ?></span></td>
                        <td><?= $ev['http_status'] !== null ? (int) $ev['http_status'] : '—' ?></td>
                        <td dir="auto"><?= e((string) $ev['message']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
