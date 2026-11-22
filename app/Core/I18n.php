<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Arabic interface. The pages are written in English; when the user picks Arabic, the finished HTML
 * is translated (text between tags and placeholder / title / aria-label / alt) from lang/ar.php,
 * plus a few patterns for text with numbers or names in it. Scripts, styles, text areas and the
 * user's own data are left exactly as they are, and digits stay 1 2 3.
 */
final class I18n
{
    private static ?array $dict = null;

    public static function locale(): string
    {
        $l = $_SESSION['locale'] ?? ($_COOKIE['locale'] ?? 'en');
        return $l === 'ar' ? 'ar' : 'en';
    }

    public static function isArabic(): bool
    {
        return self::locale() === 'ar';
    }

    public static function setLocale(string $locale): void
    {
        $locale = $locale === 'ar' ? 'ar' : 'en';
        $_SESSION['locale'] = $locale;
        setcookie('locale', $locale, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true]);
    }

    private static function dict(): array
    {
        if (self::$dict === null) {
            $file = BASE_PATH . '/lang/ar.php';
            self::$dict = is_file($file) ? (array) require $file : [];
        }
        return self::$dict;
    }

    private const MONTHS = [
        'January' => 'يناير', 'February' => 'فبراير', 'March' => 'مارس', 'April' => 'أبريل', 'May' => 'مايو', 'June' => 'يونيو',
        'July' => 'يوليو', 'August' => 'أغسطس', 'September' => 'سبتمبر', 'October' => 'أكتوبر', 'November' => 'نوفمبر', 'December' => 'ديسمبر',
        'Jan' => 'يناير', 'Feb' => 'فبراير', 'Mar' => 'مارس', 'Apr' => 'أبريل', 'Jun' => 'يونيو', 'Jul' => 'يوليو',
        'Aug' => 'أغسطس', 'Sep' => 'سبتمبر', 'Oct' => 'أكتوبر', 'Nov' => 'نوفمبر', 'Dec' => 'ديسمبر',
    ];

    private static function months(string $s): string
    {
        // "November 2026" / "Nov 4, 2026" → Arabic month names, digits unchanged.
        $s = preg_replace_callback('/\b(' . implode('|', array_keys(self::MONTHS)) . ')\s+(\d{1,2}),\s*(\d{4})\b/', static fn ($m) => $m[2] . ' ' . self::MONTHS[$m[1]] . ' ' . $m[3], $s) ?? $s;
        return preg_replace_callback('/\b(January|February|March|April|May|June|July|August|September|October|November|December)\s+(\d{4})\b/', static fn ($m) => self::MONTHS[$m[1]] . ' ' . $m[2], $s) ?? $s;
    }

    /** Translates one piece of interface text (keeps the spaces around it). */
    public static function text(string $s): string
    {
        if (!self::isArabic() || !preg_match('/[A-Za-z]/', $s)) {
            return $s;
        }
        if (!preg_match('/^(\s*)(.*?)(\s*)$/su', $s, $m)) {
            return $s;
        }
        [$all, $lead, $core, $trail] = $m;
        $out = self::core($core);
        return $out === null ? $s : $lead . $out . $trail;
    }

    private static function core(string $t): ?string
    {
        $d = self::dict();
        $norm = preg_replace('/\s+/u', ' ', $t) ?? $t;
        if (isset($d[$norm])) {
            return $d[$norm];
        }
        $n = '([0-9][0-9,.]*)';
        $patterns = [
            // money
            '/^SAR\s*' . $n . '$/u' => '$1 ر.س',
            '/^' . $n . ' SAR$/u' => '$1 ر.س',
            // documents with their number
            '/^(Invoice|Tax Invoice) ([A-Z]{2,4}[0-9-]+|Draft #\d+)$/u' => 'فاتورة $2',
            '/^Quote (QUO[0-9-]+)$/u' => 'عرض سعر $1',
            '/^Quotation (QUO[0-9-]+)$/u' => 'عرض السعر $1',
            '/^Contract (CON-[0-9A-Z]+)$/u' => 'عقد $1',
            '/^Credit note (CRN-[0-9]+)$/u' => 'إشعار دائن $1',
            '/^Delivery note (GDN-[0-9]+)$/u' => 'إشعار تسليم $1',
            '/^Made from (\S+)\.?$/u' => 'محوّل من $1',
            '/^Debit note (DBN-[0-9]+)$/u' => 'إشعار مدين $1',
            '/^Edit (.+)$/u' => 'تعديل $1',
            '/^Delete (.+)$/u' => 'حذف $1',
            '/^More actions for (.+)$/u' => 'إجراءات أخرى لـ $1',
            // counts and days
            '/^(\d+) days?$/u' => '$1 يوم',
            '/^(\d+) days? left$/u' => 'متبقٍ $1 يوم',
            '/^(\d+) days? ago$/u' => 'منذ $1 يوم',
            '/^ends today$/u' => 'ينتهي اليوم',
            '/^(-?\d+) days$/u' => '$1 يوم',
            '/^(\d+) years?$/iu' => '$1 سنة',
            '/^(\d+) characters$/u' => '$1 حرف',
            '/^Updated (\S+) · (\d[\d,]*) characters$/u' => 'آخر تحديث $1 · $2 حرف',
            '/^Updated (\S+)$/u' => 'آخر تحديث $1',
            '/^Next service in (\d+) days?$/u' => 'الخدمة القادمة بعد $1 يوم',
            '/^Overdue by (\d+) days?$/u' => 'متأخرة $1 يوم',
            '/^(\d+) contracts? ending in the next 10 days$/u' => '$1 عقد ينتهي خلال 10 أيام',
            '/^(\d+) refills? due in the next 10 days$/u' => '$1 تعبئة مستحقة خلال 10 أيام',
            '/^(\d+) ending within 10 days$/u' => '$1 ينتهي خلال 10 أيام',
            '/^Contracts · (\d+) renewed$/u' => 'عقود · $1 مُجدّد',
            '/^Contracts · (\d+) in total$/u' => 'عقود · $1 إجمالاً',
            '/^of ' . $n . '$/u' => 'من $1',
            '/^salesman’s share ' . $n . '$/u' => 'نصيب المندوب $1',
            '/^(\d+) salesm[ae]n\. Each salesman gets a unique 4-digit ID\.$/u' => '$1 مندوب. لكل مندوب رقم فريد من 4 أرقام.',
            '/^Subtotal ([\d.]+)% \+ VAT ([\d.]+)%$/u' => 'المجموع الفرعي $1% + الضريبة $2%',
            '/^VAT ([\d.]+)%$/u' => 'الضريبة $1%',
            '/^Subtotal ([\d.]+)%$/u' => 'المجموع الفرعي $1%',
            '/^Total ([\d.]+)%$/u' => 'الإجمالي $1%',
            '/^(.+) · SAR ' . $n . ' \/ year$/u' => '$1 · $2 ر.س / سنة',
            '/^ends (\d{4}-\d{2}-\d{2})$/u' => 'ينتهي $1',
            '/^due (\d{4}-\d{2}-\d{2})$/u' => 'مستحق $1',
            '/^dated (\d{4}-\d{2}-\d{2})$/u' => 'بتاريخ $1',
            '/^· invoice total SAR ' . $n . '$/u' => '· إجمالي الفاتورة $1 ر.س',
            '/^Copied from (\S+) and cannot be changed on a credit note\.$/u' => 'منسوخ من $1 ولا يمكن تغييره في الإشعار الدائن.',
            '/^\((\d{4}-\d{2}-\d{2})\)\. The number is given when you finalize it; drafts have no number, so numbers never have gaps\.$/u' => '($1). يُعطى الرقم عند الاعتماد؛ المسودات بدون رقم حتى لا توجد فجوات في الأرقام.',
            '/^Price for (.+)$/u' => 'السعر لـ $1',
            '/^Import (\d+) invoices$/u' => 'استيراد $1 فاتورة',
            '/^(\d+) with PDF$/u' => '$1 مع ملف PDF',
            '/^Salesman · (.+)$/u' => 'مندوب · $1',
            '/^Open the dashboard of (.+)$/u' => 'فتح لوحة $1',
            '/^Your plan ended on (\d{4}-\d{2}-\d{2})\. You can keep working for (\d+) more day\(s\); renew now to avoid interruption\.$/u' => 'انتهت باقتك في $1. يمكنك الاستمرار لمدة $2 يوم إضافي؛ جدّد الآن لتجنب التوقف.',
            '/^(\d+) days left$/u' => 'متبقٍ $1 يوم',
            '/^Last (\d+) days$/u' => 'آخر $1 يوماً',
            '/^Last (\d+) days · (\d+) total$/u' => 'آخر $1 يوماً · الإجمالي $2',
            '/^(\d+) item\(s\) added\.$/u' => 'تمت إضافة $1 صنف.',
            '/^(\d+) credit \/ debit note\(s\) also listed$/u' => 'تظهر أيضاً $1 إشعارات دائنة / مدينة',
            '/^Next (\d+) days$/u' => 'الأيام الـ $1 القادمة',
            '/^Today · (\d+) papers$/u' => 'اليوم · $1 أوراق',
            '/^No contract paper ends in the next (\d+) days\.$/u' => 'لا توجد أوراق عقود تنتهي خلال $1 أيام.',
            '/^No fire extinguisher refill is due in the next (\d+) days\.$/u' => 'لا توجد إعادة تعبئة طفايات مستحقة خلال $1 أيام.',
            '/^(Today|Yesterday|This week|This month|Last month) · (\d+) drafts$/u' => '$1 · $2 مسودات',
            '/^with VAT · (\d+) invoices$/u' => 'شامل الضريبة · $1 فواتير',
            '/^(\d+) contract papers$/u' => '$1 أوراق عقود',
            '/^(\d+)-day free trial$/u' => 'تجربة مجانية لمدة $1 يوم',
            '/^Your subscription ends in (\d+) days?\.$/u' => 'ينتهي اشتراكك خلال $1 يوم.',
            '/^(-?\d+) days left$/u' => 'متبقٍ $1 يوم',
            '/^Pay SAR ([\d,.]+)$/u' => 'ادفع $1 ر.س',
            '/^Reference (MP-[A-F0-9]+)$/u' => 'المرجع $1',
            '/^The payment was not completed: (.+)$/u' => 'لم تكتمل عملية الدفع: $1',
            '/^(\d+) PDF files chosen$/u' => 'تم اختيار $1 ملف PDF',
            '/^PDFs attached: (\d+)\.$/u' => 'تم إرفاق $1 ملف PDF.',
            '/^first (\d+) of (\d+)$/u' => 'أول $1 من $2',
            '/^(\d+) columns$/u' => '$1 عمود',
            '/^(\d+) rows with problems \(not imported\)$/u' => '$1 صف بها مشاكل (لن تُستورد)',
            '/^Imported (\d+) invoices\. Skipped (\d+) already imported, (\d+) rows with errors\. New customers: (\d+)\.$/u' => 'تم استيراد $1 فاتورة. تم تجاوز $2 مستوردة سابقاً و$3 صفوف بها أخطاء. عملاء جدد: $4.',
        ];
        foreach ($patterns as $re => $to) {
            if (preg_match($re, $norm)) {
                return self::months((string) preg_replace($re, $to, $norm));
            }
        }
        // "X · November 2026" style headings: translate each part separated by " · ".
        if (str_contains($norm, ' · ')) {
            $parts = explode(' · ', $norm);
            $done = false;
            foreach ($parts as &$p) {
                $tr = isset($d[$p]) ? $d[$p] : (str_contains($p, ' · ') ? null : self::core($p));
                if ($tr !== null) {
                    $p = $tr;
                    $done = true;
                } elseif (preg_match('/^[A-Z][a-z]+ \d{4}$|^[A-Z][a-z]{2} \d{1,2}, \d{4}$/', $p)) {
                    $p = self::months($p);
                    $done = true;
                }
            }
            unset($p);
            if ($done) {
                return implode(' · ', $parts);
            }
        }
        // Dates alone, e.g. "Nov 4, 2026" / "November 2026".
        if (preg_match('/^([A-Z][a-z]+ \d{1,2}, \d{4}|[A-Z][a-z]+ \d{4})$/', $norm)) {
            return self::months($norm);
        }
        return null;
    }

    /** Translates a whole page. */
    public static function html(string $html): string
    {
        if (!self::isArabic()) {
            return $html;
        }
        // Keep scripts, styles, text areas, pre blocks and marked areas untouched.
        $keep = [];
        $html = preg_replace_callback('#<(script|style|pre)\b[^>]*>.*?</\1>|<!--.*?-->#si', static function ($m) use (&$keep) {
            $keep[] = $m[0];
            return "\x00K" . (count($keep) - 1) . "\x00";
        }, $html) ?? $html;
        // Text areas: keep what the user typed, but still translate the tag's placeholder.
        $html = preg_replace_callback('#(<textarea\b[^>]*>)(.*?)(</textarea>)#si', static function ($m) use (&$keep) {
            $keep[] = $m[2];
            return $m[1] . "\x00K" . (count($keep) - 1) . "\x00" . $m[3];
        }, $html) ?? $html;

        // Text between tags.
        $html = preg_replace_callback('/>([^<>]*[A-Za-z][^<>]*)</u', static function ($m) {
            $raw = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $tr = self::text($raw);
            return $tr === $raw ? $m[0] : '>' . htmlspecialchars($tr, ENT_NOQUOTES, 'UTF-8') . '<';
        }, $html) ?? $html;

        // Helpful attributes.
        $html = preg_replace_callback('/\b(placeholder|title|aria-label|alt|data-combo-placeholder|data-ct-add-label)="([^"]*[A-Za-z][^"]*)"/u', static function ($m) {
            $raw = html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $tr = self::text($raw);
            return $tr === $raw ? $m[0] : $m[1] . '="' . htmlspecialchars($tr, ENT_QUOTES, 'UTF-8') . '"';
        }, $html) ?? $html;

        return preg_replace_callback("/\x00K(\d+)\x00/", static fn ($m) => $keep[(int) $m[1]], $html) ?? $html;
    }
}
