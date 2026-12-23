<?php

declare(strict_types=1);

namespace App\Domain\Activity\Queries;

use App\Models\Activity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** When a record was last changed, null when not in the last days the old version kept its log for. */
final class LastChange
{
    public const int DAYS = 30;

    /** @param  Model  ...$others  whose history belongs to the record's */
    public function of(Model $record, Model ...$others): ?Carbon
    {
        $at = Activity::query()
            ->where('created_at', '>=', now()->subDays(self::DAYS))
            ->where(static function (Builder $any) use ($record, $others): void {
                foreach ([$record, ...$others] as $one) {
                    $any->orWhere(static fn (Builder $of): Builder => $of
                        ->where('subject_type', $one->getMorphClass())
                        ->where('subject_id', $one->getKey()));
                }
            })
            ->latest('created_at')
            ->value('created_at');

        return $at instanceof Carbon ? $at : null;
    }
}
