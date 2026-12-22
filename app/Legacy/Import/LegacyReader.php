<?php

declare(strict_types=1);

namespace App\Legacy\Import;

use App\Legacy\Preflight\Rows;
use App\Legacy\Schema\LegacySchema;
use App\Legacy\Schema\SchemaMap;
use Generator;
use Illuminate\Support\Facades\DB;
use PDO;
use Pdo\Mysql;

/**
 * Reads a legacy table row by row without loading it into memory
 * (`email_queues` has 2 GB), together with finding flags: `__f<n>` is 1
 * when the row meets the condition of the n-th finding.
 */
final readonly class LegacyReader
{
    private const array GEOMETRY = ['point', 'linestring', 'polygon', 'geometry', 'multipoint', 'multilinestring', 'multipolygon', 'geometrycollection'];

    public function __construct(private SchemaMap $map) {}

    /**
     * @param  string  $table  a converted table, read from its source with its rows only
     * @param  list<string>|null  $columns  legacy columns, null means all
     * @param  list<Rows>  $flags
     * @return Generator<int, array<string, mixed>>
     */
    public function rows(string $table, ?array $columns, array $flags): Generator
    {
        $source = $this->map->source($table);
        [$select, $bindings] = $this->select($source, $columns, $flags);
        $condition = $this->map->condition($table);
        $rows = ($condition === null ? '' : " WHERE {$condition}").($this->map->legacy->hasId($source) ? ' ORDER BY `id`' : '');

        $pdo = DB::connection(LegacySchema::CONNECTION)->getPdo();
        $pdo->setAttribute(Mysql::ATTR_USE_BUFFERED_QUERY, false);

        try {
            $statement = $pdo->prepare("SELECT {$select} FROM `{$source}`{$rows}");
            $statement->execute($bindings);

            while (is_array($row = $statement->fetch(PDO::FETCH_ASSOC))) {
                yield $row;
            }

            $statement->closeCursor();
        } finally {
            $pdo->setAttribute(Mysql::ATTR_USE_BUFFERED_QUERY, true);
        }
    }

    /**
     * @param  list<string>|null  $columns
     * @param  list<Rows>  $flags
     * @return array{string, list<string>}
     */
    private function select(string $table, ?array $columns, array $flags): array
    {
        $select = [];

        foreach ($this->map->legacy->columns($table) as $name => $column) {
            if ($columns === null || in_array($name, $columns, true)) {
                $select[] = in_array($column->dataType, self::GEOMETRY, true) ? "AsText(`{$name}`) AS `{$name}`" : "`{$name}`";
            }
        }

        $bindings = [];

        foreach ($flags as $index => $rows) {
            $select[] = "({$rows->where}) AS `__f{$index}`";
            array_push($bindings, ...$rows->bindings);
        }

        return [implode(', ', $select), $bindings];
    }
}
