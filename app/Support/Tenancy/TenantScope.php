<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Only the rows of the tenants the request reads.
 *
 * @implements Scope<Model>
 */
final class TenantScope implements Scope
{
    /** @param  Builder<covariant Model>  $builder */
    public function apply(Builder $builder, Model $model): void
    {
        $visible = app(Tenancy::class)->visible();
        if ($visible !== null) {
            $builder->whereIn($model->qualifyColumn('tenant_id'), $visible);
        }
    }
}
