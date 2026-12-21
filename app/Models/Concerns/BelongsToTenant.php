<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Tenant;
use App\Support\Tenancy\Tenancy;
use App\Support\Tenancy\TenantMissing;
use App\Support\Tenancy\TenantScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A record of the data of a tenant: read only in the tenants the request
 * reads, written into the one it writes into, and never moved.
 *
 * @property int $tenant_id
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(static function (self $record): void {
            if ($record->getAttribute('tenant_id') === null) {
                $record->setAttribute('tenant_id', app(Tenancy::class)->writing()
                    ?? throw TenantMissing::forWrite($record::class));
            }
        });

        static::updating(static function (self $record): void {
            if ($record->isDirty('tenant_id')) {
                throw TenantMissing::forMove($record::class);
            }
        });
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
