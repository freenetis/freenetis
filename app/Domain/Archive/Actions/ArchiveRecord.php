<?php

declare(strict_types=1);

namespace App\Domain\Archive\Actions;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use LogicException;

/** `SoftDeletes` writes the moment only, so who and why are written beside it in the same transaction. */
final class ArchiveRecord
{
    public function handle(Model $record, User $by, ?string $note): void
    {
        DB::transaction(static function () use ($record, $by, $note): void {
            $record->newQuery()->whereKey($record->getKey())->lockForUpdate()->firstOrFail();
            $record->forceFill(['deleted_by' => $by->getKey(), 'deleted_note' => $note])->save();

            if ($record->delete() !== true) {
                throw new LogicException('The record was not archived.');
            }
        });
    }
}
