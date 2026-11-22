<?php
/**
 * Cash voucher (receipt voucher) like the printed receipt book: English and Arabic, Letter size.
 * @var array $organization
 * @var array $v
 * @var bool $isPdf
 */
use App\Services\AmountWords;

$org = $organization;
$names = org_name_lines($org);
$amount = (float) $v['amount'];
$m = (string) $v['method'];
$box = static fn (bool $on): string => '<span class="ck' . ($on ? ' on' : '') . '">' . ($on ? '✓' : '') . '</span>';
$phones = array_values(array_filter([(string) ($org['contact_phone'] ?? ''), (string) ($org['footer_phone2'] ?? '')]));
$fileName = $v['voucher_number'] . '.pdf';
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e((string) $v['voucher_number']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=IBM+Plex+Sans+Arabic:wght@400;600&display=swap" rel="stylesheet">
<style>
  * { box-sizing: border-box; }
  body { margin: 0; background: <?= $isPdf ? '#fff' : '#eceef2' ?>; font-family: Inter, 'IBM Plex Sans Arabic', system-ui, sans-serif; color: #1f2937; }
  .bar { display: flex; gap: 8px; justify-content: center; padding: 12px; }
  .bar a, .bar button { font: inherit; font-size: 13px; padding: 8px 14px; border-radius: 8px; border: 1px solid #d0d5dd; background: #fff; color: #344054; text-decoration: none; cursor: pointer; }
  .bar .pri { background: #4f46e5; border-color: #4f46e5; color: #fff; }
  .sheet { width: 720px; margin: 0 auto 30px; background: #fff; padding: 26px 30px 18px; box-shadow: <?= $isPdf ? 'none' : '0 12px 32px -8px rgba(16,24,40,.22)' ?>; border-top: 6px solid #c0262d; position: relative; }
  .ar { font-family: 'IBM Plex Sans Arabic', sans-serif; direction: rtl; }
  .head { display: grid; grid-template-columns: 1fr auto 1fr; gap: 14px; align-items: center; padding-bottom: 10px; border-bottom: 2px solid #1e3a8a; }
  .head .en strong { display: block; font-size: 15px; color: #c0262d; }
  .head .ar strong { display: block; font-size: 15px; color: #c0262d; }
  .head small { display: block; font-size: 9.5px; color: #475467; margin-top: 2px; }
  .head img { max-height: 58px; max-width: 110px; object-fit: contain; }
  .title { display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; margin: 14px 0 12px; }
  .title .no { font-size: 12px; color: #475467; } .title .no b { color: #c0262d; font-size: 16px; letter-spacing: .5px; }
  .title h1 { margin: 0; text-align: center; font-size: 17px; color: #1e3a8a; } .title h1 span { display: block; font-size: 15px; }
  .title .amt { justify-self: end; display: flex; align-items: center; border: 2px solid #1e3a8a; border-radius: 8px; overflow: hidden; }
  .title .amt i { font-style: normal; background: #1e3a8a; color: #fff; padding: 6px 8px; font-size: 11px; } .title .amt b { padding: 6px 12px; font-size: 15px; }
  .line { display: grid; grid-template-columns: auto 1fr auto; gap: 10px; align-items: end; padding: 8px 0; border-bottom: 1px dotted #98a2b3; font-size: 12.5px; }
  .line .lbl { color: #344054; font-weight: 600; white-space: nowrap; } .line .val { font-weight: 500; text-align: center; }
  .line .lbl.ar { text-align: end; }
  .words .val { font-size: 12px; line-height: 1.5; }
  .methods { display: flex; gap: 20px; flex-wrap: wrap; justify-content: center; }
  .ck { display: inline-grid; place-items: center; width: 15px; height: 15px; border: 1.5px solid #344054; border-radius: 3px; margin-inline-end: 5px; font-size: 11px; vertical-align: -2px; }
  .ck.on { background: #1e3a8a; border-color: #1e3a8a; color: #fff; }
  .signs { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; margin-top: 36px; font-size: 11.5px; text-align: center; color: #475467; }
  .signs div { border-top: 1px solid #98a2b3; padding-top: 5px; }
  .foot { margin-top: 18px; padding: 7px 10px; background: #1e3a8a; color: #fff; font-size: 9.5px; display: flex; justify-content: space-between; gap: 10px; border-radius: 4px; }
  @media print { body { background: #fff; } .bar { display: none; } .sheet { box-shadow: none; margin: 0 auto; } .ck.on, .foot, .title .amt i { -webkit-print-color-adjust: exact; print-color-adjust: exact; } @page { size: letter; margin: 0.4in; } }
</style>
</head>
<body>
<?php if (!$isPdf): ?>
<div class="bar"><a href="<?= e(url('/cash-vouchers')) ?>">← Cash vouchers</a><button type="button" onclick="window.print()">Print</button><a class="pri" href="<?= e(url('/cash-vouchers/voucher?id=' . (int) $v['id'] . '&pdf=1')) ?>">Download PDF</a></div>
<?php endif; ?>
<div class="sheet">
  <div class="head">
    <div class="en"><strong><?= e($names['en'] ?: $names['ar']) ?></strong><small>C.R. <?= e((string) ($org['crn'] ?? '')) ?> · VAT No. <?= e((string) ($org['vat_number'] ?? '')) ?></small></div>
    <div><?php if (!empty($org['logo_path'])): ?><img src="<?= e(media_url('logo', $org)) ?>" alt=""><?php endif; ?></div>
    <div class="ar"><strong><?= e($names['ar'] ?: $names['en']) ?></strong><small>س.ت <?= e((string) ($org['crn'] ?? '')) ?> · الرقم الضريبي <?= e((string) ($org['vat_number'] ?? '')) ?></small></div>
  </div>

  <div class="title">
    <div class="no">No. <b><?= e((string) $v['voucher_number']) ?></b><br>Date <b style="font-size:13px;color:#1f2937"><?= e((string) $v['voucher_date']) ?></b></div>
    <h1>CASH VOUCHER<span class="ar">سند قبض</span></h1>
    <div class="amt"><i>S.R. ريال</i><b><?= e(fmt_money($amount)) ?></b></div>
  </div>

  <div class="line"><span class="lbl">Received from Mr. / Messrs</span><span class="val" dir="auto"><?= e((string) $v['received_from']) ?></span><span class="lbl ar">استلمنا من السيد / السادة</span></div>
  <div class="line words"><span class="lbl">The sum of</span><span class="val"><?= e(AmountWords::english($amount)) ?><br><span class="ar"><?= e(AmountWords::arabic($amount)) ?></span></span><span class="lbl ar">مبلغ وقدره</span></div>
  <div class="line"><span class="lbl">By</span><span class="val methods">
      <span><?= $box($m === 'cash') ?>Cash نقداً</span>
      <span><?= $box($m === 'cheque') ?>Cheque No. شيك رقم <?= e((string) ($v['cheque_number'] ?? '')) ?></span>
      <span><?= $box($m === 'bank') ?>Bank Transfer تحويل بنكي</span>
      <?php if (!empty($v['bank_name'])): ?><span>Bank: <?= e((string) $v['bank_name']) ?></span><?php endif; ?>
  </span><span class="lbl ar">بواسطة</span></div>
  <div class="line"><span class="lbl">For</span><span class="val" dir="auto"><?= e((string) ($v['purpose'] ?? '')) ?><?= !empty($v['invoice_number']) ? ' · Invoice ' . e((string) $v['invoice_number']) : '' ?></span><span class="lbl ar">وذلك مقابل</span></div>
  <?php if (!empty($v['salesman_name'])): ?>
  <div class="line"><span class="lbl">Salesman</span><span class="val" dir="auto"><?= e((string) $v['salesman_name']) ?><?= !empty($v['salesman_iqama']) ? ' · Iqama No. ' . e((string) $v['salesman_iqama']) : '' ?></span><span class="lbl ar">المندوب / رقم الإقامة</span></div>
  <?php endif; ?>

  <div class="signs"><div>Manager · المدير</div><div>Accountant · المحاسب</div><div>Received By · المستلم</div></div>
  <div class="foot"><span><?= e(trim(implode(' · ', array_filter([(string) ($org['city'] ?? ''), 'Kingdom of Saudi Arabia'])))) ?><?php foreach ($phones as $i => $p): ?> · <?= $i === 0 ? 'Mob' : 'Office' ?>: <?= e($p) ?><?php endforeach; ?></span><span><?= e((string) ($org['contact_email'] ?? '')) ?></span></div>
</div>
<?php if ($isPdf): ?>
<script src="<?= e(asset('vendor/html2pdf.bundle.min.js')) ?>"></script>
<script>
  (function () {
    var fileName = <?= json_encode($fileName) ?>;
    function done(ok) { try { window.parent.postMessage({ type: 'pdf-done', ok: ok, file: fileName }, window.location.origin); } catch (e) {} }
    window.addEventListener('load', function () {
      (document.fonts ? document.fonts.ready : Promise.resolve()).then(function () {
        html2pdf().set({ margin: [0.4, 0.4, 0.4, 0.4], filename: fileName, image: { type: 'jpeg', quality: 0.98 }, html2canvas: { scale: 2, useCORS: true, backgroundColor: '#ffffff' },
          jsPDF: { unit: 'in', format: 'letter', orientation: 'portrait' } }).from(document.querySelector('.sheet')).save().then(function () { done(true); }, function () { done(false); });
      });
    });
  })();
</script>
<?php endif; ?>
</body>
</html>
