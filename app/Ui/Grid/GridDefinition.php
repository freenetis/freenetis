<?php

declare(strict_types=1);

namespace App\Ui\Grid;

use App\Ui\Envelope\UiPayload;
use App\Ui\Grid\Payload\GridPayload;

/**
 * Popis jedné tabulky, kterou frontend vykreslí (kapitola 5.2).
 *
 * Dvě věci se tím opravují **konstrukcí**, ne dodatečně:
 *
 * * do odpovědi se dostane jen to, co je deklarované jako sloupec. Stará
 *   verze serializovala celý řádek ORM, a proto `users/show_all` dodnes
 *   posílá hash hesla i aplikační heslo v otevřeném tvaru,
 * * cíle jsou relativní a jazykově neutrální, takže je frontend nemusí
 *   přepisovat (kapitola 4.1).
 *
 * Grid má povinně **stabilní `id`**. Ve staré verzi se odvozovalo z URL,
 * takže všechny čtyři gridy na `users/show` sdílely jedno — a na jednu
 * stránku se tím vešel jediný stránkovatelný grid.
 */
final class GridDefinition implements UiPayload
{
    /** @var array<string, Column> */
    private array $columns = [];

    /** @var list<GridButton> */
    private array $buttons = [];

    /** @var list<BulkAction> */
    private array $bulkActions = [];

    private bool $selectable = false;

    private ?MobileLayout $mobile = null;

    private ?string $recordUrl = null;

    private ?string $rowTone = null;

    private ?string $groupBy = null;

    private ?string $leaveConfirm = null;

    private ?Sorting $defaultSort = null;

    private bool $paged = true;

    private GridState $state;

    /** @var iterable<array-key, mixed> */
    private iterable $rows = [];

    /**
     * @param  string  $id  stabilní identita gridu, např. `users-show-all-grid`
     * @param  string  $target  relativní cesta, na které grid žije
     */
    public function __construct(
        public readonly string $id,
        public readonly string $target,
    ) {
        $this->state = new GridState;
    }

    public static function for(string $id, string $target): self
    {
        return new self($id, $target);
    }

    public function column(string $name, ?string $label = null): Column
    {
        return $this->columns[$name] = new Column($name, $label);
    }

    public function actions(string $label, string $name = 'actions'): ActionColumn
    {
        $column = new ActionColumn($name, $label);
        $this->columns[$name] = $column;

        return $column;
    }

    public function button(string $target, string $label): GridButton
    {
        return $this->buttons[] = new GridButton($target, $label);
    }

    public function bulkAction(string $target, string $label): BulkAction
    {
        $this->selectable = true;

        return $this->bulkActions[] = new BulkAction($target, $label);
    }

    public function selectable(bool $selectable = true): self
    {
        $this->selectable = $selectable;

        return $this;
    }

    public function mobileLayout(MobileLayout $layout): self
    {
        $this->mobile = $layout;

        return $this;
    }

    /** Kam vede kliknutí na řádek — relativní cíl, doplněný o `id` záznamu. */
    public function recordUrl(string $target): self
    {
        $this->recordUrl = $target;

        return $this;
    }

    /**
     * Sloupec, podle kterého se řádek obarví.
     *
     * Nahrazuje prezentační callbacky, které ve staré verzi vracely
     * rovnou kus HTML s třídou.
     */
    public function rowTone(string $column): self
    {
        $this->rowTone = $column;

        return $this;
    }

    /** Seskupení řádků; platí nad celým odfiltrovaným výsledkem. */
    public function groupBy(string $column): self
    {
        $this->groupBy = $column;

        return $this;
    }

    public function leaveConfirm(string $message): self
    {
        $this->leaveConfirm = $message;

        return $this;
    }

    /** Bez stránkování (`use_paginator => false`) — jen pro výpis omezený svou povahou. */
    public function unpaged(): self
    {
        $this->paged = false;

        return $this;
    }

    public function isPaged(): bool
    {
        return $this->paged;
    }

    /** Řazení, dokud si uživatel nevybere jiné — jako `order_by` ve staré verzi. */
    public function defaultSort(string $column, SortDirection $direction = SortDirection::Asc): self
    {
        $this->defaultSort = new Sorting($column, $direction);

        return $this;
    }

    /** @return list<Sorting> */
    public function defaultSorting(): array
    {
        return $this->defaultSort instanceof Sorting ? [$this->defaultSort] : [];
    }

    public function state(GridState $state): self
    {
        $this->state = $state;

        return $this;
    }

    /** @param iterable<array-key, mixed> $rows */
    public function rows(iterable $rows): self
    {
        $this->rows = $rows;

        return $this;
    }

    /** @return array<string, Column> */
    public function columns(): array
    {
        return $this->columns;
    }

    /**
     * Sloupce, které uživatel uvidí.
     *
     * Viditelnost je **prezentace, ne oprávnění**: sloupec, na který
     * uživatel nemá právo, se nedeklaruje vůbec. Teprve nad deklarovanými
     * rozhoduje výběr.
     *
     * @return array<string, Column>
     */
    public function visibleColumns(): array
    {
        $chosen = $this->state->columns;

        return array_filter(
            $this->columns,
            fn (Column $column): bool => $chosen === null
                ? $column->isVisible()
                : in_array($column->name, $chosen, true) || $column instanceof ActionColumn,
        );
    }

    /** @return list<Column> Sloupce, ve kterých hledá pole nad tabulkou. */
    public function searchableColumns(): array
    {
        $declared = array_values(array_filter(
            $this->columns,
            static fn (Column $column): bool => $column->isSearchable(),
        ));

        if ($declared !== []) {
            return $declared;
        }

        return array_values(array_filter(
            $this->columns,
            static fn (Column $column): bool => $column->columnType() === ColumnType::Text
                && ! $column instanceof ActionColumn,
        ));
    }

    /** @return list<GridButton> */
    public function buttons(): array
    {
        return $this->buttons;
    }

    /** @return list<BulkAction> */
    public function bulkActions(): array
    {
        return $this->bulkActions;
    }

    public function isSelectable(): bool
    {
        return $this->selectable;
    }

    public function mobile(): ?MobileLayout
    {
        return $this->mobile;
    }

    public function currentState(): GridState
    {
        return $this->state;
    }

    /** @return iterable<array-key, mixed> */
    public function currentRows(): iterable
    {
        return $this->rows;
    }

    public function recordTarget(): ?string
    {
        return $this->recordUrl;
    }

    public function toneColumn(): ?string
    {
        return $this->rowTone;
    }

    public function groupColumn(): ?string
    {
        return $this->groupBy;
    }

    public function leaveConfirmMessage(): ?string
    {
        return $this->leaveConfirm;
    }

    /** @return array<string, mixed> */
    public function toUiArray(): array
    {
        return GridPayload::of($this);
    }

    /** Obálka, podle které frontend pozná grid od jiného objektu. */
    public function wrapped(): UiPayload
    {
        return new WrappedGrid($this);
    }
}
