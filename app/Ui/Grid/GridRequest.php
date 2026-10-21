<?php

declare(strict_types=1);

namespace App\Ui\Grid;

use App\Ui\Grid\Filter\FilterParser;
use App\Ui\Grid\Payload\Selector;

/**
 * Stav gridu přečtený z parametrů dotazu.
 *
 * Parametry jsou jmenované podle gridu (`g[<id>][page]`), takže se na
 * jednu stránku vejde gridů kolik je potřeba. Nejmenované `page`
 * a `per_page` zůstávají zkratkou pro **primární grid** stránky — díky
 * tomu zůstanou odkazy sdílitelné a tlačítko zpět funkční.
 */
final class GridRequest
{
    /** Strop na stránku. Bez něj by `per_page=1000000` vytáhlo celou tabulku. */
    public const int MAX_PER_PAGE = Selector::MINIMUM * Selector::MAX_MULTIPLIER;

    /** @param array<string, mixed> $query */
    public static function stateFor(GridDefinition $grid, array $query, bool $primary = false): GridState
    {
        $own = self::named($query, $grid->id);
        $shared = $primary ? $query : [];

        $perPage = self::integer($own, $shared, 'per_page', Selector::MINIMUM);
        $sort = self::sorting($grid, self::value($own, $shared, 'sort'), self::value($own, $shared, 'dir'));

        return new GridState(
            page: max(1, self::integer($own, $shared, 'page', 1)),
            perPage: max(1, min(self::MAX_PER_PAGE, $perPage)),
            sort: $sort,
            filter: FilterParser::parse(self::filter($own, $shared), $grid->columns()),
            search: trim(self::text($own, $shared, 'search')),
            columns: self::columns($grid, $own, $shared),
        );
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private static function named(array $query, string $gridId): array
    {
        $grids = $query['g'] ?? null;

        if (! is_array($grids) || ! isset($grids[$gridId]) || ! is_array($grids[$gridId])) {
            return [];
        }

        return self::stringKeyed($grids[$gridId]);
    }

    /**
     * Parametry dotazu mají klíče, jaké pošle klient — i čísla.
     *
     * @param  array<array-key, mixed>  $values
     * @return array<string, mixed>
     */
    private static function stringKeyed(array $values): array
    {
        $keyed = [];

        foreach ($values as $key => $value) {
            $keyed[(string) $key] = $value;
        }

        return $keyed;
    }

    /**
     * @param  array<string, mixed>  $own
     * @param  array<string, mixed>  $shared
     */
    private static function value(array $own, array $shared, string $key): mixed
    {
        return $own[$key] ?? $shared[$key] ?? null;
    }

    /**
     * @param  array<string, mixed>  $own
     * @param  array<string, mixed>  $shared
     */
    private static function integer(array $own, array $shared, string $key, int $default): int
    {
        $value = self::value($own, $shared, $key);

        return is_numeric($value) ? (int) $value : $default;
    }

    /**
     * @param  array<string, mixed>  $own
     * @param  array<string, mixed>  $shared
     */
    private static function text(array $own, array $shared, string $key): string
    {
        $value = self::value($own, $shared, $key);

        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * Řadit jde jen podle sloupce, který se k tomu přihlásil.
     *
     * @return list<Sorting>
     */
    private static function sorting(GridDefinition $grid, mixed $column, mixed $direction): array
    {
        if (! is_string($column)) {
            return [];
        }

        $declared = $grid->columns()[$column] ?? null;

        if (! $declared instanceof Column || ! $declared->isOrderable()) {
            return [];
        }

        $way = is_string($direction) ? SortDirection::tryFrom(strtolower($direction)) : null;

        return [new Sorting($column, $way ?? SortDirection::Asc)];
    }

    /**
     * @param  array<string, mixed>  $own
     * @param  array<string, mixed>  $shared
     * @return array<string, mixed>
     */
    private static function filter(array $own, array $shared): array
    {
        $filter = self::value($own, $shared, 'filter');

        if (is_string($filter)) {
            $filter = json_decode($filter, true);
        }

        return is_array($filter) ? self::stringKeyed($filter) : [];
    }

    /**
     * @param  array<string, mixed>  $own
     * @param  array<string, mixed>  $shared
     * @return list<string>|null
     */
    private static function columns(GridDefinition $grid, array $own, array $shared): ?array
    {
        $chosen = self::value($own, $shared, 'columns');

        if (is_string($chosen)) {
            $chosen = $chosen === '' ? [] : explode(',', $chosen);
        }

        if (! is_array($chosen)) {
            return null;
        }

        $declared = $grid->columns();

        return array_values(array_filter(
            array_map(static fn (mixed $one): string => is_scalar($one) ? (string) $one : '', $chosen),
            static fn (string $name): bool => isset($declared[$name]),
        ));
    }
}
