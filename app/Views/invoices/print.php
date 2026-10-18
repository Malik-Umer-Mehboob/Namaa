<?php
/** @var array $organization */
/** @var array $invoice */
/** @var array $countryAr */
/** @var array $countries */

$org = $organization;
$inv = $invoice;
$names = org_name_lines($org);

$countryEn = $countries[$org['country_code']] ?? (string) $org['country_code'];
$countryArabic = $countryAr[$org['country_code']] ?? '';
$addressEn = implode(', ', array_filter(
    [$org['building_number'], $org['street_address'], $org['district'], $org['city'], $org['postal_code'], $countryEn],
    static fn ($v) => trim((string) $v) !== ''
));
$addressAr = trim((string) ($org['address_ar'] ?? ''));
$hasVat = (int) $org['vat_registered'] === 1 && !empty($org['vat_number']);
// Live preview (unsaved form) hides the toolbar.
// PDF download mode is drawn like the preview (no toolbar) and saves itself as a file.
$isPdf = !empty($pdfMode);
$isPreview = !empty($preview) || $isPdf;
// The invoice stamp is printed when the organization has one and it is switched on for this invoice.
$showStamp = !empty($org['invoice_stamp_path']) && (int) ($inv['show_stamp'] ?? 1) === 1;
$notesHtml = \App\Core\RichText::render($inv['notes'] ?? null);

// Customer address as saved on the invoice.
$customerCountry = $countries[$inv['customer_country_code']] ?? (string) $inv['customer_country_code'];
$customerAddress = implode(', ', array_filter(
    [
        $inv['customer_building_number'],
        $inv['customer_street_address'],
        $inv['customer_district'],
        $inv['customer_city'],
        $inv['customer_postal_code'],
        !empty($inv['customer_additional_number']) ? 'Additional no. ' . $inv['customer_additional_number'] : '',
        $customerCountry,
    ],
    static fn ($v) => trim((string) $v) !== ''
));
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($inv['invoice_number']) ?> · <?= e($inv['customer_name']) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Inter:wght@400;500;600;700&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/quote-print.css')) ?>">
    <style>
        /* Notes from the text editor */
        .notes-text p, .notes-text div { margin: 0; }
        .notes-text ul, .notes-text ol { margin: 4px 0; padding-left: 20px; }
        <?php if ($isPreview): ?>
        /* Live preview next to the form: no toolbar, plain white page. */
        body { background: #fff; }
        .sheet { margin: 0 auto; box-shadow: none; }
        <?php endif; ?>
    </style>
</head>
<body>

<?php if (!$isPreview): ?>
<div class="toolbar no-print">
    <a class="tb-btn" href="<?= e(url('/invoices')) ?>">← Back to invoices</a>
    <a class="tb-btn" href="<?= e(url('/invoices/edit?id=' . (int) $inv['id'])) ?>">Edit</a>
    <button class="tb-btn primary" type="button" data-print>Print / Download PDF</button>
    <span class="tb-hint">To save a PDF, choose “Save as PDF” as the destination in the print window.</span>
</div>
<?php endif; ?>

<main class="sheet">
    <header class="doc-head">
        <div class="head-en">
            <?php if (!empty($org['logo_path'])): ?>
                <img class="doc-logo" src="<?= e(url('/media/logo')) ?>" alt="">
            <?php endif; ?>
            <?php if ($names['en'] !== ''): ?><div class="co-name"><?= e($names['en']) ?></div><?php endif; ?>
            <div class="co-meta">
                <?php if ($addressEn !== ''): ?><div><?= e($addressEn) ?></div><?php endif; ?>
                <?php if ($hasVat): ?><div>VAT number <?= e($org['vat_number']) ?></div><?php endif; ?>
                <?php if (!empty($org['crn'])): ?><div>CR Number <?= e($org['crn']) ?></div><?php endif; ?>
            </div>
        </div>
        <div class="head-ar ar" dir="rtl">
            <?php if ($names['ar'] !== ''): ?><div class="co-name"><?= e($names['ar']) ?></div><?php endif; ?>
            <div class="co-meta">
                <?php if ($addressAr !== ''): ?><div><?= e($addressAr) ?></div><?php endif; ?>
                <?php if ($countryArabic !== ''): ?><div><?= e($countryArabic) ?></div><?php endif; ?>
                <?php if ($hasVat): ?><div>رقم التسجيل الضريبي <?= e($org['vat_number']) ?></div><?php endif; ?>
                <?php if (!empty($org['crn'])): ?><div>رقم السجل التجاري <?= e($org['crn']) ?></div><?php endif; ?>
            </div>
        </div>
    </header>

    <h1 class="doc-title">Tax Invoice <span class="ar">فاتورة ضريبية</span></h1>

    <table class="info">
        <tr>
            <th>Customer</th>
            <td colspan="4" dir="auto"><?= e($inv['customer_name']) ?></td>
            <th class="ar" dir="rtl">العميل</th>
        </tr>
        <tr>
            <th>Customer VAT</th>
            <td colspan="4"><?= e($inv['customer_vat_number']) ?></td>
            <th class="ar" dir="rtl">الرقم الضريبي للعميل</th>
        </tr>
        <tr>
            <th>Address</th>
            <td colspan="4" dir="auto"><?= e($customerAddress) ?></td>
            <th class="ar" dir="rtl">العنوان</th>
        </tr>
        <tr>
            <th>Number</th>
            <td><?= e($inv['invoice_number']) ?></td>
            <th class="ar" dir="rtl">رقم الفاتورة</th>
            <th>Date of issue</th>
            <td><?= e($inv['invoice_date']) ?></td>
            <th class="ar" dir="rtl">تاريخ الإصدار</th>
        </tr>
        <?php if (!empty($inv['expiry_date'])): ?>
        <tr>
            <th></th>
            <td></td>
            <th class="ar" dir="rtl"></th>
            <th>Expiry date</th>
            <td><?= e($inv['expiry_date']) ?></td>
            <th class="ar" dir="rtl">تاريخ الانتهاء</th>
        </tr>
        <?php endif; ?>
        <tr>
            <th>Project</th>
            <td dir="auto"><?= ($inv['project_name'] ?? '') !== '' ? e($inv['project_name']) : '—' ?></td>
            <th class="ar" dir="rtl">المشروع</th>
            <th>Salesman</th>
            <td dir="auto"><?= !empty($inv['salesman_name']) ? e($inv['salesman_name']) . ' (' . e($inv['salesman_code']) . ')' : '—' ?></td>
            <th class="ar" dir="rtl">المندوب</th>
        </tr>
        <?php if (!empty($inv['quotation_number'])): ?>
        <tr>
            <th>Quotation</th>
            <td colspan="4"><?= e($inv['quotation_number']) ?></td>
            <th class="ar" dir="rtl">عرض السعر</th>
        </tr>
        <?php endif; ?>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th class="c-n">#</th>
                <th class="c-d">Description<br><span class="ar">الوصف</span></th>
                <th class="num">Qty<br><span class="ar">الكمية</span></th>
                <th class="num">Price<br><span class="ar">السعر</span></th>
                <th class="num">Taxable amount<br><span class="ar">المبلغ الخاضع للضريبة</span></th>
                <th class="num">VAT amount<br><span class="ar">القيمة المضافة</span></th>
                <th class="num">Line amount<br><span class="ar">المجموع</span></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($inv['items'] as $n => $item): ?>
            <tr>
                <td class="c-n"><?= $n + 1 ?></td>
                <td class="c-d" dir="auto"><?= nl2br(e($item['description'])) ?></td>
                <td class="num"><?= $item['quantity'] !== null ? e(fmt_qty($item['quantity'])) : '' ?></td>
                <td class="num"><?= $item['unit_price'] !== null ? e(fmt_money($item['unit_price'])) : '' ?></td>
                <td class="num"><?= e(fmt_money($item['taxable_amount'])) ?></td>
                <td class="num"><?= e(fmt_money($item['vat_amount'])) ?><br><span class="rate"><?= e(fmt_qty($item['vat_rate'])) ?>%</span></td>
                <td class="num"><?= e(fmt_money($item['line_total'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <table class="totals">
        <tr><th>Subtotal <span class="ar">المجموع الفرعي</span></th><td class="cur">SAR</td><td class="num"><?= e(fmt_money($inv['subtotal'])) ?></td></tr>
        <?php if ((float) ($inv['discount_amount'] ?? 0) > 0): ?>
        <tr><th>Discount <span class="ar">الخصم</span></th><td class="cur">SAR</td><td class="num">&minus;<?= e(fmt_money($inv['discount_amount'])) ?></td></tr>
        <?php endif; ?>
        <tr><th>Total VAT <span class="ar">إجمالي ضريبة القيمة المضافة</span></th><td class="cur">SAR</td><td class="num"><?= e(fmt_money($inv['vat_total'])) ?></td></tr>
        <tr class="grand"><th>Total <span class="ar">المجموع شامل القيمة المضافة</span></th><td class="cur">SAR</td><td class="num"><?= e(fmt_money($inv['total'])) ?></td></tr>
    </table>

    <?php if ($notesHtml !== '' || $showStamp): ?>
    <section class="notes-row">
        <div class="notes">
            <?php if ($notesHtml !== ''): ?>
                <div class="notes-title">Notes <span class="ar">ملاحظات</span></div>
                <div class="notes-text" dir="auto"><?= $notesHtml ?></div>
            <?php endif; ?>
        </div>
        <?php if ($showStamp): ?>
            <div class="stamp"><img src="<?= e(url('/media/invoice-stamp')) ?>" alt="Invoice stamp"></div>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <footer class="doc-foot">
        <div class="foot-name">
            <?= e($names['en']) ?><?= ($names['en'] !== '' && $names['ar'] !== '') ? ' · ' : '' ?><span class="ar"><?= e($names['ar']) ?></span>
        </div>
        <div class="foot-num"><?= e($inv['invoice_number']) ?></div>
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
<script>
    // Builds the PDF from this page and downloads it, then tells the list page it is done.
    (function () {
        var fileName = <?= json_encode((string) $inv['invoice_number'] . '.pdf') ?>;
        function done(ok) {
            try { window.parent.postMessage({ type: 'pdf-done', ok: ok, file: fileName }, window.location.origin); } catch (e) {}
        }
        function run() {
            var sheet = document.querySelector('.sheet');
            html2pdf().set({
                margin: 0,
                filename: fileName,
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2, useCORS: true, backgroundColor: '#ffffff' },
                jsPDF: { unit: 'pt', format: 'a4', orientation: 'portrait' },
                pagebreak: { mode: ['css', 'legacy'] }
            }).from(sheet).save().then(function () { done(true); }, function () { done(false); });
        }
        window.addEventListener('load', function () {
            (document.fonts ? document.fonts.ready : Promise.resolve()).then(run, run);
        });
    })();
</script>
<?php endif; ?>
</body>
</html>
