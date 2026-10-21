<?php

declare(strict_types=1);

namespace App\Ui\Grid;

/**
 * Sloupec s akcemi nad záznamem.
 *
 * Stará verze ho pojmenovala **jeho vlastním popiskem** („Akce"), takže
 * se klíč v řádku měnil s jazykem. Tady má stabilní jméno jako každý
 * jiný sloupec; frontend čte hodnotu podle `name`, takže se tím nic
 * nerozbije.
 */
final class ActionColumn extends Column
{
    /** @var list<RowAction> */
    private array $actions = [];

    private string $display = 'dropdown';

    public function add(RowAction $action): self
    {
        $this->actions[] = $action;

        return $this;
    }

    /** Akce vedle sebe místo v rozbalovacím seznamu. */
    public function inline(): self
    {
        $this->display = 'inline';

        return $this;
    }

    /** @return list<RowAction> */
    public function actions(): array
    {
        return $this->actions;
    }

    /** @return array<string, mixed> */
    public function toUiArray(): array
    {
        return [
            ...parent::toUiArray(),
            'order' => false,
            'actions_display' => $this->display,
            'actions_fields' => array_map(
                static fn (RowAction $action): array => $action->toUiArray(),
                $this->actions,
            ),
        ];
    }
}
