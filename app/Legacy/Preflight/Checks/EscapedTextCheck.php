<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\ColumnPair;
use App\Legacy\Schema\EscapedText;
use App\Legacy\Schema\HtmlLayers;
use App\Legacy\Schema\SchemaMap;

/**
 * Plain text the legacy app stores escaped for HTML.
 *
 * The new version escapes on output, so an entity left in the text would be
 * read literally. Which columns hold plain text says `EscapedText`.
 */
final class EscapedTextCheck implements Check
{
    /** Exactly what `HtmlLayers::decode()` changes, or the protocol would count rows left as they were. */
    public const string ENTITY = '&(amp|lt|gt|quot|#0*(34|38|39|60|62)|#[xX]0*(22|26|27|3[cCeE]));';

    public function findings(SchemaMap $map): iterable
    {
        foreach ($map->allColumns() as $pair) {
            if (! $pair->legacy->isText()) {
                continue;
            }

            if ($pair->target->typeName === 'jsonb') {
                yield from $this->inJson($map, $pair);
            }

            if (in_array($pair->target->typeName, ['varchar', 'text', 'citext'], true)) {
                yield from $this->inText($map, $pair);
            }
        }
    }

    /** @return iterable<Finding> */
    private function inText(SchemaMap $map, ColumnPair $pair): iterable
    {
        foreach (EscapedText::rows($pair->table, $pair->name()) as [$layers, $rows]) {
            $finding = ColumnSql::finding(
                $map,
                $pair,
                "{$rows} AND ".$this->condition($pair),
                $layers === HtmlLayers::One ? 'value.escaped_html' : 'value.escaped_html_repeatedly',
                Severity::Info,
                $layers === HtmlLayers::One
                    ? 'Text uložený s HTML entitami se převede na prostý text.'
                    : 'Text uložený s HTML entitami, které přidávala každá úprava, se převede na prostý text.',
                [self::ENTITY],
            );

            if ($finding instanceof Finding) {
                yield $finding;
            }
        }
    }

    /** @return iterable<Finding> */
    private function inJson(SchemaMap $map, ColumnPair $pair): iterable
    {
        $finding = ColumnSql::finding(
            $map,
            $pair,
            $this->condition($pair),
            'value.escaped_html_in_json',
            Severity::Warning,
            'Text uvnitř JSON nese HTML entity. Převod ho nechává, jak je, takže ho čtenář uvidí i s nimi.',
            [self::ENTITY],
        );

        if ($finding instanceof Finding) {
            yield $finding;
        }
    }

    /** Binary, because PHP decodes `&lt;` and not `&LT;`. */
    private function condition(ColumnPair $pair): string
    {
        return ColumnSql::column($pair).' COLLATE utf8_bin REGEXP ?';
    }
}
