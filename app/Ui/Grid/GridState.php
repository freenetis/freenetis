<?php

declare(strict_types=1);

namespace App\Ui\Grid;

use App\Ui\Grid\Filter\Filter;
use App\Ui\Grid\Filter\ParsedFilter;

/**
 * Stav jednoho gridu: stránka, řazení, filtr, hledání, vybrané sloupce.
 *
 * Je to tentýž objekt, který chodí v URL jako `g[<id>][…]` a který se
 * ukládá do `grid_views` — proto se drží pohromadě a ne po kouscích
 * v controlleru.
 */
final readonly class GridState
{
    /**
     * @param  list<Sorting>  $sort
     * @param  list<string>|null  $columns  vybrané sloupce; `null` = výchozí viditelnost
     */
    public function __construct(
        public int $page = 1,
        public int $perPage = 50,
        public array $sort = [],
        public ParsedFilter $filter = new ParsedFilter(new Filter),
        public string $search = '',
        public ?array $columns = null,
        public int $totalItems = 0,
        public bool $totalKnown = true,
    ) {}

    public function sortedBy(string $column): ?Sorting
    {
        foreach ($this->sort as $sorting) {
            if ($sorting->column === $column) {
                return $sorting;
            }
        }

        return null;
    }

    public function withTotal(int $totalItems, bool $known = true): self
    {
        return new self(
            $this->page, $this->perPage, $this->sort, $this->filter,
            $this->search, $this->columns, $totalItems, $known,
        );
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'v' => 1,
            'filter' => $this->filter->filter->toUiArray(),
            'columns' => $this->columns,
            'sort' => array_map(static fn (Sorting $s): array => $s->toArray(), $this->sort),
            'search' => $this->search,
            'per_page' => $this->perPage,
        ];
    }
}
