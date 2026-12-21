<?php

declare(strict_types=1);

namespace App\Domain\Tenants\Queries;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Tenant;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\Eloquent\Model;

/**
 * Where a new record of a tenant may go when it has nowhere yet: the view "Vše" of several tenants, narrowed to
 * those the request reads (by `NarrowTenants`, those where its route allows it).
 */
final readonly class TenantsToChoose
{
    public function __construct(private Tenancy $tenancy) {}

    /** @return list<array{slug: string, name: string}> */
    public function for(?Model $record): array
    {
        if (! $record instanceof Model || $record->exists || ! isset(class_uses_recursive($record)[BelongsToTenant::class]) || $this->tenancy->writing() !== null) {
            return [];
        }

        return array_values(Tenant::query()->whereKey($this->tenancy->visible() ?? [])->orderBy('name')->get(['slug', 'name'])
            ->map(static fn (Tenant $tenant): array => ['slug' => $tenant->slug, 'name' => $tenant->name])->all());
    }
}
