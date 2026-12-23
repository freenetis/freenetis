<?php

declare(strict_types=1);

namespace App\Http\Resources\Concerns;

use App\Models\Activity;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * When, by whom and why the record was archived, from its last `archived` record in the audit log; who is said only
 * to a reader who may see that user.
 */
trait DescribesArchive
{
    use FormatsMoments;

    /** @return array{at: string|null, by?: string, note: string|null}|null */
    protected function archived(Model $record, Request $request): ?array
    {
        $at = $record->getAttribute('deleted_at');

        if (! $at instanceof CarbonInterface) {
            return null;
        }

        $archival = $record->getRelationValue('archival');
        $archiver = $archival instanceof Activity ? $archival->causer : null;
        $note = $archival instanceof Activity ? $archival->getProperty('note') : null;
        $described = ['at' => $this->moment($at)];

        if ($archiver instanceof User && $request->user()?->can('viewName', $archiver) === true) {
            $described['by'] = $archiver->fullName();
        }

        return [...$described, 'note' => is_string($note) ? $note : null];
    }
}
