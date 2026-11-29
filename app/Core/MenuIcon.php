<?php

declare(strict_types=1);

namespace App\Core;

/** Sidebar icons (the client's SVG set in assets/icons/menu, drawn in the current text colour). */
final class MenuIcon
{
    private static array $cache = [];

    public static function svg(string $name, int $size = 19): string
    {
        $key = $name . ':' . $size;
        if (isset(self::$cache[$key])) {
            return self::$cache[$key];
        }
        $file = BASE_PATH . '/assets/icons/menu/' . preg_replace('/[^a-z0-9\-]/', '', $name) . '.svg';
        $svg = is_file($file) ? (string) file_get_contents($file) : '';
        if ($svg === '') {
            return self::$cache[$key] = '';
        }
        $svg = preg_replace('/\swidth="\d+"/', ' width="' . $size . '"', $svg, 1) ?? $svg;
        $svg = preg_replace('/\sheight="\d+"/', ' height="' . $size . '"', $svg, 1) ?? $svg;
        $svg = str_replace('<svg ', '<svg class="mi-ico" aria-hidden="true" focusable="false" ', $svg);
        return self::$cache[$key] = $svg;
    }
}
