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
// Draft or issued; standard (B2B) or simplified (B2C). Only issued invoices carry a number and the ZATCA QR code.
$isIssued = ($inv['status'] ?? 'draft') === 'issued';
$isSimplified = ($inv['invoice_type'] ?? 'standard') === 'simplified';
// Invoice, credit note or debit note.
$docType = in_array($inv['document_type'] ?? 'invoice', ['credit_note', 'debit_note'], true) ? $inv['document_type'] : 'invoice';
$titles = [
    'invoice' => [$isSimplified ? 'Simplified Tax Invoice' : 'Tax Invoice', $isSimplified ? 'فاتورة ضريبية مبسطة' : 'فاتورة ضريبية'],
    'credit_note' => [$isSimplified ? 'Simplified Credit Note' : 'Credit Note', $isSimplified ? 'إشعار دائن مبسط' : 'إشعار دائن'],
    'debit_note' => [$isSimplified ? 'Simplified Debit Note' : 'Debit Note', $isSimplified ? 'إشعار مدين مبسط' : 'إشعار مدين'],
];
[$titleEn, $titleAr] = $titles[$docType];
$relatedNotes = $relatedNotes ?? [];
// ZATCA (Phase 2) status of this document, if it was prepared for ZATCA.
$zatcaDoc = $zatcaDoc ?? null;
$zStatus = $zatcaDoc['status'] ?? null;
$zMessages = $zatcaDoc && !empty($zatcaDoc['messages']) ? (json_decode((string) $zatcaDoc['messages'], true) ?: []) : [];
$zLabels = ['CLEARED' => 'Cleared by ZATCA', 'REPORTED' => 'Reported to ZATCA', 'PENDING' => 'Waiting to be sent to ZATCA',
    'RETRY_REQUIRED' => 'ZATCA did not confirm', 'REJECTED' => 'Rejected by ZATCA', 'FAILED' => 'ZATCA XML failed'];
$notCleared = $zatcaDoc && !$isSimplified && $zStatus !== 'CLEARED';
$numberLabel = !empty($inv['invoice_number']) ? (string) $inv['invoice_number'] : 'Draft';
$issueTime = $isIssued && !empty($inv['issued_at']) ? date('H:i', strtotime($inv['issued_at'])) : '';
$qr = $qr ?? null;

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
    <title><?= e($numberLabel) ?> · <?= e($inv['customer_name']) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Almarai:wght@400;700;800&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Inter:wght@400;500;600;700&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/quote-print.css')) ?>">
    <style>
        /* Draft watermark: a draft is not a tax invoice until it is issued. */
        .draft-mark {
            position: absolute; top: 38%; left: 0; right: 0; text-align: center; pointer-events: none;
            font: 700 72px/1 Inter, sans-serif; letter-spacing: 8px; color: rgba(180, 35, 24, 0.09);
            transform: rotate(-24deg);
        }
        .draft-note { margin: -4px 0 12px; font-size: 10px; color: #b42318; font-weight: 600; text-align: center; }
        /* QR code next to the totals */
        .totals-row { display: flex; align-items: flex-start; gap: 16px; margin-bottom: 20px; }
        .totals-row .totals { margin: 0 0 0 auto; }
        .qr-box { flex: none; width: 118px; text-align: center; font-size: 8.5px; color: #5c6b80; }
        .qr-box svg, .qr-box img { display: block; width: 110px; height: 110px; margin: 0 auto 4px; image-rendering: pixelated; }
        /* Toolbar extras on the invoice page */
        .tb-zatca { max-width: 794px; margin: 10px auto 0; padding: 10px 14px; border-radius: 10px; font-size: 12.5px; border: 1px solid #e4e9f0; background: #f8f9fc; }
        .tb-zatca-head { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 14px; }
        .tb-zatca-head span { color: #5c6b80; }
        .tb-zatca-head form { margin-left: auto; }
        .zs-cleared, .zs-reported { border-color: #b9e6df; background: #f0fdfa; }
        .zs-cleared strong, .zs-reported strong { color: #0f766e; }
        .zs-pending, .zs-retry_required { border-color: #fde1b4; background: #fff6e8; }
        .zs-pending strong, .zs-retry_required strong { color: #b54708; }
        .zs-rejected, .zs-failed { border-color: #fecdca; background: #fef3f2; }
        .zs-rejected strong, .zs-failed strong { color: #b42318; }
        .tb-zatca-err { margin-top: 6px; color: #b42318; }
        .tb-zatca-warn { margin-top: 6px; color: #b54708; }
        .tb-zatca-help { margin-top: 6px; color: #152033; font-weight: 600; }
        .tb-notes { max-width: 794px; margin: 10px auto 0; padding: 10px 14px; border: 1px solid #e4e9f0; border-radius: 10px; background: #f8f9fc; font-size: 12.5px; display: flex; flex-wrap: wrap; gap: 6px 14px; }
        .tb-notes a { color: #2563eb; text-decoration: none; }
        .tb-notes a:hover { text-decoration: underline; }
        .tb-form { display: inline; margin: 0; }
        .tb-issue { background: #0f766e; border-color: #0f766e; color: #fff; cursor: pointer; }
        .tb-tag { display: inline-flex; align-items: center; min-height: 32px; padding: 0 12px; border-radius: 999px; font-size: 12px; font-weight: 700; }
        .tb-issued { background: #f0fdfa; color: #0f766e; border: 1px solid #b9e6df; }
        .tb-toast { max-width: 794px; margin: 10px auto 0; padding: 10px 14px; border-radius: 10px; font-size: 13px; border: 1px solid #b9e6df; background: #f0fdfa; color: #0f766e; animation: tb-in 220ms ease; }
        .tb-toast-error { border-color: #fecdca; background: #fef3f2; color: #b42318; }
        @keyframes tb-in { from { opacity: 0; transform: translateY(-4px); } to { opacity: 1; transform: none; } }
        .qr-placeholder { display: grid; place-items: center; width: 110px; height: 110px; margin: 0 auto 4px; border: 1px dashed #cfd8e6; border-radius: 6px; font-size: 9px; color: #8a97a8; padding: 8px; }
        /* Notes from the text editor */
        .notes-text p, .notes-text div { margin: 0; }
        .notes-text ul, .notes-text ol { margin: 4px 0; padding-left: 20px; }
        <?php if ($isPreview): ?>
        /* Live preview / PDF page: the white paper stands out on a soft grey desk, with a light shadow. */
        body { background: #eceef2; padding: 18px 12px 24px; }
        .sheet { margin: 0 auto; box-shadow: 0 1px 2px rgba(16, 24, 40, .06), 0 12px 32px -8px rgba(16, 24, 40, .22); border-radius: 2px; }
        <?php endif; ?>
            tr.after-disc th, tr.after-disc td { border-top: 1px dashed #c4c9d4; font-weight: 600; }
</style>
</head>
<body>

<?php if (!$isPreview): ?>
<div class="toolbar no-print">
    <a class="tb-btn" href="<?= e(url('/invoices')) ?>">← Back to invoices</a>
    <?php if ($isIssued && $docType === 'invoice'): ?>
        <a class="tb-btn" href="<?= e(url('/invoices/credit-note?invoice_id=' . (int) $inv['id'])) ?>">Credit note</a>
        <a class="tb-btn" href="<?= e(url('/invoices/debit-note?invoice_id=' . (int) $inv['id'])) ?>">Debit note</a>
    <?php endif; ?>
    <?php if ($docType !== 'invoice' && !empty($inv['original_invoice_id'])): ?>
        <a class="tb-btn" href="<?= e(url('/invoices/view?id=' . (int) $inv['original_invoice_id'])) ?>">Open <?= e((string) $inv['original_invoice_number']) ?></a>
    <?php endif; ?>
    <?php if ($isIssued): ?>
        <span class="tb-tag tb-issued">Issued<?= $issueTime !== '' ? ' ' . e(date('Y-m-d', strtotime($inv['issued_at']))) . ' ' . e($issueTime) : '' ?> · locked</span>
    <?php else: ?>
        <a class="tb-btn" href="<?= e(url('/invoices/edit?id=' . (int) $inv['id'])) ?>">Edit</a>
        <form method="post" action="<?= e(url('/invoices/issue')) ?>" class="tb-form"
              onsubmit="return confirm('Issue this document now? It is locked and, for companies connected to ZATCA, sent to ZATCA. It can no longer be edited.');">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $inv['id'] ?>">
            <button class="tb-btn tb-issue" type="submit">Issue <?= $docType === 'invoice' ? 'invoice' : str_replace('_', ' ', $docType) ?></button>
        </form>
    <?php endif; ?>
    <?php if ($isIssued && $zatcaDoc && !empty($zatcaDoc['signed_xml'])): ?>
        <a class="tb-btn" href="<?= e(url('/invoices/zatca-xml?id=' . (int) $inv['id'])) ?>" title="The signed XML sent to ZATCA">ZATCA XML</a>
        <?php if (!empty($zatcaDoc['cleared_xml'])): ?>
            <a class="tb-btn" href="<?= e(url('/invoices/zatca-xml?id=' . (int) $inv['id'] . '&cleared=1')) ?>" title="ZATCA's cleared copy">Cleared XML</a>
        <?php endif; ?>
    <?php elseif ($isIssued): ?>
        <a class="tb-btn" href="<?= e(url('/invoices/zatca-xml?id=' . (int) $inv['id'])) ?>" title="Signed ZATCA XML for checking with ZATCA's SDK (nothing is sent)">ZATCA XML (test)</a>
    <?php endif; ?>
    <button class="tb-btn primary" type="button" data-print>Print / Download PDF</button>
    <span class="tb-hint">To save a PDF, choose “Save as PDF” as the destination in the print window.</span>
</div>
<?php if ($zatcaDoc): ?>
    <div class="tb-zatca no-print zs-<?= e(strtolower((string) $zStatus)) ?>">
        <div class="tb-zatca-head">
            <strong><?= e($zLabels[$zStatus] ?? (string) $zStatus) ?></strong>
            <span>
                <?= e(ucfirst((string) $zatcaDoc['environment'])) ?>
                <?php if (!empty($zatcaDoc['icv'])): ?> · ICV <?= (int) $zatcaDoc['icv'] ?><?php endif; ?>
                · <?= (int) $zatcaDoc['attempts'] ?> attempt<?= (int) $zatcaDoc['attempts'] === 1 ? '' : 's' ?>
                <?php if (!empty($zatcaDoc['submitted_at'])): ?> · last <?= e((string) $zatcaDoc['submitted_at']) ?><?php endif; ?>
            </span>
            <?php if (in_array($zStatus, ['PENDING', 'RETRY_REQUIRED', 'FAILED'], true)): ?>
                <form method="post" action="<?= e(url('/invoices/zatca-retry')) ?>" class="tb-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $inv['id'] ?>">
                    <button class="tb-btn" type="submit">Send to ZATCA again</button>
                </form>
            <?php endif; ?>
        </div>
        <?php foreach (($zMessages['errors'] ?? []) as $msg): ?><div class="tb-zatca-err"><?= e((string) $msg) ?></div><?php endforeach; ?>
        <?php foreach (($zMessages['warnings'] ?? []) as $msg): ?><div class="tb-zatca-warn"><?= e((string) $msg) ?></div><?php endforeach; ?>
        <?php if ($zStatus === 'REJECTED'): ?>
            <div class="tb-zatca-help"><?= $isSimplified || $docType !== 'invoice'
                ? 'Correct the problem, then issue a credit note for this document and a new, corrected one.'
                : 'This invoice is not a valid tax invoice. Correct the problem and issue a new invoice.' ?></div>
        <?php endif; ?>
    </div>
<?php endif; ?>
<?php if ($relatedNotes): ?>
    <div class="tb-notes no-print">
        <strong>Credit &amp; debit notes for this invoice:</strong>
        <?php foreach ($relatedNotes as $n): ?>
            <a href="<?= e(url('/invoices/view?id=' . (int) $n['id'])) ?>">
                <?= e(!empty($n['invoice_number']) ? $n['invoice_number'] : ($n['document_type'] === 'credit_note' ? 'Draft credit note' : 'Draft debit note') . ' #' . (int) $n['id']) ?>
                (<?= $n['document_type'] === 'credit_note' ? '−' : '+' ?>SAR <?= e(fmt_money($n['total'])) ?><?= $n['status'] !== 'issued' ? ', draft' : '' ?>)
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php foreach (($toasts ?? []) as $toast): ?>
    <div class="tb-toast no-print tb-toast-<?= e((string) ($toast['type'] ?? 'info')) ?>" role="status"><?= e((string) ($toast['message'] ?? '')) ?></div>
<?php endforeach; ?>
<?php endif; ?>

<main class="sheet">
    <?php include VIEW_PATH . '/partials/doc_head.php'; ?>

    <?php // A saved draft prints like the final document (like Wafeq); its status shows inside the software. ?>
    <?php if ($isIssued && $notCleared): ?>
        <div class="draft-mark" aria-hidden="true" style="font-size:44px">NOT CLEARED</div>
    <?php endif; ?>
    <h1 class="doc-title"><?= e($titleEn) ?> <span class="ar"><?= e($titleAr) ?></span></h1>

    <?php
    // Info box in Wafeq's order: customer, address, VAT number, number / date, due date / reference.
    $reference = trim((string) ($inv['salesman_name'] ?? ''));
    ?>
    <table class="info">
        <tr>
            <th>Customer</th>
            <td colspan="4" dir="auto"><?= e($inv['customer_name']) ?></td>
            <th class="ar" dir="rtl">العميل</th>
        </tr>
        <tr>
            <th>Address</th>
            <td colspan="4" dir="auto"><?= e($customerAddress) ?></td>
            <th class="ar" dir="rtl">العنوان</th>
        </tr>
        <?php if (!empty($inv['contact_email']) || !empty($inv['contact_phone'])): ?>
        <tr>
            <th>Email</th>
            <td dir="ltr"><?= e((string) ($inv['contact_email'] ?? '')) ?: '—' ?></td>
            <th class="ar" dir="rtl">البريد الإلكتروني</th>
            <th>Contact number</th>
            <td dir="ltr"><?= e((string) ($inv['contact_phone'] ?? '')) ?: '—' ?></td>
            <th class="ar" dir="rtl">رقم التواصل</th>
        </tr>
        <?php endif; ?>
        <?php if (!empty($inv['customer_vat_number'])): ?>
        <tr>
            <th>VAT number</th>
            <td colspan="4"><?= e($inv['customer_vat_number']) ?></td>
            <th class="ar" dir="rtl">رقم التسجيل الضريبي</th>
        </tr>
        <?php endif; ?>
        <tr class="info-gap">
            <th><?= $docType === 'invoice' ? 'Invoice number' : ($docType === 'credit_note' ? 'Credit note number' : 'Debit note number') ?></th>
            <td><?= e($numberLabel) ?></td>
            <th class="ar" dir="rtl"><?= $docType === 'invoice' ? 'رقم الفاتورة' : ($docType === 'credit_note' ? 'رقم الإشعار الدائن' : 'رقم الإشعار المدين') ?></th>
            <th>Date</th>
            <td><?= e($inv['invoice_date']) ?><?= $issueTime !== '' ? ' ' . e($issueTime) : '' ?></td>
            <th class="ar" dir="rtl">التاريخ</th>
        </tr>
        <tr>
            <th>Due date</th>
            <td><?= !empty($inv['expiry_date']) ? e($inv['expiry_date']) : e($inv['invoice_date']) ?></td>
            <th class="ar" dir="rtl">تاريخ الاستحقاق</th>
            <th>Reference</th>
            <td dir="auto"><?= $reference !== '' ? e($reference) : '—' ?></td>
            <th class="ar" dir="rtl">رقم المرجع</th>
        </tr>
        <?php if (($inv['project_name'] ?? '') !== ''): ?>
        <tr>
            <th>Project</th>
            <td colspan="4" dir="auto"><?= e($inv['project_name']) ?></td>
            <th class="ar" dir="rtl">المشروع</th>
        </tr>
        <?php endif; ?>
        <?php if ($docType !== 'invoice'): ?>
        <tr class="info-gap">
            <th>Original invoice</th>
            <td colspan="4"><?= e((string) ($inv['original_invoice_number'] ?? '')) ?><?= !empty($inv['original_invoice_date']) ? ' · ' . e((string) $inv['original_invoice_date']) : '' ?></td>
            <th class="ar" dir="rtl">الفاتورة الأصلية</th>
        </tr>
        <tr>
            <th>Reason</th>
            <td colspan="4" dir="auto"><?= e((string) ($inv['note_reason'] ?? '')) ?></td>
            <th class="ar" dir="rtl">سبب الإصدار</th>
        </tr>
        <?php endif; ?>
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
                <?php [$qhEn, $qhAr] = \App\Services\DocExtras::qtyHeader($inv); ?><th class="num"><?= e($qhEn) ?><br><span class="ar"><?= e($qhAr) ?></span></th>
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
                <td class="c-d" dir="auto"><?= doc_desc($item['description']) ?></td>
                <td class="num"><?= $item['quantity'] !== null ? e(fmt_qty($item['quantity'])) : '' ?></td>
                <td class="num"><?= $item['unit_price'] !== null ? e(fmt_money($item['unit_price'])) : '' ?></td>
                <td class="num"><?= e(fmt_money($item['taxable_amount'])) ?></td>
                <td class="num"><?= e(fmt_money($item['vat_amount'])) ?><br><span class="rate"><?= e(fmt_qty($item['vat_rate'])) ?>%</span></td>
                <td class="num"><?= e(fmt_money($item['line_total'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <div class="totals-row">
    <?php if ($qr): ?>
        <div class="qr-box">
            <div data-qr="<?= e($qr) ?>"></div>
            <div class="qr-cap">This QR code is encoded as per ZATCA e-invoicing requirements<br><span class="ar" dir="rtl">تم ترميز هذا الرمز وفقًا لمتطلبات هيئة الزكاة والضريبة والجمارك للفوترة الإلكترونية</span></div>
        </div>
    <?php elseif (false): ?>
        <div class="qr-box"><div class="qr-placeholder">ZATCA QR code is added when the invoice is issued</div></div>
    <?php else: ?>
        <div class="qr-box"><div class="qr-placeholder">Add the company VAT number in Settings → Organization to print the ZATCA QR code</div></div>
    <?php endif; ?>
    <table class="totals">
        <tr><th>Subtotal <span class="ar">المجموع الفرعي</span></th><td class="cur"><?= riyal() ?></td><td class="num"><?= e(fmt_money($inv['subtotal'])) ?></td></tr>
        <?php if ((float) ($inv['discount_amount'] ?? 0) > 0): ?>
        <tr><th>Discount <span class="ar">الخصم</span></th><td class="cur"><?= riyal() ?></td><td class="num">&minus;<?= e(fmt_money($inv['discount_amount'])) ?></td></tr>
        <tr class="after-disc"><th>Amount after discount <span class="ar">المبلغ بعد الخصم</span></th><td class="cur"><?= riyal() ?></td><td class="num"><?= e(fmt_money(round((float) $inv['subtotal'] - (float) $inv['discount_amount'], 2))) ?></td></tr>
        <?php endif; ?>
        <tr><th>Total VAT <span class="ar">إجمالي ضريبة القيمة المضافة</span></th><td class="cur"><?= riyal() ?></td><td class="num"><?= e(fmt_money($inv['vat_total'])) ?></td></tr>
        <tr class="grand"><th>Total <span class="ar">المجموع شامل القيمة المضافة</span></th><td class="cur"><?= riyal() ?></td><td class="num"><?= e(fmt_money($inv['total'])) ?></td></tr>
        <?php $retention = (float) ($inv['retention_amount'] ?? 0); ?>
        <?php if ($retention > 0): ?>
            <?php $retLabel = ($inv['retention_mode'] ?? '') === 'percent' && !empty($inv['retention_value']) ? ' (' . rtrim(rtrim(number_format((float) $inv['retention_value'], 3, '.', ''), '0'), '.') . '%)' : ''; ?>
            <tr><th>Retention<?= e($retLabel) ?> <span class="ar">حجز حسن التنفيذ</span></th><td class="cur"><?= riyal() ?></td><td class="num">&minus;<?= e(fmt_money($retention)) ?></td></tr>
            <tr class="grand"><th>Net due <span class="ar">المبلغ المستحق</span></th><td class="cur"><?= riyal() ?></td><td class="num"><?= e(fmt_money(round((float) $inv['total'] - $retention, 2))) ?></td></tr>
        <?php endif; ?>
    </table>
    </div>
    <?php if ($qr): ?>
    <script src="<?= e(asset('vendor/qrcode.js')) ?>"></script>
    <script src="<?= e(asset('js/qr-render.js')) ?>"></script>
    <script>
        // ZATCA QR code: big enough, with a white quiet zone, so phones scan it (also in the PDF).
        (function () {
            var box = document.querySelector('[data-qr]');
            if (box) window.renderZatcaQr(box, box.getAttribute('data-qr'), 150);
        })();
    </script>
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
            <div class="stamp"><img src="<?= e(media_url('invoice-stamp')) ?>" alt="Invoice stamp"></div>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <footer class="doc-foot">
        <div class="foot-name">
            <?= e($names['en']) ?><span class="ar"><?= e($names['ar']) ?></span>
        </div>
        <div class="foot-num">Page 1 of 1 - <?= e($numberLabel) ?></div>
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
        var fileName = <?= json_encode($numberLabel . '.pdf') ?>;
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
