<?php
/**
 * Delivery note (إشعار تسليم): same letterhead as invoices; with prices it looks like an invoice,
 * without prices it shows only description and quantity.
 *
 * @var array $organization
 * @var array $note
 * @var bool  $embed
 * @var bool  $autoPrint
 * @var bool  $pdfMode
 */

$org = $organization;
$n = $note;
$names = org_name_lines($org);
$prices = (int) $n['show_prices'] === 1;
$pdfMode = !empty($pdfMode);
if ($pdfMode) {
    $embed = false;
}
$addrEn = trim(implode(', ', array_filter([(string) ($org['building_number'] ?? ''), (string) ($org['street_address'] ?? ''), (string) ($org['district'] ?? ''), (string) ($org['city'] ?? ''), (string) ($org['postal_code'] ?? '')])));
$addrAr = trim(implode('، ', array_filter([(string) ($org['district'] ?? ''), (string) ($org['city'] ?? '')])));
$custAddr = trim(implode(', ', array_filter([(string) ($n['building_number'] ?? ''), (string) ($n['street_address'] ?? ''), (string) ($n['district'] ?? ''), (string) ($n['city'] ?? ''), (string) ($n['postal_code'] ?? '')]))) ?: 'Kingdom of Saudi Arabia';
$stampUrl = !empty($org['invoice_stamp_path']) ? url('/media/invoice-stamp') : null;
$m = static fn ($v): string => number_format((float) $v, 2);
?><!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($n['note_number']) ?> · <?= e((string) $n['customer_name']) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Almarai:wght@400;700&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        @page { size: A4; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; background: <?= ($embed || $pdfMode) ? '#fff' : '#eef0f4' ?>; color: #1f2430; font-family: Inter, "IBM Plex Sans Arabic", Tahoma, sans-serif; font-size: 12px; }
        .page { width: <?= $embed ? '100%' : '794px' ?>; min-height: <?= $embed ? '0' : '1123px' ?>; margin: <?= ($embed || $pdfMode) ? '0' : '24px auto' ?>; padding: <?= $embed ? '22px 26px' : '34px 40px' ?>; background: #fff;
                <?= ($embed || $pdfMode) ? '' : 'box-shadow: 0 2px 12px rgba(16,24,40,.12);' ?> <?= $pdfMode ? 'height: 1123px; overflow: hidden;' : '' ?> }
        .ar { direction: rtl; text-align: right; font-family: Almarai, "IBM Plex Sans Arabic", Tahoma, sans-serif; }
        .head { display: grid; grid-template-columns: 40% 20% 40%; gap: 0; align-items: start; padding-bottom: 14px; border-bottom: 1.5px solid #c5d0dd; }
        .head > div:first-child { padding-right: 12px; } .head > div.ar { padding-left: 12px; }
        @font-face { font-family: "SaudiRiyal"; src: url("<?= e(asset('fonts/saudi-riyal/saudi_riyal.woff2')) ?>") format("woff2"); }
        .riyal { font-family: "SaudiRiyal"; font-weight: normal; }
        .d-first { font-weight: 700; color: #101828; }
        .head strong { display: block; font-size: 17px; margin-bottom: 4px; }
        .head small { display: block; color: #475467; font-size: 10.5px; line-height: 1.55; }
        .logo { display: block; max-width: 85%; max-height: 120px; margin: 0 auto; object-fit: contain; }
        h1 { text-align: center; margin: 18px 0 14px; font-size: 22px; }
        h1 span { font-family: "IBM Plex Sans Arabic", Tahoma, sans-serif; margin-left: 8px; }
        table { width: 100%; border-collapse: collapse; }
        .info td { border: 1px solid #d0d5dd; padding: 5px 9px; font-size: 11.5px; }
        .info .k { width: 16%; font-weight: 600; }
        .info .k.ar { text-align: right; }
        .info .v { text-align: center; }
        .items { margin-top: 14px; border: 1px solid #d0d5dd; }
        .items th { padding: 7px 8px; font-size: 11px; text-align: left; border-bottom: 1px solid #d0d5dd; }
        .items th small { display: block; font-family: "IBM Plex Sans Arabic", Tahoma, sans-serif; font-weight: 500; color: #475467; }
        .items td { padding: 7px 8px; border-bottom: 1px solid #eaecf0; vertical-align: top; }
        .items .r { text-align: right; }
        .totals { width: 58%; margin: 14px 0 0 auto; }
        .totals td { padding: 5px 8px; font-size: 12px; }
        .totals td:last-child { text-align: right; font-weight: 600; }
        .totals tr.t td { border-top: 1px solid #1f2430; font-weight: 700; }
        .bottom { display: grid; grid-template-columns: 1fr 160px; gap: 16px; margin-top: 22px; align-items: start; }
        .notes { white-space: pre-line; font-size: 11px; line-height: 1.6; }
        .notes b { display: block; margin-bottom: 3px; }
        .stamp img { max-width: 150px; max-height: 120px; object-fit: contain; }
        .src { margin-top: 10px; color: #667085; font-size: 10.5px; }
        .toolbar { position: sticky; top: 0; display: flex; justify-content: center; gap: 10px; padding: 10px; background: #fff; border-bottom: 1px solid #e4e7ec; }
        .toolbar a, .toolbar button { padding: 8px 16px; border-radius: 6px; border: 1px solid #d0d5dd; background: #fff; color: #344054; font: inherit; font-size: 14px; text-decoration: none; cursor: pointer; }
        .toolbar button { background: #4f46e5; border-color: #4f46e5; color: #fff; }
        @media print { body { background: #fff; } .toolbar { display: none; } .page { margin: 0; box-shadow: none; width: 210mm; min-height: 0; padding: 12mm 13mm; } }
    </style>
</head>
<body>
<?php if (!$embed && !$pdfMode): ?>
    <div class="toolbar"><a href="<?= e(url('/delivery-notes?open=' . (int) $n['id'])) ?>">← Back</a><button type="button" onclick="window.print()">Print / Save as PDF</button></div>
<?php endif; ?>
<div class="page">
    <header class="head">
        <div>
            <?php if ($names['en'] !== ''): ?><strong><?= e($names['en']) ?></strong><?php endif; ?>
            <small><?= e($addrEn) ?></small>
            <?php if (!empty($org['contact_email'])): ?><small><?= e((string) $org['contact_email']) ?></small><?php endif; ?>
            <?php if (!empty($org['contact_phone'])): ?><small><?= e((string) $org['contact_phone']) ?></small><?php endif; ?>
            <?php if (!empty($org['vat_number'])): ?><small>VAT number <?= e((string) $org['vat_number']) ?></small><?php endif; ?>
            <?php if (!empty($org['crn'])): ?><small>CR Number <?= e((string) $org['crn']) ?></small><?php endif; ?>
        </div>
        <div><?php if (!empty($org['logo_path'])): ?><img class="logo" src="<?= e(url('/media/logo')) ?>" alt=""><?php endif; ?></div>
        <div class="ar">
            <?php if ($names['ar'] !== ''): ?><strong><?= e($names['ar']) ?></strong><?php endif; ?>
            <?php if ($addrAr !== ''): ?><small><?= e($addrAr) ?></small><?php endif; ?>
            <?php if (!empty($org['contact_email'])): ?><small dir="ltr" style="text-align:right"><?= e((string) $org['contact_email']) ?></small><?php endif; ?>
            <?php if (!empty($org['contact_phone'])): ?><small dir="ltr" style="text-align:right"><?= e((string) $org['contact_phone']) ?></small><?php endif; ?>
            <?php if (!empty($org['vat_number'])): ?><small>رقم التسجيل الضريبي <?= e((string) $org['vat_number']) ?></small><?php endif; ?>
            <?php if (!empty($org['crn'])): ?><small>رقم السجل التجاري <?= e((string) $org['crn']) ?></small><?php endif; ?>
        </div>
    </header>

    <h1>Delivery note <span>إشعار تسليم</span></h1>

    <table class="info">
        <tr><td class="k">Customer</td><td class="v" colspan="2" dir="auto"><?= e((string) $n['customer_name']) ?></td><td class="k ar">العميل</td></tr>
        <tr><td class="k">Address</td><td class="v" colspan="2" dir="auto"><?= e($custAddr) ?></td><td class="k ar">العنوان</td></tr>
        <tr><td class="k">Delivery note number</td><td class="v"><?= e($n['note_number']) ?> <span class="ar">رقم إشعار التسليم</span></td><td class="v"><b>Date</b> <?= e((string) $n['note_date']) ?></td><td class="k ar">التاريخ</td></tr>
        <?php if (!empty($n['project_name'])): ?>
            <tr><td class="k">Project</td><td class="v" colspan="2" dir="auto"><?= e((string) $n['project_name']) ?></td><td class="k ar">المشروع</td></tr>
        <?php endif; ?>
        <?php if (!empty($n['reference'])): ?>
            <tr><td class="k">Reference</td><td class="v" colspan="2" dir="auto"><?= e((string) $n['reference']) ?></td><td class="k ar">رقم المرجع</td></tr>
        <?php endif; ?>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width:28px">#</th>
                <th>Description<small>الوصف</small></th>
                <th class="r" style="width:70px">Qty<small>الكمية</small></th>
                <?php if ($prices): ?>
                    <th class="r" style="width:74px">Price<small>السعر</small></th>
                    <th class="r" style="width:96px">Taxable amount<small>المبلغ الخاضع للضريبة</small></th>
                    <th class="r" style="width:84px">VAT amount<small>القيمة المضافة</small></th>
                    <th class="r" style="width:84px">Line amount<small>المجموع</small></th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($n['items'] as $i => $it): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td dir="auto"><?= doc_desc((string) $it['description']) ?></td>
                <td class="r" dir="auto"><?= e((string) $it['quantity']) ?></td>
                <?php if ($prices): ?>
                    <td class="r"><?= e($m($it['unit_price'])) ?></td>
                    <td class="r"><?= e($m($it['taxable_amount'])) ?></td>
                    <td class="r"><?= e($m($it['vat_amount'])) ?><br><small><?= (int) $it['vat_rate'] ?>%</small></td>
                    <td class="r"><?= e($m($it['line_total'])) ?></td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <?php if ($prices): ?>
        <table class="totals">
            <tr><td>Subtotal <span class="ar">المجموع الفرعي</span></td><td><?= riyal() ?> <?= e($m($n['subtotal'])) ?></td></tr>
            <tr><td>Total VAT <span class="ar">إجمالي ضريبة القيمة المضافة</span></td><td><?= riyal() ?> <?= e($m($n['vat_total'])) ?></td></tr>
            <tr class="t"><td>Total <span class="ar">المجموع شامل القيمة المضافة</span></td><td><?= riyal() ?> <?= e($m($n['total'])) ?></td></tr>
        </table>
    <?php endif; ?>

    <div class="bottom">
        <div class="notes"><?php if (!empty($n['notes'])): ?><b>Notes <span class="ar">ملاحظات</span></b><?= e((string) $n['notes']) ?><?php endif; ?>
            <?php if (!empty($n['source_number'])): ?><div class="src">Made from <?= e((string) $n['source_number']) ?></div><?php endif; ?>
        </div>
        <div class="stamp"><?php if ($stampUrl): ?><img src="<?= e($stampUrl) ?>" alt="Stamp"><?php endif; ?></div>
    </div>
</div>
<?php if (!empty($autoPrint)): ?><script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script><?php endif; ?>
<?php if ($pdfMode): ?>
<script src="<?= e(asset('vendor/html2pdf.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('js/pdf-text-fix.js')) ?>"></script>
<script>
  (function () {
    var fileName = <?= json_encode((string) $n['note_number'] . '.pdf') ?>;
    function done(ok) { try { window.parent.postMessage({ type: 'pdf-done', ok: ok, file: fileName }, window.location.origin); } catch (e) {} }
    // html2canvas drops spaces between Arabic words: draw each word in its own span.
    function keepArabicSpaces(root) {
      var w = document.createTreeWalker(root, NodeFilter.SHOW_TEXT), nodes = [];
      while (w.nextNode()) nodes.push(w.currentNode);
      nodes.forEach(function (n) {
        if (!/[\u0600-\u06FF]/.test(n.nodeValue) || !/\s/.test(n.nodeValue.trim())) return;
        var f = document.createDocumentFragment();
        n.nodeValue.split(/(\s+|[.:،؛!?])/).forEach(function (part) {
          if (part === '') return;
          if (/^\s+$/.test(part)) { f.appendChild(document.createTextNode(part)); return; }
          var s = document.createElement('span'); s.textContent = part; f.appendChild(s);
        });
        n.parentNode.replaceChild(f, n);
      });
    }
    function run() {
      window.pdfKeepSpaces ? window.pdfKeepSpaces(document.querySelector('.page')) : keepArabicSpaces(document.querySelector('.page'));
      html2pdf().set({ margin: 0, filename: fileName, image: { type: 'jpeg', quality: 0.98 }, html2canvas: { scale: 2, useCORS: true, backgroundColor: '#ffffff' },
        jsPDF: { unit: 'px', format: [794, 1123], orientation: 'portrait', hotfixes: ['px_scaling'] }, pagebreak: { mode: [] } })
        .from(document.querySelector('.page')).save().then(function () { done(true); }, function () { done(false); });
    }
    window.addEventListener('load', function () { (document.fonts ? document.fonts.ready : Promise.resolve()).then(run, run); });
  })();
</script>
<?php endif; ?>
</body>
</html>
