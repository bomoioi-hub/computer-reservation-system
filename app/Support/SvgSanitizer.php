<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * Sanitasi SVG berbasis allowlist: membuang script, foreignObject, atribut event (on*),
 * dan referensi eksternal/javascript. Mengembalikan null bila SVG tidak valid.
 * Lapisan kedua: SVG selalu disajikan dengan CSP sandbox (BrandingAssetController).
 */
final class SvgSanitizer
{
    private const ALLOWED_TAGS = ['svg', 'g', 'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon', 'text', 'tspan',
        'defs', 'lineargradient', 'radialgradient', 'stop', 'clippath', 'mask', 'title', 'desc', 'use', 'symbol', 'style', 'pattern'];

    public static function sanitize(string $svg): ?string
    {
        if (stripos($svg, '<!ENTITY') !== false || stripos($svg, '<!DOCTYPE') !== false) {
            return null; // cegah XXE / billion laughs
        }
        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $ok = $dom->loadXML($svg, LIBXML_NONET);
        libxml_use_internal_errors($previous);
        if (! $ok || strtolower($dom->documentElement?->localName ?? '') !== 'svg') {
            return null;
        }

        $xpath = new DOMXPath($dom);
        foreach (iterator_to_array($xpath->query('//*')) as $node) {
            /** @var DOMElement $node */
            if (! in_array(strtolower($node->localName), self::ALLOWED_TAGS, true)) {
                $node->parentNode?->removeChild($node);

                continue;
            }
            foreach (iterator_to_array($node->attributes) as $attr) {
                $name = strtolower($attr->nodeName);
                $value = strtolower(preg_replace('/\s+/', '', $attr->nodeValue));
                if (str_starts_with($name, 'on') || str_contains($value, 'javascript:') || str_contains($value, 'data:text')
                    || (in_array($name, ['href', 'xlink:href'], true) && ! str_starts_with($value, '#'))) {
                    $node->removeAttribute($attr->nodeName);
                }
            }
            if (strtolower($node->localName) === 'style' && preg_match('/@import|url\(|expression/i', $node->textContent)) {
                $node->parentNode?->removeChild($node);
            }
        }

        return $dom->saveXML($dom->documentElement);
    }
}
