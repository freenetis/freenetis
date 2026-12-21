<?php

declare(strict_types=1);

namespace App\Http\Tables\Schema;

use App\Models\Activity;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Tenant;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The column and the filter "Tenant" every listing of tenant data has in the view "Vše" of several tenants: which
 * tenant a row belongs to, and to pick rows by it. A listing says nothing of them; in one tenant there are none.
 */
final readonly class TenantColumn
{
    public const string NAME = 'tenant';

    /** @param  array<int, string>  $names  the tenants read, by id */
    private function __construct(private array $names) {}

    /** @param  Model|class-string<Model>  $rows */
    public static function for(Model|string $rows): ?self
    {
        $tenanted = isset(class_uses_recursive($rows)[BelongsToTenant::class]) || is_a($rows, Activity::class, true);
        $visible = app(Tenancy::class)->visible() ?? [];

        if (! $tenanted || count($visible) < 2) {
            return null;
        }

        /** @var array<int, string> $names */
        $names = Tenant::query()->whereKey($visible)->orderBy('name')->pluck('name', 'id')->all();

        return new self($names);
    }

    public function column(): Column
    {
        return Column::text(self::NAME)->hideable();
    }

    public function filter(): Filter
    {
        return Filter::select(self::NAME)->column('tenant_id')->options($this->names)->negatable();
    }

    /** The row with the name of its tenant beside what its resource sends. */
    public function row(JsonResource $row): JsonResource
    {
        $tenant = $row->resource instanceof Model ? $row->resource->getAttribute('tenant_id') : null;
        $name = is_int($tenant) ? ($this->names[$tenant] ?? null) : null;

        return new class($row, $name) extends JsonResource
        {
            public function __construct(JsonResource $row, private readonly ?string $name)
            {
                parent::__construct($row);
            }

            /** @return array<mixed> */
            public function toArray(Request $request): array
            {
                /** @var JsonResource $row */
                $row = $this->resource;

                return [...$row->resolve($request), TenantColumn::NAME => $this->name];
            }
        };
    }
}
