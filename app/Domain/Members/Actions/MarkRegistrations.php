<?php

declare(strict_types=1);

namespace App\Domain\Members\Actions;

use App\Models\Affiliation;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/** Says of several memberships at once whether their application was handed in. */
final class MarkRegistrations
{
    /** @param  Collection<int, Affiliation>  $affiliations */
    public function handle(Collection $affiliations, bool $registered): void
    {
        DB::transaction(static function () use ($affiliations, $registered): void {
            foreach (Affiliation::query()->whereKey($affiliations->modelKeys())->orderBy('id')->lockForUpdate()->get() as $affiliation) {
                $affiliation->update(['registration' => $registered]);
            }
        });
    }
}
