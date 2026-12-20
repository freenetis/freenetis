<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A model archived with who archived it and why (`deleted_by`, `deleted_note`; docs/deleting.md).
 *
 * @property int|null $deleted_by
 * @property string|null $deleted_note
 */
trait Archives
{
    use SoftDeletes;

    /** @return BelongsTo<User, $this> */
    public function archiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by')->withTrashed();
    }
}
