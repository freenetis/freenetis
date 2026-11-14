<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Tvar cílové databáze, jak ho vidí Postgres: tabulky, sloupce, omezení,
 * indexy, sekvence, pohledy a rozšíření, v kanonickém pořadí.
 *
 * Odpovídá na jedinou otázku (F2b.6, 5.8): nechal převod schéma tak, jak
 * ho postavily migrace? Proto se **nečtou hodnoty** sekvencí — ty import
 * posouvá za nahraná id a je to tak správně. Co je v řádcích, měří
 * `legacy:verify`.
 *
 * Dočasné tabulky kroků leží v `pg_temp`, kam tenhle snímek nevidí; ze
 * schématu zmizí samy se spojením, takže ani vidět nemají.
 */
final class SchemaFingerprint
{
    /** @return array<string, list<string>> */
    public static function take(): array
    {
        return [
            'tables' => self::lines(<<<'SQL'
                SELECT c.relkind::text || ' ' || c.relname
                FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace
                WHERE n.nspname = 'public' AND c.relkind IN ('r', 'p', 'v', 'm', 'f')
                SQL),
            'columns' => self::lines(<<<'SQL'
                SELECT c.relname || '.' || a.attname
                    || ' ' || format_type(a.atttypid, a.atttypmod)
                    || CASE WHEN a.attnotnull THEN ' not null' ELSE '' END
                    || COALESCE(' default ' || pg_get_expr(d.adbin, d.adrelid), '')
                    || COALESCE(' collate ' || co.collname, '')
                    || CASE WHEN a.attidentity <> '' THEN ' identity ' || a.attidentity::text ELSE '' END
                    || CASE WHEN a.attgenerated <> '' THEN ' generated ' || a.attgenerated::text ELSE '' END
                FROM pg_attribute a
                JOIN pg_class c ON c.oid = a.attrelid
                JOIN pg_namespace n ON n.oid = c.relnamespace
                LEFT JOIN pg_attrdef d ON d.adrelid = a.attrelid AND d.adnum = a.attnum
                LEFT JOIN pg_collation co ON co.oid = a.attcollation AND co.collname <> 'default'
                WHERE n.nspname = 'public' AND a.attnum > 0 AND NOT a.attisdropped
                    AND c.relkind IN ('r', 'p', 'v', 'm', 'f')
                SQL),
            'constraints' => self::lines(<<<'SQL'
                SELECT c.relname || ' ' || con.conname || ' ' || pg_get_constraintdef(con.oid)
                FROM pg_constraint con
                JOIN pg_class c ON c.oid = con.conrelid
                JOIN pg_namespace n ON n.oid = c.relnamespace
                WHERE n.nspname = 'public'
                SQL),
            'indexes' => self::lines("SELECT indexdef FROM pg_indexes WHERE schemaname = 'public'"),
            'sequences' => self::lines(<<<'SQL'
                SELECT sequence_name || ' ' || data_type || ' start ' || start_value
                    || ' increment ' || increment || ' cycle ' || cycle_option
                FROM information_schema.sequences WHERE sequence_schema = 'public'
                SQL),
            'views' => self::lines("SELECT viewname || ' ' || definition FROM pg_views WHERE schemaname = 'public'"),
            'extensions' => self::lines("SELECT extname || ' ' || extversion FROM pg_extension"),
        ];
    }

    /**
     * Co se mezi dvěma snímky změnilo: řádky, které přibyly (`+`) nebo
     * zmizely (`-`). Porovnání dvou seznamů by u jednoho přidaného řádku
     * ukázalo rozdíl i ve všech následujících a hledalo by se v tom.
     *
     * @param  array<string, list<string>>  $before
     * @param  array<string, list<string>>  $after
     * @return list<string>
     */
    public static function difference(array $before, array $after): array
    {
        $difference = [];

        foreach ($after as $aspect => $lines) {
            foreach (array_diff($lines, $before[$aspect] ?? []) as $line) {
                $difference[] = "+ {$aspect}: {$line}";
            }

            foreach (array_diff($before[$aspect] ?? [], $lines) as $line) {
                $difference[] = "- {$aspect}: {$line}";
            }
        }

        sort($difference);

        return $difference;
    }

    /** @return list<string> */
    private static function lines(string $sql): array
    {
        $lines = [];

        foreach (DB::select($sql) as $row) {
            $line = array_values((array) $row)[0] ?? null;

            if (! is_string($line)) {
                throw new RuntimeException("Snímek schématu nedostal text: {$sql}");
            }

            $lines[] = $line;
        }

        sort($lines);

        return $lines;
    }
}
