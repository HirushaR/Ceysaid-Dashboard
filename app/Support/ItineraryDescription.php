<?php

namespace App\Support;

use DOMDocument;
use DOMNode;
use DOMText;

class ItineraryDescription
{
    private const FORMATTING_TAGS = ['p', 'div', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li'];

    public static function sanitize(string $html): string
    {
        if ($html === '') {
            return '';
        }

        $document = new DOMDocument;
        $document->loadHTML('<!doctype html><html><head><meta charset="utf-8"></head><body>'.$html.'</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

        return self::renderChildren($document->getElementsByTagName('body')->item(0));
    }

    public static function plainText(string $html): string
    {
        $html = preg_replace('/<br>|<\/(?:p|div|li|ul|ol)>/i', "\n", $html);

        return trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private static function renderChildren(DOMNode $parent): string
    {
        $output = '';
        foreach ($parent->childNodes as $node) {
            if ($node instanceof DOMText) {
                $output .= e($node->nodeValue);

                continue;
            }
            if ($node->nodeType !== XML_ELEMENT_NODE || in_array($node->nodeName, ['script', 'style', 'iframe', 'object', 'template'], true)) {
                continue;
            }

            $contents = self::renderChildren($node);
            $tag = $node->nodeName;
            $output .= match (true) {
                $tag === 'br' => '<br>',
                in_array($tag, self::FORMATTING_TAGS, true) => "<$tag>$contents</$tag>",
                default => $contents,
            };
        }

        return $output;
    }
}
