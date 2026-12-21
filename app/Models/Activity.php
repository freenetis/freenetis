<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Spatie\Activitylog\Models\Activity as SpatieActivity;

/**
 * A record of the audit log (`docs/activity.md`): who (`causer`) changed what (`subject`) how (`event`), with the old
 * and new values in `attribute_changes` and the archive note in `properties.note`.
 */
class Activity extends SpatieActivity
{
    /** With the offset, as `App\Models\Model`. */
    protected $dateFormat = 'Y-m-d H:i:sP';

    /** @return MorphTo<Model, $this> */
    public function causer(): MorphTo
    {
        return $this->morphTo()->withoutGlobalScope(SoftDeletingScope::class);
    }
}
