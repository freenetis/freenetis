<?php

declare(strict_types=1);

namespace App\Domain\Activity\Actions;

use App\Domain\Activity\ActivityRequest;
use App\Models\Activity;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Actions\LogActivityAction;

/**
 * Nothing is written without a user who did it, as legacy: the scheduler, seeders and the import change data without
 * a record. A job started by a user runs as that user (`CauserResolver::withCauser()`).
 */
final class WriteActivity extends LogActivityAction
{
    protected function save(Model $activity): void
    {
        if ($activity->getAttribute('causer_id') === null) {
            return;
        }

        if ($activity instanceof Activity) {
            $activity->properties = ($activity->properties ?? collect())->put('request', app(ActivityRequest::class)->id);
        }

        parent::save($activity);
    }
}
