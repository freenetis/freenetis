<?php

declare(strict_types=1);

namespace App\Http\Tables\Schema;

use App\Models\Activity;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Tenant;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Expression;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The column and the filter "Organizace" every listing of tenant data has in the view "Vše" of several tenants: which
 * tenant a row belongs to, by its slug, and to pick rows by it. A listing says nothing of them; in one tenant there are none.
 */
final readonly class TenantColumn
{
    public const string NAME = 'tenant';

    /** @param  array<int, Tenant>  $tenants  the tenants read by id, in the order of their names */
    private function __construct(private array $tenants) {}

    /** @param  Model|class-string<Model>  $rows */
    public static function for(Model|string $rows): ?self
    {
        $tenanted = isset(class_uses_recursive($rows)[BelongsToTenant::class]) || is_a($rows, Activity::class, true);
        $tenancy = app(Tenancy::class);
        $visible = $tenancy->visible() ?? [];

        if (! $tenanted || $visible === [] || (count($visible) < 2 && ! $tenancy->isNarrowed())) {
            return null;
        }

        /** @var array<int, Tenant> $tenants */
        $tenants = Tenant::query()->whereKey($visible)->orderBy('name')->orderBy('id')->get(['id', 'slug', 'name'])->keyBy('id')->all();

        return new self($tenants);
    }

    /** Always shown: without it a row does not say whose it is. */
    public function column(): Column
    {
        $order = implode(',', array_keys($this->tenants));

        return Column::organization(self::NAME)->sortableVia(static function (Builder $query, string $direction) use ($order): void {
            $tenant = $query->getQuery()->getGrammar()->wrap($query->qualifyColumn('tenant_id'));
            /** @phpstan-ignore argument.type (whole numbers and a column quoted by the grammar, never a reader's text) */
            $query->orderBy(new Expression("array_position(array[{$order}]::bigint[], {$tenant})"), $direction);
        });
    }

    public function filter(): Filter
    {
        $names = [];
        $ids = [];
        foreach ($this->tenants as $tenant) {
            $names[$tenant->slug] = $tenant->name;
            $ids[$tenant->slug] = $tenant->id;
        }

        return Filter::select(self::NAME)->options($names)->negatable()->via(static function (Builder $query, string $operation, array $slugs) use ($ids): void {
            $asked = array_values(array_intersect_key($ids, array_flip($slugs)));
            $column = $query->qualifyColumn('tenant_id');

            $operation === 'is_not'
                ? $query->where(static fn (Builder $not): Builder => $not->whereNotIn($column, $asked)->orWhereNull($column))
                : $query->whereIn($column, $asked);
        });
    }

    /** The row with the slug of its tenant beside what its resource sends. */
    public function row(JsonResource $row): JsonResource
    {
        $tenant = $row->resource instanceof Model ? $row->resource->getAttribute('tenant_id') : null;
        $slug = is_int($tenant) ? ($this->tenants[$tenant]->slug ?? null) : null;

        return new class($row, $slug) extends JsonResource
        {
            public function __construct(JsonResource $row, private readonly ?string $slug)
            {
                parent::__construct($row);
            }

            /** @return array<mixed> */
            public function toArray(Request $request): array
            {
                /** @var JsonResource $row */
                $row = $this->resource;

                return [...$row->resolve($request), TenantColumn::NAME => $this->slug];
            }
        };
    }
}
