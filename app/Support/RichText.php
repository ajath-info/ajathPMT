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

    private const BLOCK_TAGS = [
        'p', 'div', 'h1', 'h2', 'h3', 'h4', 'blockquote', 'pre',
        'ul', 'ol', 'li', 'table', 'thead', 'tbody', 'tr', 'hr', 'figure',
    ];

    public static function isHtml(?string $raw): bool
    {
        if ($raw === null || trim($raw) === '') {
            return false;
        }

        return (bool) preg_match(
            '/<(?:p|br|div|span|strong|b|em|i|u|s|del|strike|h[1-4]|blockquote|pre|code|ul|ol|li|a|img|hr|table|thead|tbody|tr|th|td|figure|audio|bc-attachment)\b/i',
            $raw
        );
    }

    public static function sanitize(?string $html): string
    {
        $raw = (string) ($html ?? '');
        $raw = mb_convert_encoding($raw, 'UTF-8', 'UTF-8');
        $raw = str_replace(["\r\n", "\r"], "\n", $raw);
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
            return trim(self::toPlainText($raw));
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
        $str = str_replace(["\r\n", "\r"], "\n", trim((string) ($raw ?? '')));
        if ($str === '') {
            return '';
        }

        if (self::isHtml($str)) {
            $clean = self::sanitize($str);
            $clean = self::enhanceHtmlTextNodes($clean, $mentionFormatter);
            return '<div class="bc-rich-content">' . $clean . '</div>';
        }

        $formatted = self::formatPlainTextSegment($str, $mentionFormatter);
        $formatted = str_replace("\n", '<br>', $formatted);

        return '<div class="bc-rich-content">' . $formatted . '</div>';
    }

    /**
     * Convert HTML or plain text into clean multi-line plain text preserving all line breaks.
     */
    public static function toPlainText(?string $raw): string
    {
        $str = str_replace(["\r\n", "\r"], "\n", (string) ($raw ?? ''));
        $str = mb_convert_encoding($str, 'UTF-8', 'UTF-8');
        if (trim($str) === '') {
            return '';
        }

        if (self::isHtml($str)) {
            $str = preg_replace('/<br\s*\/?>/i', "\n", $str) ?? $str;
            $str = preg_replace('/<\/(?:p|div|li|tr|h[1-6]|blockquote|pre|figure)>/i', "\n", $str) ?? $str;
            $str = preg_replace('/<hr\s*\/?>/i', "\n---\n", $str) ?? $str;
            $str = strip_tags($str);
        }

        $str = html_entity_decode($str, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $str = preg_replace("/\n{3,}/", "\n\n", $str) ?? $str;

        return trim($str);
    }

    public static function plainSnippet(?string $raw, int $limit = 140): string
    {
        $str = (string) ($raw ?? '');
        $str = preg_replace('/<br\s*\/?>|<\/(?:p|div|li|tr|h[1-6]|blockquote|pre)>/i', ' ', $str) ?? $str;
        $decoded = html_entity_decode(strip_tags($str), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $decoded = mb_convert_encoding($decoded, 'UTF-8', 'UTF-8');
        $decoded = trim(preg_replace('/\s+/u', ' ', $decoded) ?? '');

        return Str::limit($decoded, $limit);
    }

    /**
     * Restore readable line breaks ONLY for legacy Basecamp-imported single-line flat text
     * (messages that lost all newlines during an earlier preview-card scrape).
     */
    public static function formatLegacyImportedFlat(string $text): string
    {
        $str = trim($text);
        if ($str === '' || str_contains($str, "\n") || self::isHtml($str)) {
            return $str;
        }

        // 1. Greeting at start followed by content (e.g. "Hi All, Website - ...", "Hello Team, ...")
        $str = preg_replace(
            '/^((?:Hi|Hello|Hey|Dear|Good\s+(?:Morning|Afternoon|Evening))\b[^,\n]{0,30},)\s+(?=\S)/i',
            "$1\n\n",
            $str
        ) ?? $str;

        // 2. Numbered lists flattened onto one line ("1. First item 2. Second item 3. Third")
        if (preg_match('/(?:^|\s)1[\.\)]\s+.+\s+2[\.\)]\s+/', $str)) {
            $str = preg_replace('/\s+(?=(?:[1-9]\d?)[\.\)]\s+[A-Za-z])/', "\n", $str) ?? $str;
        }

        // 3. Repeated structured "Label - value" / "Label: value" pairs (greedy match so multi-word labels never split mid-label)
        $knownLabels = 'iOS\s+App|Android\s+App|Web\s+App|Mobile\s+App|Admin\s+Panel|Super\s+Admin|User\s*name|Website|Blog|Admin|Username|Password|Email|Phone|Mobile|Link|URL|Login|Staging|Live|Production|Server|Host|Port|Database|Portal|Dashboard|API|App|Note|Notes|Update|Status|Agenda|Date|Time|Venue|Client|Project|Task|Issue|Bug|Fix|Summary|Regards|Thanks';
        $kvPattern = '/(?<!\n)[ \t]+((?:' . $knownLabels . ')[ \t]*[-:][ \t]*\S)/i';
        if (preg_match_all($kvPattern, $str) >= 2) {
            $str = preg_replace($kvPattern, "\n$1", $str) ?? $str;
        }

        // 4. Email/credential lines separated right after a URL when multi-line breaks were introduced
        if (str_contains($str, "\n")) {
            $str = preg_replace(
                '/(https?:\/\/[^\s]+)[ \t]+([a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,})/',
                "$1\n$2",
                $str
            ) ?? $str;
        }

        return trim($str);
    }

    /**
     * Format a plain-text segment: protect valid URLs & emails, apply optional @mention formatter,
     * and restore clickable links cleanly without corrupting emails into @mentions.
     */
    private static function formatPlainTextSegment(string $text, ?callable $mentionFormatter = null): string
    {
        $placeholders = [];
        $makeToken = static function (string $html) use (&$placeholders): string {
            $key = 'BCRTTOKEN' . count($placeholders) . 'ENDTOKEN';
            $placeholders[$key] = $html;
            return $key;
        };

        // 1. Protect valid HTTP/HTTPS URLs (skip truncated preview URLs without a real TLD like "https://stagin...")
        $working = preg_replace_callback(
            '~(https?://[^\s<>"\']+)~i',
            static function (array $m) use ($makeToken): string {
                $rawUrl = $m[1];
                // Do not auto-link truncated snippet URLs ending in "..." with no valid host/TLD
                if (str_ends_with($rawUrl, '...')) {
                    return $makeToken(e($rawUrl));
                }
                // Trim trailing sentence punctuation cleanly outside the <a> tag
                $trailing = '';
                while ($rawUrl !== '' && preg_match('/[.,;:!?)]$/', $rawUrl)) {
                    if (str_ends_with($rawUrl, ')') && substr_count($rawUrl, '(') >= substr_count($rawUrl, ')')) {
                        break;
                    }
                    $trailing = substr($rawUrl, -1) . $trailing;
                    $rawUrl = substr($rawUrl, 0, -1);
                }
                $host = parse_url($rawUrl, PHP_URL_HOST);
                if (!$host || !str_contains((string) $host, '.')) {
                    return $makeToken(e($m[1]));
                }
                $safeHref = e($rawUrl);
                return $makeToken(
                    '<a href="' . $safeHref . '" target="_blank" rel="noopener noreferrer" class="text-[#1b6ac9] underline hover:text-[#124b8f]">' . $safeHref . '</a>'
                ) . $trailing;
            },
            $text
        ) ?? $text;

        // 2. Protect email addresses BEFORE mention formatting so "@gmail.com" is NEVER turned into a mention pill
        $working = preg_replace_callback(
            '~(?<![A-Za-z0-9._%+\-])([A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,})~',
            static function (array $m) use ($makeToken): string {
                $safeEmail = e($m[1]);
                return $makeToken(
                    '<a href="mailto:' . $safeEmail . '" class="text-[#1b6ac9] underline hover:text-[#124b8f]">' . $safeEmail . '</a>'
                );
            },
            $working
        ) ?? $working;

        // 3. Apply mention formatter (or escape) on the remaining text
        $escaped = $mentionFormatter ? (string) $mentionFormatter($working) : e($working);

        // 4. Restore protected URL / email links
        if (!empty($placeholders)) {
            $escaped = strtr($escaped, $placeholders);
        }

        return $escaped;
    }

    /**
     * In sanitized HTML mode: preserve raw \n inside text nodes as <br>, auto-link bare URLs/emails,
     * and apply optional @mention formatting without touching <a>, <code>, or <pre>.
     */
    private static function enhanceHtmlTextNodes(string $cleanHtml, ?callable $mentionFormatter = null): string
    {
        $needsPass = str_contains($cleanHtml, "\n")
            || str_contains($cleanHtml, 'http')
            || str_contains($cleanHtml, '@');

        if (!$needsPass) {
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
            $nodes = [];
            foreach ($textNodes as $tn) {
                $nodes[] = $tn;
            }

            foreach ($nodes as $tn) {
                $val = $tn->nodeValue;
                if ($val === '' || $val === null) {
                    continue;
                }

                // Skip purely inter-block formatting whitespace (e.g. "\n  " between </p> and <p> or </li> and <li>)
                if (trim($val) === '') {
                    if (str_contains($val, "\n") && self::isInterBlockWhitespace($tn)) {
                        continue;
                    }
                    // If it's a single newline between inline siblings (e.g. </a>\n<span>), preserve it as <br>
                    if (!str_contains($val, "\n")) {
                        continue;
                    }
                }

                $hasNl = str_contains($val, "\n");
                $hasLinkOrAt = stripos($val, 'http://') !== false
                    || stripos($val, 'https://') !== false
                    || str_contains($val, '@');

                if (!$hasNl && !$hasLinkOrAt) {
                    continue;
                }

                // Avoid turning leading/trailing pretty-print newlines right against block boundaries into stray <br>
                $trimmedVal = $val;
                if ($hasNl) {
                    if ($tn->previousSibling && $tn->previousSibling->nodeType === XML_ELEMENT_NODE
                        && in_array(strtolower($tn->previousSibling->nodeName), self::BLOCK_TAGS, true)) {
                        $trimmedVal = ltrim($trimmedVal, "\n");
                    }
                    if ($tn->nextSibling && $tn->nextSibling->nodeType === XML_ELEMENT_NODE
                        && in_array(strtolower($tn->nextSibling->nodeName), self::BLOCK_TAGS, true)) {
                        $trimmedVal = rtrim($trimmedVal, "\n");
                    }
                }

                $formatted = self::formatPlainTextSegment($trimmedVal, $mentionFormatter);
                $formatted = str_replace("\n", '<br/>', $formatted);

                if ($formatted === e($val)) {
                    continue;
                }

                self::replaceTextNodeWithHtml($dom, $tn, $formatted);
            }
        }

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }

        return $out;
    }

    private static function isInterBlockWhitespace(\DOMNode $tn): bool
    {
        $parentTag = $tn->parentNode ? strtolower($tn->parentNode->nodeName) : '';
        if (in_array($parentTag, ['ul', 'ol', 'table', 'thead', 'tbody', 'tr'], true)) {
            return true;
        }
        $prev = $tn->previousSibling;
        $next = $tn->nextSibling;
        $prevIsBlock = !$prev || ($prev->nodeType === XML_ELEMENT_NODE && in_array(strtolower($prev->nodeName), self::BLOCK_TAGS, true));
        $nextIsBlock = !$next || ($next->nodeType === XML_ELEMENT_NODE && in_array(strtolower($next->nodeName), self::BLOCK_TAGS, true));

        return $prevIsBlock && $nextIsBlock;
    }

    private static function replaceTextNodeWithHtml(\DOMDocument $dom, \DOMNode $textNode, string $htmlSnippet): void
    {
        if (!$textNode->parentNode) {
            return;
        }
        $prevErr = libxml_use_internal_errors(true);
        $tmp = new \DOMDocument('1.0', 'UTF-8');
        $tmp->loadHTML('<?xml encoding="utf-8" ?><span id="__bc_tmp__">' . $htmlSnippet . '</span>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prevErr);

        $span = $tmp->getElementById('__bc_tmp__');
        if (!$span) {
            return;
        }
        $parent = $textNode->parentNode;
        foreach (iterator_to_array($span->childNodes) as $child) {
            $imported = $dom->importNode($child, true);
            $parent->insertBefore($imported, $textNode);
        }
        $parent->removeChild($textNode);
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

            if ($tag === 'bc-attachment') {
                self::convertBasecampAttachment($child, $node);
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
        } elseif ($tag === 'span') {
            if (isset($attrs['class']) && str_contains($attrs['class'], 'bc-mention-inline')) {
                $el->setAttribute('class', 'bc-mention-inline');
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

    private static function convertBasecampAttachment(\DOMElement $el, \DOMNode $parent): void
    {
        $doc = $el->ownerDocument;
        if (!$doc) {
            $parent->removeChild($el);
            return;
        }

        $contentType = strtolower(trim((string) $el->getAttribute('content-type')));
        $url = trim((string) $el->getAttribute('url'));
        $href = trim((string) $el->getAttribute('href'));
        $filename = trim((string) $el->getAttribute('filename'));
        $caption = trim((string) $el->getAttribute('caption'));

        // 1. Basecamp @mention pill (<bc-attachment content-type="application/vnd.basecamp.mention">)
        if ($contentType === 'application/vnd.basecamp.mention') {
            $mentionName = trim(preg_replace('/\s+/', ' ', (string) $el->textContent) ?? '');
            if ($mentionName !== '') {
                $span = $doc->createElement('span');
                $span->setAttribute('class', 'bc-mention-inline');
                $span->appendChild($doc->createTextNode($mentionName));
                $parent->replaceChild($span, $el);
            } else {
                $parent->removeChild($el);
            }
            return;
        }

        // 2. Inline image attachment
        $imgUrl = $url !== '' ? $url : $href;
        if (str_starts_with($contentType, 'image/') && self::isSafeImageSrc($imgUrl)) {
            $fig = $doc->createElement('figure');
            $img = $doc->createElement('img');
            $img->setAttribute('src', $imgUrl);
            $img->setAttribute('alt', Str::limit($caption ?: ($filename ?: 'Image'), 200, ''));
            $fig->appendChild($img);
            $capText = $caption ?: $filename;
            if ($capText !== '') {
                $fc = $doc->createElement('figcaption');
                $fc->appendChild($doc->createTextNode(Str::limit($capText, 200, '')));
                $fig->appendChild($fc);
            }
            $parent->replaceChild($fig, $el);
            return;
        }

        // 3. File / PDF / Document attachment pill
        $linkUrl = $href !== '' ? $href : $url;
        if ($filename !== '' && self::isSafeUrl($linkUrl, ['http', 'https'], true)) {
            $a = $doc->createElement('a');
            $a->setAttribute('href', $linkUrl);
            $a->setAttribute('target', '_blank');
            $a->setAttribute('rel', 'noopener noreferrer');
            $a->setAttribute('class', 'bc-attachment-pill');
            $label = '📎 ' . $filename . ($caption !== '' && $caption !== $filename ? ' — ' . $caption : '');
            $a->appendChild($doc->createTextNode(Str::limit($label, 220, '')));
            $parent->replaceChild($a, $el);
            return;
        }

        // 4. Fallback: preserve readable caption/filename or unwrap safe child content
        if ($filename !== '' || $caption !== '') {
            $span = $doc->createElement('span');
            $span->setAttribute('class', 'bc-mention-inline');
            $span->appendChild($doc->createTextNode('📎 ' . ($filename ?: $caption)));
            $parent->replaceChild($span, $el);
            return;
        }

        self::sanitizeNode($el);
        while ($el->firstChild) {
            $parent->insertBefore($el->firstChild, $el);
        }
        $parent->removeChild($el);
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
}
