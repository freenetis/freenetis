<?php

declare(strict_types=1);

namespace App\Http\Resources\Table;

use Illuminate\Database\Eloquent\Builder;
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
 *
 * Every field the listing sends is declared, including the ones no `ORDER
 * BY` could name, so that `meta.fields` describes the whole row and a
 * column menu built from it is complete.
 */
final readonly class TableFields
{
    /** @param list<TableField> $fields */
    private function __construct(private array $fields) {}

    public static function of(TableField ...$fields): self
    {
        return new self(array_values($fields));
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
            fn (TableField $field): AllowedFilter => AllowedFilter::callback(
                $field->name,
                fn (Builder $query, mixed $value): Builder => $this->matching($query, [$field->name], $value),
            ),
            $searchable,
        );

        if ($searchable === []) {
            return $filters;
        }

        $names = array_map(static fn (TableField $field): string => $field->name, $searchable);

        $filters[] = AllowedFilter::callback(
            'search',
            fn (Builder $query, mixed $value): Builder => $this->matching($query, $names, $value),
        );

        return $filters;
    }

    /**
     * A case-insensitive partial match over the given columns.
     *
     * `ilike` rather than the package's own partial filter, which writes
     * `LOWER(column) LIKE ?` as raw SQL: Postgres has no `lower(inet)`, so
     * searching a listing of addresses answered 500. Laravel's own grammar
     * casts the column to text for a `like` operator, which every type
     * survives.
     *
     * The column is qualified because a listing may be joined — the
     * contacts one is — and an unqualified name shared with the other side
     * is ambiguous SQL.
     *
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     * @param  list<string>  $columns
     * @return Builder<covariant \Illuminate\Database\Eloquent\Model>
     */
    private function matching(Builder $query, array $columns, mixed $value): Builder
    {
        $terms = array_values(array_filter(
            array_map(
                static fn (mixed $term): string => is_scalar($term) ? (string) $term : '',
                is_array($value) ? $value : [$value],
            ),
            static fn (string $term): bool => $term !== '',
        ));

        if ($terms === []) {
            return $query;
        }

        return $query->where(function (Builder $any) use ($columns, $terms): void {
            foreach ($columns as $column) {
                foreach ($terms as $term) {
                    $any->orWhere($any->qualifyColumn($column), 'ilike', '%'.$term.'%');
                }
            }
        });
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
}
