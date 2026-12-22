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
 * Duplicates against the target's unique keys that the legacy database
 * did not enforce: 10 IP addresses in `ip_addresses`, and the keys added
 * to tables without a primary key.
 *
 * Compared the way Postgres will: `citext` case-insensitively but with
 * diacritics, everything else binary. The legacy `utf8_czech_ci` would
 * merge "a" with "á" and report duplicates the target will not have.
 * NULL is not counted; a unique index does not compare it.
 */
final class DuplicateCheck implements Check
{
    public function findings(SchemaMap $map): iterable
    {
        $checked = [];

        foreach ($map->convertedTables() as $table) {
            $source = $map->source($table);
            $legacyKeys = $map->legacy->uniqueKeys($source);

            foreach ($map->target->uniqueKeys($table) as $columns) {
                $key = $this->key($map, $table, array_values(array_diff($columns, SchemaMap::CONSTANT)));

                // The id or a legacy key among the columns tells the rows apart by itself.
                if ($key === [] || isset($checked[$question = $source.' '.implode(',', array_keys($key))]) || in_array(array_keys($key), $legacyKeys, true)) {
                    continue;
                }

                $checked[$question] = true;
                yield from $this->check($map, $table, array_keys($key), array_values($key));
            }
        }
    }

    /**
     * @param  list<string>  $columns  columns of the converted table
     * @return array<string, string> legacy column => expression to compare by (`:t` is the table qualifier); empty when the legacy table lacks part of the key
     */
    private function key(SchemaMap $map, string $table, array $columns): array
    {
        $key = [];

        foreach ($columns as $column) {
            $pair = $map->pair($table, $column);

            if (! $pair instanceof ColumnPair) {
                return [];
            }

            $key[$pair->name()] = $pair->target->typeName === 'citext'
                ? "CONVERT(LOWER(:t`{$pair->name()}`) USING utf8) COLLATE utf8_bin"
                : "BINARY :t`{$pair->name()}`";
        }

        return $key;
    }

    /**
     * @param  list<string>  $key
     * @param  list<string>  $expressions
     * @return iterable<Finding>
     */
    private function check(SchemaMap $map, string $table, array $key, array $expressions): iterable
    {
        $source = $map->source($table);
        $notNull = implode(' AND ', array_map(static fn (string $column): string => "`{$column}` IS NOT NULL", $key));
        $condition = $map->condition($table);
        $counted = $condition === null ? $notNull : "{$notNull} AND {$condition}";
        $groupBy = str_replace(':t', '', implode(', ', $expressions));
        $id = $map->legacy->hasId($source) ? 'MIN(`id`)' : 'NULL';
        $groups = "SELECT {$id} AS v, COUNT(*) AS c FROM `{$source}` WHERE {$counted} GROUP BY {$groupBy} HAVING COUNT(*) > 1";

        $count = Sample::count($map, "SELECT COALESCE(SUM(c), 0) AS n FROM ({$groups}) d");

        if ($count > 0) {
            yield new Finding(
                'unique.duplicate',
                Severity::Blocker,
                'Hodnoty, které cíl vyžaduje jedinečné, se opakují (ukázka: nejnižší id ve skupině).',
                $source,
                implode(',', $key),
                $count,
                Sample::column($map->legacy->connection()->select("SELECT v FROM ({$groups}) d ORDER BY v LIMIT ".Sample::SIZE)),
                rows: $map->legacy->hasId($source) ? new Rows($this->notFirst($map, $table, $expressions)) : null,
            );
        }
    }

    /**
     * Rows that are not the first (lowest id) in a group of equal values:
     * the decision is about them, the first one stays.
     *
     * @param  list<string>  $expressions
     */
    private function notFirst(SchemaMap $map, string $table, array $expressions): string
    {
        $source = $map->source($table);
        $condition = $map->condition($table);
        $first = $map->condition($table, 'd');
        $same = implode(' AND ', array_map(
            static fn (string $expression): string => str_replace(':t', 'd.', $expression).' = '.str_replace(':t', "`{$source}`.", $expression),
            $expressions,
        ));

        return "EXISTS (SELECT 1 FROM `{$source}` d WHERE {$same} AND d.`id` < `{$source}`.`id`".($first === null ? ')' : " AND {$first}) AND {$condition}");
    }
}
