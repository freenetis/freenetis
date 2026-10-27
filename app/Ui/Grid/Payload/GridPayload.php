<?php

declare(strict_types=1);

namespace App\Ui\Grid\Payload;

use App\Ui\Grid\BulkAction;
use App\Ui\Grid\Column;
use App\Ui\Grid\GridButton;
use App\Ui\Grid\GridDefinition;
use App\Ui\Grid\Rows\BackendCallbacks;
use App\Ui\Grid\Rows\Datasource;

/**
 * Grid v tom tvaru, ve kterém ho frontend čte.
 *
 * Klíče jsou zmrazené kontraktem (`contract/schema/grid.json`) včetně
 * těch, které nová verze nepoužívá — `separator`, `form`,
 * `form_submit_value` — protože je frontend čte. Nové klíče se smí
 * přidávat: pravidlo hybridního provozu říká, že změny jsou aditivní.
 */
final class GridPayload
{
    /** @return array<string, mixed> */
    public static function of(GridDefinition $grid): array
    {
        $state = $grid->currentState();
        $links = new GridLinks($grid->id, $grid->target);

        return [
            'id' => $grid->id,
            'fields' => self::fields($grid, $links),
            'datasource' => (new Datasource(app(BackendCallbacks::class)))->of($grid),
            'method' => 'post',
            'filter' => $state->filter->filter->toUiArray(),
            'form' => false,
            'form_submit_value' => '',
            'form_extra_buttons' => [],
            'selectable' => $grid->isSelectable(),
            'separator' => '',
            'action_fields' => [],
            'buttons' => array_map(static fn (GridButton $button): array => $button->toUiArray(), $grid->buttons()),
            'bulk_actions' => array_map(static fn (BulkAction $action): array => $action->toUiArray(), $grid->bulkActions()),
            'items_per_page' => $grid->isPaged() ? $state->perPage : null,
            'paginator' => $grid->isPaged() ? Paginator::of($state, $links) : null,
            'selector' => $grid->isPaged() ? Selector::of($state, $links) : null,
            'leave_confirm' => $grid->leaveConfirmMessage(),
            'mobile_layout' => $grid->mobile()?->toUiArray(),
            ...self::additions($grid),
        ];
    }

    /**
     * Klíče, které stará verze nemá (kapitola 5.2.5).
     *
     * `incomplete_filter` nese, co z uloženého pohledu vypadlo a proč —
     * pohled se nezahazuje potichu.
     *
     * @return array<string, mixed>
     */
    private static function additions(GridDefinition $grid): array
    {
        $state = $grid->currentState();

        return [
            'search' => $state->search,
            'searchable' => array_map(
                static fn (Column $column): string => $column->name,
                $grid->searchableColumns(),
            ),
            'summaries' => $state->summaries,
            'group_by' => $grid->groupColumn(),
            'record_url' => $grid->recordTarget(),
            'row_tone' => $grid->toneColumn(),
            'incomplete_filter' => $state->filter->rejected(),
        ];
    }

    /**
     * Pole s doplněným stavem řazení.
     *
     * `direction` i `return_link` závisí na tom, podle čeho se právě řadí,
     * takže je sloupec sám o sobě neví.
     *
     * @return list<array<string, mixed>>
     */
    private static function fields(GridDefinition $grid, GridLinks $links): array
    {
        $state = $grid->currentState();
        $fields = [];

        foreach ($grid->visibleColumns() as $column) {
            $field = $column->toUiArray();

            if ($column->isOrderable()) {
                $field['direction'] = $state->sortedBy($column->name)?->direction->value;
                $field['return_link'] = $links->sortBy($state, $column->name);
            }

            $fields[] = $field;
        }

        return $fields;
    }
}
