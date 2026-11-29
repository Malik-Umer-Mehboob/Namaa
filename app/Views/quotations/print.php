<?php
/** @var array $organization */
/** @var array $quotation */
/** @var array $countryAr */
/** @var array $countries */

$org = $organization;
$q = $quotation;
$names = org_name_lines($org);

$countryEn = $countries[$org['country_code']] ?? (string) $org['country_code'];
$countryArabic = $countryAr[$org['country_code']] ?? '';
$addressEn = implode(', ', array_filter(
    [$org['building_number'], $org['street_address'], $org['district'], $org['city'], $org['postal_code'], $countryEn],
    static fn ($v) => trim((string) $v) !== ''
));
$addressAr = trim((string) ($org['address_ar'] ?? ''));
$hasVat = (int) $org['vat_registered'] === 1 && !empty($org['vat_number']);
$hasProjectRow = ($q['project_name'] ?? '') !== '' || ($q['salesman_name'] ?? '') !== '';
// Mode 2: free-text quantity, optional prices, optional VAT.
$quoteMode = (int) ($q['quote_mode'] ?? 1);
$isMode2 = $quoteMode >= 2;          // Mode 2 and Mode 3 print the free lines
$isOptions = $quoteMode === 3;       // Mode 3: options with their own price, no totals
// Live preview (unsaved form) hides the toolbar.
// PDF download mode is drawn like the preview (no toolbar) and saves itself as a file.
$isPdf = !empty($pdfMode);
$isPreview = !empty($preview) || $isPdf;
// The stamp is printed when the organization has one and it is switched on for this quotation.
$showStamp = !empty($org['stamp_path']) && (int) ($q['show_stamp'] ?? 1) === 1;
$notesHtml = \App\Core\RichText::render($q['notes'] ?? null);
$showVat = !$isMode2 || (int) ($q['vat_enabled'] ?? 1) === 1 || (float) ($q['vat_total'] ?? 0) > 0;
$mode2VatRate = \App\Services\QuotationService::MODE2_VAT_RATE;
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($q['quote_number']) ?> · <?= e($q['customer_name']) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Almarai:wght@400;700;800&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Inter:wght@400;500;600;700&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/quote-print.css')) ?>">
    <style>
        /* Notes from the text editor */
        .notes-text p, .notes-text div { margin: 0; }
        .notes-text ul, .notes-text ol { margin: 4px 0; padding-left: 20px; }
        <?php if ($isPreview): ?>
        /* Live preview / PDF page: the white paper stands out on a soft grey desk, with a light shadow. */
        body { background: #eceef2; padding: 18px 12px 24px; }
        .sheet { margin: 0 auto; box-shadow: 0 1px 2px rgba(16, 24, 40, .06), 0 12px 32px -8px rgba(16, 24, 40, .22); border-radius: 2px; }
        <?php endif; ?>
            .options-note { margin: 10px 0 0; font-size: 10px; color: #5c6b80; text-align: end; }
        tr.after-disc th, tr.after-disc td { border-top: 1px dashed #c4c9d4; font-weight: 600; }
</style>
    <style>
        /* Mode 2 items: free-text quantity, amount may be empty. */
    </style>
</head>
<body>

<?php if (!$isPreview): ?>
<div class="toolbar no-print">
    <a class="tb-btn" href="<?= e(url($isMode2 ? '/quotations?mode=' . $quoteMode : '/quotations')) ?>">← Back to quotations</a>
    <a class="tb-btn" href="<?= e(url('/quotations/edit?id=' . (int) $q['id'])) ?>">Edit</a>
    <?php if (!$isMode2): ?>
        <a class="tb-btn" href="<?= e(url('/invoices/convert?quotation_id=' . (int) $q['id'])) ?>">Convert to invoice</a>
    <?php endif; ?>
    <button class="tb-btn primary" type="button" data-print>Print / Download PDF</button>
    <span class="tb-hint">To save a PDF, choose “Save as PDF” as the destination in the print window.</span>
</div>
<?php endif; ?>

<main class="sheet">
    <?php include VIEW_PATH . '/partials/doc_head.php'; ?>

    <?php
    // Purchase orders and proforma invoices print like a quotation with their own title (no QR code).
    $kindInfo = \App\Models\Quotation::KINDS[$q['doc_kind'] ?? 'quotation'] ?? \App\Models\Quotation::KINDS['quotation'];
    $numLabels = ['quotation' => ['Quote number', 'رقم عرض السعر'], 'purchase_order' => ['PO number', 'رقم أمر الشراء'], 'proforma' => ['Proforma number', 'رقم الفاتورة المبدئية']][$q['doc_kind'] ?? 'quotation'] ?? ['Quote number', 'رقم عرض السعر'];
    ?>
    <h1 class="doc-title"><?= e($kindInfo[0]) ?> <span class="ar"><?= e($kindInfo[1]) ?></span></h1>

    <?php $reference = trim((string) ($q['salesman_name'] ?? '')); ?>
    <table class="info">
        <tr>
            <th>Customer</th>
            <td colspan="4" dir="auto"><?= e($q['customer_name']) ?></td>
            <th class="ar" dir="rtl">العميل</th>
        </tr>
        <?php if (!empty($q['contact_email']) || !empty($q['contact_phone'])): ?>
        <tr>
            <th>Email</th>
            <td dir="ltr"><?= e((string) ($q['contact_email'] ?? '')) ?: '—' ?></td>
            <th class="ar" dir="rtl">البريد الإلكتروني</th>
            <th>Contact number</th>
            <td dir="ltr"><?= e((string) ($q['contact_phone'] ?? '')) ?: '—' ?></td>
            <th class="ar" dir="rtl">رقم التواصل</th>
        </tr>
        <?php endif; ?>
        <tr class="info-gap">
            <th><?= e($numLabels[0]) ?></th>
            <td><?= e($q['quote_number']) ?></td>
            <th class="ar" dir="rtl"><?= e($numLabels[1]) ?></th>
            <th>Date</th>
            <td><?= e($q['quote_date']) ?></td>
            <th class="ar" dir="rtl">التاريخ</th>
        </tr>
        <tr>
            <th>Expiry date</th>
            <td><?= !empty($q['expiry_date']) ? e($q['expiry_date']) : '—' ?></td>
            <th class="ar" dir="rtl">تاريخ الانتهاء</th>
            <th>Reference</th>
            <td dir="auto"><?= $reference !== '' ? e($reference) : '—' ?></td>
            <th class="ar" dir="rtl">رقم المرجع</th>
        </tr>
        <?php if (($q['project_name'] ?? '') !== ''): ?>
        <tr>
            <th>Project</th>
            <td colspan="4" dir="auto"><?= e($q['project_name']) ?></td>
            <th class="ar" dir="rtl">المشروع</th>
        </tr>
        <?php endif; ?>
    </table>

    <?php if ($isMode2): ?>
    <?php // Mode 2: same headings as Mode 1; quantity, price and VAT are optional, empty cells stay empty. ?>
    <table class="items items-mode2">
        <thead>
            <tr>
                <th class="c-n">#</th>
                <th class="c-d">Description<br><span class="ar">الوصف</span></th>
                <?php [$qhEn, $qhAr] = \App\Services\DocExtras::qtyHeader($q); ?><th class="num"><?= e($qhEn) ?><br><span class="ar"><?= e($qhAr) ?></span></th>
                <th class="num">Price<br><span class="ar">السعر</span></th>
                <th class="num">Taxable amount<br><span class="ar">المبلغ الخاضع للضريبة</span></th>
                <th class="num">VAT amount<br><span class="ar">القيمة المضافة</span></th>
                <th class="num">Line amount<br><span class="ar">المجموع</span></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($q['items'] as $n => $item): ?>
            <?php $hasPrice = $item['unit_price'] !== null && $item['unit_price'] !== ''; $hasVat = $hasPrice && $item['vat_rate'] !== null && $item['vat_rate'] !== ''; ?>
            <tr>
                <td class="c-n"><?= $n + 1 ?></td>
                <td class="c-d" dir="auto"><?= doc_desc($item['description']) ?></td>
                <td class="num" dir="auto"><?= e((string) ($item['quantity_text'] ?? '')) ?></td>
                <td class="num"><?= $hasPrice ? e(fmt_money($item['unit_price'])) : '' ?></td>
                <td class="num"><?= $hasPrice ? e(fmt_money($item['taxable_amount'])) : '' ?></td>
                <td class="num"><?php if ($hasVat): ?><?= e(fmt_money($item['vat_amount'])) ?><br><span class="rate"><?= e(fmt_qty($item['vat_rate'])) ?>%</span><?php endif; ?></td>
                <td class="num"><?= $hasPrice ? e(fmt_money($item['line_total'])) : '' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <table class="items">
        <thead>
            <tr>
                <th class="c-n">#</th>
                <th class="c-d">Description<br><span class="ar">الوصف</span></th>
                <?php [$qhEn, $qhAr] = \App\Services\DocExtras::qtyHeader($q); ?><th class="num"><?= e($qhEn) ?><br><span class="ar"><?= e($qhAr) ?></span></th>
                <th class="num">Price<br><span class="ar">السعر</span></th>
                <th class="num">Taxable amount<br><span class="ar">المبلغ الخاضع للضريبة</span></th>
                <th class="num">VAT amount<br><span class="ar">القيمة المضافة</span></th>
                <th class="num">Line amount<br><span class="ar">المجموع</span></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($q['items'] as $n => $item): ?>
            <tr>
                <td class="c-n"><?= $n + 1 ?></td>
                <td class="c-d" dir="auto"><?= doc_desc($item['description']) ?></td>
                <?php $hasPrice = $item['unit_price'] !== null; // quantity and price are optional on a quotation ?>
                <td class="num"><?= $item['quantity'] !== null ? e(fmt_qty($item['quantity'])) : '' ?></td>
                <td class="num"><?= $hasPrice ? e(fmt_money($item['unit_price'])) : '' ?></td>
                <td class="num"><?= $hasPrice ? e(fmt_money($item['taxable_amount'])) : '' ?></td>
                <td class="num"><?php if ($hasPrice): ?><?= e(fmt_money($item['vat_amount'])) ?><br><span class="rate"><?= e(fmt_qty($item['vat_rate'])) ?>%</span><?php endif; ?></td>
                <td class="num"><?= $hasPrice ? e(fmt_money($item['line_total'])) : '' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <?php if (!$isOptions): ?>
    <table class="totals">
        <tr><th>Subtotal <span class="ar">المجموع الفرعي</span></th><td class="cur"><?= riyal() ?></td><td class="num"><?= e(fmt_money($q['subtotal'])) ?></td></tr>
        <?php if ((float) ($q['discount_amount'] ?? 0) > 0): ?>
        <tr><th>Discount <span class="ar">الخصم</span></th><td class="cur"><?= riyal() ?></td><td class="num">&minus;<?= e(fmt_money($q['discount_amount'])) ?></td></tr>
        <tr class="after-disc"><th>Amount after discount <span class="ar">المبلغ بعد الخصم</span></th><td class="cur"><?= riyal() ?></td><td class="num"><?= e(fmt_money(round((float) $q['subtotal'] - (float) $q['discount_amount'], 2))) ?></td></tr>
        <?php endif; ?>
        <?php if ($showVat): ?>
        <tr><th>Total VAT <span class="ar">إجمالي ضريبة القيمة المضافة</span></th><td class="cur"><?= riyal() ?></td><td class="num"><?= e(fmt_money($q['vat_total'])) ?></td></tr>
        <tr class="grand"><th>Total <span class="ar">المجموع شامل القيمة المضافة</span></th><td class="cur"><?= riyal() ?></td><td class="num"><?= e(fmt_money($q['total'])) ?></td></tr>
        <?php else: ?>
        <tr class="grand"><th>Total <span class="ar">المجموع</span></th><td class="cur"><?= riyal() ?></td><td class="num"><?= e(fmt_money($q['total'])) ?></td></tr>
        <?php endif; ?>
    </table>
    <?php else: ?>
    <p class="options-note">Prices are per option. <span class="ar">الأسعار لكل خيار على حدة.</span></p>
    <?php endif; ?>

    <?php if ($notesHtml !== '' || $showStamp): ?>
    <section class="notes-row">
        <div class="notes">
            <?php if ($notesHtml !== ''): ?>
                <div class="notes-title">Notes <span class="ar">ملاحظات</span></div>
                <div class="notes-text" dir="auto"><?= $notesHtml ?></div>
            <?php endif; ?>
        </div>
        <?php if ($showStamp): ?>
            <div class="stamp"><img src="<?= e(media_url('stamp')) ?>" alt="Company stamp"></div>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <footer class="doc-foot">
        <div class="foot-name">
            <?= e($names['en']) ?><span class="ar"><?= e($names['ar']) ?></span>
        </div>
        <div class="foot-num">Page 1 of 1 - <?= e($q['quote_number']) ?></div>
    </footer>
</main>

<script>
    document.querySelector('[data-print]')?.addEventListener('click', function () { window.print(); });
    <?php if (!empty($autoPrint) && !$isPreview): ?>
    // Opened from "Print / Download" in the list: show the print window once fonts and images are ready.
    window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });
    <?php endif; ?>
</script>
<?php if ($isPdf): ?>
<script src="<?= e(asset('vendor/html2pdf.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('js/pdf-text-fix.js')) ?>"></script>
<script>
    // Builds the PDF from this page and downloads it, then tells the list page it is done.
    (function () {
        var fileName = <?= json_encode((string) $q['quote_number'] . '.pdf') ?>;
        function done(ok) {
            try { window.parent.postMessage({ type: 'pdf-done', ok: ok, file: fileName }, window.location.origin); } catch (e) {}
        }
        function run() {
            var sheet = document.querySelector('.sheet');
            window.pdfKeepSpaces && window.pdfKeepSpaces(sheet);
            var job = html2pdf().set({
                margin: 0,
                filename: fileName,
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2, useCORS: true, backgroundColor: '#ffffff' },
                jsPDF: { unit: 'pt', format: 'a4', orientation: 'portrait' },
                pagebreak: { mode: ['css', 'legacy'] }
            }).from(sheet);
            (window.pdfSaveTrimmed ? window.pdfSaveTrimmed(job, sheet) : job.save()).then(function () { done(true); }, function () { done(false); });
        }
        window.addEventListener('load', function () {
            (document.fonts ? document.fonts.ready : Promise.resolve()).then(run, run);
        });
    })();
</script>
<?php endif; ?>
</body>
</html>