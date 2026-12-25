<?php

declare(strict_types=1);

namespace App\Modules\Learning\Services;

use App\Modules\Learning\Models\LearningSetting;

/**
 * Server-side HTML allowlist sanitizer for teacher-authored rich lesson/homework HTML.
 * Strips scripts, event handlers, javascript: URIs, and disallows iframes outside the configured provider allowlist.
 */
final class HtmlSanitizerService
{
    /** @var list<string> */
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'del',
        'h1', 'h2', 'h3', 'h4', 'ul', 'ol', 'li',
        'blockquote', 'pre', 'code', 'hr', 'span',
        'a', 'img', 'table', 'thead', 'tbody', 'tr', 'th', 'td',
        'iframe',
    ];

    /** @var array<string, list<string>> */
    private const ALLOWED_ATTRS = [
        'a' => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'title', 'width', 'height'],
        'th' => ['colspan', 'rowspan'],
        'td' => ['colspan', 'rowspan'],
        'iframe' => ['src', 'width', 'height', 'title', 'allowfullscreen'],
    ];

    public function sanitize(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        $allowedProviders = LearningSetting::current()->allowed_embed_providers
            ?? ['youtube.com', 'youtu.be', 'vimeo.com'];

        $dom = new \DOMDocument('1.0', 'UTF-8');
        $prevErrors = libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<?xml encoding="utf-8" ?><div>'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($prevErrors);

        $root = $dom->getElementsByTagName('div')->item(0);
        if (! $root instanceof \DOMElement) {
            return '';
        }

        $this->cleanNode($root, $allowedProviders);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }

    /**
     * @param  list<string>  $allowedProviders
     */
    private function cleanNode(\DOMNode $node, array $allowedProviders): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child instanceof \DOMElement) {
                $tag = strtolower($child->tagName);

                // Drop dangerous containers completely with their contents
                if (in_array($tag, ['script', 'style', 'object', 'embed', 'form', 'input', 'svg', 'math'], true)) {
                    $node->removeChild($child);

                    continue;
                }

                // Unwrap unknown tags but keep text children
                if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                    $this->cleanNode($child, $allowedProviders);
                    while ($child->firstChild !== null) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);

                    continue;
                }

                // Validate iframe src against configurable provider allowlist
                if ($tag === 'iframe') {
                    $src = trim($child->getAttribute('src'));
                    if (! $this->isAllowedEmbedUrl($src, $allowedProviders)) {
                        $node->removeChild($child);

                        continue;
                    }
                }

                // Clean attributes
                $allowedAttrs = self::ALLOWED_ATTRS[$tag] ?? [];
                $attrNames = [];
                foreach ($child->attributes as $attr) {
                    $attrNames[] = $attr->name;
                }

                foreach ($attrNames as $attrName) {
                    $lower = strtolower($attrName);
                    if (! in_array($lower, $allowedAttrs, true)) {
                        $child->removeAttribute($attrName);

                        continue;
                    }

                    $val = trim($child->getAttribute($attrName));
                    if (in_array($lower, ['href', 'src'], true) && ! $this->isSafeUri($val, $lower === 'src')) {
                        $child->removeAttribute($attrName);
                    }
                }

                if ($tag === 'a' && $child->hasAttribute('href')) {
                    $child->setAttribute('rel', 'noopener noreferrer');
                }

                $this->cleanNode($child, $allowedProviders);
            } elseif ($child instanceof \DOMComment) {
                $node->removeChild($child);
            }
        }
    }

    private function isSafeUri(string $uri, bool $allowDataImage): bool
    {
        if ($uri === '') {
            return false;
        }

        $normalized = strtolower(preg_replace('/\s+/', '', $uri) ?? '');
        if (str_starts_with($normalized, 'javascript:') || str_starts_with($normalized, 'vbscript:')) {
            return false;
        }

        if (str_starts_with($normalized, 'data:')) {
            return $allowDataImage && (bool) preg_match('#^data:image/(png|jpeg|jpg|gif|webp);base64,#', $normalized);
        }

        if (str_starts_with($normalized, '/') || str_starts_with($normalized, '#')) {
            return true;
        }

        $scheme = parse_url($uri, PHP_URL_SCHEME);

        return in_array(strtolower((string) $scheme), ['http', 'https', 'mailto'], true);
    }

    /**
     * @param  list<string>  $allowedProviders
     */
    private function isAllowedEmbedUrl(string $url, array $allowedProviders): bool
    {
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if ($scheme !== 'https' || $host === '') {
            return false;
        }

        foreach ($allowedProviders as $provider) {
            $p = strtolower(trim($provider));
            if ($p !== '' && ($host === $p || str_ends_with($host, '.'.$p))) {
                return true;
            }
        }

        return false;
    }
}
