<?php

declare(strict_types=1);

namespace App\Legacy\Schema;

use App\Support\StringKeys;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The legacy database (connection `legacy`).
 *
 * Columns are read by its own query: `Schema::getColumns()` asks for
 * `generation_expression`, which MariaDB 10.1 lacks in `information_schema`.
 */
final class LegacySchema
{
    public const string CONNECTION = 'legacy';

    /** @var array<string, array<string, LegacyColumn>>|null */
    private ?array $columns = null;

    public function connection(): ConnectionInterface
    {
        return DB::connection(self::CONNECTION);
    }

    /** @return list<string> */
    public function tables(): array
    {
        return array_keys($this->all());
    }

    /** @return array<string, LegacyColumn> */
    public function columns(string $table): array
    {
        return $this->all()[$table] ?? [];
    }

    /** The schema version from the `config` table, or null when it is not there. */
    public function schemaVersion(): ?string
    {
        $version = $this->connection()->table('config')->where('name', 'db_schema_version')->value('value');

        return is_string($version) ? $version : null;
    }

    /** @return list<list<string>> columns of the legacy table's unique indexes */
    public function uniqueKeys(string $table): array
    {
        $keys = [];

        foreach (Schema::connection(self::CONNECTION)->getIndexes($table) as $index) {
            if ($index['unique']) {
                $keys[] = $index['columns'];
            }
        }

        return $keys;
    }

    /** A finding samples row ids, which a table without `id` cannot give. */
    public function hasId(string $table): bool
    {
        return isset($this->columns($table)['id']);
    }

    public function rowCount(string $table): int
    {
        return $this->connection()->table($table)->count();
    }

    /** @param  array<string, mixed>  $row */
    private function text(array $row, string $key): string
    {
        return is_scalar($row[$key] ?? null) ? (string) $row[$key] : '';
    }

    /** @return array<string, array<string, LegacyColumn>> */
    private function all(): array
    {
        if ($this->columns !== null) {
            return $this->columns;
        }

        $rows = $this->connection()->select(
            'SELECT table_name AS t, column_name AS c, data_type AS d, column_type AS ct, is_nullable AS n, character_maximum_length AS l
             FROM information_schema.columns c
             JOIN information_schema.tables t USING (table_schema, table_name)
             WHERE table_schema = DATABASE() AND t.table_type = ?
             ORDER BY table_name, ordinal_position',
            ['BASE TABLE'],
        );

        $columns = [];

        foreach ($rows as $row) {
            $row = StringKeys::of(is_object($row) ? get_object_vars($row) : []);
            $name = $this->text($row, 'c');
            $columns[$this->text($row, 't')][$name] = new LegacyColumn(
                $name,
                strtolower($this->text($row, 'd')),
                strtolower($this->text($row, 'ct')),
                $row['n'] === 'YES',
                is_numeric($row['l']) ? (int) $row['l'] : null,
            );
        }

        return $this->columns = $columns;
    }
}
