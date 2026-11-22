<?php
/**
 * Document header in Wafeq's layout: English details 40% · logo 20% · Arabic details 40%.
 * Used by invoices, credit / debit notes and quotations.
 *
 * @var array $org
 * @var array $names         ['en' => …, 'ar' => …]
 * @var array $countries     code => English name
 * @var array $countryAr     code => Arabic name
 */
$hEn = static fn ($v): string => trim((string) $v);
$hasVatH = (int) ($org['vat_registered'] ?? 0) === 1 && !empty($org['vat_number']);
$countryEnH = $countries[$org['country_code'] ?? 'SA'] ?? 'Kingdom of Saudi Arabia';
$countryArH = $countryAr[$org['country_code'] ?? 'SA'] ?? 'المملكة العربية السعودية';
$addrEnH = implode(', ', array_filter([$hEn($org['building_number'] ?? ''), $hEn($org['street_address'] ?? ''), $hEn($org['district'] ?? ''),
    $hEn($org['city'] ?? ''), $hEn($org['postal_code'] ?? ''), $countryEnH], static fn ($v) => $v !== ''));
// Arabic address: Arabic street when given, the rest as entered (numbers stay as they are).
$addrArH = implode('، ', array_filter([$hEn($org['building_number'] ?? ''), $hEn($org['address_ar'] ?? '') ?: $hEn($org['street_address'] ?? ''),
    $hEn($org['district_ar'] ?? '') ?: $hEn($org['district'] ?? ''), $hEn($org['city_ar'] ?? '') ?: $hEn($org['city'] ?? ''), $hEn($org['postal_code'] ?? ''), $countryArH], static fn ($v) => $v !== ''));
$emailH = $hEn($org['contact_email'] ?? '');
$phoneH = $hEn($org['contact_phone'] ?? '');
?>
<header class="doc-head">
    <div class="head-en">
        <?php if ($names['en'] !== ''): ?><div class="co-name"><?= e($names['en']) ?></div><?php endif; ?>
        <div class="co-meta">
            <?php if ($addrEnH !== ''): ?><div><?= e($addrEnH) ?></div><?php endif; ?>
            <?php if ($emailH !== ''): ?><div><?= e($emailH) ?></div><?php endif; ?>
            <?php if ($phoneH !== ''): ?><div><?= e($phoneH) ?></div><?php endif; ?>
            <?php if ($hasVatH): ?><div>VAT number <?= e($org['vat_number']) ?></div><?php endif; ?>
            <?php if (!empty($org['crn'])): ?><div>CR Number <?= e($org['crn']) ?></div><?php endif; ?>
        </div>
    </div>
    <div class="head-logo">
        <?php if (!empty($org['logo_path'])): ?><img class="doc-logo" src="<?= e(media_url('logo')) ?>" alt=""><?php endif; ?>
    </div>
    <div class="head-ar ar" dir="rtl">
        <?php if ($names['ar'] !== ''): ?><div class="co-name"><?= e($names['ar']) ?></div><?php endif; ?>
        <div class="co-meta">
            <?php if ($addrArH !== ''): ?><div><?= e($addrArH) ?></div><?php endif; ?>
            <?php if ($emailH !== ''): ?><div dir="ltr" class="ltr-r"><?= e($emailH) ?></div><?php endif; ?>
            <?php if ($phoneH !== ''): ?><div dir="ltr" class="ltr-r"><?= e($phoneH) ?></div><?php endif; ?>
            <?php if ($hasVatH): ?><div>رقم التسجيل الضريبي <?= e($org['vat_number']) ?></div><?php endif; ?>
            <?php if (!empty($org['crn'])): ?><div>رقم السجل التجاري <?= e($org['crn']) ?></div><?php endif; ?>
        </div>
    </div>
</header>
