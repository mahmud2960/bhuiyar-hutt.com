<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

class LandingDescription
{
    private const TAGS = ['p', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li', 'strong', 'b', 'em', 'i', 'u', 'br', 'blockquote'];

    public static function format(?string $description): string
    {
        $description = trim((string) $description);

        if ($description === '') {
            return '';
        }

        if (!preg_match('/<\/?[a-z][^>]*>/i', $description)) {
            return '<p>' . nl2br(e($description), false) . '</p>';
        }

        $document = new DOMDocument();
        $document->loadHTML(
            '<!doctype html><html><head><meta charset="UTF-8"></head><body>' . $description . '</body></html>',
            LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING
        );

        $body = $document->getElementsByTagName('body')->item(0);

        return $body ? trim(self::render($body)) : '';
    }

    private static function render(DOMNode $node): string
    {
        if ($node instanceof DOMText) {
            return e($node->data);
        }

        if (!$node instanceof DOMElement || in_array($node->tagName, ['script', 'style', 'iframe', 'object', 'template', 'svg', 'math'], true)) {
            return '';
        }

        $tag = $node->tagName === 'h1' ? 'h2' : $node->tagName;
        if ($tag === 'br') {
            return '<br>';
        }

        $content = '';
        foreach ($node->childNodes as $child) {
            $content .= self::render($child);
        }

        return in_array($tag, self::TAGS, true) ? "<{$tag}>{$content}</{$tag}>" : $content;
    }
}
