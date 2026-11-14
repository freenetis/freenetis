<?php

declare(strict_types=1);

namespace App\Ui\Grid\Rows;

use App\Support\StringKeys;
use App\Ui\Callbacks\CallbackName;
use App\Ui\Grid\ActionColumn;
use App\Ui\Grid\Column;
use App\Ui\Grid\GridDefinition;
use Illuminate\Contracts\Support\Arrayable;

/**
 * Řádky odpovědi — výhradně z deklarovaných sloupců.
 *
 * Tohle je to místo, kde se opravuje chyba ze staré verze: `Grid::_toArray()`
 * serializuje celý řádek ORM, takže `users/show_all` posílá hash hesla
 * i aplikační heslo v otevřeném tvaru a `devices/show_all` heslo zařízení.
 * Tady k tomu není cesta — co není sloupec, do odpovědi se nedostane.
 */
final readonly class Datasource
{
    public function __construct(private BackendCallbacks $callbacks) {}

    /** @return list<array<string, mixed>> */
    public function of(GridDefinition $grid): array
    {
        $columns = $grid->visibleColumns();
        $rows = [];

        foreach ($grid->currentRows() as $record) {
            $rows[] = $this->row($this->toArray($record), $columns, $grid);
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $record
     * @param  array<string, Column>  $columns
     * @return array<string, mixed>
     */
    private function row(array $record, array $columns, GridDefinition $grid): array
    {
        $row = [];

        foreach ($columns as $name => $column) {
            $row[$name] = $column instanceof ActionColumn
                ? $this->actions($column, $record)
                : $this->value($column, $record);

            foreach ($column->readFields() as $field) {
                $row[$field] = $record[$field] ?? null;
            }
        }

        $tone = $grid->toneColumn();

        if ($tone !== null && array_key_exists($tone, $record)) {
            $row['_tone'] = $record[$tone];
        }

        $target = $grid->recordTarget();

        if ($target !== null && isset($record['id'])) {
            $row['_record_url'] = rtrim($target, '/').'/'.(is_scalar($record['id']) ? (string) $record['id'] : '');
        }

        return $row;
    }

    /** @param array<string, mixed> $record */
    private function value(Column $column, array $record): mixed
    {
        $value = $record[$column->name] ?? null;
        $callback = $column->backendCallback();

        return $callback instanceof CallbackName
            ? $this->callbacks->render($callback, $value, $record, $column->callbackArguments())
            : $value;
    }

    /**
     * @param  array<string, mixed>  $record
     * @return list<array<string, mixed>>
     */
    private function actions(ActionColumn $column, array $record): array
    {
        $actions = [];

        foreach ($column->actions() as $action) {
            if (! isset($record[$action->name]) || ! $action->appliesTo($record)) {
                continue;
            }

            $actions[] = [...$action->toUiArray(), 'url' => $action->targetFor($record[$action->name])];
        }

        return $actions;
    }

    /** @return array<string, mixed> */
    private function toArray(mixed $record): array
    {
        return StringKeys::of(match (true) {
            $record instanceof Arrayable => $record->toArray(),
            is_array($record) => $record,
            default => (array) $record,
        });
    }
}
