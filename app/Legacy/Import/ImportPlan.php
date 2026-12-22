<?php

declare(strict_types=1);

namespace App\Legacy\Import;

use App\Legacy\Schema\ColumnPair;
use App\Legacy\Schema\SchemaMap;
use App\Legacy\Schema\SplitMembers;

/**
 * The load order: parent before child, so foreign keys hold after every
 * table, not only at the end.
 *
 * Where that is impossible, a table referring to itself
 * (`transfers.previous_transfer_id`) or two referring to each other
 * (`members.user_id` ↔ `users.member_id`), the column is loaded empty and
 * filled by a separate step once the referenced table is complete. That
 * needs neither a schema change nor the right to disable keys.
 */
final readonly class ImportPlan
{
    /**
     * @param  list<Step>  $steps
     * @param  array<string, list<string>>  $deferred  table => columns loaded empty at first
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
     * @return array<string, array<string, string>> table => column => referenced table
     */
    private static function edges(SchemaMap $map, array $tables): array
    {
        $edges = [];

        foreach ($tables as $table) {
            $edges[$table] = [];

            foreach ($map->target->foreignKeys($table) as $key) {
                $column = $key['columns'][0];
                // The operator is made by a step right after its subject is loaded.
                $parent = $key['foreign_table'] === 'operators' ? 'members' : $key['foreign_table'];
                $filled = $map->pair($table, $column) instanceof ColumnPair || in_array($column, SplitMembers::derivedColumns($table), true);

                if (count($key['columns']) === 1 && in_array($parent, $tables, true) && $filled) {
                    $edges[$table][$column] = $parent;
                }
            }
        }

        return $edges;
    }

    /**
     * @param  list<string>  $tables
     * @param  list<string>  $order
     * @param  array<string, array<string, string>>  $edges
     * @return list<string> tables whose parents are already in the order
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
     * A cycle is cut at a column that really lies in it and may stay empty
     * for a while, not at any reference that merely waits for a table of
     * the cycle.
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
                if (! in_array($parent, $order, true) && self::reaches($parent, $table, $order, $edges) && $map->pair($table, $column)?->target->nullable === true) {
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
     * The fill of a deferred column comes right after the table it refers to
     * (or after its own table, if that comes later).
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

            if ($table === 'members' && in_array('affiliations', $order, true)) {
                $steps[] = Step::semantic('operator');
            }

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
