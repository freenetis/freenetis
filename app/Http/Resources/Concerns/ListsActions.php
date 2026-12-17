<?php

declare(strict_types=1);

namespace App\Http\Resources\Concerns;

use Illuminate\Http\Resources\MissingValue;

/** A resource nobody handed the actions to leaves the key out. */
trait ListsActions
{
    /** @var list<string>|null */
    private ?array $actionNames = null;

    /** @param  list<string>  $names */
    public function withActions(array $names): static
    {
        $this->actionNames = $names;

        return $this;
    }

    /** @return list<string>|MissingValue */
    protected function actions(): array|MissingValue
    {
        return $this->actionNames ?? new MissingValue;
    }
}
