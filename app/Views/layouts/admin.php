<?php
/** @var string $content */
/** @var string $title */
/** @var array $admin */
/** @var array $breadcrumbs */
/** @var array $toasts */

$extraJs = $extraJs ?? null;
$admin = $admin ?? \App\Core\AdminAuth::admin();
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($title ?? 'Super admin') ?> · Namaa Super admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Inter:wght@400;500;600;700&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/theme.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/zatca.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/mobile.css')) ?>" media="(max-width: 900px)">
</head>
<body class="wf is-admin">
<a class="skip-link" href="#main">Skip to content</a>
<?php
$p = rtrim((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH), '/');
$icon = static fn (string $n): string => \App\Core\Icon::svg($n, 20);
// Super admin menu: [label, path, icon, active?]
$menu = [
    ['Dashboard', admin_path(), 'nav-dashboard', str_ends_with($p, admin_path()) || str_contains($p, admin_path('/clients/view'))],
    ['All documents', admin_path('/documents'), 'nav-invoices', str_contains($p, admin_path('/documents'))],
    ['ZATCA', admin_path('/zatca'), 'shield', str_ends_with($p, admin_path('/zatca')) || str_contains($p, admin_path('/clients/zatca'))],
    ['Subscriptions', admin_path('/subscriptions'), 'nav-contract', str_contains($p, admin_path('/subscriptions'))],
    ['Plans & payments', admin_path('/plans'), 'nav-invoices', str_contains($p, admin_path('/plans'))],
    ['Website', admin_path('/website'), 'nav-quotations', str_contains($p, admin_path('/website'))],
    ['Client payments', admin_path('/payments'), 'nav-cash', str_contains($p, admin_path('/payments'))],
    ['Emails', admin_path('/emails'), 'nav-mail', str_ends_with($p, admin_path('/emails'))],
    ['Email ledger', admin_path('/emails/ledger'), 'nav-ledger', str_contains($p, admin_path('/emails/ledger'))],
    ['New client', admin_path('/clients/create'), 'plus', str_contains($p, admin_path('/clients/create'))],
];
?>
<div class="app-shell">
    <div class="backdrop" data-backdrop data-toggle-sidebar></div>
    <aside class="sidebar admin-sidebar" data-sidebar>
        <div class="wf-brand-row">
            <a class="wf-brand" href="<?= e(url(admin_path())) ?>">
                <span class="wf-logo" aria-hidden="true">N</span>
                <span class="wf-logo-text">Namaa</span>
            </a>
        </div>

        <div class="wf-org ad-who-card">
            <span class="wf-org-icon"><?= $icon('shield') ?></span>
            <span class="wf-org-names">
                <span class="name-en">Super admin</span>
                <span class="ad-who-mail"><?= e((string) ($admin['email'] ?? '')) ?></span>
            </span>
        </div>

        <nav aria-label="Super admin" class="wf-nav">
            <?php foreach ($menu as [$label, $path, $ic, $on]): ?>
                <a href="<?= e(url($path)) ?>" class="<?= $on ? 'active' : '' ?>"><?= $icon($ic) ?><span><?= e($label) ?></span></a>
            <?php endforeach; ?>
        </nav>
        <div class="spacer"></div>
        <nav aria-label="Account" class="wf-nav wf-nav-bottom">
            <a href="<?= e(url(admin_path('/settings'))) ?>" class="<?= str_contains($p, admin_path('/settings')) ? 'active' : '' ?>"><?= $icon('nav-settings') ?><span>Settings</span></a>
            <a href="<?= e(url(admin_path('/password'))) ?>" class="<?= str_contains($p, admin_path('/password')) ? 'active' : '' ?>"><?= $icon('lock') ?><span>Change password</span></a>
            <form method="post" action="<?= e(url(admin_path('/logout'))) ?>">
                <?= csrf_field() ?>
                <button type="submit"><?= $icon('nav-signout') ?><span>Sign out</span></button>
            </form>
        </nav>
    </aside>

    <div class="content-wrap">
        <header class="topbar wf-topbar">
            <div class="wf-top-left">
                <button class="icon-btn menu-toggle" type="button" data-toggle-sidebar aria-label="Open menu">☰</button>
                <?php if (!empty($breadcrumbs)): ?>
                    <nav class="wf-crumbs" aria-label="Breadcrumb">
                        <?php $last = count($breadcrumbs) - 1; ?>
                        <?php foreach ($breadcrumbs as $i => $crumb): ?>
                            <?php if ($i > 0): ?><span class="wf-crumb-sep" aria-hidden="true"><?= \App\Core\Icon::svg('chevron-right', 14) ?></span><?php endif; ?>
                            <?php if ($i === $last): ?>
                                <span class="wf-crumb-current"><?= e($crumb['label']) ?></span>
                            <?php elseif (!empty($crumb['href'])): ?>
                                <a href="<?= e($crumb['href']) ?>"><?= e($crumb['label']) ?></a>
                            <?php else: ?>
                                <span><?= e($crumb['label']) ?></span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </nav>
                <?php else: ?>
                    <h1 class="wf-top-title"><?= e($title ?? 'Super admin') ?></h1>
                <?php endif; ?>
            </div>
            <div class="wf-top-right">
                <span class="ad-top-badge">Super admin</span>
                <span class="wf-avatar ad-avatar" title="<?= e((string) ($admin['email'] ?? '')) ?>"><?= e(strtoupper(substr((string) ($admin['email'] ?? 'S'), 0, 1))) ?></span>
            </div>
        </header>

        <main class="content admin-content is-wide" id="main">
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
