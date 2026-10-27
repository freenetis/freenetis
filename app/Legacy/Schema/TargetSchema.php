<?php

declare(strict_types=1);

namespace App\Legacy\Schema;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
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

    /** @var array<string, list<array{columns: list<string>, foreign_table: string, foreign_columns: list<string>, on_delete: string}>> */
    private array $foreignKeys = [];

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

    public function column(?string $table, ?string $column): ?TargetColumn
    {
        return $table === null || $column === null ? null : ($this->columns($table)[$column] ?? null);
    }

    /**
     * Přijme sloupec hodnotu? Ptá se rovnou Postgresu — přetypování na typ
     * sloupce zná formáty adres, dat i rozsahy čísel líp než cokoli
     * napsaného vedle. Délku textu hlídá zvlášť: na `varchar(n)` přetypování
     * dlouhý text tiše zkrátí.
     */
    public function accepts(TargetColumn $column, string $value): bool
    {
        if ($column->length() !== null && mb_strlen($value) > $column->length()) {
            return false;
        }

        try {
            DB::transaction(static fn (): mixed => DB::selectOne("SELECT CAST(? AS {$column->type}) AS v", [$value]));
        } catch (QueryException) {
            return false;
        }

        return true;
    }

    /** @return list<array{columns: list<string>, foreign_table: string, foreign_columns: list<string>, on_delete: string}> */
    public function foreignKeys(string $table): array
    {
        return $this->foreignKeys[$table] ??= array_map(static fn (array $key): array => [
            'columns' => $key['columns'],
            'foreign_table' => $key['foreign_table'],
            'foreign_columns' => $key['foreign_columns'],
            'on_delete' => $key['on_delete'] ?? 'no action',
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
