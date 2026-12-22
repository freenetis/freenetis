<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\SchemaMap;

/**
 * Plain text the legacy app stores escaped for HTML: `alpha34` escaped what
 * was stored raw in these columns, and new values are escaped on save.
 *
 * The new version escapes on output, so an entity left in the text would be
 * read literally. Other escaped columns are not listed: each must first be
 * told apart from one that holds HTML.
 */
final class EscapedTextCheck implements Check
{
    /** Table => columns that hold plain text only. */
    private const array COLUMNS = [
        'comments' => ['text'],
        'messages_ip_addresses' => ['comment'],
    ];

    /** Exactly what `Fate::unescaped()` decodes, or the protocol would count rows left as they were. */
    private const string ENTITY = '&(amp|lt|gt|quot|#0*(34|38|39|60|62)|#[xX]0*(22|26|27|3[cCeE]));';

    public function findings(SchemaMap $map): iterable
    {
        foreach ($map->allColumns() as $pair) {
            if (! in_array($pair->name(), self::COLUMNS[$pair->table] ?? [], true)) {
                continue;
            }

            $finding = ColumnSql::finding(
                $map,
                $pair,
                ColumnSql::column($pair).' COLLATE utf8_bin REGEXP ?',
                'value.escaped_html',
                Severity::Info,
                'Text uložený s HTML entitami se převede na prostý text.',
                [self::ENTITY],
            );

            if ($finding instanceof Finding) {
                yield $finding;
            }
        }
    }
}
