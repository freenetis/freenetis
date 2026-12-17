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
 * References the target guards by a foreign key and the legacy database
 * did not: `ON DELETE CASCADE` was not carried out for devices, and 5 709
 * rows of `device_active_links_map` point at a device that does not exist.
 *
 * Legacy often uses `0` for "nothing". Where the target allows NULL it
 * becomes NULL by itself; otherwise it is an orphan like any other.
 */
final class OrphanCheck implements Check
{
    public function findings(SchemaMap $map): iterable
    {
        foreach ($map->convertedTables() as $table) {
            foreach ($map->target->foreignKeys($table) as $key) {
                $pair = $this->checkable($map, $table, $key);

                if ($pair instanceof ColumnPair) {
                    yield from $this->check($map, $pair, $key['foreign_table'], $key['foreign_columns'][0]);
                }
            }
        }
    }

    /** @param  array{columns: list<string>, foreign_table: string, foreign_columns: list<string>, on_delete: string}  $key */
    private function checkable(SchemaMap $map, string $table, array $key): ?ColumnPair
    {
        if (count($key['columns']) !== 1 || ! in_array($key['foreign_table'], $map->convertedTables(), true)) {
            return null;
        }

        foreach ($map->columns($table) as $pair) {
            if ($pair->name() === $key['columns'][0]) {
                return $pair;
            }
        }

        return null;
    }

    /** @return iterable<Finding> */
    private function check(SchemaMap $map, ColumnPair $pair, string $parent, string $parentColumn): iterable
    {
        $column = "`{$pair->table}`.`{$pair->name()}`";
        $missing = "NOT EXISTS (SELECT 1 FROM `{$parent}` p WHERE p.`{$parentColumn}` = {$column})";
        $zeroIsNothing = $pair->target->nullable;

        $orphans = $missing." AND {$column} IS NOT NULL".($zeroIsNothing ? " AND {$column} <> 0" : '');
        $count = Sample::count($map, "SELECT COUNT(*) AS n FROM `{$pair->table}` WHERE {$orphans}");

        if ($count > 0) {
            yield new Finding(
                'reference.orphan',
                Severity::Blocker,
                "Odkazuje na záznam v `{$parent}`, který neexistuje (ukázka: chybějící {$parentColumn}).",
                $pair->table,
                $pair->name(),
                $count,
                Sample::column($map->legacy->connection()->select(
                    "SELECT DISTINCT {$column} AS v FROM `{$pair->table}` WHERE {$orphans} ORDER BY v LIMIT ".Sample::SIZE,
                )),
                rows: new Rows($orphans),
            );
        }

        if ($zeroIsNothing) {
            yield from $this->zeros($map, $pair, $missing);
        }
    }

    /** @return iterable<Finding> */
    private function zeros(SchemaMap $map, ColumnPair $pair, string $missing): iterable
    {
        $zero = "`{$pair->table}`.`{$pair->name()}` = 0 AND {$missing}";
        $count = Sample::count($map, "SELECT COUNT(*) AS n FROM `{$pair->table}` WHERE {$zero}");

        if ($count > 0) {
            yield new Finding(
                'reference.zero_as_null',
                Severity::Info,
                'Hodnota 0 znamenala „nic" — převede se na NULL.',
                $pair->table,
                $pair->name(),
                $count,
                rows: new Rows($zero),
            );
        }
    }
}
