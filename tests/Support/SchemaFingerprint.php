<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Tvar cílové databáze, jak ho vidí Postgres, v kanonickém pořadí.
 *
 * Odpovídá na jedinou otázku (F2b.6, 5.8): nechal převod schéma tak, jak
 * ho postavily migrace? Čte se proto všechno, čím by do něj mohl zasáhnout
 * — schémata, tabulky, sloupce, omezení, indexy, sekvence, pohledy,
 * materializované pohledy, triggery, funkce, vlastní typy, komentáře
 * a rozšíření.
 *
 * Co se nečte, a proč:
 *
 * - **hodnoty sekvencí** — ty import posouvá za nahraná id a je to tak
 *   správně (drží to `ImportTest`); bere se jen definice sekvence;
 * - **objekty, které patří rozšíření** (`pg_depend`, `deptype = 'e'`) —
 *   PostGIS sám přidá 857 funkcí a 118 typů; že tam je, hlídá aspekt
 *   `extensions` s jeho verzí;
 * - **dočasné tabulky** (`pg_temp`) — ze schématu zmizí se spojením,
 *   takže převedená instalace je nemá; že po sobě krok uklidí, je na
 *   testu toho kroku, ne na tomhle;
 * - **práva, RLS, parametry úložiště a vlastníci** — mimo dosah převodu,
 *   který umí jen `Schema::create`/`drop` a `setval`.
 *
 * Co je v řádcích, měří `legacy:verify`.
 */
final class SchemaFingerprint
{
    /** Schémata, na která se koukáme: ne systémová, ne dočasná. */
    private const string SCHEMAS = "n.nspname NOT IN ('pg_catalog', 'information_schema')
        AND n.nspname NOT LIKE 'pg\\_temp%' AND n.nspname NOT LIKE 'pg\\_toast%'";

    /** @return array<string, list<string>> */
    public static function take(): array
    {
        $schemas = self::SCHEMAS;

        return [
            'schemas' => self::lines('SELECT n.nspname FROM pg_namespace n WHERE '.self::SCHEMAS),
            'tables' => self::lines(<<<SQL
                SELECT n.nspname || '.' || c.relname || ' ' || c.relkind::text || c.relpersistence::text
                FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace
                WHERE c.relkind IN ('r', 'p', 'v', 'm', 'f') AND {$schemas}
                SQL),
            'columns' => self::lines(<<<SQL
                SELECT n.nspname || '.' || c.relname || '.' || a.attname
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
                WHERE a.attnum > 0 AND NOT a.attisdropped
                    AND c.relkind IN ('r', 'p', 'v', 'm', 'f') AND {$schemas}
                SQL),
            'constraints' => self::lines(<<<SQL
                SELECT n.nspname || '.' || c.relname || ' ' || con.conname || ' ' || pg_get_constraintdef(con.oid)
                FROM pg_constraint con
                JOIN pg_class c ON c.oid = con.conrelid
                JOIN pg_namespace n ON n.oid = c.relnamespace
                WHERE {$schemas}
                SQL),
            'indexes' => self::lines(<<<SQL
                SELECT pg_get_indexdef(i.indexrelid) || CASE WHEN i.indisvalid THEN '' ELSE ' (invalid)' END
                FROM pg_index i
                JOIN pg_class c ON c.oid = i.indexrelid
                JOIN pg_namespace n ON n.oid = c.relnamespace
                WHERE {$schemas}
                SQL),
            'sequences' => self::lines(<<<SQL
                SELECT n.nspname || '.' || c.relname || ' ' || s.seqtypid::regtype::text
                    || ' start ' || s.seqstart || ' increment ' || s.seqincrement
                    || ' min ' || s.seqmin || ' max ' || s.seqmax
                    || CASE WHEN s.seqcycle THEN ' cycle' ELSE '' END
                    || COALESCE(' owned by ' || pg_get_serial_sequence(d.refobjid::regclass::text, a.attname), '')
                FROM pg_sequence s
                JOIN pg_class c ON c.oid = s.seqrelid
                JOIN pg_namespace n ON n.oid = c.relnamespace
                LEFT JOIN pg_depend d ON d.objid = s.seqrelid AND d.deptype = 'a'
                LEFT JOIN pg_attribute a ON a.attrelid = d.refobjid AND a.attnum = d.refobjsubid
                WHERE {$schemas}
                SQL),
            'views' => self::lines(<<<SQL
                SELECT n.nspname || '.' || c.relname || ' ' || pg_get_viewdef(c.oid)
                FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace
                WHERE c.relkind IN ('v', 'm') AND {$schemas}
                SQL),
            'triggers' => self::lines(<<<SQL
                SELECT pg_get_triggerdef(t.oid)
                FROM pg_trigger t
                JOIN pg_class c ON c.oid = t.tgrelid
                JOIN pg_namespace n ON n.oid = c.relnamespace
                WHERE NOT t.tgisinternal AND {$schemas}
                SQL),
            'functions' => self::lines(<<<SQL
                SELECT n.nspname || '.' || p.proname || '(' || pg_get_function_arguments(p.oid) || ') ' || md5(p.prosrc)
                FROM pg_proc p JOIN pg_namespace n ON n.oid = p.pronamespace
                WHERE {$schemas}
                    AND NOT EXISTS (SELECT 1 FROM pg_depend e WHERE e.objid = p.oid AND e.deptype = 'e')
                SQL),
            'types' => self::lines(<<<SQL
                SELECT n.nspname || '.' || t.typname || ' ' || t.typtype::text
                    || COALESCE(' = ' || (SELECT string_agg(l.enumlabel, ',' ORDER BY l.enumsortorder) FROM pg_enum l WHERE l.enumtypid = t.oid), '')
                    || CASE WHEN t.typtype = 'd' THEN ' of ' || format_type(t.typbasetype, t.typtypmod) ELSE '' END
                FROM pg_type t JOIN pg_namespace n ON n.oid = t.typnamespace
                WHERE t.typtype IN ('e', 'd', 'r') AND {$schemas}
                    AND NOT EXISTS (SELECT 1 FROM pg_depend e WHERE e.objid = t.oid AND e.deptype = 'e')
                SQL),
            'comments' => self::lines(<<<SQL
                SELECT n.nspname || '.' || c.relname
                    || COALESCE('.' || a.attname, '') || ' ' || de.description
                FROM pg_description de
                JOIN pg_class c ON c.oid = de.objoid
                JOIN pg_namespace n ON n.oid = c.relnamespace
                LEFT JOIN pg_attribute a ON a.attrelid = de.objoid AND a.attnum = de.objsubid AND de.objsubid > 0
                WHERE {$schemas}
                SQL),
            'extensions' => self::lines("SELECT e.extname || ' ' || e.extversion || ' in ' || n.nspname FROM pg_extension e JOIN pg_namespace n ON n.oid = e.extnamespace"),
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

        foreach (array_keys($before + $after) as $aspect) {
            foreach (self::surplus($after[$aspect] ?? [], $before[$aspect] ?? []) as $line) {
                $difference[] = "+ {$aspect}: {$line}";
            }

            foreach (self::surplus($before[$aspect] ?? [], $after[$aspect] ?? []) as $line) {
                $difference[] = "- {$aspect}: {$line}";
            }
        }

        sort($difference);

        return $difference;
    }

    /**
     * Řádky prvního seznamu, které druhý nemá, i s počtem kopií —
     * množinový `array_diff` by dvě kopie proti jedné přečetl jako žádný
     * rozdíl, a snímek by na jedinečnost řádků spoléhal mlčky.
     *
     * @param  list<string>  $lines
     * @param  list<string>  $other
     * @return list<string>
     */
    private static function surplus(array $lines, array $other): array
    {
        $counts = array_count_values($other);
        $surplus = [];

        foreach ($lines as $line) {
            if (($counts[$line] ?? 0) > 0) {
                $counts[$line]--;
            } else {
                $surplus[] = $line;
            }
        }

        return $surplus;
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
