<?php

declare(strict_types=1);

namespace App\Domain\Activity\Actions;

use App\Domain\Activity\Queries\ExpiredActivities;
use App\Support\Settings\Settings;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Actions\CleanActivityLogAction;

/**
 * Deletes what the audit log no longer keeps (`ExpiredActivities`). The setting `activity_log_keep_days` decides how
 * long, whoever asks: `activitylog:clean` and its `--days` included; 0 keeps everything.
 */
final class PruneActivity extends CleanActivityLogAction
{
    public function execute(int $maxAgeInDays, ?string $logName = null): int
    {
        $days = app(Settings::class)->int('activity_log_keep_days');

        return $days <= 0 ? 0 : parent::execute($days, $logName);
    }

    protected function deleteOldActivities(string $cutOffDate, ?string $logName): int
    {
        return app(ExpiredActivities::class)->before(Carbon::parse($cutOffDate))->toBase()->delete();
    }
}
