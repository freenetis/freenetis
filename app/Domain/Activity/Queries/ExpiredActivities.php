<?php

declare(strict_types=1);

namespace App\Domain\Activity\Queries;

use App\Models\Activity;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * Records written before the moment, except the last `archived` of a record still in the archive: who archived it
 * and why are read from it as long as it stays there (`DescribesArchive`).
 */
final class ExpiredActivities
{
    /** The events after which an archiving no longer describes the record. */
    private const array ARCHIVE_EVENTS = ['archived', 'restored', 'deleted'];

    /** @return Builder<Activity> */
    public function before(CarbonInterface $moment): Builder
    {
        return Activity::query()
            ->where('created_at', '<', $moment)
            ->where(static function (Builder $expired): void {
                $expired->whereNot('event', 'archived')
                    ->orWhereNull('event')
                    ->orWhereExists(static function (QueryBuilder $later): void {
                        $later->selectRaw('1')
                            ->from('activity_log as later')
                            ->whereColumn('later.subject_type', 'activity_log.subject_type')
                            ->whereColumn('later.subject_id', 'activity_log.subject_id')
                            ->whereIn('later.event', self::ARCHIVE_EVENTS)
                            ->whereColumn('later.id', '>', 'activity_log.id');
                    });
            });
    }
}
