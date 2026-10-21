<?php

declare(strict_types=1);

namespace App\Ui\Grid\Query;

use App\Ui\Grid\Column;
use App\Ui\Grid\GridDefinition;
use App\Ui\Grid\Summary;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Souhrny sloupců nad celým odfiltrovaným výsledkem.
 *
 * Počítá se jedním dotazem; sčítat stránku by u financí znamenalo jiné
 * číslo, než jaké uživatel vidí jako výsledek filtru (kapitola 5.2.5).
 */
final class Summaries
{
    /**
     * @param  Builder<covariant Model>  $query
     * @return array<string, mixed>
     */
    public static function of(GridDefinition $grid, Builder $query): array
    {
        $wanted = array_filter(
            $grid->columns(),
            static fn (Column $column): bool => $column->summaryKind() instanceof Summary,
        );

        if ($wanted === []) {
            return [];
        }

        $counting = (clone $query)->toBase();
        $counting->orders = null;
        $counting->limit = null;
        $counting->offset = null;

        $aggregates = [];

        foreach ($wanted as $name => $column) {
            $kind = $column->summaryKind();

            if ($kind instanceof Summary) {
                $aggregates[$name] = (clone $counting)->aggregate($kind->value, [$name]);
            }
        }

        return $aggregates;
    }
}
