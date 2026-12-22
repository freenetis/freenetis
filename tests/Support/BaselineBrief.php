<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * The schema brief from `docs/schema-baseline/` and the shape Postgres made
 * of it, in a comparable form.
 *
 * The brief is generated from sourced decisions and the baseline is the
 * source of truth for the conversion; a test guards that they do not drift.
 *
 * @phpstan-type Column array{name: string, type: string, nullable: bool}
 * @phpstan-type ForeignKey array{column: string, references: array{table: string, column: string}}
 * @phpstan-type Table array{name: string, columns: list<Column>, primary_key: list<string>,
 *     foreign_keys: list<ForeignKey>, unique: list<list<string>>, indexes: list<list<string>>,
 *     soft_deletes: bool}
 */
final class BaselineBrief
{
    /** @var list<Table>|null */
    private static ?array $brief = null;

    private static ?string $lock = null;

    /** The legacy version the brief is verified against. */
    public static function schemaLock(): string
    {
        self::load();

        return self::$lock ?? throw new RuntimeException('Zadání schématu nenese zámek verze.');
    }

    /** @return list<string> names of the tables the baseline builds */
    public static function tableNames(): array
    {
        $names = [];
        foreach (self::load() as $table) {
            $names[] = $table['name'];
        }

        return $names;
    }

    /** @return list<string> tables the brief has soft-deleting */
    public static function softDeletedTables(): array
    {
        $names = [];
        foreach (self::load() as $table) {
            if ($table['soft_deletes']) {
                $names[] = $table['name'];
            }
        }

        return $names;
    }

    /**
     * The table's target columns according to the brief.
     *
     * @return array<string, array{type: string, nullable: bool}>
     */
    public static function columns(string $name): array
    {
        $columns = [];
        foreach (self::table($name)['columns'] as $column) {
            $columns[$column['name']] = [
                'type' => self::normaliseType($column['type']),
                'nullable' => $column['nullable'],
            ];
        }

        return $columns;
    }

    /** @return list<string> */
    public static function primaryKey(string $name): array
    {
        return self::table($name)['primary_key'];
    }

    /** @return list<string> columns the table should have a foreign key on */
    public static function foreignKeyColumns(string $name): array
    {
        $columns = [];
        foreach (self::table($name)['foreign_keys'] as $key) {
            $columns[] = $key['column'];
        }

        return array_values(array_unique($columns));
    }

    /** @return array<string, string> column => the table it should point at */
    public static function foreignKeyTargets(string $name): array
    {
        $targets = [];
        foreach (self::table($name)['foreign_keys'] as $key) {
            $targets[$key['column']] = $key['references']['table'];
        }

        ksort($targets);

        return $targets;
    }

    /** @return list<list<string>> */
    public static function uniqueIndexes(string $name): array
    {
        return self::table($name)['unique'];
    }

    /** @return list<list<string>> */
    public static function indexes(string $name): array
    {
        return self::table($name)['indexes'];
    }

    /**
     * The table's actual columns, in the notation of the brief.
     *
     * @return array<string, array{type: string, nullable: bool}>
     */
    public static function columnsInDatabase(string $table): array
    {
        $rows = self::query(<<<'SQL'
            SELECT a.attname AS name,
                   format_type(a.atttypid, a.atttypmod) AS type,
                   CASE WHEN a.attnotnull THEN 'no' ELSE 'yes' END AS nullable
            FROM pg_attribute a
            JOIN pg_class c ON c.oid = a.attrelid
            JOIN pg_namespace n ON n.oid = c.relnamespace
            WHERE n.nspname = current_schema()
              AND c.relname = ?
              AND a.attnum > 0
              AND NOT a.attisdropped
            ORDER BY a.attnum
        SQL, [$table]);

        $columns = [];
        foreach ($rows as $row) {
            $columns[$row['name'] ?? ''] = [
                'type' => self::normaliseType($row['type'] ?? ''),
                'nullable' => ($row['nullable'] ?? '') === 'yes',
            ];
        }

        return $columns;
    }

    /** @return list<string> */
    public static function primaryKeyInDatabase(string $table): array
    {
        return self::column(self::query(<<<'SQL'
            SELECT a.attname AS name
            FROM pg_index i
            JOIN pg_class c ON c.oid = i.indrelid
            JOIN pg_namespace n ON n.oid = c.relnamespace
            JOIN pg_attribute a ON a.attrelid = c.oid AND a.attnum = ANY (i.indkey)
            WHERE n.nspname = current_schema()
              AND c.relname = ?
              AND i.indisprimary
            ORDER BY array_position(i.indkey, a.attnum)
        SQL, [$table]), 'name');
    }

    /** @return list<string> columns the table has a foreign key on */
    public static function foreignKeyColumnsInDatabase(string $table): array
    {
        return array_values(array_unique(self::column(self::query(<<<'SQL'
            SELECT a.attname AS name
            FROM pg_constraint k
            JOIN pg_class c ON c.oid = k.conrelid
            JOIN pg_namespace n ON n.oid = c.relnamespace
            JOIN pg_attribute a ON a.attrelid = c.oid AND a.attnum = ANY (k.conkey)
            WHERE n.nspname = current_schema()
              AND c.relname = ?
              AND k.contype = 'f'
              AND cardinality(k.conkey) = 1
        SQL, [$table]), 'name')));
    }

    /** @return array<string, string> column => the table it points at */
    public static function foreignKeyTargetsInDatabase(string $table): array
    {
        $rows = self::query(<<<'SQL'
            SELECT a.attname AS name, t.relname AS target
            FROM pg_constraint k
            JOIN pg_class c ON c.oid = k.conrelid
            JOIN pg_class t ON t.oid = k.confrelid
            JOIN pg_namespace n ON n.oid = c.relnamespace
            JOIN pg_attribute a ON a.attrelid = c.oid AND a.attnum = ANY (k.conkey)
            WHERE n.nspname = current_schema()
              AND c.relname = ?
              AND k.contype = 'f'
              AND cardinality(k.conkey) = 1
        SQL, [$table]);

        $targets = [];
        foreach ($rows as $row) {
            $column = $row['name'] ?? null;
            $target = $row['target'] ?? null;
            if (is_string($column) && is_string($target)) {
                $targets[$column] = $target;
            }
        }

        ksort($targets);

        return $targets;
    }

    /** @return list<list<string>> */
    public static function uniqueIndexesInDatabase(string $table): array
    {
        $rows = self::query(<<<'SQL'
            SELECT string_agg(a.attname, ',' ORDER BY array_position(i.indkey, a.attnum)) AS columns
            FROM pg_index i
            JOIN pg_class c ON c.oid = i.indrelid
            JOIN pg_namespace n ON n.oid = c.relnamespace
            JOIN pg_attribute a ON a.attrelid = c.oid AND a.attnum = ANY (i.indkey)
            WHERE n.nspname = current_schema()
              AND c.relname = ?
              AND i.indisunique
              AND NOT i.indisprimary
            GROUP BY i.indexrelid
        SQL, [$table]);

        $indexes = [];
        foreach ($rows as $row) {
            $indexes[] = explode(',', $row['columns'] ?? '');
        }

        return $indexes;
    }

    /** @return list<list<string>> indexes other than the primary key */
    public static function indexesInDatabase(string $table): array
    {
        $rows = self::query(<<<'SQL'
            SELECT string_agg(a.attname, ',' ORDER BY array_position(i.indkey, a.attnum)) AS columns
            FROM pg_index i
            JOIN pg_class c ON c.oid = i.indrelid
            JOIN pg_namespace n ON n.oid = c.relnamespace
            JOIN pg_attribute a ON a.attrelid = c.oid AND a.attnum = ANY (i.indkey)
            WHERE n.nspname = current_schema()
              AND c.relname = ?
              AND NOT i.indisprimary
            GROUP BY i.indexrelid
        SQL, [$table]);

        $indexes = [];
        foreach ($rows as $row) {
            $indexes[] = explode(',', $row['columns'] ?? '');
        }

        return $indexes;
    }

    /** @return list<string> names of the tables present in the database */
    public static function tablesInDatabase(): array
    {
        return self::column(self::query(
            'SELECT tablename AS name FROM pg_tables WHERE schemaname = current_schema()'
        ), 'name');
    }

    /** Postgres's notation converted to that of the brief. */
    public static function normaliseType(string $type): string
    {
        $type = preg_replace('/\s+/', ' ', trim($type)) ?? $type;

        $names = [
            'character varying' => 'varchar',
            'character' => 'char',
            'timestamp with time zone' => 'timestamptz',
            'timestamp without time zone' => 'timestamp',
        ];
        foreach ($names as $postgres => $brief) {
            if ($type === $postgres || str_starts_with($type, $postgres.'(')) {
                $type = $brief.substr($type, strlen($postgres));
                break;
            }
        }

        return (string) preg_replace('/,\s*/', ', ', $type);
    }

    /**
     * @param  list<array<string, string|null>>  $rows
     * @return list<string>
     */
    private static function column(array $rows, string $key = 'name'): array
    {
        $values = [];
        foreach ($rows as $row) {
            $values[] = $row[$key] ?? '';
        }

        return $values;
    }

    /**
     * Rows as arrays of strings; `DB::select()` itself returns `mixed`.
     *
     * @param  list<string>  $bindings
     * @return list<array<string, string|null>>
     */
    private static function query(string $sql, array $bindings = []): array
    {
        $rows = [];
        foreach (DB::select($sql, $bindings) as $row) {
            $values = [];
            foreach ((array) $row as $key => $value) {
                $values[(string) $key] = is_scalar($value) ? (string) $value : null;
            }
            $rows[] = $values;
        }

        return $rows;
    }

    /** @return Table */
    private static function table(string $name): array
    {
        foreach (self::load() as $table) {
            if ($table['name'] === $name) {
                return $table;
            }
        }

        throw new RuntimeException("Zadání tabulku `{$name}` nepopisuje.");
    }

    /**
     * The tables of the brief the baseline builds.
     *
     * @return list<Table>
     */
    private static function load(): array
    {
        if (self::$brief === null) {
            $path = dirname(__DIR__, 2).'/docs/schema-baseline/schema-baseline.json';
            $json = file_get_contents($path);
            if ($json === false) {
                throw new RuntimeException("Zadání schématu chybí: {$path}");
            }

            /** @var array{schema_lock?: string, tables: list<Table>} $brief */
            $brief = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

            self::$lock = $brief['schema_lock'] ?? null;

            $tables = [];
            foreach ($brief['tables'] as $table) {
                if ($table['columns'] !== []) {
                    $tables[] = $table;
                }
            }
            self::$brief = $tables;
        }

        return self::$brief;
    }
}
