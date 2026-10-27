<?php

declare(strict_types=1);

namespace App\Legacy\Schema;

use Illuminate\Support\Facades\Schema;

/**
 * Cílové schéma tak, jak ho postavily migrace. Převod schéma nikdy
 * negeneruje, jen do něj nahrává (5.8) — proto se ptá živé databáze, ne
 * dokumentace.
 */
final class TargetSchema
{
    /** @var array<string, array<string, TargetColumn>> */
    private array $columns = [];

    /** @return list<string> */
    public function tables(): array
    {
        return array_map(
            static fn (array $table): string => $table['name'],
            Schema::getTables(Schema::getCurrentSchemaName()),
        );
    }

    /** @return array<string, TargetColumn> */
    public function columns(string $table): array
    {
        return $this->columns[$table] ??= $this->read($table);
    }

    /** @return list<array{columns: list<string>, foreign_table: string, foreign_columns: list<string>}> */
    public function foreignKeys(string $table): array
    {
        return array_map(static fn (array $key): array => [
            'columns' => $key['columns'],
            'foreign_table' => $key['foreign_table'],
            'foreign_columns' => $key['foreign_columns'],
        ], Schema::getForeignKeys($table));
    }

    /**
     * Unikátní indexy včetně primárního klíče — tabulky bez klíče ho
     * v baseline dostaly ze svých sloupců a duplicita by ho porušila.
     *
     * @return list<list<string>>
     */
    public function uniqueKeys(string $table): array
    {
        $keys = [];

        foreach (Schema::getIndexes($table) as $index) {
            if ($index['unique']) {
                $keys[] = $index['columns'];
            }
        }

        return $keys;
    }

    /** @return array<string, TargetColumn> */
    private function read(string $table): array
    {
        $columns = [];

        foreach (Schema::getColumns($table) as $column) {
            $columns[$column['name']] = new TargetColumn(
                $column['name'],
                $column['type_name'],
                $column['type'],
                $column['nullable'],
                $column['default'] !== null || $column['auto_increment'],
            );
        }

        return $columns;
    }
}
