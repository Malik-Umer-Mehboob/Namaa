<?php
/**
 * Contract paper, laid out like the company's contract template:
 * letterhead, Ref# / Name, contract title, the dates table (Gregorian and Hijri),
 * first party (this company) and second party (the customer), the contract text,
 * and both parties at the bottom with the company stamp.
 *
 * @var array $organization
 * @var array $contract
 * @var bool  $embed
 * @var bool  $autoPrint
 */

use App\Core\ContractHtml;
use App\Models\Contract;

$org = $organization;
$c = $contract;
$names = org_name_lines($org);
$firstParty = $names['ar'] !== '' ? $names['ar'] : $names['en'];
$hasLogo = !empty($org['logo_path']);
// The contract's own stamp (Settings → Organization → Contract stamp).
$stampUrl = !empty($org['contract_stamp_path']) ? media_url('contract-stamp') : null;
$pdfMode = !empty($pdfMode);
if ($pdfMode) {
    $embed = false;
}
$addrEn = trim(implode(', ', array_filter([(string) ($org['building_number'] ?? ''), (string) ($org['street_address'] ?? ''), (string) ($org['district'] ?? ''), (string) ($org['city'] ?? ''), (string) ($org['postal_code'] ?? '')])));
// Arabic names of the district and city when given (Settings → Organization), else the English ones.
$addrAr = trim(implode('، ', array_filter([(string) (($org['district_ar'] ?? '') ?: ($org['district'] ?? '')), (string) (($org['city_ar'] ?? '') ?: ($org['city'] ?? ''))])));
$slash = static fn (?string $d): string => $d ? str_replace('-', '/', $d) : '';
$region = Contract::REGIONS[(string) ($c['region'] ?? '')] ?? null;
$body = ContractHtml::sanitize((string) $c['content_html']);
?><!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($c['contract_number']) ?> · <?= e($c['customer_name']) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* No page margin: the browser then prints no date/title/URL header or footer; spacing comes from .page. */
        @page { size: A4; margin: 0; }
        * { box-sizing: border-box; }
        :root { --accent: #c0392b; --ink: #1f2430; --line: #9aa1ad; }
        body { margin: 0; background: <?= ($embed || $pdfMode) ? '#fff' : '#eef0f4' ?>; color: var(--ink); font-family: Inter, "IBM Plex Sans Arabic", Tahoma, sans-serif; font-size: 12px; }
        .page { width: <?= $embed ? '100%' : '794px' ?>; min-height: <?= $embed ? '0' : '1123px' ?>; margin: <?= ($embed || $pdfMode) ? '0' : '24px auto' ?>;
                padding: <?= $embed ? '20px 24px 24px' : ($pdfMode ? '34px 42px 34px' : '26px 34px 28px') ?>; background: #fff; display: flex; flex-direction: column;
                <?= ($embed || $pdfMode) ? '' : 'box-shadow: 0 2px 12px rgba(16,24,40,.12);' ?>
                <?= $pdfMode ? 'height: 1123px; overflow: hidden;' : '' ?> }
        .page-inner { display: flex; flex-direction: column; flex: 1 0 auto; min-height: 100%; }
        .ar { direction: rtl; text-align: right; font-family: "IBM Plex Sans Arabic", Tahoma, sans-serif; }

        /* Letterhead */
        .head { display: grid; grid-template-columns: 1fr 110px 1fr; gap: 14px; align-items: center; }
        .head .en { text-align: center; }
        .head .en strong { display: block; color: var(--accent); font-size: 19px; font-weight: 700; line-height: 1.2; }
        .head .ar strong { display: block; color: var(--accent); font-size: 19px; font-weight: 700; line-height: 1.3; text-align: center; }
        .head small { display: block; color: #344054; font-size: 10.5px; line-height: 1.45; text-align: center; }
        .head .ids { color: var(--accent); font-weight: 600; }
        .logo { display: block; width: 84px; height: 84px; margin: 0 auto; object-fit: contain; }
        .rule { height: 5px; margin: 8px 0 8px; background: linear-gradient(90deg, var(--accent), #e67e22 60%, var(--accent)); border-radius: 2px; }

        /* Ref / Name / title */
        /* Ref# left, title exactly in the middle, salesman's full name right. */
        .refbar { display: grid; grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr); align-items: center; gap: 14px; margin-bottom: 6px; }
        .refbar .title { text-align: center; white-space: nowrap; }
        .ref { font-size: 12px; font-weight: 700; white-space: nowrap; }
        .ref.right { text-align: right; white-space: normal; overflow-wrap: anywhere; }
        .ref span { color: var(--accent); }
        .title { color: var(--accent); font-size: 16px; font-weight: 700; text-decoration: underline; text-underline-offset: 5px; font-family: "IBM Plex Sans Arabic", Tahoma, sans-serif; }

        /* Dates + parties table */
        table.meta { width: 100%; border-collapse: collapse; direction: rtl; margin-bottom: 10px; font-family: "IBM Plex Sans Arabic", Tahoma, sans-serif; }
        table.meta td { border: 1px solid var(--line); padding: 4px 9px; font-size: 12px; vertical-align: middle; }
        table.meta td.k { width: 20%; font-weight: 500; white-space: nowrap; line-height: 1.5; }
        table.meta td.t { line-height: 1.5; }
        table.meta td.v { width: 30%; }
        table.meta td.v { width: 33%; text-align: left; direction: ltr; font-weight: 700; font-size: 12.5px; }
        table.meta td.t { text-align: right; direction: rtl; font-weight: 500; }
        table.meta td.party-k { font-weight: 700; }
        table.meta td.party-v { font-size: 13px; }
        table.meta td.party-v.first { color: var(--accent); font-weight: 700; font-size: 13.5px; }

        /* Contract text */
        .body { direction: rtl; text-align: right; font-family: "IBM Plex Sans Arabic", Tahoma, sans-serif; font-size: 12px; line-height: 1.6; }
        .body p { margin: 0 0 5px; }
        .body h1 { font-size: 16px; } .body h2 { font-size: 14.5px; } .body h3, .body h4 { font-size: 13px; }
        .body h1, .body h2, .body h3, .body h4 { margin: 8px 0 4px; text-align: inherit; }
        .body ul, .body ol { margin: 2px 0 6px; padding-right: 22px; padding-left: 0; }
        .body li { margin: 0 0 1px; }
        .body table { border-collapse: collapse; } .body td, .body th { border: 1px solid var(--line); padding: 5px 8px; }

        /* Both parties */
        .parties { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-top: 16px; direction: rtl; font-family: "IBM Plex Sans Arabic", Tahoma, sans-serif; text-align: center; }
        .parties h3 { margin: 0 0 4px; font-size: 13px; }
        .parties .name { font-size: 12.5px; }
        .parties .first .name { color: var(--accent); }
        .parties .sign { height: 92px; display: flex; align-items: center; justify-content: center; }
        .parties .sign img { max-height: 92px; max-width: 140px; object-fit: contain; }
        .parties .sign-line { width: 70%; margin: 0 auto; border-top: 1px dashed #98a2b3; padding-top: 4px; color: #98a2b3; font-size: 11px; }

        .foot { margin-top: auto; padding-top: 10px; }
        .foot .bar { padding: 5px 12px; background: var(--accent); color: #fff; font-size: 10.5px; display: flex; justify-content: space-between; gap: 10px; border-radius: 2px; }

        .toolbar { position: sticky; top: 0; z-index: 2; display: flex; justify-content: center; gap: 10px; padding: 10px; background: #fff; border-bottom: 1px solid #e4e7ec; }
        .toolbar button, .toolbar a { padding: 8px 16px; border-radius: 6px; border: 1px solid #d0d5dd; background: #fff; color: #344054; font: inherit; font-size: 14px; text-decoration: none; cursor: pointer; }
        .toolbar button { background: #4f46e5; border-color: #4f46e5; color: #fff; }
        .pdf-w { text-decoration: inherit; }
        .ref-ar { font-family: "IBM Plex Sans Arabic", Tahoma, sans-serif; }
        .refbar .ref:first-child { direction: rtl; text-align: left; }
        /* Template 2 */
        .t2-titlebar { display: grid; grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr); align-items: center; gap: 12px; margin: 4px 0 8px; direction: rtl; }
        .t2-title { font-family: "IBM Plex Sans Arabic", Tahoma, sans-serif; font-size: 16px; font-weight: 700; text-align: center; display: flex; direction: ltr; justify-content: center; gap: 2px; }
        .t2-br { unicode-bidi: isolate; direction: ltr; }
        .t2-no { justify-self: end; order: 3; direction: rtl; border: 1.5px solid var(--ink); padding: 3px 10px; font-size: 12px; font-family: "IBM Plex Sans Arabic", Tahoma, sans-serif; }
        .t2-no strong { direction: ltr; unicode-bidi: isolate; }
        .t2-name { order: 1; justify-self: start; direction: ltr; text-align: left; font-size: 12px; font-weight: 700; }
        .t2-name span { color: var(--accent); }
        .t2-titlebar .t2-title { order: 2; }
        .t2-line { margin: 4px 0; font-size: 12.5px; line-height: 1.7; }
        .t2-line.ar { direction: rtl; text-align: right; font-family: "IBM Plex Sans Arabic", Tahoma, sans-serif; font-weight: 600; }
        .t2-line.en { direction: ltr; text-align: left; color: #475467; font-size: 11.5px; }
        .t2-parties { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin: 8px 0; direction: rtl; }
        table.t2-party { width: 100%; border-collapse: collapse; font-family: "IBM Plex Sans Arabic", Tahoma, sans-serif; font-size: 12px; }
        table.t2-party caption { text-align: right; font-weight: 700; font-size: 13px; padding-bottom: 4px; }
        table.t2-party caption .first { color: var(--accent); }
        table.t2-party th, table.t2-party td { border: 1px solid var(--line); padding: 4px 8px; }
        table.t2-party th { width: 28%; text-align: right; background: #f5f6f8; font-weight: 600; white-space: nowrap; }
        table.t2-party td { text-align: center; font-weight: 600; }
        .t2-period { margin-top: 8px; }
        .pdf-mark { display: inline-block; min-width: 18px; margin-left: 6px; font-weight: 600; }
        @media print {
            body { background: #fff; } .toolbar { display: none; }
            .page { margin: 0; width: 210mm; height: 297mm; min-height: 0; padding: 9mm 11mm 9mm; box-shadow: none; overflow: hidden; }
            .head strong, .ids, .title, .party-v.first, .parties .first .name, .ref span { color: var(--accent) !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .rule, .foot .bar, .cf-row2, .cf-note-box div { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
            /* Footer (Settings → Contract footer) */
        .cfoot { margin-top: auto; padding-top: 8px; }
        .cf-row1 { display: grid; grid-template-columns: 1.4fr 0.8fr 1.3fr auto; gap: 10px; align-items: center; padding: 8px 0; border-top: 1.5px solid #c5d0dd; }
        .cf-bank { font-size: 8.5px; line-height: 1.55; color: #1f2937; text-align: left; }
        .cf-bank b { color: #4338ca; font-weight: 700; }
        .cf-banklogo { text-align: center; }
        .cf-banklogo img { max-height: 34px; max-width: 110px; object-fit: contain; }
        .cf-note-box div { font-size: 8.5px; line-height: 1.5; color: #4338ca; border: 1px dashed #a5b4fc; border-radius: 6px; padding: 5px 8px; text-align: center; }
        .cf-qr img, .cf-qr [data-cf-qr] img { width: 62px; height: 62px; display: block; image-rendering: pixelated; }
        .cf-row2 { display: flex; justify-content: space-between; gap: 10px; align-items: center; padding: 5px 10px; border-radius: 6px; background: #eef0ff; color: #312e81; font-size: 8.5px; }
        .cf-row2 .cf-no { font-weight: 700; }
</style>
</head>
<body>
<?php if (!$embed && !$pdfMode): ?>
    <div class="toolbar"><a href="<?= e(url('/contracts/papers?open=' . (int) $c['id'])) ?>">← Back</a><button type="button" onclick="window.print()">Print / Save as PDF</button></div>
<?php endif; ?>
<div class="page">
<div class="page-inner">
    <header class="head">
        <div class="en">
            <?php if ($names['en'] !== ''): ?><strong><?= e($names['en']) ?></strong><?php endif; ?>
            <?php if ($addrEn !== ''): ?><small><?= e($addrEn) ?></small><?php endif; ?>
            <small class="ids"><?= !empty($org['crn']) ? 'C.R. ' . e((string) $org['crn']) : '' ?><?= !empty($org['vat_number']) ? '&nbsp; VAT NO. ' . e((string) $org['vat_number']) : '' ?></small>
        </div>
        <div><?php if ($hasLogo): ?><img class="logo" src="<?= e(media_url('logo')) ?>" alt=""><?php endif; ?></div>
        <div class="ar">
            <?php if ($names['ar'] !== ''): ?><strong><?= e($names['ar']) ?></strong><?php endif; ?>
            <?php if ($addrAr !== ''): ?><small><?= e($addrAr) ?></small><?php endif; ?>
            <small class="ids"><?= !empty($org['vat_number']) ? 'الرقم الضريبي: ' . e((string) $org['vat_number']) : '' ?><?= !empty($org['crn']) ? '&nbsp; س.ت: ' . e((string) $org['crn']) : '' ?></small>
        </div>
    </header>
    <div class="rule" aria-hidden="true"></div>

<?php if ((int) ($c['template'] ?? 1) === 2): ?>
    <?php
    // ---------- Template 2 ----------
    $joinAddr = static function (?string $city, ?string $street, ?string $district): string {
        return implode(' - ', array_filter([trim((string) $city), trim((string) $street), trim((string) $district) !== '' ? 'حي ' . trim((string) $district) : ''], static fn ($v) => $v !== ''));
    };
    $aAddress = $joinAddr(($org['city_ar'] ?? '') ?: ($org['city'] ?? ''), ($org['address_ar'] ?? '') ?: ($org['street_address'] ?? ''), ($org['district_ar'] ?? '') ?: ($org['district'] ?? ''));
    $bAddress = $joinAddr($c['city'] ?? '', $c['street'] ?? '', $c['district'] ?? '');
    $type = trim((string) ($c['contract_type'] ?? ''));
    $en = (int) ($c['show_english'] ?? 1) === 1;
    $yearsT2 = (int) ($c['duration_years'] ?? 0);
    $durationAr = Contract::durationArabic($yearsT2);
    $durationEn = $yearsT2 > 0 ? $yearsT2 . ' year' . ($yearsT2 > 1 ? 's' : '') : '';
    ?>
    <div class="t2-titlebar">
        <div class="t2-no"><span>رقم العقد</span> - <strong><?= e($c['contract_number']) ?></strong></div>
        <div class="t2-title"><span class="t2-br">((</span><span dir="rtl"><?= e((string) $c['content_title']) ?></span><span class="t2-br">))</span></div>
        <div class="t2-name ref-ar"><?php if (!empty($c['salesman_name'])): ?>المندوب: <span dir="auto"><?= e((string) $c['salesman_name']) ?></span><?php endif; ?></div>
    </div>

    <p class="t2-line ar">أنه في يوم <b><?= e($slash((string) $c['start_date'])) ?></b> الموافق <b><?= e((string) ($c['start_hijri'] ?? '')) ?></b> تم بعون الله الاتفاق بين كل من:</p>
    <?php if ($en): ?><p class="t2-line en">On <b><?= e($slash((string) $c['start_date'])) ?></b> (<?= e((string) ($c['start_hijri'] ?? '')) ?> AH), by the grace of God, an agreement was made between:</p><?php endif; ?>

    <div class="t2-parties">
        <table class="t2-party">
            <caption>طرف أول ... <span class="first"><?= e($firstParty) ?></span></caption>
            <tr><th>عنوان</th><td dir="auto"><?= e($aAddress) ?></td></tr>
            <tr><th>سجل تجاري</th><td><?= e((string) ($org['crn'] ?? '')) ?></td></tr>
            <tr><th>هاتف جوال</th><td dir="ltr"><?= e((string) ($c['first_party_mobile'] ?? '')) ?></td></tr>
        </table>
        <table class="t2-party">
            <caption>طرف ثاني ... <span dir="auto"><?= e((string) $c['customer_name']) ?></span></caption>
            <tr><th>عنوان</th><td dir="auto"><?= e($bAddress) ?></td></tr>
            <tr><th>سجل تجاري</th><td><?= e((string) ($c['second_party_cr'] ?? '')) ?></td></tr>
            <tr><th>هاتف جوال</th><td dir="ltr"><?= e((string) ($c['contact_phone'] ?? '')) ?></td></tr>
        </table>
    </div>

    <p class="t2-line ar">اتفق الطرفان وهما بكامل الأهلية المعتبرة نظاماً على أن يقوم الطرف الأول بصيانة <b><?= e($type !== '' ? $type : 'الأنظمة المتفق عليها') ?></b> التابع للطرف الثاني والمكونة من: -</p>
    <?php if ($en): ?><p class="t2-line en">Both parties, being fully competent, agreed that the first party shall maintain the <b dir="auto"><?= e($type !== '' ? $type : 'agreed systems') ?></b> of the second party, consisting of:</p><?php endif; ?>
<?php else: ?>
    <div class="refbar">
        <div class="ref ref-ar">رقم المرجع: <span><?= e($c['contract_number']) ?></span></div>
        <div class="title"><?= e((string) $c['content_title']) ?></div>
        <?php $personName = trim((string) ($c['salesman_name'] ?? '')); // the salesman chosen in the contract form ?>
        <div class="ref right ref-ar"><?php if ($personName !== ''): ?>المندوب: <span dir="auto"><?= e($personName) ?></span><?php endif; ?></div>
    </div>

    <table class="meta">
        <tr>
            <td class="k">تاريخ البدء</td>
            <td class="v"><?= e($slash((string) $c['start_date'])) ?></td>
            <td class="k">تاريخ انتهاء الصلاحية</td>
            <td class="v"><?= e($slash((string) $c['end_date'])) ?></td>
        </tr>
        <tr>
            <td class="k">تاريخ البدء</td>
            <td class="v"><?= e((string) ($c['start_hijri'] ?? '')) ?></td>
            <td class="k">تاريخ انتهاء الصلاحية</td>
            <td class="v"><?= e((string) ($c['end_hijri'] ?? '')) ?></td>
        </tr>
        <tr>
            <td class="party-v first" colspan="3"><?= e($firstParty) ?></td>
            <td class="k party-k">الطرف الأول</td>
        </tr>
        <tr>
            <td class="party-v" colspan="3" dir="auto"><?= e((string) $c['customer_name']) ?></td>
            <td class="k party-k">الطرف الثاني</td>
        </tr>
        <?php
        // Every item in its own box: region | duration, neighbourhood | street, then contract type.
        $regionText = $region ? $region[1] . ' - ' . $region[0] : '';
        $years = (int) ($c['duration_years'] ?? 0);
        $durationText = Contract::durationArabic($years);
        ?>
        <tr>
            <td class="k">المنطقة</td>
            <td class="v t" dir="auto"><?= e($regionText) ?></td>
            <td class="k">المدة</td>
            <td class="v t"><?= e($durationText) ?></td>
        </tr>
        <tr>
            <td class="k">الحي</td>
            <td class="v t" dir="auto"><?= e((string) ($c['district'] ?? '')) ?></td>
            <td class="k">الشارع</td>
            <td class="v t" dir="auto"><?= e((string) ($c['street'] ?? '')) ?></td>
        </tr>
        <tr>
            <td class="k">المدينة</td>
            <td class="v t" dir="auto"><?= e((string) ($c['city'] ?? '')) ?></td>
            <td class="k">نوع العقد</td>
            <td class="v t" dir="auto"><?= e((string) ($c['contract_type'] ?? '')) ?></td>
        </tr>
    </table>
<?php endif; ?>

    <div class="body"><?= $body ?></div>
    <?php if ((int) ($c['template'] ?? 1) === 2): ?>
        <p class="t2-line ar t2-period">مدة هذا العقد <?= e($durationAr) ?> تبدأ من تاريخ – <b><?= e((string) ($c['start_hijri'] ?? '')) ?> هـ</b> (<?= e($slash((string) $c['start_date'])) ?>) وتنتهي بتاريخ – <b><?= e((string) ($c['end_hijri'] ?? '')) ?> هـ</b> (<?= e($slash((string) $c['end_date'])) ?>)</p>
        <?php if ($en): ?><p class="t2-line en">This contract runs for <?= e($durationEn ?: 'the agreed period') ?>, from <b><?= e($slash((string) $c['start_date'])) ?></b> (<?= e((string) ($c['start_hijri'] ?? '')) ?> AH) to <b><?= e($slash((string) $c['end_date'])) ?></b> (<?= e((string) ($c['end_hijri'] ?? '')) ?> AH).</p><?php endif; ?>
    <?php endif; ?>

    <div class="parties">
        <div class="first">
            <h3>الطرف الأول</h3>
            <div class="name"><?= e($firstParty) ?></div>
            <div class="sign"><?php if ($stampUrl): ?><img src="<?= e($stampUrl) ?>" alt="Company stamp"><?php endif; ?></div>
        </div>
        <div class="second">
            <h3>الطرف الثاني</h3>
            <div class="name" dir="auto"><?= e((string) $c['customer_name']) ?></div>
            <div class="sign"></div>
            <div class="sign-line">التوقيع</div>
        </div>
    </div>

    <?php
    // Footer row 1: bank details · bank logo · note · QR (uploaded, or the Encoders Den website by default).
    // Footer row 2: address, up to two phones, email and website.
    $fBank = array_filter([
        'Beneficiary Name' => trim((string) ($org['footer_beneficiary'] ?? '')),
        'Bank' => trim((string) ($org['footer_bank_name'] ?? '')),
        'Account Number' => trim((string) ($org['footer_account_no'] ?? '')),
        'IBAN' => trim((string) ($org['footer_iban'] ?? '')),
    ], static fn ($x) => $x !== '');
    $fNote = trim((string) ($org['footer_note'] ?? ''));
    $fQrDefault = (string) (\App\Core\Env::get('FOOTER_DEFAULT_QR_URL', 'https://encodersden.com') ?: 'https://encodersden.com');
    $fPhones = array_values(array_filter([trim((string) ($org['contact_phone'] ?? '')), trim((string) ($org['footer_phone2'] ?? ''))]));
    $fEmail = trim((string) ($org['contact_email'] ?? ''));
    $fWeb = trim((string) ($org['footer_website'] ?? ''));
    $fAddr = $addrAr !== '' ? $addrAr : trim((string) ($org['city'] ?? ''));
    ?>
    <footer class="foot cfoot">
        <div class="cf-row1">
            <div class="cf-bank" dir="ltr">
                <?php foreach ($fBank as $k => $val): ?><div><b><?= e($k) ?>:</b> <span dir="auto"><?= e($val) ?></span></div><?php endforeach; ?>
            </div>
            <div class="cf-banklogo"><?php if (!empty($org['bank_logo_path'])): ?><img src="<?= e(media_url('bank-logo')) ?>" alt=""><?php endif; ?></div>
            <div class="cf-note-box"><?php if ($fNote !== ''): ?><div dir="auto"><?= e($fNote) ?></div><?php endif; ?></div>
            <div class="cf-qr">
                <?php if (!empty($org['footer_qr_path'])): ?>
                    <img src="<?= e(media_url('footer-qr')) ?>" alt="QR">
                <?php else: ?>
                    <div data-cf-qr="<?= e($fQrDefault) ?>"></div>
                <?php endif; ?>
            </div>
        </div>
        <div class="cf-row2 ref-ar">
            <span><?= e($fAddr) ?><?php foreach ($fPhones as $i => $ph): ?> · <?= $i === 0 ? 'Mob' : 'Office' ?>: <span dir="ltr"><?= e($ph) ?></span><?php endforeach; ?></span>
            <span dir="ltr"><?= $fEmail !== '' ? '✉ ' . e($fEmail) : '' ?><?= ($fEmail !== '' && $fWeb !== '') ? ' · ' : '' ?><?= $fWeb !== '' ? '🌐 ' . e(preg_replace('#^https?://#i', '', $fWeb)) : '' ?></span>
            <span class="cf-no"><?= e($c['contract_number']) ?></span>
        </div>
    </footer>
    <?php if (empty($org['footer_qr_path'])): ?>
    <script src="<?= e(asset('vendor/qrcode.js')) ?>"></script>
    <script>
      // Default footer QR: the Encoders Den website (until the company uploads its own QR).
      (function () {
        var box = document.querySelector('[data-cf-qr]');
        if (!box || typeof qrcode !== 'function') return;
        var q = qrcode(0, 'M'); q.addData(box.getAttribute('data-cf-qr')); q.make();
        box.innerHTML = q.createImgTag(3, 6);
      })();
    </script>
    <?php endif; ?>
</div>
</div>
<script>
  // Keep the contract on one A4 page: if the text is long, shrink the page a little before printing.
  (function () {
    const fit = () => {
      const page = document.querySelector('.page');
      const inner = document.querySelector('.page-inner');
      if (!page || !inner) return;
      inner.style.transform = ''; inner.style.width = ''; inner.style.minHeight = '0';
      const need = inner.scrollHeight;            // natural height of the contract
      inner.style.minHeight = '';
      const avail = 1123 - 2 * 34;                // printable A4 height in CSS px (9mm padding top and bottom)
      if (need > avail) {
        // Shrink the content only (not the paper): same text, smaller, still on one page.
        const z = Math.max(0.55, avail / need);
        inner.style.transformOrigin = 'top left';
        inner.style.transform = `scale(${z.toFixed(3)})`;
        inner.style.width = (100 / z) + '%';
        inner.style.minHeight = (100 / z) + '%';
      }
    };
    window.fitContractPage = fit;
    window.addEventListener('beforeprint', fit);
    window.addEventListener('afterprint', () => { const i = document.querySelector('.page-inner'); if (i) { i.style.transform = ''; i.style.width = ''; i.style.minHeight = ''; } });
    <?php if (!empty($autoPrint)): ?>window.addEventListener('load', () => setTimeout(() => { fit(); window.print(); }, 300));<?php endif; ?>
  })();
</script>
<?php if ($pdfMode): ?>
<script src="<?= e(asset('vendor/html2pdf.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('js/pdf-text-fix.js')) ?>"></script>
<script>
  // "Download": builds the one-page PDF from this page, saves it, and tells the list page it is done.
  (function () {
    var fileName = <?= json_encode((string) $c['contract_number'] . '.pdf') ?>;
    function done(ok) {
      try { window.parent.postMessage({ type: 'pdf-done', ok: ok, file: fileName }, window.location.origin); } catch (e) {}
    }
    // html2canvas loses the spaces between Arabic words; drawing every word in its own <span> keeps them.
    function keepArabicSpaces(root) {
      var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
      var nodes = [];
      while (walker.nextNode()) { nodes.push(walker.currentNode); }
      nodes.forEach(function (n) {
        if (!/[\u0600-\u06FF]/.test(n.nodeValue) || !/\s/.test(n.nodeValue.trim())) return;
        var frag = document.createDocumentFragment();
        // Spaces and punctuation get their own pieces too, so the browser places them (right-to-left) for us.
        n.nodeValue.split(/(\s+|[.:،؛!?])/).forEach(function (part) {
          if (part === '') return;
          if (/^\s+$/.test(part)) { frag.appendChild(document.createTextNode(part)); return; }
          var span = document.createElement('span');
          span.className = 'pdf-w';
          span.textContent = part;
          frag.appendChild(span);
        });
        n.parentNode.replaceChild(frag, n);
      });
    }
    // html2canvas draws list numbers on the left; write them as text at the start (right side) instead.
    function rightListMarkers(root) {
      root.querySelectorAll('.body ol, .body ul').forEach(function (list) {
        var ordered = list.tagName === 'OL';
        var n = parseInt(list.getAttribute('start') || '1', 10);
        list.style.listStyle = 'none';
        list.style.paddingRight = '0';
        list.style.paddingLeft = '0';
        Array.prototype.forEach.call(list.children, function (li) {
          if (li.tagName !== 'LI') return;
          var mark = document.createElement('span');
          mark.className = 'pdf-mark';
          mark.textContent = ordered ? (n++) + '. ' : '• ';
          li.insertBefore(mark, li.firstChild);
        });
      });
    }
    function run() {
      rightListMarkers(document.querySelector('.page'));
      window.pdfKeepSpaces ? window.pdfKeepSpaces(document.querySelector('.page')) : keepArabicSpaces(document.querySelector('.page'));
      window.fitContractPage && window.fitContractPage();
      html2pdf().set({
        margin: 0,
        filename: fileName,
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2, useCORS: true, backgroundColor: '#ffffff' },
        jsPDF: { unit: 'px', format: [794, 1123], orientation: 'portrait', hotfixes: ['px_scaling'] },
        pagebreak: { mode: [] }
      }).from(document.querySelector('.page')).save().then(function () { done(true); }, function () { done(false); });
    }
    window.addEventListener('load', function () {
      (document.fonts ? document.fonts.ready : Promise.resolve()).then(run, run);
    });
  })();
</script>
<?php endif; ?>
</body>
</html>
