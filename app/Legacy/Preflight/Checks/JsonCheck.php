<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Rows;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\ColumnPair;
use App\Legacy\Schema\SchemaMap;

/**
 * Text, který se stává `jsonb` (5.16). MariaDB 10.1 nemá `JSON_VALID`,
 * takže se hodnoty čtou a ověřují tady. Prázdný řetězec je NULL.
 */
final class JsonCheck implements Check
{
    public function findings(SchemaMap $map): iterable
    {
        foreach ($map->allColumns() as $pair) {
            if ($pair->target->typeName !== 'jsonb') {
                continue;
            }

            $empty = ColumnSql::finding($map, $pair, ColumnSql::column($pair)." = ''", 'value.empty_as_null', Severity::Info, 'Prázdný řetězec se převede na NULL.');

            if ($empty instanceof Finding) {
                yield $empty;
            }

            $invalid = $this->invalid($map, $pair);

            if ($invalid instanceof Finding) {
                yield $invalid;
            }
        }
    }

    private function invalid(SchemaMap $map, ColumnPair $pair): ?Finding
    {
        $column = ColumnSql::column($pair);
        $id = $map->legacy->hasId($pair->table) ? '`id`' : 'NULL';
        $count = 0;
        $ids = [];

        foreach ($map->legacy->connection()->cursor("SELECT {$id} AS i, {$column} AS v FROM `{$pair->table}` WHERE {$column} IS NOT NULL AND {$column} <> ''") as $row) {
            $value = is_object($row) && is_string($row->v ?? null) ? $row->v : '';

            if (json_validate($value)) {
                continue;
            }

            $count++;

            if (is_object($row) && (is_int($row->i ?? null) || is_string($row->i ?? null))) {
                $ids[] = $row->i;
            }
        }

        // MariaDB JSON neověří, takže se řádky jmenují výčtem id. Tabulka
        // bez id je vyjmenovat nedá; import pak na neplatný JSON narazí sám
        // a skončí chybou, ne tichou ztrátou.
        $rows = $ids === [] ? null : new Rows('`id` IN ('.implode(', ', array_fill(0, count($ids), '?')).')', array_map(strval(...), $ids));

        return $count === 0 ? null : new Finding('value.invalid_json', Severity::Blocker, 'Text, který není platný JSON, ve sloupci, který je v cíli `jsonb`.', $pair->table, $pair->name(), $count, array_slice($ids, 0, Sample::SIZE), rows: $rows);
    }
}
