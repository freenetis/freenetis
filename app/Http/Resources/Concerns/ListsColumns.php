<?php

declare(strict_types=1);

namespace App\Http\Resources\Concerns;

/** A row sends only the columns its table declared for the reader; a resource nobody told sends them all. */
trait ListsColumns
{
    /** @var list<string>|null */
    private ?array $columnNames = null;

    /** @param  list<string>  $names */
    public function withColumns(array $names): static
    {
        $this->columnNames = $names;

        return $this;
    }

    protected function declares(string $column): bool
    {
        return $this->columnNames === null || in_array($column, $this->columnNames, true);
    }
}
