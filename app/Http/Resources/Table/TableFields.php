<?php

declare(strict_types=1);

namespace App\Http\Resources\Table;

use Illuminate\Contracts\Database\Eloquent\Builder;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\AllowedSort;

/**
 * The fields of one listing, as both a promise and a limit.
 *
 * A column name arriving in `sort` or `filter` is an identifier, not a
 * value, so no binding protects it — it has to be matched against a list.
 * That list is also the only thing the page cannot work out for itself:
 * which columns **this** reader may order by, search in, or show at all.
 * So it is declared once, and read from both sides.
 */
final readonly class TableFields
{
    /** @param list<TableField> $fields */
    private function __construct(private array $fields) {}

    public static function of(TableField ...$fields): self
    {
        return new self(array_values($fields));
    }

    /**
     * The fields a reader may ask to be sent.
     *
     * @return list<string>
     */
    public function names(): array
    {
        return array_map(static fn (TableField $field): string => $field->name, $this->fields);
    }

    /** @return list<AllowedSort> */
    public function sorts(): array
    {
        return array_values(array_map(
            static fn (TableField $field): AllowedSort => AllowedSort::field($field->name),
            array_filter($this->fields, static fn (TableField $field): bool => $field->sortable),
        ));
    }

    /**
     * A filter per searchable field, plus `search` across all of them —
     * the one box above the table.
     *
     * @return list<AllowedFilter>
     */
    public function filters(): array
    {
        $searchable = array_values(array_filter(
            $this->fields,
            static fn (TableField $field): bool => $field->searchable,
        ));

        $filters = array_map(
            static fn (TableField $field): AllowedFilter => AllowedFilter::partial($field->name),
            $searchable,
        );

        if ($searchable === []) {
            return $filters;
        }

        $names = array_map(static fn (TableField $field): string => $field->name, $searchable);

        $filters[] = AllowedFilter::callback('search', function (Builder $query, mixed $value) use ($names): void {
            $term = is_scalar($value) ? (string) $value : '';

            $query->where(function (Builder $any) use ($names, $term): void {
                foreach ($names as $name) {
                    $any->orWhere($name, 'ilike', '%'.$term.'%');
                }
            });
        });

        return $filters;
    }

    /**
     * What the page is told: the columns it may offer, and what each one
     * can do.
     *
     * @return list<array{name: string, sortable: bool, searchable: bool}>
     */
    public function toMeta(): array
    {
        return array_map(static fn (TableField $field): array => [
            'name' => $field->name,
            'sortable' => $field->sortable,
            'searchable' => $field->searchable,
        ], $this->fields);
    }

    public function has(string $name): bool
    {
        return in_array($name, $this->names(), true);
    }
}
