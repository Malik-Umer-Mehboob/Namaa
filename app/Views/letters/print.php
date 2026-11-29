<?php
/**
 * Open letter on the company's letterhead: the same header and footer as the invoices, A4.
 * @var array $organization
 * @var array $letter
 * @var array $countries
 * @var array $countryAr
 * @var bool $isPdf
 */
$org = $organization;
$names = org_name_lines($org);
$numberLabel = (string) $letter['letter_number'];
$body = \App\Core\ContractHtml::sanitize((string) $letter['body']);
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($numberLabel) ?> · <?= e((string) $letter['subject']) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Inter:wght@400;500;600;700&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/quote-print.css')) ?>">
    <style>
        .lt-meta { display: flex; justify-content: space-between; gap: 16px; margin: 18px 0 6px; font-size: 12px; color: #344054; }
        .lt-meta b { color: #1f2937; }
        .lt-to { margin: 10px 0 4px; font-size: 13px; font-weight: 600; }
        .lt-subject { margin: 8px 0 14px; font-size: 15px; font-weight: 700; text-align: center; text-decoration: underline; text-underline-offset: 4px; }
        .lt-body { font-size: 12.5px; line-height: 1.75; color: #1f2430; }
        .lt-body p { margin: 0 0 8px; }
        .lt-body table { border-collapse: collapse; width: 100%; margin: 8px 0; }
        .lt-body td, .lt-body th { border: 1px solid #c4c9d4; padding: 5px 8px; }
        .lt-body h1, .lt-body h2, .lt-body h3 { margin: 10px 0 6px; }
        .lt-body [dir="rtl"], .lt-body .rtl { font-family: 'IBM Plex Sans Arabic', Tajawal, sans-serif; }
    </style>
</head>
<body class="<?= $isPdf ? 'is-preview' : '' ?>">
<?php if (!$isPdf): ?>
<div class="toolbar no-print">
    <a class="tb-btn" href="<?= e(url('/letters')) ?>">← Back to letters</a>
    <a class="tb-btn" href="<?= e(url('/letters/edit?id=' . (int) $letter['id'])) ?>">Edit</a>
    <button class="tb-btn tb-primary" type="button" onclick="window.print()">Print</button>
    <a class="tb-btn" href="<?= e(url('/letters/view?id=' . (int) $letter['id'] . '&pdf=1')) ?>">Download PDF</a>
</div>
<?php endif; ?>
<main class="sheet">
    <?php include VIEW_PATH . '/partials/doc_head.php'; ?>

    <div class="lt-meta"><span></span><span>Date <b><?= e((string) $letter['letter_date']) ?></b></span></div>
    <?php if (!empty($letter['recipient'])): ?><p class="lt-to" dir="auto"><?= e((string) $letter['recipient']) ?></p><?php endif; ?>
    <p class="lt-subject" dir="auto"><?= e((string) $letter['subject']) ?></p>
    <div class="lt-body" dir="auto"><?= $body ?></div>

    <?php // Letters have the company header only (no footer, no reference number). ?>
</main>
<?php if ($isPdf): ?>
<script src="<?= e(asset('vendor/html2pdf.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('js/pdf-text-fix.js')) ?>"></script>
<script>
    (function () {
        var fileName = <?= json_encode($numberLabel . '.pdf') ?>;
        function done(ok) { try { window.parent.postMessage({ type: 'pdf-done', ok: ok, file: fileName }, window.location.origin); } catch (e) {} }
        function run() {
            var sheet = document.querySelector('.sheet');
            window.pdfKeepSpaces && window.pdfKeepSpaces(sheet);
            var job = html2pdf().set({ margin: 0, filename: fileName, image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2, useCORS: true, backgroundColor: '#ffffff' }, jsPDF: { unit: 'pt', format: 'a4', orientation: 'portrait' },
                pagebreak: { mode: ['css', 'legacy'] } }).from(sheet);
            (window.pdfSaveTrimmed ? window.pdfSaveTrimmed(job, sheet) : job.save()).then(function () { done(true); }, function () { done(false); });
        }
        window.addEventListener('load', function () { (document.fonts ? document.fonts.ready : Promise.resolve()).then(run, run); });
    })();
</script>
<?php endif; ?>
</body>
</html>
