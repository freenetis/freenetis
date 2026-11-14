<?php

declare(strict_types=1);

namespace App\Ui\Grid\Query;

use App\Ui\Grid\ActionColumn;
use App\Ui\Grid\Column;
use App\Ui\Grid\GridDefinition;
use App\Ui\Grid\GridState;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Dotaz, který grid z deklarace a stavu složí.
 *
 * Pořadí je dané: nejdřív filtr a hledání (hledá se uvnitř
 * odfiltrovaného), pak počet, pak řazení a teprve nakonec `LIMIT`.
 * Souhrny se počítají **nad celým odfiltrovaným výsledkem, ne nad
 * stránkou** — součet na stránce by u financí říkal něco jiného, než co
 * uživatel vidí jako výsledek filtru.
 */
final class GridQuery
{
    /**
     * @param  Builder<covariant Model>  $query
     * @param  bool  $countExactly  `false` u velkých tabulek, kde je `COUNT` drahý
     */
    public static function load(
        GridDefinition $grid,
        Builder $query,
        GridState $state,
        bool $countExactly = true,
    ): GridDefinition {
        FilterApplier::apply($query, $state->filter->filter);
        SearchApplier::apply($query, $grid->searchableColumns(), $state->search);

        $summaries = Summaries::of($grid, $query);

        self::narrow($grid, $query);
        self::order($grid, $query, $state);

        // Bez přesného počtu se čte o řádek víc, než se vejde na stránku:
        // ten řádek je jediná odpověď na otázku, jestli další stránka je.
        // Bez něj stránkovač nabízel „další“ i za posledním řádkem.
        $rows = $query->offset($state->offset())->limit($state->perPage + ($countExactly ? 0 : 1))->get();

        if ($countExactly) {
            $total = $query->toBase()->getCountForPagination();
        } else {
            $total = $state->offset() + min($rows->count(), $state->perPage)
                + ($rows->count() > $state->perPage ? 1 : 0);
            $rows = $rows->slice(0, $state->perPage)->values();
        }

        return $grid
            ->state($state->withTotal($total, $countExactly)->withSummaries($summaries))
            ->rows($rows);
    }

    /**
     * Z databáze se čtou jen deklarované sloupce.
     *
     * Dotaz, který si výběr sloupců řídí sám — třeba kvůli aliasu
     * z `JOIN` —, se nechává být; tam už rozhodl volající.
     *
     * @param  Builder<covariant Model>  $query
     */
    private static function narrow(GridDefinition $grid, Builder $query): void
    {
        if ($query->getQuery()->columns !== null) {
            return;
        }

        $table = $query->getModel()->getTable();
        $names = [];

        foreach ($grid->columns() as $column) {
            if ($column instanceof ActionColumn) {
                foreach ($column->actions() as $action) {
                    $names[$action->name] = true;
                }

                continue;
            }

            $names[$column->name] = true;

            foreach ($column->readFields() as $field) {
                $names[$field] = true;
            }
        }

        $names[$query->getModel()->getKeyName()] = true;

        $query->select(array_map(
            static fn (string $name): string => $table.'.'.$name,
            array_keys($names),
        ));
    }

    /**
     * Řazení podle sloupce, který si o něj řekl.
     *
     * Sloupec smí řadit podle jiného jména, než jaké nese v buňce — typ
     * člena je číslo v `enum_types`, ale řadí se podle jeho jména
     * (`Column::sortBy()`).
     *
     * @param  Builder<covariant Model>  $query
     */
    private static function order(GridDefinition $grid, Builder $query, GridState $state): void
    {
        $columns = $grid->columns();

        foreach ($state->sort as $sorting) {
            $column = $columns[$sorting->column] ?? null;

            $query->orderBy(
                $column instanceof Column ? $column->sortColumn() : $sorting->column,
                $sorting->direction->value,
            );
        }

        if ($state->sort === []) {
            $query->orderBy($query->getModel()->getKeyName());
        }
    }
}
