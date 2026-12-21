<?php

declare(strict_types=1);

namespace App\Domain\Archive\Actions;

use App\Models\Contracts\Archivable;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use LogicException;
use Spatie\Activitylog\Support\CauserResolver;

/** The record is archived under a lock, and the audit log says who archived it and why (`docs/deleting.md`). */
final readonly class ArchiveRecord
{
    public function __construct(private CauserResolver $causers) {}

    public function handle(Model&Archivable $record, User $by, ?string $note): void
    {
        DB::transaction(function () use ($record, $by, $note): void {
            $record->newQuery()->whereKey($record->getKey())->lockForUpdate()->firstOrFail();

            if ($this->causers->withCauser($by, static fn (): bool => $record->archive($note)) !== true) {
                throw new LogicException('The record was not archived.');
            }
        });
    }
}
