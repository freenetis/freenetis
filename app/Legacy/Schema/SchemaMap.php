<?php

declare(strict_types=1);

namespace App\Legacy\Schema;

/**
 * Tables and columns pair by name: a table missing from the target is not
 * converted (dropped module, local extension); a column missing from the
 * legacy database is new (`deleted_at`, an added `id`). The exceptions are
 * those of `SplitMembers`, where one legacy table fills several.
 *
 * A converted table is named as in the target. Findings and decisions name
 * the legacy table and column, which is what the admin has.
 */
final readonly class SchemaMap
{
    public function __construct(
        public LegacySchema $legacy,
        public TargetSchema $target,
    ) {}

    /**
     * Target tables named like a legacy table but holding something else:
     * Kohana's `sessions` are not Laravel's sessions.
     */
    public const array FRAMEWORK = ['sessions'];

    /** Columns that hold one value in every converted row, so they tell no two rows apart. */
    public const array CONSTANT = ['tenant_id', 'operator_id'];

    /** @return list<string> target tables that are converted */
    public function convertedTables(): array
    {
        $legacy = $this->legacy->tables();
        $named = array_intersect($legacy, $this->target->tables());
        $split = array_filter(
            array_keys(SplitMembers::SOURCES),
            fn (string $table): bool => in_array($this->source($table), $legacy, true) && in_array($table, $this->target->tables(), true),
        );

        return array_values(array_diff([...$named, ...$split], self::FRAMEWORK));
    }

    /** @return list<string> legacy tables the target has no place for */
    public function leftBehind(): array
    {
        return array_values(array_diff($this->legacy->tables(), $this->convertedTables()));
    }

    /** The legacy table a converted one is read from. */
    public function source(string $table): string
    {
        return SplitMembers::SOURCES[$table] ?? $table;
    }

    /** @return list<string> converted tables read from the legacy one */
    public function targets(string $legacy): array
    {
        return array_values(array_filter($this->convertedTables(), fn (string $table): bool => $this->source($table) === $legacy));
    }

    /** Which rows of its source a converted table takes, as SQL of the legacy database; null for all. */
    public function condition(string $table, ?string $alias = null): ?string
    {
        $condition = SplitMembers::ROWS[$table] ?? null;

        return $condition === null ? null : str_replace(':t', '`'.($alias ?? $this->source($table)).'`.', $condition);
    }

    /** @return list<ColumnPair> */
    public function columns(string $table): array
    {
        $source = $this->source($table);
        $target = $this->target->columns($table);
        $renamed = SplitMembers::RENAMED[$table] ?? [];
        $pairs = [];

        foreach ($this->legacy->columns($source) as $name => $column) {
            foreach (array_unique([$name, ...array_keys($renamed, $name, true)]) as $as) {
                if (isset($target[$as]) && ($renamed[$as] ?? $name) === $name) {
                    $pairs[] = new ColumnPair($source, $column, $target[$as]);
                }
            }
        }

        return $pairs;
    }

    /** The legacy column a column of a converted table is read from. */
    public function pair(string $table, string $column): ?ColumnPair
    {
        return array_find($this->columns($table), static fn (ColumnPair $pair): bool => $pair->target->name === $column);
    }

    /** Where a legacy column goes; the first of several places, which are all of one type. */
    public function targetColumn(?string $legacyTable, ?string $legacyColumn): ?TargetColumn
    {
        foreach ($legacyTable === null ? [] : $this->targets($legacyTable) as $table) {
            foreach ($this->columns($table) as $pair) {
                if ($pair->name() === $legacyColumn) {
                    return $pair->target;
                }
            }
        }

        return null;
    }

    /** @return list<ColumnPair> legacy columns of all converted tables, each once */
    public function allColumns(): array
    {
        $pairs = [];

        foreach ($this->convertedTables() as $table) {
            foreach ($this->columns($table) as $pair) {
                $pairs["{$pair->table}.{$pair->name()}"] ??= $pair;
            }
        }

        return array_values($pairs);
    }
}
