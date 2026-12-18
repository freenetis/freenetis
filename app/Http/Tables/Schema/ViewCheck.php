<?php

declare(strict_types=1);

namespace App\Http\Tables\Schema;

/**
 * A saved view held against what its listing declares to the reader today: what the listing no longer offers is
 * left out and named, so the view is never thrown away and never asks the listing for more than it allows.
 *
 * @phpstan-type Condition array{operation: string, value: string}
 * @phpstan-type Definition array{v: int, sort: string|null, search: string|null, filters: list<array{name: string, conditions: list<Condition>}>, columns: array{shown: list<string>, hidden: list<string>}|null, per_page: int|null}
 * @phpstan-type Dropped array{kind: 'sort'|'search'|'filter'|'condition'|'column'|'per_page', name: string|null, label: string|null}
 */
final class ViewCheck
{
    public const int VERSION = 1;

    /** @var list<Dropped> */
    private array $dropped = [];

    /**
     * @param  list<Column>  $columns
     * @param  list<Filter>  $filters
     * @param  list<int>  $perPageOptions
     */
    public function __construct(
        private readonly array $columns,
        private readonly array $filters,
        private readonly array $perPageOptions,
        private readonly string $translations,
    ) {}

    /**
     * @param  array<mixed>  $definition
     * @return array{definition: Definition, dropped: list<Dropped>}
     */
    public function prune(array $definition): array
    {
        $this->dropped = [];

        $kept = [
            'v' => self::VERSION,
            'sort' => $this->sort($definition['sort'] ?? null),
            'search' => $this->search($definition['search'] ?? null),
            'filters' => $this->filters($definition['filters'] ?? null),
            'columns' => $this->columns($definition['columns'] ?? null),
            'per_page' => $this->perPage($definition['per_page'] ?? null),
        ];

        return ['definition' => $kept, 'dropped' => $this->dropped];
    }

    private function sort(mixed $sort): ?string
    {
        if (! is_string($sort) || $sort === '') {
            return null;
        }

        $name = str_starts_with($sort, '-') ? substr($sort, 1) : $sort;

        foreach ($this->columns as $column) {
            if ($column->name === $name && $column->sort() !== null) {
                return $sort;
            }
        }

        $this->drop('sort', ltrim($name, '-'));

        return null;
    }

    private function search(mixed $search): ?string
    {
        $term = is_string($search) ? trim($search) : '';

        if ($term === '') {
            return null;
        }

        foreach ($this->columns as $column) {
            if ($column->searchColumn() !== null) {
                return $term;
            }
        }

        $this->drop('search', null);

        return null;
    }

    /** @return list<array{name: string, conditions: list<Condition>}> */
    private function filters(mixed $asked): array
    {
        $declared = [];

        foreach ($this->filters as $filter) {
            $declared[$filter->name] = $filter;
        }

        $kept = [];

        foreach (is_array($asked) ? $asked : [] as $entry) {
            $name = is_array($entry) && is_string($entry['name'] ?? null) ? $entry['name'] : null;

            if ($name === null || isset($kept[$name])) {
                continue;
            }

            $filter = $declared[$name] ?? null;
            $conditions = is_array($entry['conditions'] ?? null) ? $entry['conditions'] : [];
            [$narrowed, $whole] = $filter === null ? [[], false] : $this->conditions($filter, $conditions);

            // A filter with no condition left would turn its default off, which the view never asked for.
            if ($filter === null || ($conditions !== [] && $narrowed === [])) {
                $this->drop('filter', $name);

                continue;
            }

            if (! $whole) {
                $this->drop('condition', $name);
            }

            $kept[$name] = ['name' => $name, 'conditions' => $narrowed];
        }

        return array_values($kept);
    }

    /**
     * @param  array<mixed>  $conditions
     * @return array{list<Condition>, bool} the conditions kept and whether they were kept whole
     */
    private function conditions(Filter $filter, array $conditions): array
    {
        $kept = [];
        $whole = true;

        foreach ($conditions as $condition) {
            $operation = is_array($condition) ? ($condition['operation'] ?? null) : null;
            $value = is_array($condition) ? ($condition['value'] ?? null) : null;

            if (! is_string($operation) || ! is_string($value)) {
                continue;
            }

            $narrowed = $filter->narrowed($operation, $value);
            $whole = $whole && $narrowed === $value;

            if ($narrowed !== null) {
                $kept[] = ['operation' => $operation, 'value' => $narrowed];
            }
        }

        return [$kept, $whole && count($kept) === count($conditions)];
    }

    /** @return array{shown: list<string>, hidden: list<string>}|null */
    private function columns(mixed $chosen): ?array
    {
        if (! is_array($chosen)) {
            return null;
        }

        $hideable = [];

        foreach ($this->columns as $column) {
            if ($column->isHideable()) {
                $hideable[] = $column->name;
            }
        }

        $shown = $this->kept($chosen['shown'] ?? null, $hideable);

        return ['shown' => $shown, 'hidden' => array_values(array_diff($this->kept($chosen['hidden'] ?? null, $hideable), $shown))];
    }

    /**
     * @param  list<string>  $hideable
     * @return list<string>
     */
    private function kept(mixed $names, array $hideable): array
    {
        $kept = [];

        foreach (is_array($names) ? $names : [] as $name) {
            if (! is_string($name)) {
                continue;
            }

            if (in_array($name, $hideable, true)) {
                $kept[] = $name;
            } else {
                $this->drop('column', $name);
            }
        }

        return array_values(array_unique($kept));
    }

    private function perPage(mixed $perPage): ?int
    {
        if ($perPage === null) {
            return null;
        }

        if (is_int($perPage) && in_array($perPage, $this->perPageOptions, true)) {
            return $perPage;
        }

        $this->drop('per_page', null);

        return null;
    }

    /** @param  'sort'|'search'|'filter'|'condition'|'column'|'per_page'  $kind */
    private function drop(string $kind, ?string $name): void
    {
        $this->dropped[] = [
            'kind' => $kind,
            'name' => $name,
            'label' => $name === null ? null : Labels::of($this->translations, 'fields', $name),
        ];
    }
}
