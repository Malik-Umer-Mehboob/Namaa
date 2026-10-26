<?php
/** @var string $content */
/** @var string $title */
/** @var array $user */
/** @var array $organization */
/** @var string $displayName */
/** @var array $breadcrumbs */
/** @var array $toasts */

$extraJs = $extraJs ?? null;
$names = org_name_lines($organization);
$initials = mb_strtoupper(mb_substr($names['en'] !== '' ? $names['en'] : ($names['ar'] !== '' ? $names['ar'] : 'C'), 0, 1));
$userInitial = mb_strtoupper(mb_substr(trim((string) ($user['contact_person_name'] ?? 'U')) ?: 'U', 0, 1));
$hasLogo = !empty($organization['logo_path']);
$setupComplete = \App\Services\OrganizationService::isComplete($organization);
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Dashboard') ?> · Mash POS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Inter:wght@400;500;600;700&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/zatca.css')) ?>">
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<div class="app-shell">
    <div class="backdrop" data-backdrop data-toggle-sidebar></div>
    <aside class="sidebar" data-sidebar>
        <a class="sidebar-brand" href="<?= e($setupComplete ? url('/dashboard') : url('/settings/organization')) ?>">
            <div class="brand-mark">MP</div>
            <div>
                <strong>Mash POS</strong>
                <div style="font-size:12px;opacity:.7">Organization suite</div>
            </div>
        </a>
        <nav aria-label="Primary">
            <?php if ($setupComplete): ?>
                <a href="<?= e(url('/dashboard')) ?>" class="<?= is_active_path('/dashboard') ? 'active' : '' ?>">Dashboard</a>
                <a href="<?= e(url('/customers')) ?>" class="<?= is_active_path('/customers') ? 'active' : '' ?>">Customers</a>
                <a href="<?= e(url('/salesmen')) ?>" class="<?= is_active_path('/salesmen') ? 'active' : '' ?>">Salesmen</a>
                <a href="<?= e(url('/quotations')) ?>" class="<?= is_active_path('/quotations') ? 'active' : '' ?>">Quotations</a>
                <a href="<?= e(url('/invoices')) ?>" class="<?= is_active_path('/invoices') ? 'active' : '' ?>">Invoices</a>
                <a href="<?= e(url('/reports')) ?>" class="<?= is_active_path('/reports') ? 'active' : '' ?>">Reporting</a>
            <?php endif; ?>
            <?php $inSettings = is_active_path('/settings'); ?>
            <details class="nav-group<?= $inSettings ? ' has-active' : '' ?>" <?= $inSettings ? 'open' : '' ?>>
                <summary>Settings</summary>
                <div class="nav-sub">
                    <a href="<?= e(url('/settings/organization')) ?>" class="<?= is_active_path('/settings/organization') ? 'active' : '' ?>">Organization</a>
                </div>
            </details>
        </nav>
        <div class="spacer"></div>
        <form method="post" action="<?= e(url('/logout')) ?>">
            <?= csrf_field() ?>
            <button class="btn btn-ghost" type="submit" style="width:100%;color:#d7e3f5">Sign out</button>
        </form>
    </aside>

    <div class="content-wrap">
        <header class="topbar">
            <div class="identity">
                <button class="icon-btn menu-toggle" type="button" data-toggle-sidebar aria-label="Open menu">☰</button>
                <div class="logo-slot" data-topbar-logo>
                    <?php if ($hasLogo): ?>
                        <img class="logo-chip" src="<?= e(url('/media/logo')) ?>" alt="Company logo">
                    <?php else: ?>
                        <div class="logo-placeholder" aria-hidden="true"><?= e($initials) ?></div>
                    <?php endif; ?>
                </div>
                <div class="brand-names" data-topbar-names>
                    <div class="name-ar" dir="rtl" data-name-ar <?= $names['ar'] === '' ? 'hidden' : '' ?>><?= e($names['ar']) ?></div>
                    <div class="name-en" data-name-en <?= $names['en'] === '' ? 'hidden' : '' ?>><?= e($names['en']) ?></div>
                </div>
            </div>
            <div class="menu" data-menu>
                <button class="icon-btn avatar" type="button" data-menu-toggle aria-label="Profile menu"><?= e($userInitial) ?></button>
                <div class="menu-panel" data-menu-panel>
                    <div class="menu-user"><?= e($user['contact_person_name'] ?? '') ?></div>
                    <a href="<?= e(url('/settings/profile')) ?>">Profile</a>
                    <form method="post" action="<?= e(url('/logout')) ?>">
                        <?= csrf_field() ?>
                        <button type="submit">Sign out</button>
                    </form>
                </div>
            </div>
        </header>

        <main class="content" id="main">
            <?php if (\App\Core\AdminAuth::impersonating()): ?>
                <form method="post" action="<?= e(url(admin_path('/impersonate/stop'))) ?>" class="admin-view-strip">
                    <?= csrf_field() ?>
                    <span>Super admin: you are working inside <strong><?= e((string) ($displayName ?? '')) ?></strong> as its owner.</span>
                    <button type="submit">Back to super admin</button>
                </form>
            <?php endif; ?>
            <?php
            // While ZATCA is set to a test environment, say so on every page.
            $zatcaDevice = null;
            if (!empty($organization['id'])) {
                try {
                    $zatcaDevice = \App\Models\ZatcaDevice::active((int) $organization['id']);
                } catch (\Throwable $e) {
                    $zatcaDevice = null; // table not migrated yet
                }
            }
            ?>
            <?php
            // Documents not yet accepted by ZATCA: warn on every page (simplified ones have a 24-hour limit).
            $zatcaWaiting = null;
            if ($zatcaDevice) {
                try {
                    $zatcaWaiting = \App\Services\ZatcaHealth::waiting((int) $organization['id']);
                } catch (\Throwable $e) {
                    $zatcaWaiting = null;
                }
            }
            ?>
            <?php if ($zatcaWaiting && $zatcaWaiting['count'] > 0): ?>
                <div class="zatca-test-strip <?= $zatcaWaiting['oldest_hours'] >= 20 ? 'is-urgent' : '' ?>" role="alert">
                    <?= (int) $zatcaWaiting['count'] ?> document<?= $zatcaWaiting['count'] === 1 ? '' : 's' ?> not yet accepted by ZATCA (oldest <?= e((string) $zatcaWaiting['oldest_hours']) ?> h).
                    <a href="<?= e(url('/invoices')) ?>">Open invoices</a>
                </div>
            <?php endif; ?>
            <?php if ($zatcaDevice && $zatcaDevice['environment'] !== 'production'): ?>
                <div class="zatca-test-strip" role="note">
                    ZATCA TEST MODE (<?= e(ucfirst((string) $zatcaDevice['environment'])) ?>): documents are not sent to the real ZATCA system.
                </div>
            <?php endif; ?>
            <?php if (!empty($breadcrumbs)): ?>
                <nav class="crumbs" aria-label="Breadcrumb">
                    <?php foreach ($breadcrumbs as $i => $crumb): ?>
                        <?php if ($i > 0): ?><span aria-hidden="true">/</span><?php endif; ?>
                        <?php if (!empty($crumb['href'])): ?>
                            <a href="<?= e($crumb['href']) ?>"><?= e($crumb['label']) ?></a>
                        <?php else: ?>
                            <span><?= e($crumb['label']) ?></span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>
            <?= $content ?>
        </main>
    </div>
</div>
<div class="toasts" data-toasts></div>
<script>window.__TOASTS = <?= json_encode($toasts ?? [], JSON_UNESCAPED_UNICODE) ?>;</script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<?php if (!empty($extraJs)): ?>
    <script src="<?= e(asset($extraJs)) ?>"></script>
<?php endif; ?>
</body>
</html>