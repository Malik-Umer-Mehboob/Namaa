<?php
/** @var string $content */
/** @var string $title */
/** @var array $toasts */
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Sign in') ?> · Mash POS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Inter:wght@400;500;600;700&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<div class="auth-shell">
    <aside class="auth-brand">
        <div class="brand-mark">MP</div>
        <h2>Premium operations for Saudi businesses</h2>
        <p>Secure authentication, bilingual organization identity, and enterprise-grade company controls for your POS workspace.</p>
        <ul class="auth-points">
            <li><span>✓</span> Isolated multi-company data</li>
            <li><span>✓</span> English and Arabic company profiles</li>
            <li><span>✓</span> CRN, VAT, and National Address ready</li>
        </ul>
    </aside>
    <main class="auth-main" id="main">
        <div class="auth-card">
            <?= $content ?>
        </div>
    </main>
</div>
<div class="toasts" data-toasts></div>
<script>window.__TOASTS = <?= json_encode($toasts ?? [], JSON_UNESCAPED_UNICODE) ?>;</script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
