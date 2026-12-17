<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\SchemaMap;

/**
 * Double-encoded text: UTF-8 read as Latin-1, so "š" became "Å¡". The
 * conversion would carry it as it is and nobody would notice until it
 * showed up on an invoice.
 *
 * Searched by the character pairs Czech letters turn into, which a Czech
 * database does not otherwise contain. A heuristic, hence a warning.
 */
final class EncodingCheck implements Check
{
    /**
     * á é í ó ú ý č ď ě ň ř š ť ů ž after double encoding.
     *
     * The second byte of `č` (0x8D) and `ď` (0x8F) has no cp1252 character,
     * but MySQL's latin1 maps them to the controls U+008D and U+008F, so both
     * pairs can be written whole. A lone "Ä" cannot be searched for: it is
     * a German letter.
     */
    private const array DOUBLE_ENCODED = ['Ã¡', 'Ã©', 'Ã­', 'Ã³', 'Ãº', 'Ã½', "Ä\u{8D}", "Ä\u{8F}", 'Ä›', 'Åˆ', 'Å™', 'Å¡', 'Å¥', 'Å¯', 'Å¾'];

    public function findings(SchemaMap $map): iterable
    {
        foreach ($map->allColumns() as $pair) {
            if (! $pair->legacy->isText() || ! in_array($pair->target->typeName, ['varchar', 'text', 'citext'], true)) {
                continue;
            }

            $column = ColumnSql::column($pair);
            $where = implode(' OR ', array_fill(0, count(self::DOUBLE_ENCODED), "{$column} COLLATE utf8_bin LIKE ?"));
            $bindings = array_map(static fn (string $pattern): string => '%'.$pattern.'%', self::DOUBLE_ENCODED);

            $row = $map->legacy->connection()->selectOne("SELECT COUNT(*) AS n FROM `{$pair->table}` WHERE {$where}", $bindings);
            $count = is_object($row) && is_numeric($row->n ?? null) ? (int) $row->n : 0;

            if ($count > 0) {
                yield new Finding('text.double_encoded', Severity::Warning, 'Text vypadá dvakrát zakódovaný (z „š" je „Å¡").', $pair->table, $pair->name(), $count, Sample::ids($map, $pair->table, $where, $bindings));
            }
        }
    }
}
