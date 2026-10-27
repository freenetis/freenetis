<?php

declare(strict_types=1);

namespace App\Legacy\Import;

use App\Legacy\Schema\SchemaMap;

/**
 * V jakém pořadí se tabulky nahrávají: rodič před potomkem, aby cizí klíče
 * platily po každé tabulce, ne až na konci.
 *
 * Kde to nejde — tabulka odkazuje sama na sebe (`transfers.previous_transfer_id`)
 * nebo dvě na sebe navzájem (`members.user_id` ↔ `users.member_id`) — se
 * sloupec nahraje prázdný a doplní samostatným krokem, až je odkazovaná
 * tabulka celá. Schéma ani oprávnění k vypínání klíčů to nepotřebuje.
 */
final readonly class ImportPlan
{
    /**
     * @param  list<Step>  $steps
     * @param  array<string, list<string>>  $deferred  tabulka => sloupce nahrané nejdřív prázdné
     */
    private function __construct(
        public array $steps,
        public array $deferred,
    ) {}

    public static function for(SchemaMap $map): self
    {
        $tables = $map->convertedTables();
        sort($tables);
        $edges = self::edges($map, $tables);
        $deferred = [];

        foreach ($edges as $table => $parents) {
            foreach ($parents as $column => $parent) {
                if ($parent === $table) {
                    $deferred[$table][$column] = $parent;
                    unset($edges[$table][$column]);
                }
            }
        }

        $order = [];

        while (count($order) < count($tables)) {
            $ready = self::ready($tables, $order, $edges);

            if ($ready === []) {
                [$table, $column] = self::breakCycle($map, $tables, $order, $edges);
                $deferred[$table][$column] = $edges[$table][$column];
                unset($edges[$table][$column]);

                continue;
            }

            array_push($order, ...$ready);
        }

        return new self(self::steps($order, $deferred), array_map(array_keys(...), $deferred));
    }

    /** @return list<string> */
    public function deferredColumns(string $table): array
    {
        return $this->deferred[$table] ?? [];
    }

    /**
     * @param  list<string>  $tables
     * @return array<string, array<string, string>> tabulka => sloupec => odkazovaná tabulka
     */
    private static function edges(SchemaMap $map, array $tables): array
    {
        $edges = [];

        foreach ($tables as $table) {
            $edges[$table] = [];

            foreach ($map->target->foreignKeys($table) as $key) {
                $column = $key['columns'][0];

                if (count($key['columns']) === 1 && in_array($key['foreign_table'], $tables, true) && isset($map->legacy->columns($table)[$column])) {
                    $edges[$table][$column] = $key['foreign_table'];
                }
            }
        }

        return $edges;
    }

    /**
     * @param  list<string>  $tables
     * @param  list<string>  $order
     * @param  array<string, array<string, string>>  $edges
     * @return list<string> tabulky, jejichž rodiče jsou už v pořadí
     */
    private static function ready(array $tables, array $order, array $edges): array
    {
        return array_values(array_filter(
            $tables,
            static fn (string $table): bool => ! in_array($table, $order, true)
                && array_diff(array_values($edges[$table]), $order) === [],
        ));
    }

    /**
     * Cyklus se rozetne na sloupci, který v něm opravdu leží a smí být
     * chvíli prázdný — ne na kterékoli vazbě, která jen čeká na tabulku
     * z cyklu.
     *
     * @param  list<string>  $tables
     * @param  list<string>  $order
     * @param  array<string, array<string, string>>  $edges
     * @return array{string, string}
     */
    private static function breakCycle(SchemaMap $map, array $tables, array $order, array $edges): array
    {
        foreach (array_diff($tables, $order) as $table) {
            foreach ($edges[$table] as $column => $parent) {
                if (! in_array($parent, $order, true) && self::reaches($parent, $table, $order, $edges) && ($map->target->column($table, $column)->nullable ?? false)) {
                    return [$table, $column];
                }
            }
        }

        throw new ImportFailure('Tabulky na sebe odkazují v kruhu přes povinné sloupce: '.implode(', ', array_diff($tables, $order)).'.');
    }

    /**
     * @param  list<string>  $order
     * @param  array<string, array<string, string>>  $edges
     */
    private static function reaches(string $from, string $to, array $order, array $edges): bool
    {
        $seen = [];
        $queue = [$from];

        while ($queue !== []) {
            $table = array_shift($queue);

            if ($table === $to) {
                return true;
            }

            if (isset($seen[$table]) || in_array($table, $order, true)) {
                continue;
            }

            $seen[$table] = true;
            array_push($queue, ...array_values($edges[$table] ?? []));
        }

        return false;
    }

    /**
     * Doplnění odloženého sloupce přijde hned za tabulkou, na kterou odkazuje
     * (nebo za tabulkou samou, je-li později).
     *
     * @param  list<string>  $order
     * @param  array<string, array<string, string>>  $deferred
     * @return list<Step>
     */
    private static function steps(array $order, array $deferred): array
    {
        $steps = [];

        foreach ($order as $position => $table) {
            $steps[] = Step::table($table);

            foreach ($deferred as $child => $columns) {
                foreach ($columns as $column => $parent) {
                    $last = max(array_search($child, $order, true), array_search($parent, $order, true));

                    if ($last === $position) {
                        $steps[] = Step::fill($child, $column);
                    }
                }
            }
        }

        return $steps;
    }
}
