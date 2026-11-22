<?php

declare(strict_types=1);

namespace App\Services;

/** Amounts in words for vouchers: "Six Thousand Riyals Only" and "ستة آلاف ريال سعودي فقط لا غير". */
final class AmountWords
{
    private const EN_ONES = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve',
        'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
    private const EN_TENS = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

    public static function english(float $amount): string
    {
        [$riyals, $halalas] = self::split($amount);
        $words = $riyals === 0 ? 'Zero' : self::en($riyals);
        $out = $words . ' Saudi Riyal' . ($riyals === 1 ? '' : 's');
        if ($halalas > 0) {
            $out .= ' and ' . self::en($halalas) . ' Halala' . ($halalas === 1 ? '' : 's');
        }
        return $out . ' Only';
    }

    public static function arabic(float $amount): string
    {
        [$riyals, $halalas] = self::split($amount);
        $out = ($riyals === 0 ? 'صفر' : self::ar($riyals)) . ' ريال سعودي';
        if ($halalas > 0) {
            $out .= ' و' . self::ar($halalas) . ' هللة';
        }
        return $out . ' فقط لا غير';
    }

    /** @return array{int,int} */
    private static function split(float $amount): array
    {
        $cents = (int) round(abs($amount) * 100);
        return [intdiv($cents, 100), $cents % 100];
    }

    private static function en(int $n): string
    {
        $parts = [];
        foreach ([1000000000 => 'Billion', 1000000 => 'Million', 1000 => 'Thousand'] as $size => $name) {
            if ($n >= $size) {
                $parts[] = self::enHundreds(intdiv($n, $size)) . ' ' . $name;
                $n %= $size;
            }
        }
        if ($n > 0) {
            $parts[] = self::enHundreds($n);
        }
        return implode(' ', $parts);
    }

    private static function enHundreds(int $n): string
    {
        $out = [];
        if ($n >= 100) {
            $out[] = self::EN_ONES[intdiv($n, 100)] . ' Hundred';
            $n %= 100;
        }
        if ($n >= 20) {
            $out[] = self::EN_TENS[intdiv($n, 10)] . ($n % 10 ? '-' . self::EN_ONES[$n % 10] : '');
        } elseif ($n > 0) {
            $out[] = self::EN_ONES[$n];
        }
        return implode(' ', $out);
    }

    // ---- Arabic ----
    private const AR_ONES = ['', 'واحد', 'اثنان', 'ثلاثة', 'أربعة', 'خمسة', 'ستة', 'سبعة', 'ثمانية', 'تسعة', 'عشرة',
        'أحد عشر', 'اثنا عشر', 'ثلاثة عشر', 'أربعة عشر', 'خمسة عشر', 'ستة عشر', 'سبعة عشر', 'ثمانية عشر', 'تسعة عشر'];
    private const AR_TENS = ['', '', 'عشرون', 'ثلاثون', 'أربعون', 'خمسون', 'ستون', 'سبعون', 'ثمانون', 'تسعون'];
    private const AR_HUNDREDS = ['', 'مائة', 'مائتان', 'ثلاثمائة', 'أربعمائة', 'خمسمائة', 'ستمائة', 'سبعمائة', 'ثمانمائة', 'تسعمائة'];

    private static function ar(int $n): string
    {
        $groups = [
            1000000000 => ['مليار', 'ملياران', 'مليارات'],
            1000000 => ['مليون', 'مليونان', 'ملايين'],
            1000 => ['ألف', 'ألفان', 'آلاف'],
        ];
        $parts = [];
        foreach ($groups as $size => [$one, $two, $plural]) {
            if ($n >= $size) {
                $c = intdiv($n, $size);
                $n %= $size;
                if ($c === 1) {
                    $parts[] = $one;
                } elseif ($c === 2) {
                    $parts[] = $two;
                } elseif ($c <= 10) {
                    $parts[] = self::arHundreds($c) . ' ' . $plural;
                } else {
                    $parts[] = self::arHundreds($c) . ' ' . $one;
                }
            }
        }
        if ($n > 0) {
            $parts[] = self::arHundreds($n);
        }
        return implode(' و', $parts);
    }

    private static function arHundreds(int $n): string
    {
        $out = [];
        if ($n >= 100) {
            $out[] = self::AR_HUNDREDS[intdiv($n, 100)];
            $n %= 100;
        }
        if ($n >= 20) {
            $out[] = ($n % 10 ? self::AR_ONES[$n % 10] . ' و' : '') . self::AR_TENS[intdiv($n, 10)];
        } elseif ($n > 0) {
            $out[] = self::AR_ONES[$n];
        }
        return implode(' و', $out);
    }
}
