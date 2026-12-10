<?php

namespace App\Support;

use Illuminate\Support\Str;

class RichText
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'div', 'span',
        'strong', 'b', 'em', 'i', 'u', 's', 'del', 'strike',
        'h1', 'h2', 'h3', 'h4',
        'blockquote', 'pre', 'code',
        'ul', 'ol', 'li',
        'a', 'img', 'hr',
        'table', 'thead', 'tbody', 'tr', 'th', 'td',
        'figure', 'figcaption',
        'audio', 'source',
    ];

    private const DROP_SUBTREE_TAGS = [
        'script', 'style', 'iframe', 'object', 'embed', 'applet',
        'svg', 'math', 'form', 'input', 'button', 'textarea', 'select',
        'meta', 'link', 'base', 'noscript', 'template',
    ];

    public static function isHtml(?string $raw): bool
    {
        if ($raw === null || trim($raw) === '') {
            return false;
        }

        return (bool) preg_match(
            '/<(?:p|br|div|span|strong|b|em|i|u|s|del|strike|h[1-4]|blockquote|pre|code|ul|ol|li|a|img|hr|table|thead|tbody|tr|th|td|figure|audio)\b/i',
            $raw
        );
    }

    public static function sanitize(?string $html): string
    {
        $raw = (string) ($html ?? '');
        $raw = mb_convert_encoding($raw, 'UTF-8', 'UTF-8');
        if (trim($raw) === '') {
            return '';
        }

        if (!self::isHtml($raw)) {
            return trim($raw);
        }

        $prevUseErrors = libxml_use_internal_errors(true);
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $wrapped = '<?xml encoding="utf-8" ?><div id="__bc_rt_root__">' . $raw . '</div>';
        $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prevUseErrors);

        $root = $dom->getElementById('__bc_rt_root__');
        if (!$root) {
            return trim(strip_tags($raw));
        }

        self::sanitizeNode($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }

        return trim($out);
    }

    public static function render(?string $raw, ?callable $mentionFormatter = null): string
    {
        $str = trim((string) ($raw ?? ''));
        if ($str === '') {
            return '';
        }

        if (self::isHtml($str)) {
            $clean = self::sanitize($str);
            if ($mentionFormatter) {
                $clean = self::applyMentionsToHtml($clean, $mentionFormatter);
            }
            return '<div class="bc-rich-content">' . $clean . '</div>';
        }

        $escaped = $mentionFormatter ? (string) $mentionFormatter($str) : e($str);
        // Auto-link plain URLs that aren't already inside an <a> tag
        $escaped = preg_replace(
            '~(?<!href=")(?<!src=")(https?://[^\s<]+)~i',
            '<a href="$1" target="_blank" rel="noopener noreferrer" class="text-[#1b6ac9] underline hover:text-[#124b8f]">$1</a>',
            $escaped
        );

        return '<div class="bc-rich-content whitespace-pre-line">' . $escaped . '</div>';
    }

    public static function plainSnippet(?string $raw, int $limit = 140): string
    {
        $decoded = html_entity_decode(strip_tags((string) ($raw ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $decoded = mb_convert_encoding($decoded, 'UTF-8', 'UTF-8');
        $decoded = trim(preg_replace('/\s+/u', ' ', $decoded) ?? '');

        return Str::limit($decoded, $limit);
    }

    private static function sanitizeNode(\DOMNode $node): void
    {
        if (!$node->hasChildNodes()) {
            return;
        }

        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child->nodeType === XML_COMMENT_NODE) {
                $node->removeChild($child);
                continue;
            }

            if ($child->nodeType !== XML_ELEMENT_NODE) {
                continue;
            }

            /** @var \DOMElement $child */
            $tag = strtolower($child->nodeName);

            if (in_array($tag, self::DROP_SUBTREE_TAGS, true)) {
                $node->removeChild($child);
                continue;
            }

            if (!in_array($tag, self::ALLOWED_TAGS, true)) {
                // Unwrap unknown tags but preserve safe text children
                self::sanitizeNode($child);
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            self::sanitizeAttributes($child, $tag);
            self::sanitizeNode($child);
        }
    }

    private static function sanitizeAttributes(\DOMElement $el, string $tag): void
    {
        $attrs = [];
        foreach ($el->attributes as $attr) {
            $attrs[$attr->name] = $attr->value;
        }

        foreach (array_keys($attrs) as $name) {
            $el->removeAttribute($name);
        }

        // Safe style filtering
        if (isset($attrs['style'])) {
            $safeStyle = self::sanitizeStyle($attrs['style']);
            if ($safeStyle !== '') {
                $el->setAttribute('style', $safeStyle);
            }
        }

        if ($tag === 'a') {
            $href = trim((string) ($attrs['href'] ?? ''));
            if (self::isSafeUrl($href, ['http', 'https', 'mailto'], true)) {
                $el->setAttribute('href', $href);
                if (!str_starts_with($href, 'mailto:')) {
                    $el->setAttribute('target', '_blank');
                    $el->setAttribute('rel', 'noopener noreferrer');
                }
                if (array_key_exists('download', $attrs)) {
                    $dl = preg_replace('/[^A-Za-z0-9._\-\s]/', '', (string) $attrs['download']);
                    $el->setAttribute('download', $dl);
                }
                if (isset($attrs['class']) && str_contains($attrs['class'], 'bc-attachment-pill')) {
                    $el->setAttribute('class', 'bc-attachment-pill');
                }
            }
        } elseif ($tag === 'img') {
            $src = trim((string) ($attrs['src'] ?? ''));
            if (self::isSafeImageSrc($src)) {
                $el->setAttribute('src', $src);
                if (!empty($attrs['alt'])) {
                    $el->setAttribute('alt', Str::limit(trim((string) $attrs['alt']), 200, ''));
                }
                if (!empty($attrs['title'])) {
                    $el->setAttribute('title', Str::limit(trim((string) $attrs['title']), 200, ''));
                }
            }
        } elseif ($tag === 'audio') {
            $el->setAttribute('controls', 'controls');
            $src = trim((string) ($attrs['src'] ?? ''));
            if ($src !== '' && self::isSafeAudioSrc($src)) {
                $el->setAttribute('src', $src);
            }
        } elseif ($tag === 'source') {
            $src = trim((string) ($attrs['src'] ?? ''));
            if ($src !== '' && self::isSafeAudioSrc($src)) {
                $el->setAttribute('src', $src);
                if (!empty($attrs['type']) && preg_match('#^audio/[a-z0-9.+-]+$#i', trim((string) $attrs['type']))) {
                    $el->setAttribute('type', trim((string) $attrs['type']));
                }
            }
        } elseif ($tag === 'td' || $tag === 'th') {
            foreach (['colspan', 'rowspan'] as $spanAttr) {
                if (isset($attrs[$spanAttr]) && ctype_digit((string) $attrs[$spanAttr])) {
                    $val = min(12, max(1, (int) $attrs[$spanAttr]));
                    $el->setAttribute($spanAttr, (string) $val);
                }
            }
        }
    }

    private static function isSafeUrl(string $url, array $schemes, bool $allowUploadsRelative): bool
    {
        if ($url === '') {
            return false;
        }
        $clean = preg_replace('/[\x00-\x1F\x7F]+/', '', $url) ?? '';
        if ($allowUploadsRelative && str_starts_with($clean, '/uploads/')) {
            return !str_contains($clean, '..');
        }
        $parts = parse_url($clean);
        if (!$parts || empty($parts['scheme'])) {
            return false;
        }

        return in_array(strtolower($parts['scheme']), $schemes, true);
    }

    private static function isSafeImageSrc(string $src): bool
    {
        if (self::isSafeUrl($src, ['http', 'https'], true)) {
            return true;
        }

        return (bool) preg_match('#^data:image/(?:png|jpe?g|gif|webp);base64,[A-Za-z0-9+/=\s]+$#i', $src);
    }

    private static function isSafeAudioSrc(string $src): bool
    {
        if (self::isSafeUrl($src, ['http', 'https'], true)) {
            return true;
        }

        return (bool) preg_match('#^data:audio/(?:webm|ogg|mp4|mpeg|mp3|wav);base64,[A-Za-z0-9+/=\s]+$#i', $src);
    }

    private static function sanitizeStyle(string $style): string
    {
        if (preg_match('/url\s*\(|expression\s*\(|javascript:|@import|behavior\s*:/i', $style)) {
            return '';
        }

        $allowedProps = [
            'color' => '/^(?:#[0-9a-f]{3,6}|rgb\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*\)|rgba\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*(?:0|1|0?\.\d+)\s*\)|[a-z]{3,20})$/i',
            'background-color' => '/^(?:#[0-9a-f]{3,6}|rgb\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*\)|rgba\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*(?:0|1|0?\.\d+)\s*\)|transparent|[a-z]{3,20})$/i',
            'text-align' => '/^(?:left|right|center|justify)$/i',
            'border-collapse' => '/^(?:collapse|separate)$/i',
            'width' => '/^(?:\d{1,4}(?:px|%)|auto)$/i',
            'max-width' => '/^(?:\d{1,4}(?:px|%)|none)$/i',
            'border' => '/^[0-9px\s#a-fA-Fsolidatedr]+$/',
            'padding' => '/^[0-9px\s]+$/',
            'margin' => '/^[0-9px\sauto]+$/',
            'border-radius' => '/^[0-9px%\s]+$/',
        ];

        $kept = [];
        foreach (explode(';', $style) as $decl) {
            if (!str_contains($decl, ':')) {
                continue;
            }
            [$prop, $val] = explode(':', $decl, 2);
            $prop = strtolower(trim($prop));
            $val = trim($val);
            if (isset($allowedProps[$prop]) && preg_match($allowedProps[$prop], $val)) {
                $kept[] = $prop . ':' . $val;
            }
        }

        return implode(';', $kept);
    }

    private static function applyMentionsToHtml(string $cleanHtml, callable $mentionFormatter): string
    {
        if (!str_contains($cleanHtml, '@')) {
            return $cleanHtml;
        }

        $prevUseErrors = libxml_use_internal_errors(true);
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->loadHTML('<?xml encoding="utf-8" ?><div id="__bc_rt_m__">' . $cleanHtml . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prevUseErrors);

        $root = $dom->getElementById('__bc_rt_m__');
        if (!$root) {
            return $cleanHtml;
        }

        $xpath = new \DOMXPath($dom);
        $textNodes = $xpath->query('.//text()[not(ancestor::a) and not(ancestor::code) and not(ancestor::pre)]', $root);
        if ($textNodes) {
            foreach ($textNodes as $tn) {
                $val = $tn->nodeValue;
                if (!str_contains($val, '@')) {
                    continue;
                }
                $formatted = (string) $mentionFormatter($val);
                if ($formatted === e($val)) {
                    continue;
                }
                $frag = $dom->createDocumentFragment();
                if (@$frag->appendXML($formatted) && $tn->parentNode) {
                    $tn->parentNode->replaceChild($frag, $tn);
                }
            }
        }

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }

        return $out;
    }
}
