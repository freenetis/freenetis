<?php

declare(strict_types=1);

namespace App\Legacy\Preflight\Checks;

use App\Legacy\Preflight\Check;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Rows;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\SchemaMap;

/**
 * Duplicity proti unikátním klíčům cíle, které stará databáze nehlídala —
 * 10 IP adres v `ip_addresses`, klíče doplněné tabulkám bez primárního
 * klíče.
 *
 * Porovnává se tak, jak bude porovnávat Postgres: `citext` bez ohledu na
 * velikost písmen, ale s diakritikou; ostatní binárně. `utf8_czech_ci`
 * staré databáze by sloučilo i „a" s „á" a hlásilo duplicity, které
 * v cíli nebudou. NULL se nepočítá — v unikátním indexu se neporovnává.
 */
final class DuplicateCheck implements Check
{
    public function findings(SchemaMap $map): iterable
    {
        foreach ($map->convertedTables() as $table) {
            $legacyKeys = $map->legacy->uniqueKeys($table);

            foreach ($map->target->uniqueKeys($table) as $key) {
                $expressions = $this->expressions($map, $table, $key);

                if ($expressions !== [] && ! in_array($key, $legacyKeys, true)) {
                    yield from $this->check($map, $table, $key, $expressions);
                }
            }
        }
    }

    /**
     * @param  list<string>  $key
     * @return list<string> výrazy, podle kterých se porovnává (`:t` = kvalifikace tabulky), nebo nic, když klíč ve staré tabulce není celý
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
     * Řádky, které ve skupině stejných hodnot nejsou první (nejnižší id) —
     * ty, kterých se rozhodnutí týká; první zůstává.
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
