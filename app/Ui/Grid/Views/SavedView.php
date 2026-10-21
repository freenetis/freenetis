<?php

declare(strict_types=1);

namespace App\Ui\Grid\Views;

use App\Support\StringKeys;
use App\Ui\Grid\Column;
use App\Ui\Grid\Filter\FilterParser;
use App\Ui\Grid\GridDefinition;
use App\Ui\Grid\GridState;
use App\Ui\Grid\SortDirection;
use App\Ui\Grid\Sorting;

/**
 * Uložený pohled převedený na stav gridu.
 *
 * Ověřuje se při načtení, protože pohled je uživatelská data a deklarace
 * gridu se mezitím mohla změnit. Co se ověřit nepodaří, se **nezahazuje
 * potichu**: pohled se načte jako neúplný a `incomplete_filter` nese, co
 * z něj vypadlo a proč (kapitola 5.2.4).
 *
 * Pohled o SQL neví nic — nese jména polí, ne aliasy tabulek, takže ho
 * změna dotazu nerozbije. Právě v tom je celý rozdíl proti dnešním
 * `filter_queries`.
 */
final class SavedView
{
    public const int VERSION = 1;

    /** @param array<string, mixed> $definition */
    public static function stateFor(GridDefinition $grid, array $definition, int $page = 1): GridState
    {
        $filter = $definition['filter'] ?? [];

        return new GridState(
            page: max(1, $page),
            perPage: self::perPage($definition),
            sort: self::sort($grid, $definition['sort'] ?? []),
            filter: FilterParser::parse(is_array($filter) ? StringKeys::of($filter) : [], $grid->columns()),
            search: is_scalar($definition['search'] ?? null) ? trim((string) $definition['search']) : '',
            columns: self::columns($grid, $definition['columns'] ?? null),
        );
    }

    /** @param array<string, mixed> $definition */
    private static function perPage(array $definition): int
    {
        $perPage = $definition['per_page'] ?? null;

        return is_numeric($perPage) ? max(1, (int) $perPage) : 50;
    }

    /**
     * Řadit jde jen podle sloupce, který se k tomu přihlásil.
     *
     * @return list<Sorting>
     */
    private static function sort(GridDefinition $grid, mixed $sort): array
    {
        if (! is_array($sort)) {
            return [];
        }

        $sorting = [];

        foreach ($sort as $one) {
            $field = is_array($one) ? ($one['field'] ?? null) : null;
            $column = is_string($field) ? ($grid->columns()[$field] ?? null) : null;

            if (! $column instanceof Column || ! $column->isOrderable()) {
                continue;
            }

            $way = is_string($one['dir'] ?? null) ? SortDirection::tryFrom($one['dir']) : null;
            $sorting[] = new Sorting($column->name, $way ?? SortDirection::Asc);
        }

        return $sorting;
    }

    /** @return list<string>|null */
    private static function columns(GridDefinition $grid, mixed $columns): ?array
    {
        if (! is_array($columns)) {
            return null;
        }

        $declared = $grid->columns();

        return array_values(array_filter(
            array_map(static fn (mixed $one): string => is_scalar($one) ? (string) $one : '', $columns),
            static fn (string $name): bool => isset($declared[$name]),
        ));
    }
}
