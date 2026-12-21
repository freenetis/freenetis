<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Activity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A model archived with the moment in `deleted_at`; who archived it and why lie in the audit log as its last
 * `archived` record (docs/deleting.md).
 */
trait Archives
{
    use Audited, SoftDeletes;

    public function archive(?string $note): bool
    {
        $this->archiveNote = $note;

        try {
            return $this->delete() === true;
        } finally {
            $this->archiveNote = null;
        }
    }

    /** @return MorphOne<Activity, $this> */
    public function archival(): MorphOne
    {
        return $this->morphOne(Activity::class, 'subject')->ofMany(
            ['id' => 'max'],
            static function (Builder $query): void {
                $query->where('event', 'archived');
            },
        );
    }
}
