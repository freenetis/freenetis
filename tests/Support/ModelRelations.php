<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use RuntimeException;

/**
 * Modely, jejich vztahy a cizí klíče, které v databázi opravdu stojí.
 *
 * Vztahy se čtou odrazem a cizí klíče z katalogu Postgresu, ne ze seznamu
 * v kódu — seznam by se dal zapomenout aktualizovat zároveň s modelem.
 */
final class ModelRelations
{
    /**
     * Spojovací tabulky: dvojice cizích klíčů, kterou Eloquent obslouží
     * vazbou `belongsToMany`, takže vlastní model nepotřebují.
     *
     * @var list<string>
     */
    public const array PIVOTS = [
        'accounts_bank_accounts',
        'address_points_contacts',
        'address_points_files',
        'clouds_subnets',
        'clouds_users',
        'contacts_countries',
        'device_active_links_map',
        'dns_zones_map',
        'messages_ip_addresses',
        'tickets_files',
        'tickets_users',
        'users_contacts',
    ];

    /** @var list<class-string<Model>>|null */
    private static ?array $classes = null;

    /** @var array<class-string<Model>, array<string, Relation<Model, Model, mixed>>> */
    private static array $relations = [];

    /** @var array<string, class-string<Model>|null> */
    private static array $tables = [];

    /** @return list<class-string<Model>> */
    public static function classes(): array
    {
        if (self::$classes !== null) {
            return self::$classes;
        }

        $classes = [];
        foreach (glob(dirname(__DIR__, 2).'/app/Models/*.php') ?: [] as $path) {
            /** @var class-string<Model> $class */
            $class = 'App\\Models\\'.basename($path, '.php');
            if (! class_exists($class) || (new ReflectionClass($class))->isAbstract()) {
                continue;
            }
            $classes[] = $class;
        }
        sort($classes);

        return self::$classes = $classes;
    }

    /**
     * Vztahy jednoho modelu podle jeho návratových typů — jen ty, které
     * deklaruje kód projektu.
     *
     * @param  class-string<Model>  $class
     * @return array<string, Relation<Model, Model, mixed>>
     */
    public static function of(string $class): array
    {
        if (isset(self::$relations[$class])) {
            return self::$relations[$class];
        }

        $model = new $class;
        $relations = [];

        foreach ((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            $type = $method->getReturnType();
            if ($method->getNumberOfParameters() > 0 || ! $type instanceof ReflectionNamedType) {
                continue;
            }
            // Vztahy, které přinesl balíček (spatie `HasRoles`), drží jeho
            // konfigurace, ne schéma baseline — `teams()` míří na sloupec,
            // který bez zapnutých týmů nikde není.
            $file = $method->getFileName();
            if ($file === false || str_contains($file, '/vendor/')) {
                continue;
            }
            if (! is_subclass_of($type->getName(), Relation::class)) {
                continue;
            }

            /** @var Relation<Model, Model, mixed> $relation */
            $relation = $model->{$method->getName()}();
            $relations[$method->getName()] = $relation;
        }

        return self::$relations[$class] = $relations;
    }

    /**
     * Model nad tabulkou, nebo null u spojovací tabulky.
     *
     * @return class-string<Model>|null
     */
    public static function forTable(string $table): ?string
    {
        if (self::$tables === []) {
            foreach (self::classes() as $class) {
                self::$tables[(new $class)->getTable()] = $class;
            }
        }

        return self::$tables[$table] ?? null;
    }

    /**
     * Cizí klíče, které v databázi stojí.
     *
     * @return list<array{table: string, column: string, target: string}>
     */
    public static function foreignKeys(): array
    {
        $rows = DB::select(<<<'SQL'
            SELECT child.relname AS "table",
                   column_name.attname AS "column",
                   parent.relname AS "target"
            FROM pg_constraint
            JOIN pg_class child ON child.oid = pg_constraint.conrelid
            JOIN pg_class parent ON parent.oid = pg_constraint.confrelid
            JOIN pg_namespace ON pg_namespace.oid = child.relnamespace
            JOIN pg_attribute column_name
                ON column_name.attrelid = pg_constraint.conrelid
               AND column_name.attnum = pg_constraint.conkey[1]
            WHERE pg_constraint.contype = 'f'
              AND pg_namespace.nspname = 'public'
              AND array_length(pg_constraint.conkey, 1) = 1
            ORDER BY 1, 2
            SQL);

        $keys = [];
        foreach ($rows as $row) {
            if (! is_object($row)) {
                throw new RuntimeException('Katalog vrátil řádek, který není objekt.');
            }

            $values = get_object_vars($row);
            $table = $values['table'] ?? null;
            $column = $values['column'] ?? null;
            $target = $values['target'] ?? null;

            if (! is_string($table) || ! is_string($column) || ! is_string($target)) {
                throw new RuntimeException('Cizí klíč z katalogu nemá jméno tabulky, sloupce a cíle.');
            }

            $keys[] = ['table' => $table, 'column' => $column, 'target' => $target];
        }

        return $keys;
    }
}
