<?php

declare(strict_types=1);

namespace App\Core;

/**
 * One date format everywhere: day-month-year in digits (21-11-2026), also for Hijri dates.
 * Applied to the visible text of every finished page, so lists, documents and reports agree;
 * form fields (type="date") and data attributes keep their machine format.
 */
final class DateFormat
{
    private const MONTHS = ['jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'may' => 5, 'jun' => 6, 'jul' => 7, 'aug' => 8, 'sep' => 9, 'oct' => 10, 'nov' => 11, 'dec' => 12];

    public static function date(?string $value): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        $t = strtotime($value);
        return $t ? date('d-m-Y', $t) : $value;
    }

    /** Rewrites dates in the text between tags (scripts, styles and text areas are left alone). */
    public static function html(string $html): string
    {
        $keep = [];
        $html = preg_replace_callback('#<(script|style|textarea|pre)\b[^>]*>.*?</\1>#si', static function ($m) use (&$keep) {
            $keep[] = $m[0];
            return "\x00D" . (count($keep) - 1) . "\x00";
        }, $html) ?? $html;

        $html = preg_replace_callback('/>([^<>]*\d{4}[^<>]*)</u', static fn ($m) => '>' . self::text($m[1]) . '<', $html) ?? $html;

        return preg_replace_callback("/\x00D(\d+)\x00/", static fn ($m) => $keep[(int) $m[1]], $html) ?? $html;
    }

    public static function text(string $s): string
    {
        $mon = implode('|', array_map('ucfirst', array_keys(self::MONTHS)));
        // 2026-11-21 (also with time) and Hijri 1448/06/05 → 21-11-2026 / 05-06-1448
        $s = preg_replace_callback('/(?<![\d\/-])(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})(?![\d\/-])/', static fn ($m) =>
            str_pad($m[3], 2, '0', STR_PAD_LEFT) . '-' . str_pad($m[2], 2, '0', STR_PAD_LEFT) . '-' . $m[1], $s) ?? $s;
        // 21 Nov 2026 → 21-11-2026
        $s = preg_replace_callback('/\b(\d{1,2}) (' . $mon . ')[a-z]* (\d{4})\b/', static fn ($m) =>
            str_pad($m[1], 2, '0', STR_PAD_LEFT) . '-' . str_pad((string) self::MONTHS[strtolower(substr($m[2], 0, 3))], 2, '0', STR_PAD_LEFT) . '-' . $m[3], $s) ?? $s;
        // Nov 21, 2026 / November 21, 2026 → 21-11-2026
        $s = preg_replace_callback('/\b(' . $mon . ')[a-z]* (\d{1,2}), (\d{4})\b/', static fn ($m) =>
            str_pad($m[2], 2, '0', STR_PAD_LEFT) . '-' . str_pad((string) self::MONTHS[strtolower(substr($m[1], 0, 3))], 2, '0', STR_PAD_LEFT) . '-' . $m[3], $s) ?? $s;
        return $s;
    }
}
