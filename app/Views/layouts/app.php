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
// Optional, set by a view: buttons on the right of the top bar, a page title with a close link,
// and a full-width page (lists like Customers).
$topActions = $topActions ?? '';
$topTitle = $topTitle ?? null;
$topClose = $topClose ?? null;
$pageClass = $pageClass ?? '';
$navIcon = static fn (string $n): string => \App\Core\Icon::svg('nav-' . $n, 20);
?><!DOCTYPE html>
<html lang="<?= \App\Core\I18n::isArabic() ? 'ar' : 'en' ?>" dir="<?= \App\Core\I18n::isArabic() ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Dashboard') ?> · Namaa</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Inter:wght@400;500;600;700&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/zatca.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/theme.css')) ?>">
</head>
<body class="wf<?= str_contains($pageClass, 'is-doc') ? ' wf-nosidebar' : '' ?>">
<a class="skip-link" href="#main">Skip to content</a>
<div class="app-shell">
    <div class="backdrop" data-backdrop data-toggle-sidebar></div>
    <aside class="sidebar" data-sidebar>
        <div class="wf-brand-row">
            <a class="wf-brand" href="<?= e($setupComplete ? url('/dashboard') : url('/settings/organization')) ?>">
                <span class="wf-logo" aria-hidden="true">N</span>
                <span class="wf-logo-text">Namaa</span>
            </a>
        </div>

        <a class="wf-org" href="<?= e(url('/settings/organization')) ?>" title="Organization settings">
            <span class="wf-org-icon" data-topbar-logo>
                <?php if ($hasLogo): ?>
                    <img src="<?= e(url('/media/logo')) ?>" alt="">
                <?php else: ?>
                    <?= \App\Core\Icon::svg('building', 20) ?>
                <?php endif; ?>
            </span>
            <span class="wf-org-names" data-topbar-names>
                <span class="name-en" data-name-en <?= $names['en'] === '' ? 'hidden' : '' ?>><?= e($names['en']) ?></span>
                <span class="name-ar" dir="rtl" data-name-ar <?= $names['ar'] === '' ? 'hidden' : '' ?>><?= e($names['ar']) ?></span>
            </span>
        </a>

        <nav aria-label="Primary" class="wf-nav">
            <?php if ($setupComplete): ?>
                <a href="<?= e(url('/dashboard')) ?>" class="<?= is_active_path('/dashboard') ? 'active' : '' ?>"><?= $navIcon('dashboard') ?><span>Dashboard</span></a>
                <a href="<?= e(url('/customers')) ?>" class="<?= is_active_path('/customers') ? 'active' : '' ?>"><?= $navIcon('customers') ?><span>Customers</span></a>
                <a href="<?= e(url('/salesmen')) ?>" class="<?= is_active_path('/salesmen') ? 'active' : '' ?>"><?= $navIcon('salesmen') ?><span>Salesmen</span></a>
                <a href="<?= e(url('/quotations')) ?>" class="<?= is_active_path('/quotations') ? 'active' : '' ?>"><?= $navIcon('quotations') ?><span>Quotations</span></a>
                <details class="wf-nav-group" <?= is_active_path('/invoices') ? 'open' : '' ?>>
                    <?php
                    // Small red count next to "Invoices": refills due within 10 days.
                    $refillCount = 0;
                    try {
                        $refillCount = count(\App\Models\RefillTracker::dueSoon((int) $organization['id']));
                    } catch (\Throwable $e) {
                        $refillCount = 0;
                    }
                    ?>
                    <summary class="<?= is_active_path('/invoices') ? 'is-current' : '' ?>"><?= $navIcon('invoices') ?><span>Invoices</span><?php if ($refillCount > 0): ?><span class="wf-nav-badge" title="<?= (int) $refillCount ?> refills due within 10 days"><?= (int) $refillCount ?></span><?php endif; ?><span class="wf-nav-chev"><?= \App\Core\Icon::svg('chevron-down', 16) ?></span></summary>
                    <div class="wf-nav-sub">
                        <?php $invPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: ''; $invSub = str_contains($invPath, '/invoices/rules') || str_contains($invPath, '/invoices/ledger') || str_contains($invPath, '/invoices/refills') || str_contains($invPath, '/invoices/import'); ?>
                        <a href="<?= e(url('/invoices')) ?>" class="<?= is_active_path('/invoices') && !$invSub ? 'active' : '' ?>"><?= \App\Core\Icon::svg('paper', 17) ?><span>All invoices</span></a>
                        <a href="<?= e(url('/invoices/refills')) ?>" class="<?= is_active_path('/invoices/refills') ? 'active' : '' ?>"><?= \App\Core\Icon::svg('nav-dashboard', 17) ?><span>Refill tracking</span></a>
                        <a href="<?= e(url('/invoices/rules')) ?>" class="<?= is_active_path('/invoices/rules') ? 'active' : '' ?>"><?= \App\Core\Icon::svg('nav-salesmen', 17) ?><span>Salesman invoice rules</span></a>
                        <a href="<?= e(url('/invoices/ledger')) ?>" class="<?= is_active_path('/invoices/ledger') ? 'active' : '' ?>"><?= \App\Core\Icon::svg('nav-reports', 17) ?><span>Invoice ledger</span></a>
                        <a href="<?= e(url('/invoices/imported')) ?>" class="<?= is_active_path('/invoices/import') ? 'active' : '' ?>"><?= \App\Core\Icon::svg('upload', 17) ?><span>Imported invoices</span></a>
                    </div>
                </details>
                <a href="<?= e(url('/delivery-notes')) ?>" class="<?= is_active_path('/delivery-notes') ? 'active' : '' ?>"><?= \App\Core\Icon::svg('paper', 19) ?><span>Delivery notes</span></a>
                <a href="<?= e(url('/reports')) ?>" class="<?= is_active_path('/reports') ? 'active' : '' ?>"><?= $navIcon('reports') ?><span>Reporting</span></a>
                <details class="wf-nav-group" <?= is_active_path('/contracts') ? 'open' : '' ?>>
                    <?php
                    // Small red count next to "Contract": contracts ending within 10 days, not renewed.
                    $endingCount = 0;
                    try {
                        $endingCount = count(\App\Models\Contract::endingSoon((int) $organization['id'], 10));
                    } catch (\Throwable $e) {
                        $endingCount = 0;
                    }
                    ?>
                    <summary class="<?= is_active_path('/contracts') ? 'is-current' : '' ?>"><?= $navIcon('contract') ?><span>Contract</span><?php if ($endingCount > 0): ?><span class="wf-nav-badge" title="<?= (int) $endingCount ?> ending within 10 days"><?= (int) $endingCount ?></span><?php endif; ?><span class="wf-nav-chev"><?= \App\Core\Icon::svg('chevron-down', 16) ?></span></summary>
                    <div class="wf-nav-sub">
                        <a href="<?= e(url('/contracts/content')) ?>" class="<?= is_active_path('/contracts/content') ? 'active' : '' ?>"><?= \App\Core\Icon::svg('plus', 17) ?><span>Add content</span></a>
                        <a href="<?= e(url('/contracts/papers')) ?>" class="<?= is_active_path('/contracts/papers') ? 'active' : '' ?>"><?= \App\Core\Icon::svg('paper', 17) ?><span>Contract paper</span></a>
                        <a href="<?= e(url('/contracts/report')) ?>" class="<?= is_active_path('/contracts/report') ? 'active' : '' ?>"><?= \App\Core\Icon::svg('nav-reports', 17) ?><span>Contract report</span></a>
                        <a href="<?= e(url('/contracts/prices')) ?>" class="<?= is_active_path('/contracts/prices') ? 'active' : '' ?>"><?= \App\Core\Icon::svg('nav-salesmen', 17) ?><span>Salesman price list</span></a>
                        <a href="<?= e(url('/contracts/ledger')) ?>" class="<?= is_active_path('/contracts/ledger') ? 'active' : '' ?>"><?= \App\Core\Icon::svg('nav-invoices', 17) ?><span>Contract paper ledger</span></a>
                    </div>
                </details>
            <?php endif; ?>
        </nav>
        <div class="spacer"></div>
        <nav aria-label="Account" class="wf-nav wf-nav-bottom">
            <a href="<?= e(url('/billing')) ?>" class="<?= is_active_path('/billing') ? 'active' : '' ?>"><?= \App\Core\Icon::svg('shield', 19) ?><span>Subscription</span></a>
            <a href="<?= e(url('/settings')) ?>" class="<?= is_active_path('/settings') ? 'active' : '' ?>"><?= $navIcon('settings') ?><span>Settings</span></a>
            <form method="post" action="<?= e(url('/logout')) ?>">
                <?= csrf_field() ?>
                <button type="submit"><?= $navIcon('signout') ?><span>Sign out</span></button>
            </form>
        </nav>
    </aside>

    <div class="content-wrap">
        <header class="topbar wf-topbar">
            <div class="wf-top-left">
                <button class="icon-btn menu-toggle" type="button" data-toggle-sidebar aria-label="Open menu">☰</button>
                <?php if ($topTitle !== null): ?>
                    <?php if ($topClose): ?>
                        <a class="wf-top-close" href="<?= e($topClose) ?>" aria-label="Close"><?= \App\Core\Icon::svg('close', 20) ?></a>
                    <?php endif; ?>
                    <h1 class="wf-top-title"><?= e($topTitle) ?></h1>
                <?php elseif (!empty($breadcrumbs)): ?>
                    <nav class="wf-crumbs" aria-label="Breadcrumb">
                        <?php $lastCrumb = count($breadcrumbs) - 1; ?>
                        <?php foreach ($breadcrumbs as $i => $crumb): ?>
                            <?php if ($i > 0): ?><span class="wf-crumb-sep" aria-hidden="true"><?= \App\Core\Icon::svg('chevron-right', 14) ?></span><?php endif; ?>
                            <?php if ($i === $lastCrumb): ?>
                                <span class="wf-crumb-current"><?= e($crumb['label']) ?></span>
                            <?php elseif (!empty($crumb['href'])): ?>
                                <a href="<?= e($crumb['href']) ?>"><?= e($crumb['label']) ?></a>
                            <?php else: ?>
                                <span><?= e($crumb['label']) ?></span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </nav>
                <?php endif; ?>
            </div>
            <div class="wf-top-right">
                <?= $topActions ?>
                <?php $isAr = \App\Core\I18n::isArabic(); ?>
                <a class="wf-lang" href="<?= e(url('/lang?to=' . ($isAr ? 'en' : 'ar'))) ?>" data-no-i18n title="<?= $isAr ? 'English' : 'العربية' ?>"><?= $isAr ? 'English' : 'عربي' ?></a>
                <div class="menu" data-menu>
                    <button class="icon-btn avatar wf-avatar" type="button" data-menu-toggle aria-label="Profile menu"><?= e($userInitial) ?></button>
                    <div class="menu-panel" data-menu-panel>
                        <div class="menu-user"><?= e($user['contact_person_name'] ?? '') ?></div>
                        <a href="<?= e(url('/settings/profile')) ?>">Profile</a>
                        <form method="post" action="<?= e(url('/logout')) ?>">
                            <?= csrf_field() ?>
                            <button type="submit">Sign out</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="content <?= e($pageClass) ?>" id="main">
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
            <?php
            // Subscription reminder: 7 days or less left, or inside the grace days after the end.
            $subLeft = isset($organization) && is_array($organization) ? \App\Models\Billing::daysLeft($organization) : null;
            $subAuto = isset($organization['auto_renew']) && (int) $organization['auto_renew'] === 1 && !empty($organization['card_last4']);
            ?>
            <?php if ($subLeft !== null && $subLeft <= 5 && !is_active_path('/billing')): ?>
                <?php // Alert 5 days before the end (and during the relief day). ?>
                <div class="wf-sub-banner<?= $subLeft < 0 ? ' is-late' : '' ?>" role="note">
                    <span><?php if ($subLeft < 0): ?>Your subscription has ended. Renew today to keep access; your data is safe.<?php elseif ($subAuto): ?>Your subscription renews <?= $subLeft === 0 ? 'today' : 'in ' . (int) $subLeft . ' day' . ($subLeft === 1 ? '' : 's') ?> with your saved card (<?= e(strtoupper((string) $organization['card_brand'])) ?> •••• <?= e((string) $organization['card_last4']) ?>).<?php else: ?><?= $subLeft === 0 ? 'Your subscription ends today.' : 'Your subscription ends in ' . (int) $subLeft . ' day' . ($subLeft === 1 ? '' : 's') . '.' ?> Renew to keep access.<?php endif; ?></span>
                    <a href="<?= e(url('/billing')) ?>"><?= $subAuto && $subLeft >= 0 ? 'View subscription' : 'Renew now' ?></a>
                </div>
            <?php endif; ?>
            <?php if ($zatcaDevice && $zatcaDevice['environment'] !== 'production'): ?>
                <div class="zatca-test-strip" role="note">
                    ZATCA TEST MODE (<?= e(ucfirst((string) $zatcaDevice['environment'])) ?>): documents are not sent to the real ZATCA system.
                </div>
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