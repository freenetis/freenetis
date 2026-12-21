<?php

declare(strict_types=1);

namespace App\Domain\Archive\Actions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** Deletes a record for good together with its `deleted` record in the audit log, or neither. */
final class DeleteRecord
{
    public function handle(Model $record): void
    {
        DB::transaction(static fn (): ?bool => $record->forceDelete());
    }
}
