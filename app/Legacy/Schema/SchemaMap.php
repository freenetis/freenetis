<?php

declare(strict_types=1);

namespace App\Legacy\Schema;

/**
 * Tables and columns are not renamed, so they pair by name: a table
 * missing from the target is not converted (dropped module, local
 * extension); a column missing from the legacy database is new
 * (`deleted_at`, an added `id`).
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
    public const array CONSTANT = ['tenant_id'];

    /** @return list<string> tables that are converted */
    public function convertedTables(): array
    {
        return array_values(array_diff(array_intersect($this->legacy->tables(), $this->target->tables()), self::FRAMEWORK));
    }

    /** @return list<string> legacy tables the target has no place for */
    public function leftBehind(): array
    {
        return array_values(array_diff($this->legacy->tables(), $this->convertedTables()));
    }

    /** @return list<ColumnPair> */
    public function columns(string $table): array
    {
        $target = $this->target->columns($table);
        $pairs = [];

        foreach ($this->legacy->columns($table) as $name => $column) {
            if (isset($target[$name])) {
                $pairs[] = new ColumnPair($table, $column, $target[$name]);
            }
        }

        return $pairs;
    }

    /** @return list<ColumnPair> columns of all converted tables */
    public function allColumns(): array
    {
        $pairs = [];

        foreach ($this->convertedTables() as $table) {
            array_push($pairs, ...$this->columns($table));
        }

        return $pairs;
    }
}
