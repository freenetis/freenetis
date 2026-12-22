<?php

declare(strict_types=1);

namespace App\Support\Html;

use Dom\HTMLDocument;

/** What a reader sees of stored HTML, for a place that prints text: no tags, a line per block. */
final class PlainText
{
    private const string UNSEEN = 'script, style, head, template';

    private const string BLOCKS = 'p, div, li, tr, h1, h2, h3, h4, h5, h6, blockquote, pre, table, ul, ol, dl, dt, dd, hr, section, article, header, footer, address';

    /** Private-use characters no text needs mark where the markup stood. */
    private const string EDGE = "\u{E000}";

    private const string BREAK = "\u{E001}";

    private const string CELL = "\u{E002}";

    public static function of(?string $html): ?string
    {
        if ($html === null || strpbrk($html, '<&') === false) {
            return $html;
        }

        $html = str_replace([self::EDGE, self::BREAK, self::CELL], '', $html);
        $document = HTMLDocument::createFromString('<!DOCTYPE html><body>'.$html, LIBXML_NOERROR, 'UTF-8');

        foreach ($document->querySelectorAll(self::UNSEEN) as $unseen) {
            $unseen->remove();
        }

        foreach ($document->querySelectorAll('br') as $break) {
            $break->replaceWith(self::BREAK);
        }

        foreach ($document->querySelectorAll('td, th') as $cell) {
            $cell->append(self::CELL);
        }

        foreach ($document->querySelectorAll(self::BLOCKS) as $block) {
            $block->prepend(self::EDGE);
            $block->append(self::EDGE);
        }

        $text = (string) preg_replace_callback(
            '/[ \t\r\n\x{E000}-\x{E002}]++/u',
            static fn (array $gap): string => self::gap($gap[0]),
            $document->body->textContent ?? '',
        );

        return trim((string) preg_replace('/(?<![ \t])[ \t]++$/m', '', str_replace("\u{A0}", ' ', $text)));
    }

    /** Markup decides over the line ends of its source; without any the whitespace is the writer's own. */
    private static function gap(string $gap): string
    {
        $lines = 0;

        foreach (mb_str_split($gap) as $character) {
            if ($character === self::BREAK || ($character === self::EDGE && $lines === 0)) {
                $lines++;
            }
        }

        return match (true) {
            $lines > 0 => str_repeat("\n", min(2, $lines)),
            str_contains($gap, self::CELL) => ' ',
            default => $gap,
        };
    }
}
