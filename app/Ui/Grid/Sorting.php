<?php

declare(strict_types=1);

namespace App\Ui\Grid;

/** Řazení podle jednoho sloupce. */
final readonly class Sorting
{
    public function __construct(
        public string $column,
        public SortDirection $direction = SortDirection::Asc,
    ) {}

    /** @return array{field: string, dir: string} */
    public function toArray(): array
    {
        return ['field' => $this->column, 'dir' => $this->direction->value];
    }
}
