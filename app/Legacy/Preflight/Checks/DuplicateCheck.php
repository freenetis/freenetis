<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Rows;
use App\Legacy\Preflight\Severity;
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
        foreach ($map->convertedTables() as $table) {
            $legacyKeys = $map->legacy->uniqueKeys($table);

            foreach ($map->target->uniqueKeys($table) as $columns) {
                $key = array_values(array_diff($columns, SchemaMap::CONSTANT));
                $expressions = $this->expressions($map, $table, $key);

                if ($expressions !== [] && ! in_array($key, $legacyKeys, true)) {
                    yield from $this->check($map, $table, $key, $expressions);
                }
            }
        }
    }

    /**
     * @param  list<string>  $key
     * @return list<string> expressions to compare by (`:t` is the table qualifier); empty when the legacy table lacks part of the key
     */
    private function expressions(SchemaMap $map, string $table, array $key): array
    {
        $pairs = [];

        foreach ($map->columns($table) as $pair) {
            $pairs[$pair->name()] = $pair;
        }

        $expressions = [];

        foreach ($key as $column) {
            if (! isset($pairs[$column])) {
                return [];
            }

            $expressions[] = $pairs[$column]->target->typeName === 'citext'
                ? "CONVERT(LOWER(:t`{$column}`) USING utf8) COLLATE utf8_bin"
                : "BINARY :t`{$column}`";
        }

        return $expressions;
    }

    /**
     * @param  list<string>  $key
     * @param  list<string>  $expressions
     * @return iterable<Finding>
     */
    private function check(SchemaMap $map, string $table, array $key, array $expressions): iterable
    {
        $notNull = implode(' AND ', array_map(static fn (string $column): string => "`{$column}` IS NOT NULL", $key));
        $groupBy = str_replace(':t', '', implode(', ', $expressions));
        $id = $map->legacy->hasId($table) ? 'MIN(`id`)' : 'NULL';
        $groups = "SELECT {$id} AS v, COUNT(*) AS c FROM `{$table}` WHERE {$notNull} GROUP BY {$groupBy} HAVING COUNT(*) > 1";

        $count = Sample::count($map, "SELECT COALESCE(SUM(c), 0) AS n FROM ({$groups}) d");

        if ($count > 0) {
            yield new Finding(
                'unique.duplicate',
                Severity::Blocker,
                'Hodnoty, které cíl vyžaduje jedinečné, se opakují (ukázka: nejnižší id ve skupině).',
                $table,
                implode(',', $key),
                $count,
                Sample::column($map->legacy->connection()->select("SELECT v FROM ({$groups}) d ORDER BY v LIMIT ".Sample::SIZE)),
                rows: $map->legacy->hasId($table) ? new Rows($this->notFirst($table, $expressions)) : null,
            );
        }
    }

    /**
     * Rows that are not the first (lowest id) in a group of equal values:
     * the decision is about them, the first one stays.
     *
     * @param  list<string>  $expressions
     */
    private function notFirst(string $table, array $expressions): string
    {
        $same = implode(' AND ', array_map(
            static fn (string $expression): string => str_replace(':t', 'd.', $expression).' = '.str_replace(':t', "`{$table}`.", $expression),
            $expressions,
        ));

        return "EXISTS (SELECT 1 FROM `{$table}` d WHERE {$same} AND d.`id` < `{$table}`.`id`)";
    }
}
