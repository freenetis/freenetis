<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * Výčty v `App\Models\Enums` a sloupce, které se na ně castují.
 *
 * Obojí se čte z toho, co je: soubory výčtů a casty modelů. Seznam v testu
 * by se dal zapomenout doplnit zároveň s novým výčtem.
 */
final class ModelEnums
{
    /** @var array<class-string, array{class-string<Model>, string}>|null */
    private static ?array $map = null;

    /**
     * Případy výčtu, který se vybírá jménem třídy.
     *
     * @return list<\UnitEnum>
     */
    public static function casesOf(string $enum): array
    {
        if (! enum_exists($enum)) {
            throw new \RuntimeException($enum.' není výčet.');
        }

        return $enum::cases();
    }

    /** @return list<class-string> */
    public static function classes(): array
    {
        $classes = [];
        foreach (glob(dirname(__DIR__, 2).'/app/Models/Enums/*.php') ?: [] as $path) {
            /** @var class-string $enum */
            $enum = 'App\\Models\\Enums\\'.basename($path, '.php');
            if (enum_exists($enum)) {
                $classes[] = $enum;
            }
        }
        sort($classes);

        return $classes;
    }

    /**
     * Výčet => model a sloupec, který se na něj castuje.
     *
     * @return array<class-string, array{class-string<Model>, string}>
     */
    public static function all(): array
    {
        if (self::$map !== null) {
            return self::$map;
        }

        $map = [];
        foreach (ModelRelations::classes() as $class) {
            foreach ((new $class)->getCasts() as $column => $cast) {
                if (in_array($cast, self::classes(), true)) {
                    $map[$cast] = [$class, $column];
                }
            }
        }
        ksort($map);

        return self::$map = $map;
    }
}
