<?php
/** @var string $content */
/** @var string $title */
/** @var array $toasts */
?><!DOCTYPE html>
<html lang="<?= \App\Core\I18n::isArabic() ? 'ar' : 'en' ?>" dir="<?= \App\Core\I18n::isArabic() ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Sign in') ?> · Mash POS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Inter:wght@400;500;600;700&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/theme.css')) ?>">
</head>
<body class="wf wf-auth">
<a class="skip-link" href="#main">Skip to content</a>
<div class="auth-shell">
    <aside class="auth-brand">
        <div class="wf-brand">
            <span class="wf-logo" aria-hidden="true">M</span>
            <span class="wf-logo-text">Mash POS</span>
        </div>
        <h2>Quotations and ZATCA invoicing for Saudi businesses</h2>
        <p>Bilingual documents, live previews and e-invoicing with ZATCA (Fatoora), in one simple workspace.</p>
        <ul class="auth-points">
            <li><span>✓</span> Arabic and English quotations and invoices</li>
            <li><span>✓</span> ZATCA Phase 1 and Phase 2 ready</li>
            <li><span>✓</span> Your company data kept private and secure</li>
        </ul>
    </aside>
    <main class="auth-main" id="main">
        <?php $isAr = \App\Core\I18n::isArabic(); ?>
        <a class="wf-lang wf-lang-auth" href="<?= e(url('/lang?to=' . ($isAr ? 'en' : 'ar'))) ?>"><?= $isAr ? 'English' : 'عربي' ?></a>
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
