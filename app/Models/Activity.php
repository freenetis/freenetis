<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Tenancy\Tenancy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Spatie\Activitylog\Models\Activity as SpatieActivity;

/**
 * A record of the audit log (`docs/activity.md`): who (`causer`) changed what (`subject`) how (`event`), with the old
 * and new values in `attribute_changes` and the archive note in `properties.note`.
 *
 * It names the tenant of its subject, else the one written into, none for the installation, and is seen by the
 * tenants read only.
 *
 * @property int|null $tenant_id
 */
class Activity extends SpatieActivity
{
    public const string TENANT_SCOPE = 'tenant';

    /** With the offset, as `App\Models\Model`. */
    protected $dateFormat = 'Y-m-d H:i:sP';

    protected static function booted(): void
    {
        static::addGlobalScope(self::TENANT_SCOPE, static function (Builder $query): void {
            $visible = app(Tenancy::class)->visible();
            if ($visible !== null) {
                $query->whereIn($query->qualifyColumn('tenant_id'), $visible);
            }
        });

        static::creating(static function (Activity $activity): void {
            $subject = $activity->relationLoaded('subject') ? $activity->getRelation('subject') : null;
            $tenant = $subject instanceof Model ? $subject->getAttribute('tenant_id') : null;
            $activity->tenant_id ??= is_int($tenant) ? $tenant : app(Tenancy::class)->writing();
        });
    }

    /** @return MorphTo<Model, $this> */
    public function causer(): MorphTo
    {
        return $this->morphTo()->withoutGlobalScope(SoftDeletingScope::class);
    }
}
