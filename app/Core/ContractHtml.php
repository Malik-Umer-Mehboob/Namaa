<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Contract text written in the rich editor (TinyMCE): headings, bold/italic/underline, fonts and
 * sizes, colours, alignment, right-to-left, lists and tables. Only these tags and styles are kept,
 * so pasted or typed HTML can never run scripts.
 */
final class ContractHtml
{
    private const ALLOWED_TAGS = [
        'p', 'div', 'br', 'hr', 'span', 'strong', 'b', 'em', 'i', 'u', 's', 'strike', 'sub', 'sup',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'ul', 'ol', 'li',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'caption', 'colgroup', 'col',
    ];

    private const DROP_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'template', 'svg', 'math', 'head', 'title', 'meta', 'link', 'form', 'input', 'button', 'select', 'textarea'];

    /** Clean HTML for storage. Plain text (content saved before the editor) becomes paragraphs. */
    public static function sanitize(string $html): string
    {
        $html = trim(str_replace("\r\n", "\n", $html));
        if ($html === '') {
            return '';
        }
        if (!preg_match('/<\/?[a-z][a-z0-9]*[\s>\/]/i', $html)) {
            return self::fromPlainText($html);
        }

        $doc = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="ch-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $doc->getElementById('ch-root');
        if (!$root) {
            return '';
        }
        self::cleanChildren($root);

        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $out .= $doc->saveHTML($child);
        }
        $out = trim($out);
        return self::textLength($out) === 0 ? '' : $out;
    }

    /** HTML for the editor; old plain-text contents keep their lines. */
    public static function forEditor(?string $stored): string
    {
        return self::sanitize((string) $stored);
    }

    /** Visible text, e.g. for the list preview. */
    public static function text(?string $html): string
    {
        $html = preg_replace('/<(br|\/p|\/div|\/li|\/h[1-6]|\/tr)\b[^>]*>/i', "$0\n", (string) $html) ?? '';
        return trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'), " \t\n\r\0\x0B\u{00A0}");
    }

    public static function textLength(string $html): int
    {
        return mb_strlen(self::text($html));
    }

    private static function fromPlainText(string $text): string
    {
        $out = '';
        foreach (preg_split('/\n{2,}/', $text) ?: [] as $para) {
            $out .= '<p>' . nl2br(htmlspecialchars(trim($para), ENT_QUOTES, 'UTF-8'), false) . '</p>';
        }
        return $out;
    }

    private static function cleanChildren(\DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof \DOMText) {
                continue;
            }
            if (!$child instanceof \DOMElement) {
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
        $dir = strtolower($el->getAttribute('dir'));
        $span = ['colspan' => $el->getAttribute('colspan'), 'rowspan' => $el->getAttribute('rowspan')];
        $align = strtolower($el->getAttribute('align'));

        foreach (iterator_to_array($el->attributes) as $attr) {
            $el->removeAttribute($attr->nodeName);
        }
        if (in_array($dir, ['rtl', 'ltr'], true)) {
            $el->setAttribute('dir', $dir);
        }
        if (in_array($tag, ['td', 'th'], true)) {
            foreach ($span as $name => $v) {
                if (ctype_digit($v) && (int) $v > 1 && (int) $v <= 50) {
                    $el->setAttribute($name, $v);
                }
            }
        }

        $kept = [];
        foreach (explode(';', $style) as $rule) {
            if (!str_contains($rule, ':')) {
                continue;
            }
            [$prop, $value] = array_map('trim', explode(':', $rule, 2));
            $prop = strtolower($prop);
            $lv = strtolower($value);
            if (in_array($prop, ['color', 'background-color'], true) && self::isColor($lv)) {
                $kept[] = "$prop: $lv";
            } elseif ($prop === 'font-weight' && preg_match('/^(bold|bolder|normal|[1-9]00)$/', $lv)) {
                $kept[] = "font-weight: $lv";
            } elseif ($prop === 'font-style' && in_array($lv, ['italic', 'normal'], true)) {
                $kept[] = "font-style: $lv";
            } elseif (in_array($prop, ['text-decoration', 'text-decoration-line'], true) && preg_match('/^(underline|line-through|none)( (underline|line-through))?$/', $lv)) {
                $kept[] = "text-decoration: $lv";
            } elseif ($prop === 'text-align' && in_array($lv, ['left', 'right', 'center', 'justify', 'start', 'end'], true)) {
                $kept[] = "text-align: $lv";
            } elseif ($prop === 'direction' && in_array($lv, ['rtl', 'ltr'], true)) {
                $kept[] = "direction: $lv";
            } elseif ($prop === 'font-size' && preg_match('/^\d{1,2}(\.\d)?(px|pt|em|rem)$/', $lv)) {
                $kept[] = "font-size: $lv";
            } elseif ($prop === 'font-family' && preg_match('/^[a-z0-9 ,\'"\-]{1,120}$/i', $value)) {
                $kept[] = 'font-family: ' . str_replace('"', "'", $value);
            } elseif ($prop === 'line-height' && preg_match('/^\d(\.\d{1,2})?$/', $lv)) {
                $kept[] = "line-height: $lv";
            } elseif (in_array($prop, ['padding-left', 'padding-right', 'margin-left', 'margin-right'], true) && preg_match('/^\d{1,3}(px|em)$/', $lv)) {
                $kept[] = "$prop: $lv";
            } elseif (in_array($prop, ['width', 'height'], true) && in_array($tag, ['table', 'td', 'th', 'col'], true) && preg_match('/^\d{1,4}(\.\d+)?(px|%)$/', $lv)) {
                $kept[] = "$prop: $lv";
            } elseif (in_array($prop, ['border', 'border-collapse', 'border-width', 'border-style', 'border-color'], true) && preg_match('/^[a-z0-9 #(),.%]{1,60}$/', $lv)) {
                $kept[] = "$prop: $lv";
            } elseif ($prop === 'vertical-align' && in_array($lv, ['top', 'middle', 'bottom'], true)) {
                $kept[] = "vertical-align: $lv";
            }
        }
        if ($align !== '' && in_array($align, ['left', 'right', 'center', 'justify'], true)) {
            $kept[] = "text-align: $align";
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
