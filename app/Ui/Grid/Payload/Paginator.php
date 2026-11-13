<?php

declare(strict_types=1);

namespace App\Ui\Grid\Payload;

use App\Ui\Grid\GridState;

/**
 * Stránkovač v tom tvaru, ve kterém ho frontend čte.
 *
 * Klíče jsou zmrazené kontraktem včetně `first_page`/`last_page`, které
 * jsou někdy číslo a někdy `false`. Nové je `total_known`: u `logs`
 * (130 tis.), `transfers` (570 tis.) a `email_queues` (3,7 mil.) je přesný
 * `COUNT` drahý, takže grid umí režim „jen předchozí a další".
 */
final class Paginator
{
    /** @return array<string, mixed> */
    public static function of(GridState $state, GridLinks $links): array
    {
        $perPage = max(1, $state->perPage);

        // Bez přesného počtu je `total_items` dolní odhad: tolik, kolik se
        // přečetlo, plus jeden řádek, pokud další stránka je. Počítá se
        // z něj stejně jako z přesného počtu, takže za posledním řádkem
        // další stránka nevznikne.
        $totalPages = max(1, (int) ceil($state->totalItems / $perPage));

        $first = $state->offset() + 1;

        return [
            'base_url' => $links->to($state),
            'url' => $links->pageTemplate($state),
            'current_page' => $state->page,
            'items_per_page' => $perPage,
            'total_items' => $state->totalItems,
            'total_pages' => $totalPages,
            'total_known' => $state->totalKnown,
            'current_first_item' => $first,
            'current_last_item' => min($state->totalItems, $first + $perPage - 1),
            'first_page' => $state->page > 1 ? 1 : false,
            'last_page' => $state->totalKnown && $state->page < $totalPages ? $totalPages : false,
            'previous_page' => $state->page > 1 ? $state->page - 1 : false,
            'next_page' => $state->page < $totalPages ? $state->page + 1 : false,
            'sql_offset' => $state->offset(),
            'sql_limit' => $state->offset().', '.$perPage,
        ];
    }
}
