<?php

declare(strict_types=1);

namespace App\Support\Html;

use Dom\HTMLDocument;

/** What a reader sees of stored HTML, for a place that prints text: no tags, a line per block. */
final class PlainText
{
    private const string UNSEEN = 'script, style, head, template';

    private const string BLOCKS = 'p, div, li, tr, h1, h2, h3, h4, h5, h6, blockquote, pre, table, ul, ol';

    /** Marks where a block begins or ends; a private-use character no text needs. */
    private const string EDGE = "\u{E000}";

    public static function of(?string $html): ?string
    {
        if ($html === null || strpbrk($html, '<&') === false) {
            return $html;
        }

        $document = HTMLDocument::createFromString('<!DOCTYPE html><body>'.str_replace(self::EDGE, '', $html), LIBXML_NOERROR, 'UTF-8');

        foreach ($document->querySelectorAll(self::UNSEEN) as $unseen) {
            $unseen->remove();
        }

        foreach ($document->querySelectorAll('br') as $break) {
            $break->replaceWith("\n");
        }

        foreach ($document->querySelectorAll('td, th') as $cell) {
            $cell->append(' ');
        }

        foreach ($document->querySelectorAll(self::BLOCKS) as $block) {
            $block->prepend(self::EDGE);
            $block->append(self::EDGE);
        }

        return self::lines(str_replace("\u{A0}", ' ', $document->body->textContent ?? ''));
    }

    /** Where blocks meet the line ends once, or leaves one line empty when the text did. */
    private static function lines(string $text): string
    {
        return trim((string) preg_replace_callback(
            '/[\s\x{E000}]++/u',
            static function (array $gap): string {
                $breaks = substr_count($gap[0], "\n");

                return $breaks === 0 && ! str_contains($gap[0], self::EDGE) ? $gap[0] : str_repeat("\n", max(1, min(2, $breaks)));
            },
            $text,
        ));
    }
}
