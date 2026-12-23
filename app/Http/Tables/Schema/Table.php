<?php

declare(strict_types=1);

namespace App\Http\Tables\Schema;

use App\Domain\Users\Queries\UserTenants;
use App\Http\Resources\Concerns\ListsActions;
use App\Http\Resources\Concerns\ListsColumns;
use App\Models\User;
use App\Support\Database\TextMatch;
use App\Support\Tenancy\Tenancy;
use App\Support\Tenancy\TenantPermissions;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\AllowedSort;
use Spatie\QueryBuilder\QueryBuilder;

/**
 * Built for a reader and the record it hangs under, so what the reader may not see is never declared.
 *
 * @template TParent of Model|null
 */
abstract class Table
{
    private const string ARCHIVED_KEY = 'deleted_at';

    /** The most values of a column offered to be picked; more are narrowed by what the reader types. */
    public const int MOST_VALUES = 100;

    /** The key of the row that says when, by whom and why it was archived (`DescribesArchive`). */
    private const string ARCHIVED_ROW_KEY = 'archived';

    private const string ARCHIVE_FILTER = 'archive';

    /** The key the frontend, saved views and custom cells know the listing by. */
    protected string $key;

    /** The language file the labels come from. */
    protected string $translations;

    /** @var class-string<JsonResource> */
    protected string $resource;

    /** @var list<string> ends with a column that tells every two rows apart */
    protected array $defaultSort = ['id'];

    /** @var list<string> the relations of the rows the resource or an action reads */
    protected array $with = [];

    protected int $perPage = 25;

    /** @var list<int> */
    protected array $perPageOptions = [25, 50, 100];

    /** @param  TParent  $parent */
    final public function __construct(
        protected readonly User $user,
        protected readonly ?Model $parent = null,
    ) {}

    /** @param  TParent  $parent */
    public static function for(User $user, ?Model $parent = null): static
    {
        return new static($user, $parent);
    }

    /**
     * The model whose listing of its own this is: only a listing that hangs under no record keeps saved views,
     * and a reader reads them by the right to read the listing.
     *
     * @return class-string<Model>|null
     */
    public static function listing(): ?string
    {
        return null;
    }

    /** A saved view held against what the listing declares to the reader. */
    public function viewCheck(): ViewCheck
    {
        $listing = static::listing();
        if ($listing !== null) {
            $this->readsTenantsOf($listing);
        }

        return new ViewCheck($this->declaredColumns(), $this->declaredFilters(), $this->perPageOptions, $this->translations);
    }

    /** @var list<Filter>|null */
    private ?array $declaredFilters = null;

    /** The first column and the filter "Organizace" of a listing of tenant data in the view "Vše" of several tenants. */
    private ?TenantColumn $tenantColumn = null;

    /** @return list<Column> */
    abstract protected function columns(): array;

    /** @return list<Filter> */
    protected function filters(): array
    {
        return [];
    }

    /**
     * The model that archives the rows of this listing (docs/deleting.md); the listing then offers its archive to
     * a reader the Policy lets see it (`viewTrashed`), and every row carries when it was archived.
     *
     * @return class-string<Model>|null
     */
    protected function archive(): ?string
    {
        return null;
    }

    /** @return list<Action> */
    protected function actions(): array
    {
        return [];
    }

    protected function mobile(): ?Mobile
    {
        return null;
    }

    /**
     * Values that belong to the listing as a whole.
     *
     * @return list<array{name: string, label: string, value: mixed, tone?: string}>
     */
    protected function summary(): array
    {
        return [];
    }

    /**
     * For a listing whose source has several rows of one record: the rows the filters left, one of each. The order
     * and the pages are asked of these. Null when the source has one already.
     *
     * @param  Builder<covariant Model>  $rows
     * @return Builder<covariant Model>|null
     */
    protected function merged(Builder $rows): ?Builder
    {
        return null;
    }

    /**
     * The page of rows the address asks for.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>|Relation<TModel, *, *>  $source
     * @return LengthAwarePaginator<int, TModel>
     */
    public function rows(Builder|Relation $source, Request $request): LengthAwarePaginator
    {
        $this->readsTenantsOf($source->getModel());
        $this->refuseUnknownColumns($request);
        $this->refuseUnreadablePage($request);

        $query = QueryBuilder::for($source, $request);

        $query->allowedFilters(...$this->allowedFilters());
        /** @var Builder<TModel>|null $merged */
        $merged = $this->merged($query->getEloquentBuilder());

        $listed = $merged instanceof Builder ? QueryBuilder::for($merged, $request) : $query;
        $listed->with($this->archive() === null ? $this->with : [...$this->with, 'archival.causer']);

        $page = $listed
            ->allowedSorts(...$this->allowedSorts())
            ->defaultSort(...$this->defaultSorts())
            ->paginate($this->pageSize($request))
            ->appends($request->query());

        // What the reader may with a user, and whether they may see who archived a row, is asked of each of them.
        if ($this->archive() !== null) {
            app(UserTenants::class)->prepare([...$page->items(), ...$page->getCollection()->map(static fn (Model $row): mixed => data_get($row, 'archival.causer'))]);
            app(TenantPermissions::class)->prepare(array_filter($page->items(), static fn (Model $row): bool => $row instanceof User));
        }

        return $page;
    }

    /**
     * The values of a filter's column among the rows the rest of the address asks for, each with how many rows hold
     * it, null for the rows with nothing in it. The values picked under the filter itself are left out of the question,
     * so the reader sees what else there is to pick; its other conditions hold.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>|Relation<TModel, *, *>  $source
     * @return array{data: list<array{value: string|null, count: int}>, meta: array{complete: bool}}
     */
    public function values(Builder|Relation $source, Request $request, string $name): array
    {
        $this->readsTenantsOf($source->getModel());
        $filter = array_find($this->declaredFilters(), fn (Filter $one): bool => $one->name === $name && $this->offersValuesOf($one));
        abort_if($filter === null, 404);

        $asked = $request->duplicate($this->withoutPicked($request->query(), $name));
        /** @var Builder<Model> $query */
        $query = QueryBuilder::for($source, $asked)->allowedFilters(...$this->allowedFilters())->getEloquentBuilder();
        $narrowed = $request->query('q');

        $values = $filter->valuesOffered(
            $query,
            is_string($narrowed) ? trim($narrowed) : '',
            self::MOST_VALUES + 1,
            $this->merged($query) instanceof Builder,
        );

        return [
            'data' => array_slice($values, 0, self::MOST_VALUES),
            'meta' => ['complete' => count($values) <= self::MOST_VALUES],
        ];
    }

    /**
     * @param  LengthAwarePaginator<int, covariant Model>  $rows
     */
    public function answer(LengthAwarePaginator $rows): AnonymousResourceCollection
    {
        $rowActions = array_values(array_filter(
            $this->actions(),
            static fn (Action $action): bool => $action->isAskedOfRows(),
        ));
        $offered = [];

        $columns = array_map(static fn (Column $column): string => $column->name, $this->declaredColumns());

        $collection = $this->resource::collection($rows);
        $collection->collection?->each(function (mixed $row) use ($rowActions, $columns, &$offered): void {
            if (! $row instanceof JsonResource || ! $row->resource instanceof Model) {
                return;
            }

            $names = $this->namesAllowed($rowActions, $row->resource);
            $offered = [...$offered, ...$names];
            $uses = class_uses_recursive($row);

            if (in_array(ListsColumns::class, $uses, true)) {
                /** @phpstan-ignore method.notFound (the trait was just checked) */
                $row->withColumns($columns);
            }

            if (in_array(ListsActions::class, $uses, true)) {
                /** @phpstan-ignore method.notFound (the trait was just checked) */
                $row->withActions($names);
            }
        });

        $tenants = $this->tenantColumn;
        if ($tenants instanceof TenantColumn && $collection->collection !== null) {
            $collection->collection = $collection->collection->map(
                static fn (mixed $row): mixed => $row instanceof JsonResource ? $tenants->row($row) : $row,
            );
        }

        return $collection->additional(['meta' => $this->meta(array_values(array_unique($offered)))]);
    }

    /**
     * @param  list<string>  $offeredRowActions  the row actions at least one row of the page lists
     * @return array<string, mixed>
     */
    public function meta(array $offeredRowActions = []): array
    {
        return [
            'key' => $this->key,
            'per_page_options' => $this->perPageOptions,
            'default_sort' => $this->defaultSort(),
            'columns' => array_map(
                fn (Column $column): array => $column->toMeta($this->label('fields', $column->name)),
                $this->declaredColumns(),
            ),
            'filters' => array_map(
                fn (Filter $filter): array => [
                    ...$filter->toMeta($this->label('fields', $filter->name)),
                    ...($this->offersValuesOf($filter) ? ['values' => true] : []),
                ],
                $this->declaredFilters(),
            ),
            'actions' => $this->actionsMeta($offeredRowActions),
            'summary' => $this->summary(),
            'mobile' => $this->mobile()?->toMeta(),
            'chosen_columns' => $this->chosenColumns(),
            'archive' => $this->archive() === null ? null : ['key' => self::ARCHIVED_ROW_KEY],
        ];
    }

    /** A filter offers the values of its column only to a reader who has that column. */
    private function offersValuesOf(Filter $filter): bool
    {
        $shownBy = $filter->shownBy();

        return $filter->isOfferingValues()
            && ($shownBy === null || array_find($this->declaredColumns(), static fn (Column $column): bool => $column->name === $shownBy) instanceof Column);
    }

    /**
     * The address without what is picked under one filter; named with nothing left, its default stays off as asked.
     *
     * @param  array<mixed>  $query
     * @return array<mixed>
     */
    private function withoutPicked(array $query, string $name): array
    {
        $filters = $query['filter'] ?? null;
        $asked = is_array($filters) ? ($filters[$name] ?? null) : null;

        if (! is_array($filters) || ! is_array($asked)) {
            return $query;
        }

        unset($asked['one_of'], $asked['not_one_of']);
        $filters[$name] = $asked === [] ? '' : $asked;
        $query['filter'] = $filters;

        return $query;
    }

    /**
     * Without a choice the archive stays out, as it does for a reader who may not see it; both choices are all rows.
     */
    private function archiveFilter(string $model): Filter
    {
        return Filter::select(self::ARCHIVE_FILTER)
            ->options([
                'active' => (string) __('tables.archive.active'),
                'archived' => (string) __('tables.archive.archived'),
            ])
            ->default('is', 'active')
            ->via(static function (Builder $query, string $operation, array $values): void {
                $query->withoutGlobalScope(SoftDeletingScope::class);
                $column = $query->qualifyColumn(self::ARCHIVED_KEY);
                $active = in_array('active', $values, true);
                $archived = in_array('archived', $values, true);

                match (true) {
                    $active && $archived => null,
                    $archived => $query->whereNotNull($column),
                    default => $query->whereNull($column),
                };
            })
            ->when($this->user->can('viewTrashed', $model));
    }

    /**
     * What the reader added to or hid from this listing, with what is no longer declared to them left out.
     *
     * @return array{shown: list<string>, hidden: list<string>}|null
     */
    private function chosenColumns(): ?array
    {
        $choice = $this->user->tableColumnChoices()->where('table', $this->key)->value('choice');

        if (! is_array($choice)) {
            return null;
        }

        $hideable = array_map(
            static fn (Column $column): string => $column->name,
            array_filter($this->declaredColumns(), static fn (Column $column): bool => $column->isHideable()),
        );
        $kept = static fn (mixed $names): array => array_values(array_intersect(
            array_filter(is_array($names) ? $names : [], is_string(...)),
            $hideable,
        ));
        $chosen = ['shown' => $kept($choice['shown'] ?? null), 'hidden' => $kept($choice['hidden'] ?? null)];

        return $chosen['shown'] === [] && $chosen['hidden'] === [] ? null : $chosen;
    }

    /** @return list<Column> */
    private function declaredColumns(): array
    {
        $columns = $this->tenantColumn instanceof TenantColumn ? [$this->tenantColumn->column(), ...$this->columns()] : $this->columns();

        return array_values(array_filter($columns, static fn (Column $column): bool => $column->isDeclared()));
    }

    /** @param  Model|class-string<Model>  $rows */
    private function readsTenantsOf(Model|string $rows): void
    {
        $this->tenantColumn = TenantColumn::for($rows);
        $this->declaredFilters = null;
    }

    /** @return list<Filter> built once: the options of a filter may cost a query */
    private function declaredFilters(): array
    {
        if ($this->declaredFilters !== null) {
            return $this->declaredFilters;
        }

        $archive = $this->archive();
        $filters = $archive === null ? $this->filters() : [...$this->filters(), $this->archiveFilter($archive)];
        $filters = $this->tenantColumn instanceof TenantColumn ? [...$filters, $this->tenantColumn->filter()] : $filters;

        return $this->declaredFilters = array_values(
            array_filter($filters, static fn (Filter $filter): bool => $filter->isDeclared()),
        );
    }

    /** @return list<AllowedSort> */
    private function allowedSorts(): array
    {
        return array_values(array_filter(array_map(
            static fn (Column $column): ?AllowedSort => $column->sort(),
            $this->declaredColumns(),
        )));
    }

    /** @return list<string> for a listing whose order depends on the columns it declares */
    protected function defaultSort(): array
    {
        return $this->defaultSort;
    }

    /**
     * The default order uses the listing's own names, so a column sorted by another one orders the same way.
     *
     * @return list<AllowedSort|string>
     */
    private function defaultSorts(): array
    {
        $columns = [];

        foreach ($this->declaredColumns() as $column) {
            $columns[$column->name] = $column;
        }

        return array_map(static function (string $sort) use ($columns): AllowedSort|string {
            $column = $columns[ltrim($sort, '-')] ?? null;

            return $column?->sort(str_starts_with($sort, '-')) ?? $sort;
        }, $this->defaultSort());
    }

    /** @return list<AllowedFilter> */
    private function allowedFilters(): array
    {
        $filters = array_merge(...array_map(
            static fn (Filter $filter): array => $filter->allowed(),
            $this->declaredFilters(),
        ), ...[[]]);

        $searched = array_values(array_filter(array_map(
            static fn (Column $column): ?string => $column->searchColumn(),
            $this->declaredColumns(),
        )));

        if ($searched !== []) {
            $filters[] = AllowedFilter::callback(
                'search',
                static function (Builder $query, mixed $value) use ($searched): void {
                    self::search($query, $searched, $value);
                },
            )->delimiter('');
        }

        return $filters;
    }

    /**
     * @param  Builder<Model>  $query
     * @param  list<string>  $columns
     */
    private static function search(Builder $query, array $columns, mixed $value): void
    {
        // The query builder reads the words true and false as booleans; here they are what was typed.
        $term = is_bool($value) ? ($value ? 'true' : 'false') : $value;

        if (! is_scalar($term) || (string) $term === '') {
            return;
        }

        $query->where(static function (Builder $any) use ($columns, $term): void {
            foreach ($columns as $column) {
                TextMatch::like($any, $any->qualifyColumn($column), (string) $term, boolean: 'or');
            }
        });
    }

    private function pageSize(Request $request): int
    {
        if (! $request->has('per_page')) {
            return $this->perPage;
        }

        $asked = $request->query('per_page');
        $size = is_numeric($asked) ? (int) $asked : 0;

        abort_unless(in_array($size, $this->perPageOptions, true), 400, 'Requested page size is not offered.');

        return $size;
    }

    /** A page number the database cannot count an offset from would fail there instead of answering 400. */
    private function refuseUnreadablePage(Request $request): void
    {
        $asked = $request->query('page');

        abort_unless(
            $asked === null || $asked === '' || (is_string($asked) && preg_match('/^[1-9]\d{0,8}$/', $asked) === 1),
            400,
            'Requested page is not a page number.',
        );
    }

    private function refuseUnknownColumns(Request $request): void
    {
        $asked = $request->query('columns');

        if (! is_string($asked) || $asked === '') {
            return;
        }

        $known = array_map(static fn (Column $column): string => $column->name, $this->declaredColumns());
        $unknown = array_diff(explode(',', $asked), $known);

        abort_unless($unknown === [], 400, 'Requested column(s) `'.implode(', ', $unknown).'` are not declared.');
    }

    /**
     * @param  list<Action>  $actions
     * @return list<string>
     */
    private function namesAllowed(array $actions, Model $row): array
    {
        return array_values(array_map(
            static fn (Action $action): string => $action->name,
            array_filter($actions, fn (Action $action): bool => $action->allows($this->user, $row)),
        ));
    }

    /**
     * @param  list<string>  $offeredRowActions
     * @return list<array<string, mixed>>
     */
    private function actionsMeta(array $offeredRowActions): array
    {
        $shown = array_filter($this->actions(), fn (Action $action): bool => $action->isAskedOfRows()
            ? in_array($action->name, $offeredRowActions, true)
            : app(Tenancy::class)->inAny(fn (): bool => $action->allows($this->user)));

        return array_values(array_map(fn (Action $action): array => $action->toMeta(
            $this->label('actions', $action->name),
            $action->asksConfirmation() ? $this->label('confirm', $action->name) : null,
        ), $shown));
    }

    private function label(string $group, string $name): string
    {
        return Labels::of($this->translations, $group, $name);
    }
}
