<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Zadání schématu z `docs/schema-baseline/` a tvar, který z něj Postgres
 * udělal — aby šly porovnat.
 *
 * Zadání je generované z rozhodnutí se zdrojem (F1.2), baseline je zdroj
 * pravdy pro převod (5.8). Test mezi nimi hlídá, že se nerozejdou.
 */
final class BaselineBrief
{
    /** @var array{schema_version: string, tables: list<array<string, mixed>>}|null */
    private static ?array $brief = null;

    /**
     * Tabulky, které baseline staví.
     *
     * @return list<array<string, mixed>>
     */
    public static function tables(): array
    {
        $tables = [];
        foreach (self::load()['tables'] as $table) {
            if ($table['columns'] !== []) {
                $tables[] = $table;
            }
        }

        return $tables;
    }

    /** @return array<string, mixed> */
    public static function table(string $name): array
    {
        foreach (self::tables() as $table) {
            if ($table['name'] === $name) {
                return $table;
            }
        }

        throw new RuntimeException("Zadání tabulku `{$name}` nepopisuje.");
    }

    /**
     * Skutečné sloupce tabulky, zapsané stejnou notací jako zadání.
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

    /** @return list<string> sloupce, na kterých tabulka má cizí klíč */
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
        SQL, [$table]), 'name')));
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

    /** @return list<string> jména tabulek, které v databázi stojí */
    public static function tablesInDatabase(): array
    {
        return self::column(self::query(
            'SELECT tablename AS name FROM pg_tables WHERE schemaname = current_schema()'
        ), 'name');
    }

    /** Zápis Postgresu převedený na notaci zadání. */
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
     * Řádky jako pole řetězců — `DB::select()` sám vrací `mixed`.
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

    /** @return array{schema_version: string, tables: list<array<string, mixed>>} */
    private static function load(): array
    {
        if (self::$brief === null) {
            $path = dirname(__DIR__, 2).'/docs/schema-baseline/schema-baseline.json';
            $json = file_get_contents($path);
            if ($json === false) {
                throw new RuntimeException("Zadání schématu chybí: {$path}");
            }

            /** @var array{schema_version: string, tables: list<array<string, mixed>>} $brief */
            $brief = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
            self::$brief = $brief;
        }

        return self::$brief;
    }
}
