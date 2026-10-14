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
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($q['quote_number']) ?> · <?= e($q['customer_name']) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Inter:wght@400;500;600;700&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/quote-print.css')) ?>">
</head>
<body>

<div class="toolbar no-print">
    <a class="tb-btn" href="<?= e(url('/quotations')) ?>">← Back to quotations</a>
    <a class="tb-btn" href="<?= e(url('/quotations/edit?id=' . (int) $q['id'])) ?>">Edit</a>
    <button class="tb-btn primary" type="button" data-print>Print / Download PDF</button>
    <span class="tb-hint">To save a PDF, choose “Save as PDF” as the destination in the print window.</span>
</div>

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

    <h1 class="doc-title">Quote <span class="ar">عرض سعر</span></h1>

    <table class="info">
        <tr>
            <th>Customer</th>
            <td colspan="4" dir="auto"><?= e($q['customer_name']) ?></td>
            <th class="ar" dir="rtl">العميل</th>
        </tr>
        <tr>
            <th>Number</th>
            <td><?= e($q['quote_number']) ?></td>
            <th class="ar" dir="rtl">رقم</th>
            <th>Date</th>
            <td><?= e($q['quote_date']) ?></td>
            <th class="ar" dir="rtl">التاريخ</th>
        </tr>
        <?php if ($hasProjectRow): ?>
        <tr>
            <th>Project</th>
            <td dir="auto"><?= ($q['project_name'] ?? '') !== '' ? e($q['project_name']) : '—' ?></td>
            <th class="ar" dir="rtl">المشروع</th>
            <th>Salesman</th>
            <td dir="auto"><?= e($q['salesman_name']) ?> (<?= e($q['salesman_code']) ?>)</td>
            <th class="ar" dir="rtl">المندوب</th>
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
        <?php foreach ($q['items'] as $n => $item): ?>
            <tr>
                <td class="c-n"><?= $n + 1 ?></td>
                <td class="c-d" dir="auto"><?= nl2br(e($item['description'])) ?></td>
                <td class="num"><?= e(fmt_qty($item['quantity'])) ?></td>
                <td class="num"><?= e(fmt_money($item['unit_price'])) ?></td>
                <td class="num"><?= e(fmt_money($item['taxable_amount'])) ?></td>
                <td class="num"><?= e(fmt_money($item['vat_amount'])) ?><br><span class="rate"><?= e(fmt_qty($item['vat_rate'])) ?>%</span></td>
                <td class="num"><?= e(fmt_money($item['line_total'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <table class="totals">
        <tr><th>Subtotal <span class="ar">المجموع الفرعي</span></th><td class="cur">SAR</td><td class="num"><?= e(fmt_money($q['subtotal'])) ?></td></tr>
        <tr><th>Total VAT <span class="ar">إجمالي ضريبة القيمة المضافة</span></th><td class="cur">SAR</td><td class="num"><?= e(fmt_money($q['vat_total'])) ?></td></tr>
        <tr class="grand"><th>Total <span class="ar">المجموع شامل القيمة المضافة</span></th><td class="cur">SAR</td><td class="num"><?= e(fmt_money($q['total'])) ?></td></tr>
    </table>

    <?php if (!empty($q['notes']) || !empty($org['stamp_path'])): ?>
    <section class="notes-row">
        <div class="notes">
            <?php if (!empty($q['notes'])): ?>
                <div class="notes-title">Notes <span class="ar">ملاحظات</span></div>
                <div class="notes-text" dir="auto"><?= nl2br(e($q['notes'])) ?></div>
            <?php endif; ?>
        </div>
        <?php if (!empty($org['stamp_path'])): ?>
            <div class="stamp"><img src="<?= e(url('/media/stamp')) ?>" alt="Company stamp"></div>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <footer class="doc-foot">
        <div class="foot-name">
            <?= e($names['en']) ?><?= ($names['en'] !== '' && $names['ar'] !== '') ? ' · ' : '' ?><span class="ar"><?= e($names['ar']) ?></span>
        </div>
        <div class="foot-num"><?= e($q['quote_number']) ?></div>
    </footer>
</main>

<script>
    document.querySelector('[data-print]')?.addEventListener('click', function () { window.print(); });
</script>
</body>
</html>