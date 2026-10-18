<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Notes written with the small text editor (bold, italic, underline, colour, lists).
 * Only a short list of tags and styles is kept, so pasted or typed HTML can never run scripts.
 */
final class RichText
{
    private const ALLOWED_TAGS = ['p', 'div', 'br', 'strong', 'b', 'em', 'i', 'u', 'span', 'font', 'ul', 'ol', 'li'];

    /** Tags removed together with everything inside them. */
    private const DROP_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'template', 'svg', 'math', 'head', 'title', 'meta', 'link'];

    /** Max length of the stored HTML. */
    public const MAX_LENGTH = 20000;

    /** Cleans editor HTML for storage. Plain text (old notes) is turned into HTML first. */
    public static function sanitize(string $html): string
    {
        $html = trim(str_replace("\r\n", "\n", $html));
        if ($html === '') {
            return '';
        }
        if (!self::looksLikeHtml($html)) {
            $html = nl2br(htmlspecialchars($html, ENT_QUOTES, 'UTF-8'), false);
        }

        $doc = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="rt-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $doc->getElementById('rt-root');
        if (!$root) {
            return '';
        }
        self::cleanChildren($root);

        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $out .= $doc->saveHTML($child);
        }
        $out = trim($out);

        // An editor that only holds empty lines counts as empty.
        $text = trim(html_entity_decode(strip_tags($out), ENT_QUOTES | ENT_HTML5, 'UTF-8'), " \t\n\r\0\x0B\u{00A0}");
        return $text === '' ? '' : $out;
    }

    /** HTML that is safe to print: stored notes are cleaned again; old plain-text notes keep their line breaks. */
    public static function render(?string $notes): string
    {
        $notes = (string) $notes;
        if (trim($notes) === '') {
            return '';
        }
        return self::sanitize($notes);
    }

    /** Value for the editor box: old plain-text notes are shown with their line breaks. */
    public static function forEditor(?string $notes): string
    {
        return self::render($notes);
    }

    /** Visible text length, used for the length check. */
    public static function textLength(string $html): int
    {
        return mb_strlen(trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    private static function looksLikeHtml(string $value): bool
    {
        // Editor output always has a closing tag or a <br>; old plain-text notes do not.
        return (bool) preg_match('/<\/\s*(p|div|strong|b|em|i|u|span|font|ul|ol|li)\s*>|<br\s*\/?>/i', $value);
    }

    private static function cleanChildren(\DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof \DOMText) {
                continue;
            }
            if (!$child instanceof \DOMElement) {
                // Comments, processing instructions, etc.
                $node->removeChild($child);
                continue;
            }

            $tag = strtolower($child->tagName);
            if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                $node->removeChild($child);
                continue;
            }

            self::cleanChildren($child);

            if (!in_array($tag, self::ALLOWED_TAGS, true)) {
                // Unknown tag: keep its text, drop the tag itself.
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            self::cleanAttributes($child, $tag);
        }
    }

    private static function cleanAttributes(\DOMElement $el, string $tag): void
    {
        $style = $el->getAttribute('style');
        $color = $tag === 'font' ? $el->getAttribute('color') : '';

        foreach (iterator_to_array($el->attributes) as $attr) {
            $el->removeAttribute($attr->nodeName);
        }

        $kept = [];
        foreach (explode(';', $style) as $rule) {
            if (!str_contains($rule, ':')) {
                continue;
            }
            [$prop, $value] = array_map('trim', explode(':', $rule, 2));
            $prop = strtolower($prop);
            $value = strtolower($value);
            if (($prop === 'color' || $prop === 'background-color') && self::isColor($value)) {
                $kept[] = "$prop: $value";
            } elseif ($prop === 'font-weight' && preg_match('/^(bold|bolder|normal|[1-9]00)$/', $value)) {
                $kept[] = "font-weight: $value";
            } elseif ($prop === 'font-style' && in_array($value, ['italic', 'normal'], true)) {
                $kept[] = "font-style: $value";
            } elseif (in_array($prop, ['text-decoration', 'text-decoration-line'], true) && preg_match('/^(underline|line-through|none)( (underline|line-through))?$/', $value)) {
                $kept[] = "text-decoration: $value";
            } elseif ($prop === 'text-align' && in_array($value, ['left', 'right', 'center'], true)) {
                $kept[] = "text-align: $value";
            }
        }
        if ($color !== '' && self::isColor(strtolower($color))) {
            $kept[] = 'color: ' . strtolower($color);
        }
        if ($kept !== []) {
            $el->setAttribute('style', implode('; ', $kept));
        }
    }

    private static function isColor(string $value): bool
    {
        return (bool) preg_match('/^(#[0-9a-f]{3,8}|rgba?\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*(,\s*(0|1|0?\.\d+)\s*)?\)|[a-z]{3,20})$/', $value);
    }
}
