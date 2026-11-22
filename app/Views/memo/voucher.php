<?php
/**
 * Memo book custody receipt voucher (English), printable and downloadable as PDF.
 * @var array $organization
 * @var array $book
 * @var bool $isPdf
 * @var bool $autoPrint
 */
use App\Models\MemoBook;

$org = $organization;
$names = org_name_lines($org);
$company = $names['en'] !== '' ? $names['en'] : $names['ar'];
$pg = static fn (int $n): string => MemoBook::page($n, (int) $book['page_digits']);
$range = $pg((int) $book['start_page']) . ' - ' . $pg((int) $book['end_page']);
$issued = date('d M Y', strtotime((string) $book['issued_on']));
// QR: the voucher details as plain text (not a ZATCA code; this is not a tax invoice).
$qrText = implode("\n", [
    $company,
    'Memo book custody voucher ' . $book['voucher_number'],
    'Salesman: ' . $book['salesman_name'],
    'Book: ' . $book['book_number'] . ' (' . $book['capacity'] . ' pages)',
    'Pages: ' . $range,
    'Issued: ' . $issued,
]);
$fileName = $book['voucher_number'] . '.pdf';
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e((string) $book['voucher_number']) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: <?= $isPdf ? '#fff' : '#eceef2' ?>; font-family: Inter, system-ui, sans-serif; color: #1f2937; }
        .bar { display: flex; gap: 8px; justify-content: center; padding: 12px; }
        .bar a, .bar button { font: inherit; font-size: 13px; padding: 8px 14px; border-radius: 8px; border: 1px solid #d0d5dd; background: #fff; color: #344054; text-decoration: none; cursor: pointer; }
        .bar .pri { background: #4f46e5; border-color: #4f46e5; color: #fff; }
        /* Letter size: 8.5in wide; the sheet is 720px so it fits the page with its margins (nothing is cut). */
        .sheet { width: 720px; margin: 0 auto 30px; background: #fff; padding: 30px 34px 24px; position: relative; box-shadow: <?= $isPdf ? 'none' : '0 12px 32px -8px rgba(16,24,40,.22)' ?>; border-top: 6px solid #4338ca; }
        .head { display: grid; grid-template-columns: auto 1fr auto; gap: 16px; align-items: center; }
        .head img.logo { max-height: 62px; max-width: 110px; object-fit: contain; }
        .co strong { display: block; font-size: 17px; letter-spacing: .4px; text-transform: uppercase; color: #1e1b4b; }
        .co .ar { display: block; font-size: 13px; color: #475467; margin-top: 2px; direction: rtl; text-align: start; }
        .co span { display: block; font-size: 10.5px; color: #667085; margin-top: 3px; }
        .qr { text-align: center; font-size: 8.5px; color: #667085; }
        .qr img { display: block; width: 84px; height: 84px; image-rendering: pixelated; margin: 0 auto 2px; }
        .title { margin: 18px 0 14px; padding: 12px 16px; border-radius: 10px; background: linear-gradient(90deg, #eef0ff, #f8f9ff); display: flex; justify-content: space-between; align-items: center; }
        .title h1 { margin: 0; font-size: 18px; letter-spacing: .6px; text-transform: uppercase; color: #312e81; }
        .title p { margin: 2px 0 0; font-size: 11px; color: #667085; }
        .title .no { text-align: end; font-size: 11px; color: #667085; }
        .title .no b { display: block; font-size: 16px; color: #4338ca; letter-spacing: .5px; }
        .sec { margin: 0 0 6px; font-size: 10.5px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; color: #4338ca; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; border: 1px solid #dfe3ec; border-radius: 10px; overflow: hidden; }
        .grid div { padding: 9px 12px; border-bottom: 1px solid #edf0f5; font-size: 12.5px; }
        .grid div:nth-child(odd) { border-right: 1px solid #edf0f5; }
        .grid div:nth-last-child(-n+2) { border-bottom: 0; }
        .grid small { display: block; font-size: 10px; color: #667085; text-transform: uppercase; letter-spacing: .4px; margin-bottom: 2px; }
        .grid b { font-size: 13px; }
        .status { display: inline-block; padding: 2px 10px; border-radius: 999px; background: #ecfdf3; color: #067647; font-weight: 700; font-size: 11px; }
        .terms { margin: 14px 0 0; padding: 10px 14px; border-left: 3px solid #4338ca; background: #fafbff; border-radius: 0 8px 8px 0; font-size: 11.5px; line-height: 1.6; color: #344054; }
        .signs { display: grid; grid-template-columns: 1fr 1fr; gap: 34px; margin-top: 22px; }
        .sign { text-align: center; font-size: 11px; color: #475467; }
        .sign .lbl { font-size: 10.5px; font-weight: 700; letter-spacing: .8px; text-transform: uppercase; color: #344054; margin-bottom: 6px; }
        .sign .area { height: 86px; display: grid; place-items: center; }
        .sign .area img { max-height: 84px; max-width: 160px; object-fit: contain; }
        .sign .line { border-top: 1px solid #98a2b3; padding-top: 5px; }
        .foot { margin-top: 18px; display: flex; justify-content: space-between; font-size: 9px; color: #98a2b3; border-top: 1px solid #edf0f5; padding-top: 6px; }
        @media print { body { background: #fff; } .bar { display: none; } .sheet { box-shadow: none; margin: 0 auto; } @page { size: letter; margin: 0.4in; } }
    </style>
</head>
<body>
<?php if (!$isPdf): ?>
<div class="bar">
    <a href="<?= e(url('/memo-books')) ?>">← Memo books</a>
    <button type="button" onclick="window.print()">Print</button>
    <a class="pri" href="<?= e(url('/memo-books/voucher?id=' . (int) $book['id'] . '&pdf=1')) ?>">Download PDF</a>
</div>
<?php endif; ?>
<div class="sheet">
    <div class="head">
        <?php if (!empty($org['logo_path'])): ?><img class="logo" src="<?= e(media_url('logo', $org)) ?>" alt=""><?php else: ?><span></span><?php endif; ?>
        <div class="co">
            <strong><?= e($company) ?></strong>
            <?php if ($names['ar'] !== '' && $names['en'] !== ''): ?><span class="ar"><?= e($names['ar']) ?></span><?php endif; ?>
            <span><?= e(trim(implode(', ', array_filter([(string) ($org['city'] ?? ''), 'Kingdom of Saudi Arabia'])))) ?><?= !empty($org['crn']) ? ' · Commercial Registration: CR ' . e((string) $org['crn']) : '' ?></span>
        </div>
        <div class="qr"><div data-qr="<?= e($qrText) ?>"></div>Scan for voucher details</div>
    </div>

    <div class="title">
        <div><h1>Memo Book Issue Voucher</h1><p>Memo book issued to salesman</p></div>
        <div class="no">Voucher<b><?= e((string) $book['voucher_number']) ?></b><?= e($issued) ?></div>
    </div>

    <p class="sec">Voucher details</p>
    <div class="grid">
        <div><small>Voucher number</small><b><?= e((string) $book['voucher_number']) ?></b></div>
        <div><small>Date</small><b><?= e($issued) ?></b></div>
        <div><small>Salesman name</small><b><?= e((string) $book['salesman_name']) ?></b></div>
        <div><small>WhatsApp number</small><b><?= $book['whatsapp'] ? e((string) $book['whatsapp']) : '—' ?></b></div>
        <div><small>Memo book number</small><b><?= e((string) $book['book_number']) ?></b></div>
        <div><small>Book capacity</small><b><?= (int) $book['capacity'] ?> pages</b></div>
        <div><small>Page range</small><b><?= e($range) ?></b></div>
        <div><small>Book status</small><span class="status">ACTIVE · ISSUED</span></div>
    </div>

    <p class="sec" style="margin-top:14px">Declaration &amp; terms</p>
    <p class="terms">The salesman confirms receiving the memo book above and is fully responsible for it and for every page in it until it is returned to the company.</p>

    <div class="signs">
        <div class="sign">
            <div class="lbl">Issued by (company)</div>
            <div class="area"><?php if (!empty($org['memo_stamp_path'])): ?><img src="<?= e(media_url('memo-stamp', $org)) ?>" alt="Company stamp"><?php endif; ?></div>
            <div class="line">Authorized Stamp &amp; Signature</div>
        </div>
        <div class="sign">
            <div class="lbl">Received by</div>
            <div class="area"></div>
            <div class="line"><?= e((string) $book['salesman_name']) ?></div>
        </div>
    </div>
    <div class="foot"><span>This document was generated by Namaa on <?= e(date('d M Y H:i')) ?>.</span><span>Page 1 of 1</span></div>
</div>
<script src="<?= e(asset('vendor/qrcode.js')) ?>"></script>
<script>
  (function () {
    var box = document.querySelector('[data-qr]');
    if (box && typeof qrcode === 'function') { if (qrcode.stringToBytesFuncs && qrcode.stringToBytesFuncs['UTF-8']) qrcode.stringToBytes = qrcode.stringToBytesFuncs['UTF-8']; var q = qrcode(0, 'M'); q.addData(box.getAttribute('data-qr')); q.make(); box.innerHTML = q.createImgTag(3, 6); }
  })();
</script>
<?php if ($autoPrint && !$isPdf): ?>
<script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });</script>
<?php endif; ?>
<?php if ($isPdf): ?>
<script src="<?= e(asset('vendor/html2pdf.bundle.min.js')) ?>"></script>
<script>
  (function () {
    var fileName = <?= json_encode($fileName) ?>;
    function done(ok) { try { window.parent.postMessage({ type: 'pdf-done', ok: ok, file: fileName }, window.location.origin); } catch (e) {} }
    function run() {
      html2pdf().set({ margin: [0.4, 0.4, 0.4, 0.4], filename: fileName, image: { type: 'jpeg', quality: 0.98 }, html2canvas: { scale: 2, useCORS: true, backgroundColor: '#ffffff' },
        jsPDF: { unit: 'in', format: 'letter', orientation: 'portrait' } }).from(document.querySelector('.sheet')).save().then(function () { done(true); }, function () { done(false); });
    }
    window.addEventListener('load', function () { (document.fonts ? document.fonts.ready : Promise.resolve()).then(run, run); });
  })();
</script>
<?php endif; ?>
</body>
</html>
