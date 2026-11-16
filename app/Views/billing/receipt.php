<?php
/**
 * Receipt of a subscription payment (simplified tax invoice of the software seller, with a Phase 1 QR
 * when the seller's VAT number is set in .env).
 *
 * @var array $payment
 * @var array $organization
 * @var array $seller
 */

use App\Services\ZatcaQr;

$p = $payment;
$total = (float) $p['amount'];
$subtotal = round($total / 1.15, 2);
$vat = round($total - $subtotal, 2);
$buyer = trim((string) ($organization['company_name_en'] ?? '')) ?: (string) ($organization['signup_company_name'] ?? '');
$buyerAr = trim((string) ($organization['company_name_ar'] ?? ''));
$qr = $seller['vat'] !== '' ? ZatcaQr::encode([
    1 => $seller['name_ar'] ?: $seller['name_en'],
    2 => $seller['vat'],
    3 => gmdate('Y-m-d\TH:i:s\Z', strtotime((string) $p['paid_at'])),
    4 => number_format($total, 2, '.', ''),
    5 => number_format($vat, 2, '.', ''),
]) : null;
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e((string) $p['receipt_number']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;600;700&family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        @page { size: A4; margin: 14mm; }
        body { margin: 0; background: #eef0f4; font-family: Inter, "IBM Plex Sans Arabic", sans-serif; color: #1f2430; font-size: 13px; }
        .sheet { width: 760px; margin: 24px auto; background: #fff; padding: 36px 40px; box-shadow: 0 2px 12px rgba(16,24,40,.1); }
        .ar { font-family: "IBM Plex Sans Arabic", Tahoma, sans-serif; direction: rtl; }
        .head { display: flex; justify-content: space-between; gap: 20px; border-bottom: 2px solid #d0d5dd; padding-bottom: 14px; }
        .head strong { display: block; font-size: 17px; }
        .head small { display: block; color: #475467; line-height: 1.6; }
        h1 { text-align: center; font-size: 21px; margin: 20px 0; }
        table { width: 100%; border-collapse: collapse; }
        .info td { border: 1px solid #d0d5dd; padding: 6px 10px; }
        .info td:first-child { width: 28%; font-weight: 600; }
        .lines { margin-top: 18px; }
        .lines th, .lines td { border-bottom: 1px solid #eaecf0; padding: 8px 10px; text-align: left; }
        .lines th { background: #f5f6f8; }
        .r { text-align: right !important; }
        .bottom { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 18px; gap: 20px; }
        .totals { width: 55%; }
        .totals td { padding: 5px 10px; }
        .totals td:last-child { text-align: right; font-weight: 600; }
        .totals .t td { border-top: 1px solid #1f2430; font-weight: 700; font-size: 15px; }
        .qr { width: 120px; height: 120px; image-rendering: pixelated; }
        .paid { display: inline-block; margin-top: 18px; padding: 6px 14px; border-radius: 999px; background: #dcfae6; color: #067647; font-weight: 700; }
        .bar { text-align: center; padding: 12px; }
        .bar button { padding: 9px 18px; border: 0; border-radius: 8px; background: #4f46e5; color: #fff; font: inherit; font-weight: 600; cursor: pointer; }
        @media print { body { background: #fff; } .sheet { margin: 0; box-shadow: none; width: auto; } .bar { display: none; } }
    </style>
</head>
<body>
<div class="bar"><button type="button" onclick="window.print()">Print / Save as PDF</button></div>
<div class="sheet">
    <div class="head">
        <div>
            <strong><?= e($seller['name_en']) ?></strong>
            <small><?= e($seller['address']) ?></small>
            <?php if ($seller['vat'] !== ''): ?><small>VAT number <?= e($seller['vat']) ?></small><?php endif; ?>
            <?php if ($seller['cr'] !== ''): ?><small>CR <?= e($seller['cr']) ?></small><?php endif; ?>
        </div>
        <div class="ar" style="text-align:right">
            <strong><?= e($seller['name_ar']) ?></strong>
            <small><?= e($seller['email']) ?></small>
        </div>
    </div>
    <h1>Simplified Tax Invoice · Payment Receipt <span class="ar">فاتورة ضريبية مبسطة · إيصال دفع</span></h1>
    <table class="info">
        <tr><td>Receipt number</td><td><?= e((string) $p['receipt_number']) ?></td></tr>
        <tr><td>Date</td><td><?= e((string) $p['paid_at']) ?></td></tr>
        <tr><td>Customer</td><td><?= e($buyer) ?><?= $buyerAr !== '' ? ' · <span class="ar">' . e($buyerAr) . '</span>' : '' ?></td></tr>
        <?php if (!empty($organization['vat_number'])): ?><tr><td>Customer VAT</td><td><?= e((string) $organization['vat_number']) ?></td></tr><?php endif; ?>
        <tr><td>Paid by</td><td><?= e(strtoupper((string) ($p['card_brand'] ?? 'card'))) ?><?= $p['card_last4'] ? ' •••• ' . e((string) $p['card_last4']) : '' ?> · Moyasar <?= e((string) $p['provider_payment_id']) ?></td></tr>
    </table>
    <table class="lines">
        <thead><tr><th>Description</th><th>Period</th><th class="r">Amount (SAR)</th></tr></thead>
        <tbody><tr><td>Namaa subscription · <?= e((string) $p['name_en']) ?> plan (<?= e((string) $p['period']) ?>)</td><td><?= e((string) $p['period_start']) ?> → <?= e((string) $p['period_end']) ?></td><td class="r"><?= e(number_format($subtotal, 2)) ?></td></tr></tbody>
    </table>
    <div class="bottom">
        <div><?php if ($qr): ?><img class="qr" alt="QR" data-qr="<?= e($qr) ?>"><?php endif; ?></div>
        <table class="totals">
            <tr><td>Subtotal <span class="ar">المجموع الفرعي</span></td><td>SAR <?= e(number_format($subtotal, 2)) ?></td></tr>
            <tr><td>VAT 15% <span class="ar">ضريبة القيمة المضافة</span></td><td>SAR <?= e(number_format($vat, 2)) ?></td></tr>
            <tr class="t"><td>Total <span class="ar">الإجمالي</span></td><td>SAR <?= e(number_format($total, 2)) ?></td></tr>
        </table>
    </div>
    <span class="paid">PAID · مدفوع</span>
</div>
<?php if ($qr): ?>
<script src="<?= e(asset('vendor/qrcode.js')) ?>"></script>
<script src="<?= e(asset('js/qr-render.js')) ?>"></script>
<script>
  (function () {
    var img = document.querySelector('[data-qr]');
    if (!img) return;
    var box = document.createElement('div');
    img.replaceWith(box);
    window.renderZatcaQr(box, img.getAttribute('data-qr'), 140);
  })();
</script>
<?php endif; ?>
</body>
</html>
