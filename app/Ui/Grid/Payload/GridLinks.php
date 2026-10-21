<?php

declare(strict_types=1);

namespace App\Ui\Grid\Payload;

use App\Ui\Grid\GridState;
use App\Ui\Grid\SortDirection;
use App\Ui\Grid\Sorting;

/**
 * Cíle, které grid posílá frontendu.
 *
 * Stará verze měla stav v **segmentech cesty**
 * (`users/show_all/50/id/DESC/page/1`), takže jedna stránka unesla jediný
 * stránkovatelný grid — a proto je 114 ze 190 gridů bez stránkování nad
 * neomezeným dotazem. Nově je stav v parametrech **jmenovaných podle
 * gridu**, takže se jich na stránku vejde kolik je potřeba.
 */
final readonly class GridLinks
{
    public function __construct(
        private string $gridId,
        private string $target,
    ) {}

    /** @param array<string, mixed> $overrides */
    public function to(GridState $state, array $overrides = []): string
    {
        $parameters = array_filter([
            'page' => $state->page > 1 ? $state->page : null,
            'per_page' => $state->perPage,
            'sort' => ($state->sort[0] ?? null)?->column,
            'dir' => ($state->sort[0] ?? null)?->direction->value,
            'search' => $state->search !== '' ? $state->search : null,
            ...$overrides,
        ], static fn (mixed $value): bool => $value !== null);

        return $this->target.'?'.http_build_query(['g' => [$this->gridId => $parameters]]);
    }

    /**
     * Odkaz, kterým se tabulka přeřadí podle daného sloupce.
     *
     * Sloupec, podle kterého se právě řadí, odkazuje na opačný směr;
     * ostatní začínají vzestupně. Stránka se vrací na první — jinak by
     * přeřazení skočilo doprostřed jiného výsledku.
     */
    public function sortBy(GridState $state, string $column): string
    {
        $current = $state->sortedBy($column);

        $direction = $current instanceof Sorting
            ? $current->direction->opposite()
            : SortDirection::Asc;

        return $this->to($state, ['page' => null, 'sort' => $column, 'dir' => $direction->value]);
    }

    /** Šablona, do které frontend doplní číslo stránky. */
    public function pageTemplate(GridState $state): string
    {
        return str_replace('%7Bpage%7D', '{page}', $this->to($state, ['page' => '{page}']));
    }
}
