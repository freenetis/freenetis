<?php

declare(strict_types=1);

namespace App\Legacy\Preflight;

use App\Legacy\Preflight\Checks\Sample;
use App\Legacy\Resolutions;
use App\Legacy\Schema\ColumnPair;
use App\Legacy\Schema\SchemaMap;

/**
 * What goes along with the rows the import deletes by decision.
 *
 * Deleting 32 orphaned interfaces deletes their IP addresses too. It
 * follows what the target schema says, as if the new application deleted
 * the rows: `ON DELETE CASCADE` deletes the row, `SET NULL` empties the
 * reference; both are only reported. Where the schema forbids deletion
 * (`NO ACTION`, `RESTRICT`), the admin decides.
 *
 * Computed over the decisions, so it changes with them; a new blocking
 * finding appears only after the decision that causes it.
 */
final class Cascades
{
    /** The schema has no deeper chain of references; a guard against a cycle. */
    private const int DEPTH = 8;

    private const array DELETING = ['delete-rows', 'keep-lowest-id'];

    /**
     * @param  list<Finding>  $findings  check findings, already with decisions
     * @return list<Finding>
     */
    public function findings(SchemaMap $map, array $findings, Resolutions $resolutions): array
    {
        $found = [];

        foreach ($findings as $finding) {
            if ($finding->table !== null && $finding->rows instanceof Rows && self::deletes($finding)) {
                $found = [...$found, ...$this->from($map, $finding->table, $finding->rows, $resolutions, 1)];
            }
        }

        return $this->merged($map, $found, $resolutions);
    }

    public static function deletes(Finding $finding): bool
    {
        return in_array($finding->resolution, self::DELETING, true) || $finding->code === 'reference.cascade_delete';
    }

    /** @return list<Finding> */
    private function from(SchemaMap $map, string $parent, Rows $deleted, Resolutions $resolutions, int $depth): array
    {
        if ($depth > self::DEPTH) {
            return [];
        }

        $found = [];

        foreach ($this->children($map, $parent) as [$child, $column, $rule]) {
            $rows = new Rows("`{$child}`.`{$column}` IN (SELECT `id` FROM `{$parent}` WHERE {$deleted->where})", $deleted->bindings);
            $finding = $this->finding($map, $child, $column, $rule, $parent, $rows);

            if (! $finding instanceof Finding) {
                continue;
            }

            $finding = $resolutions->apply($finding);
            $found[] = $finding;

            if (self::deletes($finding)) {
                $found = [...$found, ...$this->from($map, $child, $rows, $resolutions, $depth + 1)];
            }
        }

        return $found;
    }

    /**
     * A row of the parent goes from every table it was split into, and so does what refers to any of them.
     *
     * @return list<array{string, string, string}> legacy table, its column and `ON DELETE` rule of the references to the parent
     */
    private function children(SchemaMap $map, string $parent): array
    {
        $children = [];
        $parents = $map->targets($parent);

        foreach ($map->convertedTables() as $table) {
            foreach ($map->target->foreignKeys($table) as $key) {
                $pair = $map->pair($table, $key['columns'][0]);

                if (in_array($key['foreign_table'], $parents, true) && $key['foreign_columns'] === ['id'] && count($key['columns']) === 1 && $pair instanceof ColumnPair && ($pair->table !== $parent || $pair->name() !== 'id')) {
                    $children["{$pair->table}.{$pair->name()}.{$key['on_delete']}"] = [$pair->table, $pair->name(), $key['on_delete']];
                }
            }
        }

        return array_values($children);
    }

    private function finding(SchemaMap $map, string $child, string $column, string $rule, string $parent, Rows $rows): ?Finding
    {
        $row = $map->legacy->connection()->selectOne("SELECT COUNT(*) AS n FROM `{$child}` WHERE {$rows->where}", $rows->bindings);
        $count = is_object($row) && is_numeric($row->n ?? null) ? (int) $row->n : 0;

        if ($count === 0) {
            return null;
        }

        [$code, $severity, $message] = match ($rule) {
            'cascade' => ['reference.cascade_delete', Severity::Info, "Odkazuje na řádek `{$parent}`, který převod maže — podle cílového schématu (ON DELETE CASCADE) se smaže s ním."],
            'set null' => ['reference.cascade_null', Severity::Info, "Odkazuje na řádek `{$parent}`, který převod maže — podle cílového schématu (ON DELETE SET NULL) se odkaz vyprázdní."],
            default => ['reference.cascade', Severity::Blocker, "Odkazuje na řádek `{$parent}`, který převod maže, a cílové schéma takové mazání nedovolí."],
        };

        return new Finding($code, $severity, $message, $child, $column, $count, Sample::ids($map, $child, $rows->where, $rows->bindings), rows: $rows);
    }

    /**
     * Several deletions may hit the same column; there is one decision, so
     * one finding.
     *
     * @param  list<Finding>  $found
     * @return list<Finding>
     */
    private function merged(SchemaMap $map, array $found, Resolutions $resolutions): array
    {
        $groups = [];

        foreach ($found as $finding) {
            $groups[$finding->code.' '.$finding->place()][] = $finding;
        }

        return array_values(array_map(fn (array $group): Finding => count($group) === 1 ? $group[0] : $this->union($map, $group, $resolutions), $groups));
    }

    /** @param  non-empty-list<Finding>  $group */
    private function union(SchemaMap $map, array $group, Resolutions $resolutions): Finding
    {
        $first = $group[0];
        $where = implode(' OR ', array_map(static fn (Finding $finding): string => '('.($finding->rows->where ?? 'FALSE').')', $group));
        $bindings = array_merge(...array_map(static fn (Finding $finding): array => $finding->rows->bindings ?? [], $group));
        $rows = new Rows($where, $bindings);
        $row = $map->legacy->connection()->selectOne("SELECT COUNT(*) AS n FROM `{$first->table}` WHERE {$where}", $bindings);
        $count = is_object($row) && is_numeric($row->n ?? null) ? (int) $row->n : 0;

        return $resolutions->apply(new Finding($first->code, $first->severity, $first->message, $first->table, $first->column, $count, Sample::ids($map, (string) $first->table, $where, $bindings), rows: $rows));
    }
}
