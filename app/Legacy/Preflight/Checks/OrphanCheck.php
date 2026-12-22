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
        $checked = [];

        foreach ($map->convertedTables() as $table) {
            foreach ($map->target->foreignKeys($table) as $key) {
                $pair = count($key['columns']) === 1 ? $map->pair($table, $key['columns'][0]) : null;
                $parent = in_array($key['foreign_table'], $map->convertedTables(), true)
                    ? $map->pair($key['foreign_table'], $key['foreign_columns'][0])
                    : null;

                if (! $pair instanceof ColumnPair || ! $parent instanceof ColumnPair) {
                    continue;
                }

                // Two tables read from one, or a row that refers to itself by being split, ask the same question once.
                $question = "{$pair->table}.{$pair->name()} {$parent->table} ".$map->condition($key['foreign_table']);

                if (! isset($checked[$question]) && ($pair->table !== $parent->table || $pair->name() !== $parent->name())) {
                    $checked[$question] = true;
                    yield from $this->check($map, $table, $pair, $key['foreign_table'], $parent);
                }
            }
        }
    }

    /** @return iterable<Finding> */
    private function check(SchemaMap $map, string $table, ColumnPair $pair, string $parentTable, ColumnPair $parent): iterable
    {
        $column = "`{$pair->table}`.`{$pair->name()}`";
        $present = $map->condition($parentTable, 'p');
        $missing = "NOT EXISTS (SELECT 1 FROM `{$parent->table}` p WHERE p.`{$parent->name()}` = {$column}".($present === null ? '' : " AND {$present}").')';
        // Where only some rows of the parent count, so do only those of the child that refer to them.
        $own = $present === null ? null : $map->condition($table);
        $missing .= $own === null ? '' : " AND {$own}";
        $zeroIsNothing = $pair->target->nullable;

        $orphans = $missing." AND {$column} IS NOT NULL".($zeroIsNothing ? " AND {$column} <> 0" : '');
        $count = Sample::count($map, "SELECT COUNT(*) AS n FROM `{$pair->table}` WHERE {$orphans}");

        if ($count > 0) {
            yield new Finding(
                'reference.orphan',
                Severity::Blocker,
                $present === null
                    ? "Odkazuje na záznam v `{$parent->table}`, který neexistuje (ukázka: chybějící {$parent->name()})."
                    : "Patří členství, ale odkazuje na záznam v `{$parent->table}`, který neexistuje nebo je samotné sdružení, a to členem není (ukázka: {$parent->name()}).",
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
