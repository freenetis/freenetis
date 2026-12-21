<?php

declare(strict_types=1);

namespace App\Http\Forms\Archive;

use App\Http\Forms\Schema\Field;
use App\Http\Forms\Schema\Form;
use App\Http\Forms\Schema\Group;
use App\Http\Tables\Schema\Labels;

/**
 * The dialog of `Action::archive()`: it confirms the archiving and takes an optional note. Its text is the agenda's
 * `confirm.archive`, so what the confirmation said stays; the resource is the record's table.
 */
final class ArchiveForm extends Form
{
    protected string $translations = 'archive';

    public function submit(): array
    {
        return ['method' => 'DELETE', 'uri' => $this->resource().'/'.$this->key()];
    }

    /** Archiving changes no field of the record, so it asks no version. */
    public function version(): ?string
    {
        return null;
    }

    public function describe(): array
    {
        $described = parent::describe();
        $described['groups'][0]['description'] = Labels::of($this->resource(), 'confirm', 'archive');

        return $described;
    }

    protected function schema(): array
    {
        return [
            Group::make('archive')->fields(
                Field::textarea('deleted_note')->rules(['nullable', 'string', 'max:254']),
            ),
        ];
    }

    private function resource(): string
    {
        return $this->model?->getTable() ?? '';
    }

    private function key(): string
    {
        $key = $this->model?->getKey();

        return is_int($key) || is_string($key) ? (string) $key : '';
    }
}
