<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * The enums in `App\Models\Enums` and the columns cast to them, read from
 * the enum files and the model casts.
 *
 * Enums elsewhere (`App\Ui\Grid\Views\ViewKind` on `grid_views`) are not
 * about columns of the converted schema and stay out.
 */
final class ModelEnums
{
    /** @var list<array{enum: class-string, model: class-string<Model>, column: string}>|null */
    private static ?array $pairs = null;

    /**
     * The cases of an enum picked by class name.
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
     * Enum–column pairs as the model casts carry them. One enum may serve
     * several columns (`ApprovalState` for a request and a work), so the key
     * is the pair.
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
     * The pair for its readable line.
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
     * The pair as one readable line.
     *
     * @param  array{enum: class-string, model: class-string<Model>, column: string}  $pair
     */
    public static function label(array $pair): string
    {
        return class_basename($pair['enum']).' -> '.class_basename($pair['model']).'::'.$pair['column'];
    }
}
