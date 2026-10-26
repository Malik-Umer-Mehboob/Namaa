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
    <title><?= e($title ?? 'Super admin') ?> · Mash POS Super admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Inter:wght@400;500;600;700&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/zatca.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="is-admin">
<a class="skip-link" href="#main">Skip to content</a>
<div class="app-shell">
    <div class="backdrop" data-backdrop data-toggle-sidebar></div>
    <aside class="sidebar admin-sidebar" data-sidebar>
        <a class="sidebar-brand" href="<?= e(url(admin_path())) ?>">
            <div class="brand-mark admin-mark">SA</div>
            <div>
                <strong>Mash POS</strong>
                <div style="font-size:12px;opacity:.7">Super admin</div>
            </div>
        </a>
        <nav aria-label="Super admin">
            <?php $p = rtrim((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH), '/'); ?>
            <a href="<?= e(url(admin_path())) ?>" class="<?= str_ends_with($p, admin_path()) || str_contains($p, admin_path('/clients/view')) ? 'active' : '' ?>">Clients</a>
            <a href="<?= e(url(admin_path('/documents'))) ?>" class="<?= str_contains($p, admin_path('/documents')) ? 'active' : '' ?>">All documents</a>
            <a href="<?= e(url(admin_path('/zatca'))) ?>" class="<?= str_ends_with($p, admin_path('/zatca')) || str_contains($p, admin_path('/clients/zatca')) ? 'active' : '' ?>">ZATCA</a>
            <a href="<?= e(url(admin_path('/activity'))) ?>" class="<?= str_contains($p, admin_path('/activity')) ? 'active' : '' ?>">Activity</a>
            <a href="<?= e(url(admin_path('/clients/create'))) ?>" class="<?= str_contains($p, admin_path('/clients/create')) ? 'active' : '' ?>">+ New client</a>
            <a href="<?= e(url(admin_path('/settings'))) ?>" class="<?= str_contains($p, admin_path('/settings')) ? 'active' : '' ?>">Settings</a>
            <a href="<?= e(url(admin_path('/password'))) ?>" class="<?= str_contains($p, admin_path('/password')) ? 'active' : '' ?>">Change password</a>
        </nav>
        <div class="spacer"></div>
        <form method="post" action="<?= e(url(admin_path('/logout'))) ?>">
            <?= csrf_field() ?>
            <button class="btn btn-ghost" type="submit" style="width:100%;color:#d7e3f5">Sign out</button>
        </form>
    </aside>

    <div class="content-wrap">
        <header class="topbar">
            <div class="identity">
                <button class="icon-btn menu-toggle" type="button" data-toggle-sidebar aria-label="Open menu">☰</button>
                <div class="admin-topbar-title">
                    <strong>Super admin</strong>
                    <span>All clients · accounts · ZATCA</span>
                </div>
            </div>
            <div class="admin-who"><?= e((string) ($admin['email'] ?? '')) ?></div>
        </header>

        <main class="content admin-content" id="main">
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
