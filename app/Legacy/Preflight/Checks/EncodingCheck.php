<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\SchemaMap;

/**
 * Text uložený dvakrát zakódovaný (N12) — UTF-8 přečtené jako Latin-1,
 * takže z „š" je „Å¡". Převod by ho přenesl tak, jak je, a nikdo by si
 * toho nevšiml, dokud by to nevyšlo na faktuře.
 *
 * Hledají se dvojznaky, které takhle vzniknou z českých písmen; v české
 * databázi se jinak neobjeví. Je to heuristika, proto varování.
 */
final class EncodingCheck implements Check
{
    /**
     * á é í ó ú ý č ď ě ň ř š ť ů ž po dvojím zakódování.
     *
     * Druhý bajt `č` (0x8D) a `ď` (0x8F) nemá cp1252 znak; latin1 v MySQL
     * je ale mapuje na řídicí U+008D a U+008F, takže i ty dvě dvojice jdou
     * napsat celé. Samotné „Ä" by hledat nešlo — to je německé písmeno.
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
