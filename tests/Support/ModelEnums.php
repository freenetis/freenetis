<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * Výčty v `App\Models\Enums` a sloupce, které se na ně castují.
 *
 * Obojí se čte z toho, co je: soubory výčtů a casty modelů. Výčty mimo ten
 * adresář (`App\Ui\Grid\Views\ViewKind` na `grid_views`) sem nepatří —
 * ty nejsou o sloupcích převedeného schématu.
 */
final class ModelEnums
{
    /** @var list<array{enum: class-string, model: class-string<Model>, column: string}>|null */
    private static ?array $pairs = null;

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
     * Páry výčet–sloupec, jak je nesou casty modelů. Jeden výčet smí patřit
     * víc sloupcům (`ApprovalState` nese žádost i práci), takže klíčem je
     * dvojice, ne výčet.
     *
     * @return list<array{enum: class-string, model: class-string<Model>, column: string}>
     */
    public static function pairs(): array
    {
        if (self::$pairs !== null) {
            return self::$pairs;
        }

        $enums = self::classes();
        $pairs = [];
        foreach (ModelRelations::classes() as $class) {
            foreach ((new $class)->getCasts() as $column => $cast) {
                if (in_array($cast, $enums, true)) {
                    $pairs[] = ['enum' => $cast, 'model' => $class, 'column' => $column];
                }
            }
        }

        usort($pairs, static fn (array $a, array $b): int => self::label($a) <=> self::label($b));

        return self::$pairs = $pairs;
    }

    /**
     * Pár podle své čitelné řádky.
     *
     * @return array{enum: class-string, model: class-string<Model>, column: string}
     */
    public static function byLabel(string $label): array
    {
        foreach (self::pairs() as $pair) {
            if (self::label($pair) === $label) {
                return $pair;
            }
        }

        throw new \RuntimeException('Pár '.$label.' neexistuje.');
    }

    /**
     * Pár jako jedna čitelná řádka.
     *
     * @param  array{enum: class-string, model: class-string<Model>, column: string}  $pair
     */
    public static function label(array $pair): string
    {
        return class_basename($pair['enum']).' -> '.class_basename($pair['model']).'::'.$pair['column'];
    }
}
