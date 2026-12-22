<?php

declare(strict_types=1);

namespace App\Support\Html;

use Dom\Element;
use Dom\HTMLDocument;

/** What a reader sees of stored HTML, for a place that prints text: no tags, a line per block. */
final class PlainText
{
    private const string UNSEEN = 'script, style, head, template';

    private const string BLOCKS = 'br, p, div, li, tr, h1, h2, h3, h4, h5, h6, blockquote, pre, table, ul, ol';

    public static function of(?string $html): ?string
    {
        if ($html === null || strpbrk($html, '<&') === false) {
            return $html;
        }

        $document = HTMLDocument::createFromString('<!DOCTYPE html><body>'.$html, LIBXML_NOERROR, 'UTF-8');

        foreach ($document->querySelectorAll(self::UNSEEN) as $unseen) {
            $unseen->remove();
        }

        foreach ($document->querySelectorAll(self::BLOCKS) as $block) {
            self::endLine($block);
        }

        $text = str_replace("\u{A0}", ' ', $document->body->textContent ?? '');

        return trim((string) preg_replace(['/[ \t]+\n/', '/\n{3,}/'], ["\n", "\n\n"], $text));
    }

    private static function endLine(Element $block): void
    {
        $block->tagName === 'BR' ? $block->replaceWith("\n") : $block->append("\n");
    }
}
